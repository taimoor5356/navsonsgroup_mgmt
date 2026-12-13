<?php

namespace App\Http\Controllers;

use DataTables;
use Carbon\Carbon;
use App\Models\Fine;
use App\Models\User;
use App\Models\ErrorLog;
use App\Models\Service;
use App\Models\UserVehicle;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class FineController extends Controller
{
    public function datatables($request, $records, $trashed = null)
    {
        $records = $records['records'];
        if (!empty($request->search['value'])) {
            $searchValue = $request->search['value'];
            // Fines have no "name" column (searching one was a database error):
            // search the reason, amount, customer name and registration number.
            $records = $records->where(function ($query) use ($searchValue) {
                $query->where('reason', 'LIKE', "%$searchValue%")
                    ->orWhere('amount', 'LIKE', "%$searchValue%")
                    ->orWhereHas('user', fn ($q) => $q->where('name', 'LIKE', "%$searchValue%"))
                    ->orWhereHas('user_vehicle', fn ($q) => $q->where('registration_number', 'LIKE', "%$searchValue%"));
            });
        }
        $totalRecords = $records->count(); // Get the total number of records for pagination
        $data = $records->skip($request->start)
            ->take($request->length)
            ->get();
        return DataTables::of($data)
            ->addIndexColumn()
            ->editColumn('sr_no', function ($row) {
                return $row->id;
            })
            ->addColumn('date', function ($row) {
                return Carbon::parse($row->created_at)->format('d M, Y');
            })
            ->addColumn('user', function ($row) {
                return $row->user?->name;
            })
            ->addColumn('vehicle', function ($row) {
                // Fines are recorded against a customer's vehicle (user_vehicle_id);
                // the older vehicle_id column is empty for them.
                $uv = $row->user_vehicle;
                if ($uv) {
                    return trim(strtoupper((string) $uv->registration_number) . ($uv->vehicle ? ' (' . ucwords($uv->vehicle->name) . ')' : ''));
                }
                return $row->vehicle?->name;
            })
            ->addColumn('reason', function ($row) {
                return $row->reason;
            })
            ->addColumn('amount', function ($row) {
                return $row->amount;
            })
            ->addColumn('actions', function ($row) use ($trashed) {
                 
            })
            ->rawColumns(['sr_no', 'checkbox', 'email', 'name', 'role', 'actions'])
            ->setTotalRecords($totalRecords)
            ->setFilteredRecords($totalRecords) // For simplicity, same as totalRecords
            ->skipPaging()
            ->make(true);
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        //
        $data['header_title'] = 'Fines List';
        if ($request->ajax()) {
            $data['records'] = Fine::with('user', 'vehicle', 'user_vehicle.vehicle')->orderBy('created_at', 'desc');
            return $this->datatables($request, $data);
        }
        return view('admin.fines.index', $data);
    }

    /**
     * Options for the fine form. A fine is charged to an employee for a
     * customer's vehicle that came back with a complaint.
     */
    private function formOptions(): array
    {
        return [
            'employees' => User::whereHas('roles', fn ($q) => $q->where('name', 'employee'))
                ->orderBy('name')->get(['id', 'name']),
            'vehicles' => UserVehicle::with('vehicle')
                ->whereHas('services', fn ($q) => $q->where('complain', 1))
                ->orderBy('registration_number')->get(),
        ];
    }

    private function validateFine(Request $request): array
    {
        return $request->validate([
            'user_id'         => 'required|exists:users,id',
            'user_vehicle_id' => 'required|exists:user_vehicles,id',
            'amount'          => 'required|numeric|min:0',
            'reason'          => 'required|string|max:1000',
            'date'            => 'nullable|date',
        ], [
            'user_id.required'         => 'Please select the employee.',
            'user_vehicle_id.required' => 'Please select the vehicle.',
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $data = $this->formOptions();
        $data['header_title'] = 'Add New Fine';
        return view('admin.fines.create', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->validateFine($request);

        try {
            $when = $request->filled('date') ? Carbon::parse($request->date) : Carbon::now();
            Fine::create([
                'user_id'         => $request->user_id,
                'user_vehicle_id' => $request->user_vehicle_id,
                'amount'          => $request->amount,
                'reason'          => $request->reason,
                'created_at'      => $when,
                'updated_at'      => $when,
            ]);

            return redirect()->route('admin.fines.list')->with('success', 'Fine added successfully');
        } catch (\Exception $e) {
            ErrorLog::create([
                'error' => $e->getMessage()
            ]);
            return redirect()->back()->withInput()->with('error', 'Something went wrong');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Fine $fine)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $data = $this->formOptions();
        $data['header_title'] = 'Edit Fine';
        $data['record'] = Fine::findOrFail($id);
        return view('admin.fines.edit', $data);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $fine = Fine::findOrFail($id);
        $this->validateFine($request);

        try {
            $fine->user_id = $request->user_id;
            $fine->user_vehicle_id = $request->user_vehicle_id;
            $fine->amount = $request->amount;
            $fine->reason = $request->reason;
            // Keep the original date unless a new one is given.
            if ($request->filled('date')) {
                $fine->created_at = Carbon::parse($request->date);
            }
            $fine->save();

            return redirect()->route('admin.fines.list')->with('success', 'Fine updated successfully');
        } catch (\Exception $e) {
            ErrorLog::create([
                'error' => $e->getMessage()
            ]);
            return redirect()->back()->withInput()->with('error', 'Something went wrong');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Fine $fine)
    {
        //
    }
}
