/*
 * PlateReader — client-side number-plate OCR for Pakistani registration plates.
 *
 * Uses Tesseract.js (free, runs in the browser as WASM, loaded lazily from a
 * CDN). Raw Tesseract is poor at reading a plate out of a whole-vehicle photo,
 * so this module:
 *   1. works on a tight crop of the plate whenever possible (the camera modal
 *      shows a guide box, and only that region is OCR'd),
 *   2. pre-processes the crop (upscale, grayscale, contrast stretch, Otsu
 *      black/white) before OCR,
 *   3. runs several OCR passes (different page-segmentation modes and image
 *      variants) and keeps the best-scoring plate candidate,
 *   4. parses the text tolerantly: common OCR confusions (O/0, I/1, S/5, B/8),
 *      province words ("PUNJAB", "ISLAMABAD"…), the small year digits on
 *      Punjab plates and two-line bike plates are all handled.
 *
 * Result format matches how numbers are stored: "LEA-1234".
 *
 * The parsing functions are pure and exported for Node too, so they can be
 * unit-tested without a browser.
 */
(function (root, factory) {
    var api = factory();
    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    } else {
        root.PlateReader = api;
    }
})(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    var TESSERACT_SRC = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
    var WHITELIST = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789-. ';

    // Text printed on plates that is never part of the registration number.
    var STOP_WORDS = {
        PUNJAB: 1, SINDH: 1, SIND: 1, ISLAMABAD: 1, ICT: 1, PAKISTAN: 1, KPK: 1,
        BALOCHISTAN: 1, GOVT: 1, GOVERNMENT: 1, KHYBER: 1, PAKHTUNKHWA: 1,
        AJK: 1, GILGIT: 1, BALTISTAN: 1, EXCISE: 1, TAXATION: 1, LAHORE: 1,
        KARACHI: 1, RAWALPINDI: 1, CAPITAL: 1, TERRITORY: 1
    };

    // OCR confusions, used only when a character is in the "wrong" half of the plate.
    var TO_LETTER = { '0': 'O', '1': 'I', '2': 'Z', '4': 'A', '5': 'S', '6': 'G', '7': 'T', '8': 'B' };
    var TO_DIGIT = { O: '0', Q: '0', D: '0', U: '0', I: '1', L: '1', J: '1', Z: '2', S: '5', B: '8', G: '6', T: '7', A: '4' };

    // ------------------------------------------------------------------
    // Pure parsing
    // ------------------------------------------------------------------

    function mapChars(str, map, isTarget) {
        var out = '';
        var subs = 0;
        for (var i = 0; i < str.length; i++) {
            var c = str[i];
            if (isTarget(c)) {
                out += c;
            } else if (map[c]) {
                out += map[c];
                subs++;
            } else {
                return null;
            }
        }
        return { text: out, subs: subs };
    }

    function isLetter(c) { return c >= 'A' && c <= 'Z'; }
    function isDigit(c) { return c >= '0' && c <= '9'; }

    function tokenize(text) {
        return (text || '')
            .toUpperCase()
            .replace(/[^A-Z0-9]+/g, ' ')
            .trim()
            .split(' ')
            .filter(function (t) {
                if (!t || STOP_WORDS[t]) return false;
                // Long all-letter tokens are slogans/brand names, never the number.
                if (t.length > 5 && /^[A-Z]+$/.test(t)) return false;
                return true;
            });
    }

    function scoreLength(len, best, ok) {
        if (best.indexOf(len) !== -1) return 3;
        if (ok.indexOf(len) !== -1) return 1;
        return 0;
    }

    function buildCandidate(lettersRaw, digitsRaw, confidence, bonus) {
        if (!lettersRaw || !digitsRaw) return null;
        if (lettersRaw.length > 4 || digitsRaw.length > 6) return null;

        // The letter part must contain at least one real letter and the digit
        // part at least one real digit, otherwise substitutions can turn any
        // noise into a "plate".
        if (!/[A-Z]/.test(lettersRaw) || !/[0-9]/.test(digitsRaw)) return null;

        var letters = mapChars(lettersRaw, TO_LETTER, isLetter);
        var digits = mapChars(digitsRaw, TO_DIGIT, isDigit);
        if (!letters || !digits) return null;

        var d = digits.text;
        var penalty = 0;
        if (d.length === 6) {
            // Year digits glued to the number ("08" + "1234") — keep the number.
            d = d.slice(2);
            penalty += 1;
        }
        if (d.length > 5) return null;

        var score = (confidence || 0) / 10
            + scoreLength(letters.text.length, [2, 3], [1, 4])
            + scoreLength(d.length, [3, 4], [2, 5])
            - 2 * (letters.subs + digits.subs)
            - penalty
            + (bonus || 0);

        return { plate: letters.text + '-' + d, score: score };
    }

    /**
     * Find plate candidates in one piece of text.
     * @param {string} text
     * @param {number} confidence 0-100
     * @returns {Array<{plate:string, score:number}>}
     */
    function candidatesFromText(text, confidence) {
        var tokens = tokenize(text);
        var out = [];
        var push = function (c) { if (c) out.push(c); };

        for (var i = 0; i < tokens.length; i++) {
            var t = tokens[i];
            var next = tokens[i + 1];
            var after = tokens[i + 2];

            // "LEA 1234"
            if (next) {
                push(buildCandidate(t, next, confidence, 1));
            }
            // "LEA 08 1234" — skip the small year digits printed on Punjab plates.
            if (next && after && /^\d{2}$/.test(next) && after.length >= 3) {
                push(buildCandidate(t, after, confidence, 1));
            }
            // "LEA1234" — letters and digits read as one token.
            var glued = /^([A-Z]{1,4})([0-9OIZSB]{1,6})$/.exec(t);
            if (glued) {
                push(buildCandidate(glued[1], glued[2], confidence, 0));
            }
        }
        return out;
    }

    /**
     * Rank candidates from a list of OCR lines ({text, confidence}).
     * Adjacent lines are also tried joined, for two-line (bike) plates.
     */
    function rankCandidates(lines) {
        var all = [];
        for (var i = 0; i < lines.length; i++) {
            var line = lines[i];
            all = all.concat(candidatesFromText(line.text, line.confidence));
            if (lines[i + 1]) {
                var joinedConf = (line.confidence + lines[i + 1].confidence) / 2;
                all = all.concat(candidatesFromText(line.text + ' ' + lines[i + 1].text, joinedConf - 5));
            }
        }

        // Merge duplicates: the same plate seen more than once is more credible.
        var byPlate = {};
        all.forEach(function (c) {
            if (!byPlate[c.plate]) {
                byPlate[c.plate] = { plate: c.plate, score: c.score, hits: 1 };
            } else {
                byPlate[c.plate].score = Math.max(byPlate[c.plate].score, c.score);
                byPlate[c.plate].hits++;
            }
        });
        return Object.keys(byPlate)
            .map(function (k) {
                var c = byPlate[k];
                return { plate: c.plate, score: c.score + Math.min(c.hits - 1, 3) * 0.5 };
            })
            .sort(function (a, b) { return b.score - a.score; });
    }

    /** Pull {text, confidence} lines out of a Tesseract.js result (v5 or v6 shape). */
    function linesFromResult(result) {
        var data = (result && result.data) || {};
        var lines = [];

        if (Array.isArray(data.lines) && data.lines.length) {
            lines = data.lines;
        } else if (Array.isArray(data.blocks)) {
            data.blocks.forEach(function (b) {
                (b.paragraphs || []).forEach(function (p) {
                    (p.lines || []).forEach(function (l) { lines.push(l); });
                });
            });
        }

        if (lines.length) {
            return lines.map(function (l) {
                return { text: l.text || '', confidence: typeof l.confidence === 'number' ? l.confidence : 0 };
            });
        }

        return (data.text || '').split(/\n+/).filter(Boolean).map(function (t) {
            return { text: t, confidence: data.confidence || 0 };
        });
    }

    // ------------------------------------------------------------------
    // Browser-only: image preparation and OCR
    // ------------------------------------------------------------------

    var tesseractLoad = null;
    var workerPromise = null;
    var queue = Promise.resolve();

    function loadTesseract() {
        if (window.Tesseract) return Promise.resolve();
        if (!tesseractLoad) {
            tesseractLoad = new Promise(function (resolve, reject) {
                var s = document.createElement('script');
                s.src = TESSERACT_SRC;
                s.onload = resolve;
                s.onerror = function () {
                    tesseractLoad = null;
                    reject(new Error('Could not load the OCR library'));
                };
                document.head.appendChild(s);
            });
        }
        return tesseractLoad;
    }

    function getWorker() {
        if (!workerPromise) {
            workerPromise = loadTesseract()
                .then(function () { return Tesseract.createWorker('eng', 1); })
                .then(function (worker) {
                    return worker.setParameters({
                        tessedit_char_whitelist: WHITELIST,
                        preserve_interword_spaces: '1'
                    }).then(function () { return worker; });
                })
                .catch(function (err) {
                    workerPromise = null;
                    throw err;
                });
        }
        return workerPromise;
    }

    /** Start downloading the OCR engine early (e.g. when the camera opens). */
    function warmUp() {
        getWorker().catch(function () {});
    }

    /** Blob/File -> drawable image (respects EXIF orientation where supported). */
    function blobToImage(blob) {
        if (window.createImageBitmap) {
            return createImageBitmap(blob, { imageOrientation: 'from-image' })
                .catch(function () { return createImageBitmap(blob); })
                .catch(function () { return loadViaImg(blob); });
        }
        return loadViaImg(blob);
    }

    function loadViaImg(blob) {
        return new Promise(function (resolve, reject) {
            var url = URL.createObjectURL(blob);
            var img = new Image();
            img.onload = function () { URL.revokeObjectURL(url); resolve(img); };
            img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('Could not read image')); };
            img.src = url;
        });
    }

    function sourceSize(src) {
        return {
            w: src.videoWidth || src.naturalWidth || src.width,
            h: src.videoHeight || src.naturalHeight || src.height
        };
    }

    /**
     * Crop (optional) and scale a source into a new canvas.
     * crop is in fractions of the source: {x, y, w, h} each 0-1.
     */
    function cropScale(src, crop, targetWidth, maxUpscale) {
        var size = sourceSize(src);
        var c = crop || { x: 0, y: 0, w: 1, h: 1 };
        var sx = Math.max(0, Math.round(c.x * size.w));
        var sy = Math.max(0, Math.round(c.y * size.h));
        var sw = Math.min(size.w - sx, Math.round(c.w * size.w));
        var sh = Math.min(size.h - sy, Math.round(c.h * size.h));
        var scale = Math.min(targetWidth / sw, maxUpscale);
        var canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(sw * scale));
        canvas.height = Math.max(1, Math.round(sh * scale));
        var ctx = canvas.getContext('2d');
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(src, sx, sy, sw, sh, 0, 0, canvas.width, canvas.height);
        return canvas;
    }

    /** Grayscale + contrast stretch, plus an Otsu black/white version (dark text on white). */
    function makeVariants(canvas) {
        var w = canvas.width, h = canvas.height;
        var ctx = canvas.getContext('2d');
        var img = ctx.getImageData(0, 0, w, h);
        var px = img.data;
        var n = w * h;
        var gray = new Uint8ClampedArray(n);
        var hist = new Array(256).fill(0);

        for (var i = 0; i < n; i++) {
            var g = (px[i * 4] * 0.299 + px[i * 4 + 1] * 0.587 + px[i * 4 + 2] * 0.114) | 0;
            gray[i] = g;
            hist[g]++;
        }

        // Contrast stretch between the 2nd and 98th percentile.
        var lo = 0, hi = 255, acc = 0;
        for (var a = 0; a < 256; a++) { acc += hist[a]; if (acc >= n * 0.02) { lo = a; break; } }
        acc = 0;
        for (var b = 255; b >= 0; b--) { acc += hist[b]; if (acc >= n * 0.02) { hi = b; break; } }
        var range = Math.max(1, hi - lo);

        var hist2 = new Array(256).fill(0);
        for (var j = 0; j < n; j++) {
            var v = Math.max(0, Math.min(255, ((gray[j] - lo) * 255 / range) | 0));
            gray[j] = v;
            hist2[v]++;
        }

        // Otsu threshold.
        var sum = 0;
        for (var t = 0; t < 256; t++) sum += t * hist2[t];
        var sumB = 0, wB = 0, best = 0, threshold = 127;
        for (var k = 0; k < 256; k++) {
            wB += hist2[k];
            if (!wB) continue;
            var wF = n - wB;
            if (!wF) break;
            sumB += k * hist2[k];
            var mB = sumB / wB, mF = (sum - sumB) / wF;
            var between = wB * wF * (mB - mF) * (mB - mF);
            if (between > best) { best = between; threshold = k; }
        }

        var dark = 0;
        for (var m = 0; m < n; m++) if (gray[m] <= threshold) dark++;
        // Tesseract wants dark text on a light background; invert light-on-dark plates.
        var invert = dark > n / 2;

        var grayCanvas = paint(w, h, function (p) {
            var v = invert ? 255 - gray[p] : gray[p];
            return v;
        });
        var binCanvas = paint(w, h, function (p) {
            var isDark = gray[p] <= threshold;
            return (isDark !== invert) ? 0 : 255;
        });
        return { gray: grayCanvas, binary: binCanvas };
    }

    function paint(w, h, valueAt) {
        var pad = 20;
        var canvas = document.createElement('canvas');
        canvas.width = w + pad * 2;
        canvas.height = h + pad * 2;
        var ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        var out = ctx.createImageData(w, h);
        for (var p = 0; p < w * h; p++) {
            var v = valueAt(p);
            out.data[p * 4] = out.data[p * 4 + 1] = out.data[p * 4 + 2] = v;
            out.data[p * 4 + 3] = 255;
        }
        ctx.putImageData(out, pad, pad);
        return canvas;
    }

    var PLATE_PASSES = [
        { variant: 'gray', psm: '7' },   // single line
        { variant: 'binary', psm: '6' }, // block (two-line plates, year digits)
        { variant: 'gray', psm: '6' },
        { variant: 'binary', psm: '7' },
        { variant: 'gray', psm: '11' }   // sparse text, last resort
    ];
    var PHOTO_PASSES = [
        { variant: 'gray', psm: '11' },
        { variant: 'binary', psm: '11' }
    ];

    var GOOD_SCORE = 13; // confident enough to stop early
    var MIN_SCORE = 6;   // below this, report "not readable" instead of guessing

    /**
     * Read a plate.
     * @param {Blob|HTMLCanvasElement|HTMLVideoElement|HTMLImageElement|ImageBitmap} source
     * @param {{crop?: {x:number,y:number,w:number,h:number}, mode?: 'plate'|'photo'}} [opts]
     *   mode 'plate' (default when a crop is given): the image is mostly the plate.
     *   mode 'photo': a whole-vehicle photo; slower and much less reliable.
     * @returns {Promise<{plate: string|null, candidates: Array}>}
     */
    function read(source, opts) {
        opts = opts || {};
        var mode = opts.mode || (opts.crop ? 'plate' : 'photo');

        var job = function () {
            var imagePromise = (source instanceof Blob) ? blobToImage(source) : Promise.resolve(source);
            return Promise.all([imagePromise, getWorker()]).then(function (res) {
                var image = res[0], worker = res[1];
                var base = mode === 'plate'
                    ? cropScale(image, opts.crop, 1000, 4)
                    : cropScale(image, opts.crop, 1600, 1);
                var variants = makeVariants(base);
                var passes = mode === 'plate' ? PLATE_PASSES : PHOTO_PASSES;
                var lines = [];

                var runPass = function (idx) {
                    if (idx >= passes.length) return Promise.resolve();
                    var pass = passes[idx];
                    return worker.setParameters({ tessedit_pageseg_mode: pass.psm })
                        .then(function () { return worker.recognize(variants[pass.variant], {}, { blocks: true }); })
                        .then(function (result) {
                            lines = lines.concat(linesFromResult(result));
                            var ranked = rankCandidates(lines);
                            if (ranked.length && ranked[0].score >= GOOD_SCORE) return;
                            return runPass(idx + 1);
                        });
                };

                return runPass(0).then(function () {
                    var ranked = rankCandidates(lines);
                    var top = ranked[0];
                    return {
                        plate: top && top.score >= MIN_SCORE ? top.plate : null,
                        candidates: ranked.slice(0, 5)
                    };
                });
            });
        };

        // One worker, so serialise scans.
        var run = queue.then(job, job);
        queue = run.catch(function () {});
        return run;
    }

    return {
        read: read,
        warmUp: warmUp,
        // exported for tests
        candidatesFromText: candidatesFromText,
        rankCandidates: rankCandidates,
        linesFromResult: linesFromResult
    };
});
