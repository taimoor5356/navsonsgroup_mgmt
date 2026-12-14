<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Service;
use App\Models\Vehicle;
use App\Models\UserVehicle;
use App\Models\VehicleBrand;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    private $cars = [
        "Toyota" => [
            "Corolla", "Camry", "Yaris", "Hilux", "Land Cruiser", "RAV4", "Fortuner", "Prado"
        ],
        "Honda" => [
            "Civic", "Accord", "City", "CR-V", "HR-V", "Fit", "Pilot", "Jazz"
        ],
        "Suzuki" => [
            "Alto", "Swift", "Wagon R", "Cultus", "Mehran", "Ciaz", "Vitara", "Bolan"
        ],
        "Mercedes" => [
            "A-Class", "C-Class", "E-Class", "S-Class", "GLA", "GLC", "GLE", "GLS"
        ],
        "BMW" => [
            "1 Series", "3 Series", "5 Series", "7 Series", "X1", "X3", "X5", "X7"
        ],
        "Hyundai" => [
            "Elantra", "Sonata", "Tucson", "Santa Fe", "Accent", "Venue", "Palisade", "Creta"
        ],
        "Kia" => [
            "Picanto", "Sportage", "Sorento", "Seltos", "Cerato", "Carnival", "Rio", "Stinger"
        ],
        "Chevrolet" => [
            "Spark", "Cruze", "Malibu", "Camaro", "Equinox", "Traverse", "Tahoe", "Suburban"
        ],
        "Others" => [
            "Nissan Altima", "Nissan Patrol", "Ford Mustang", "Ford F-150",
            "Audi A4", "Audi Q7", "Porsche Cayenne", "Jeep Wrangler"
        ]
    ];
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Vehicle $vehicle)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Vehicle $vehicle)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Vehicle $vehicle)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Vehicle $vehicle)
    {
        //
    }

    public function searchVehicleByNumber(Request $request)
    {
        if(!empty($request->registration_number)){
            $regNo = strtolower(trim($request->registration_number));
            $with = [
                'user.user_address',
                'vehicle.brand',
                'services' => function($query) {
                    $query->where('payment_status', 0)
                        ->where('collected_amount', 0);
                }
            ];
            $vehicleExists = UserVehicle::with($with)->where('registration_number', $regNo)->first();

            // Fallback: ignore separators, so "LEA 1234", "lea1234" and "LEA.1234"
            // (typed by hand or read off a plate photo) still find "lea-1234".
            if (!$vehicleExists) {
                $compact = preg_replace('/[^a-z0-9]/', '', $regNo);
                if ($compact !== '') {
                    $vehicleExists = UserVehicle::with($with)
                        ->whereRaw("REPLACE(REPLACE(REPLACE(registration_number, '-', ''), ' ', ''), '.', '') = ?", [$compact])
                        ->first();
                }
            }

            if (isset($vehicleExists)) {
                $pendingAmount = $vehicleExists->services->sum('charges');
                $recent = Service::where('user_vehicle_id', $vehicleExists->id)
                    ->where('created_at', '>=', Carbon::now()->subDay())
                    ->latest('created_at')
                    ->first();

                if ($recent) {
                    // Serviced in the last 24 hours: the form shows the record but
                    // will not save a new service (the store action refuses too).
                    return response()->json([
                        'status' => false,
                        'data' => $vehicleExists,
                        'pending_amount' => $pendingAmount,
                        'msg' => 'already_serviced',
                        'message' => \App\Http\Controllers\ServiceController::servicedRecentlyMessage($recent),
                    ]);
                }
                $data = [
                    'status' => true,
                    'data' => $vehicleExists,
                    'pending_amount' => $pendingAmount
                ];
            } else {
                $data = [
                    'status' => false,
                    'data' => [],
                    'pending_amount' => 0
                ];
            }
            return $data;
        }
    }

    /**
     * Match number-plate OCR readings against registered vehicles.
     *
     * OCR on real plates often gets one character wrong in a predictable way
     * (a condensed "9" read as "3", "0" as "O"/"D", "1" as "7"...). The
     * scanner sends all its candidate readings, best first; this returns
     *  - match: a registered number to use, when one candidate is registered
     *    exactly, or exactly one registered number is a single typical OCR
     *    confusion away from the readings;
     *  - suggestions: other registered numbers that are close, for staff to pick.
     */
    public function matchPlate(Request $request)
    {
        $request->validate([
            'candidates' => 'required|array|max:10',
            'candidates.*' => 'string|max:20',
        ]);

        $compact = fn ($s) => preg_replace('/[^a-z0-9]/', '', strtolower((string) $s));
        $candidates = array_values(array_unique(array_filter(array_map($compact, $request->candidates))));
        if (!$candidates) {
            return ['match' => null, 'how' => null, 'suggestions' => []];
        }

        $byCompact = [];
        foreach (UserVehicle::pluck('registration_number') as $reg) {
            $key = $compact($reg);
            if ($key !== '' && !isset($byCompact[$key])) {
                $byCompact[$key] = $reg;
            }
        }

        // Near misses of the top readings (cost: 0.5 per typical OCR confusion,
        // 1 per other substitution / missing / extra character).
        $near = [];
        $top = array_slice($candidates, 0, 3);
        foreach ($byCompact as $key => $reg) {
            $best = INF;
            foreach ($top as $rank => $cand) {
                if (abs(strlen($cand) - strlen($key)) > 1) {
                    continue;
                }
                $best = min($best, self::ocrDistance($cand, $key) + $rank * 0.25);
            }
            if ($best <= 1.0) {
                $near[$reg] = $best;
            }
        }
        asort($near);

        // 1. A reading that is registered exactly, in OCR ranking order.
        foreach ($candidates as $cand) {
            if (isset($byCompact[$cand])) {
                $match = $byCompact[$cand];
                unset($near[$match]);
                return ['match' => $match, 'how' => 'exact', 'suggestions' => array_slice(array_keys($near), 0, 3)];
            }
        }

        // 2. One clear near miss: a single typical confusion, and nothing else as close.
        $regs = array_keys($near);
        $match = null;
        if ($regs) {
            $first = $near[$regs[0]];
            $second = isset($regs[1]) ? $near[$regs[1]] : INF;
            if ($first <= 0.5 && $second - $first >= 0.5) {
                $match = array_shift($regs);
            }
        }

        return ['match' => $match, 'how' => $match ? 'similar' : null, 'suggestions' => array_slice($regs, 0, 3)];
    }

    /** Edit distance where swapping commonly-confused plate characters is cheap. */
    private static function ocrDistance(string $a, string $b): float
    {
        static $groups = ['0oduq', '1il7tj', '2z', '389b', '8b', '5s', '6g', '4a'];
        $subCost = function ($x, $y) use ($groups) {
            if ($x === $y) {
                return 0.0;
            }
            foreach ($groups as $g) {
                if (str_contains($g, $x) && str_contains($g, $y)) {
                    return 0.5;
                }
            }
            return 1.0;
        };

        $la = strlen($a);
        $lb = strlen($b);
        $prev = range(0, $lb);
        for ($i = 1; $i <= $la; $i++) {
            $cur = [$i];
            for ($j = 1; $j <= $lb; $j++) {
                $cur[$j] = min(
                    $prev[$j] + 1,
                    $cur[$j - 1] + 1,
                    $prev[$j - 1] + $subCost($a[$i - 1], $b[$j - 1])
                );
            }
            $prev = $cur;
        }
        return (float) $prev[$lb];
    }

    public function searchVehicleByName(Request $request)
    {
        if(!empty($request->q)){
            $q = $request->get('q');
                $vehicles = Vehicle::where('vehicle_brand_id', $request->vehicle_brand_id)->where('name', 'LIKE', "%{$q}%")
                                ->limit(10)
                                ->get(['id','name','vehicle_category_id']);
            if (!empty($vehicles)) {
                $data = [
                    'status' => true,
                    'data' => $vehicles
                ];
            } else {
                $data = [
                    'status' => false,
                    'data' => []
                ];
            }
            return $data;
        }
    }

    public function searchVehicleByBrandName(Request $request)
    {
        if(!empty($request->q)){
            $q = $request->get('q');
                $vehicles = VehicleBrand::where('name', 'LIKE', "%{$q}%")
                                ->limit(10)
                                ->get(['id','name']);
            if (!empty($vehicles)) {
                $data = [
                    'status' => true,
                    'data' => $vehicles
                ];
            } else {
                $data = [
                    'status' => false,
                    'data' => []
                ];
            }
            return $data;
        }
    }

    public function brands(Request $request)
    {
        return response()->json(array_keys($this->cars));
    }

    public function models(Request $request)
    {
        $brand = $request->get('brand');
        if (!$brand || !isset($this->cars[$brand])) {
            return response()->json([]);
        }
        return response()->json($this->cars[$brand]);
    }
}
