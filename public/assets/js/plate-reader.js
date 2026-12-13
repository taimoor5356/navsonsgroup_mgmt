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
                return { plate: c.plate, score: c.score + Math.min(c.hits - 1, 5), hits: c.hits };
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
        return { gray: grayCanvas, binary: binCanvas, grayData: gray, threshold: threshold, w: w, h: h };
    }

    // ------------------------------------------------------------------
    // Character segmentation.
    // Tesseract's page-layout analysis falls apart on real plates: the
    // black frame, the emblem/flag panel and the small second line
    // ("ICT-ISLAMABAD", "PUNJAB") make it read junk even when the
    // characters themselves are perfectly clear. So, like dedicated ANPR
    // systems, find the character-shaped blobs ourselves, keep only the
    // row(s) of large, evenly sized characters, and hand Tesseract a clean
    // image of just that text, at a character height it reads well.
    // ------------------------------------------------------------------

    /** Connected components (8-connectivity) of the pixels where mask[p] is true. */
    function findComponents(mask, w, h) {
        var labels = new Int32Array(w * h);
        var stack = new Int32Array(w * h);
        var comps = [];
        for (var start = 0; start < w * h; start++) {
            if (!mask[start] || labels[start]) continue;
            var id = comps.length + 1;
            var c = { id: id, minX: w, minY: h, maxX: 0, maxY: 0, count: 0 };
            var sp = 0;
            stack[sp++] = start;
            labels[start] = id;
            while (sp) {
                var p = stack[--sp];
                var x = p % w, y = (p / w) | 0;
                c.count++;
                if (x < c.minX) c.minX = x;
                if (x > c.maxX) c.maxX = x;
                if (y < c.minY) c.minY = y;
                if (y > c.maxY) c.maxY = y;
                for (var dy = -1; dy <= 1; dy++) {
                    var ny = y + dy;
                    if (ny < 0 || ny >= h) continue;
                    for (var dx = -1; dx <= 1; dx++) {
                        var nx = x + dx;
                        if (nx < 0 || nx >= w) continue;
                        var q = ny * w + nx;
                        if (mask[q] && !labels[q]) {
                            labels[q] = id;
                            stack[sp++] = q;
                        }
                    }
                }
            }
            c.w = c.maxX - c.minX + 1;
            c.h = c.maxY - c.minY + 1;
            c.cy = (c.minY + c.maxY) / 2;
            comps.push(c);
        }
        return { labels: labels, comps: comps };
    }

    /** Pick the plate-number row(s) out of the components. Returns rows of components, top to bottom. */
    function pickPlateRows(comps, w, h, minCharH) {
        var chars = comps.filter(function (c) {
            if (c.h < minCharH || c.h > h * 0.95) return false;
            if (c.minX === 0 || c.minY === 0 || c.maxX === w - 1 || c.maxY === h - 1) return false; // frame, background
            var aspect = c.w / c.h;
            if (aspect < 0.08 || aspect > 1.15) return false;
            var fill = c.count / (c.w * c.h);
            // A solid narrow bar is an "I" or "1"; a solid wide block is not a character.
            return fill > 0.12 && (fill < 0.95 || aspect < 0.3);
        }).sort(function (a, b) { return a.minX - b.minX; });

        // Chain neighbours: similar height, same line, close together.
        var parent = chars.map(function (_, i) { return i; });
        var find = function (i) { while (parent[i] !== i) { parent[i] = parent[parent[i]]; i = parent[i]; } return i; };
        for (var i = 0; i < chars.length; i++) {
            for (var j = i + 1; j < chars.length; j++) {
                var a = chars[i], b = chars[j];
                var avgH = (a.h + b.h) / 2;
                if (b.minX - a.maxX > avgH * 1.3) break; // sorted by x: the rest are further away
                var ratio = a.h / b.h;
                if (ratio < 0.75 || ratio > 1.33) continue;
                if (Math.abs(a.cy - b.cy) > avgH * 0.3) continue;
                parent[find(j)] = find(i);
            }
        }
        var groups = {};
        chars.forEach(function (c, idx) {
            var r = find(idx);
            (groups[r] = groups[r] || []).push(c);
        });
        var rows = Object.keys(groups).map(function (k) {
            var g = groups[k];
            var hs = g.map(function (c) { return c.h; }).sort(function (x, y) { return x - y; });
            var medH = hs[hs.length >> 1];
            return {
                comps: g,
                h: medH,
                minX: Math.min.apply(null, g.map(function (c) { return c.minX; })),
                maxX: Math.max.apply(null, g.map(function (c) { return c.maxX; })),
                cy: g.reduce(function (s, c) { return s + c.cy; }, 0) / g.length,
                score: g.length * medH * medH
            };
        }).filter(function (r) { return r.comps.length >= 2; });

        if (!rows.length) return null;
        rows.sort(function (a, b) { return b.score - a.score; });
        var best = rows[0];
        if (best.comps.length > 10) return null; // that's a paragraph, not a plate

        // Two-line plates (bikes): a row of the same size directly above/below.
        var picked = [best];
        rows.slice(1).forEach(function (r) {
            var ratio = r.h / best.h;
            var overlapX = Math.min(r.maxX, best.maxX) - Math.max(r.minX, best.minX);
            if (ratio > 0.7 && ratio < 1.4 && overlapX > 0 && Math.abs(r.cy - best.cy) < best.h * 1.8) {
                picked.push(r);
            }
        });
        return picked.sort(function (a, b) { return a.cy - b.cy; });
    }

    /**
     * Draw the chosen rows side by side, black on white.
     * cfg.height  character height in px
     * cfg.stretch horizontal stretch factor, or 'auto' (undo condensed fonts)
     * cfg.weight  stroke adjustment in px: 1 = bolder, -1 = thinner, 0 = as is
     */
    function renderRows(rows, labels, w, h, cfg) {
        var targetH = cfg.height;
        var keep = {};
        rows.forEach(function (r) { r.comps.forEach(function (c) { keep[c.id] = true; }); });

        var maskCanvas = document.createElement('canvas');
        maskCanvas.width = w;
        maskCanvas.height = h;
        var mctx = maskCanvas.getContext('2d');
        var img = mctx.createImageData(w, h);
        for (var p = 0; p < w * h; p++) {
            var v = keep[labels[p]] ? 0 : 255;
            img.data[p * 4] = img.data[p * 4 + 1] = img.data[p * 4 + 2] = v;
            img.data[p * 4 + 3] = 255;
        }
        mctx.putImageData(img, 0, 0);

        var pad = 24;
        var scale = targetH / rows[0].h;

        // Many plates use a tall, condensed font that Tesseract misreads
        // (9 -> 3, 7 -> 1). Stretch it horizontally to ordinary proportions.
        // "I"/"1" are left out of the measurement as they're always narrow.
        var aspects = [];
        rows.forEach(function (r) {
            r.comps.forEach(function (c) {
                var a = c.w / c.h;
                if (a >= 0.3) aspects.push(a);
            });
        });
        aspects.sort(function (a, b) { return a - b; });
        var typical = aspects.length ? aspects[Math.floor(aspects.length * 0.75)] : 0.6;
        var stretch = cfg.stretch === 'auto' ? Math.max(1, Math.min(1.8, 0.62 / typical)) : cfg.stretch;
        var boxes = rows.map(function (r) {
            var top = Math.min.apply(null, r.comps.map(function (c) { return c.minY; }));
            var bottom = Math.max.apply(null, r.comps.map(function (c) { return c.maxY; }));
            return { x: r.minX, y: top, w: r.maxX - r.minX + 1, h: bottom - top + 1 };
        });
        var gap = targetH * 0.8;
        var outW = boxes.reduce(function (s, b) { return s + b.w * scale * stretch; }, 0) + gap * (boxes.length - 1) + pad * 2;
        var outH = Math.max.apply(null, boxes.map(function (b) { return b.h * scale; })) + pad * 2;

        var out = document.createElement('canvas');
        out.width = Math.round(outW);
        out.height = Math.round(outH);
        var ctx = out.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, out.width, out.height);
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        var x = pad;
        var offsets = [[0, 0]];
        if (cfg.weight) {
            // Bolder: overlay shifted copies keeping the darkest pixel (dilation);
            // thinner: keep the lightest (erosion).
            ctx.globalCompositeOperation = cfg.weight > 0 ? 'darken' : 'lighten';
            var d = Math.abs(cfg.weight);
            offsets = [[0, 0], [d, 0], [-d, 0], [0, d], [0, -d]];
        }
        boxes.forEach(function (b) {
            offsets.forEach(function (o) {
                ctx.drawImage(maskCanvas, b.x, b.y, b.w, b.h, x + o[0], pad + o[1], b.w * scale * stretch, b.h * scale);
            });
            x += b.w * scale * stretch + gap;
        });
        ctx.globalCompositeOperation = 'source-over';
        return out;
    }

    // Several renders of the segmented line are each read and the results
    // voted on: a single read of a given font/size is fragile (9 vs 3 vs 8),
    // and each read of a clean line is only ~50ms.
    // Chosen by sweeping sizes/stretches/weights over real plate photos:
    // a mix of widened and bolder renders reads condensed plate fonts best.
    var RENDERS = [
        { height: 48, stretch: 1.4, weight: 1 },
        { height: 32, stretch: 1.7, weight: 1 },
        { height: 40, stretch: 1.4, weight: 0 },
        { height: 32, stretch: 'auto', weight: 0 },
        { height: 48, stretch: 'auto', weight: 0 },
        { height: 40, stretch: 'auto', weight: 1 }
    ];

    /**
     * Adaptive (local) threshold, Bradley-Roth style: a pixel is "dark" when
     * clearly darker than the average of its neighbourhood. Unlike one global
     * threshold this survives glare and shadows across the plate (a phone
     * screen held up to a webcam, sun on one side of the plate...).
     */
    function adaptiveMasks(gray, w, h) {
        var W1 = w + 1;
        var integral = new Float64Array(W1 * (h + 1));
        for (var y = 0; y < h; y++) {
            var rowSum = 0;
            for (var x = 0; x < w; x++) {
                rowSum += gray[y * w + x];
                integral[(y + 1) * W1 + x + 1] = integral[y * W1 + x + 1] + rowSum;
            }
        }
        var r = Math.max(8, Math.round(Math.min(w, h) / 6));
        var dark = new Uint8Array(w * h);
        var light = new Uint8Array(w * h);
        for (var yy = 0; yy < h; yy++) {
            var y0 = Math.max(0, yy - r), y1 = Math.min(h - 1, yy + r);
            for (var xx = 0; xx < w; xx++) {
                var x0 = Math.max(0, xx - r), x1 = Math.min(w - 1, xx + r);
                var sum = integral[(y1 + 1) * W1 + x1 + 1] - integral[y0 * W1 + x1 + 1]
                    - integral[(y1 + 1) * W1 + x0] + integral[y0 * W1 + x0];
                var mean = sum / ((x1 - x0 + 1) * (y1 - y0 + 1));
                var p = yy * w + xx;
                dark[p] = gray[p] < mean * 0.85 ? 1 : 0;
                light[p] = gray[p] > mean * 1.15 + 8 ? 1 : 0;
            }
        }
        return { dark: dark, light: light };
    }

    /**
     * Clean single-line images of the plate number, or [] if nothing
     * plate-like. Text is separated from background four ways (global and
     * adaptive threshold, dark and light text); the two most plate-like get
     * every RENDERS variant, any others one render.
     */
    function segmentPlate(prep, mode, renders) {
        renders = renders || RENDERS;
        var w = prep.w, h = prep.h, gray = prep.grayData, t = prep.threshold;
        // The plate may fill only part of the guide box, so characters can be fairly small.
        var minCharH = mode === 'plate' ? Math.max(10, h * 0.07) : 10;

        var globalDark = new Uint8Array(w * h);
        var globalLight = new Uint8Array(w * h);
        for (var p = 0; p < w * h; p++) {
            globalDark[p] = gray[p] <= t ? 1 : 0;
            globalLight[p] = 1 - globalDark[p];
        }
        var adaptive = adaptiveMasks(gray, w, h);

        var results = [];
        [globalDark, adaptive.dark, globalLight, adaptive.light].forEach(function (mask) {
            var found = findComponents(mask, w, h);
            var rows = pickPlateRows(found.comps, w, h, minCharH);
            if (rows) {
                results.push({
                    rows: rows,
                    labels: found.labels,
                    score: rows.reduce(function (s, r) { return s + r.score; }, 0)
                });
            }
        });
        results.sort(function (a, b) { return b.score - a.score; });
        var canvases = [];
        results.forEach(function (r, idx) {
            (idx < 2 ? renders : renders.slice(0, 1)).forEach(function (cfg) {
                canvases.push(renderRows(r.rows, r.labels, w, h, cfg));
            });
        });
        return canvases;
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

    // Fallbacks when segmentation finds nothing usable. (Segmented lines
    // are always tried first, with psm 7 = single text line.)
    var PLATE_PASSES = [
        { variant: 'gray', psm: '11' },  // sparse text
        { variant: 'binary', psm: '6' }, // block
        { variant: 'gray', psm: '6' }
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
                // Plate mode: ~600px wide is plenty to segment characters
                // (they end up roughly 60-150px tall) without being slow.
                var base = mode === 'plate'
                    ? cropScale(image, opts.crop, 600, 4)
                    : cropScale(image, opts.crop, 1600, 1);
                var variants = makeVariants(base);
                var passes = [];
                segmentPlate(variants, mode, opts.renders).forEach(function (canvas) {
                    passes.push({ canvas: canvas, psm: '7', segmented: true });
                });
                passes = passes.concat((mode === 'plate' ? PLATE_PASSES : PHOTO_PASSES).map(function (p) {
                    return { canvas: variants[p.variant], psm: p.psm };
                }));
                var lines = [];

                var runPass = function (idx) {
                    if (idx >= passes.length) return Promise.resolve();
                    var pass = passes[idx];
                    return worker.setParameters({ tessedit_pageseg_mode: pass.psm })
                        .then(function () { return worker.recognize(pass.canvas, {}, { blocks: true }); })
                        .then(function (result) {
                            lines = lines.concat(linesFromResult(result));
                            var ranked = rankCandidates(lines);
                            // Let every segmented render vote before stopping early.
                            var nextIsSegmented = passes[idx + 1] && passes[idx + 1].segmented;
                            if (!nextIsSegmented && ranked.length && ranked[0].score >= GOOD_SCORE) return;
                            return runPass(idx + 1);
                        });
                };

                return runPass(0).then(function () {
                    var ranked = rankCandidates(lines);
                    var top = ranked[0];
                    var out = {
                        plate: top && top.score >= MIN_SCORE ? top.plate : null,
                        candidates: ranked.slice(0, 5)
                    };
                    if (opts.debug) {
                        out.debug = {
                            crop: base.toDataURL('image/jpeg', 0.85),
                            lines: lines.map(function (l) { return l.text.trim() + ' (' + Math.round(l.confidence) + ')'; }),
                            segmented: passes.filter(function (p) { return p.segmented; }).map(function (p) { return p.canvas.toDataURL(); })
                        };
                    }
                    return out;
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
