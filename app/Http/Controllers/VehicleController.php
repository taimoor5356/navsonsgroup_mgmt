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
                $exists = Service::where('user_vehicle_id', $vehicleExists->id)
                    ->where('created_at', '>=', Carbon::now()->subDay())
                    ->exists();

                if ($exists) {
                    // Vehicle was serviced in the last 24 hours: still return the
                    // record so the form fills in, but flag it for a warning.
                    return response()->json([
                        'status' => false,
                        'data' => $vehicleExists,
                        'pending_amount' => $pendingAmount,
                        'msg' => 'already_serviced',
                        'message' => 'This car got serviced in last 24hrs, Please re-check the entries'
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
