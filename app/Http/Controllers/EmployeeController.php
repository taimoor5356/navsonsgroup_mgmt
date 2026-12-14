<?php

namespace App\Http\Controllers;

use App\Models\EmployeeDetail;
use App\Models\ErrorLog;
use App\Models\Expense;
use App\Models\Fine;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

/**
 * Employees: account + employment details (employee_details), with a monthly
 * pay summary. Advances given to an employee are recorded as expenses tagged
 * with the employee (expenses.user_id); fines come from the fines table.
 */
class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $month = $this->month($request);
        $showLeft = $request->query('show') === 'left';

        $employees = User::employee()
            ->with('employee_detail')
            ->get()
            ->filter(function ($u) use ($showLeft) {
                $left = ($u->employee_detail->status ?? 'active') === 'left';
                return $showLeft ? $left : !$left;
            })
            ->sortBy('name')
            ->values();

        $ids = $employees->pluck('id');
        [$from, $to] = [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()];
        $advances = Expense::whereIn('user_id', $ids)->whereBetween('created_at', [$from, $to])
            ->groupBy('user_id')->selectRaw('user_id, sum(amount) total')->pluck('total', 'user_id');
        $fines = Fine::whereIn('user_id', $ids)->whereBetween('created_at', [$from, $to])
            ->groupBy('user_id')->selectRaw('user_id, sum(amount) total')->pluck('total', 'user_id');

        $data['header_title'] = 'Employees';
        $data['employees'] = $employees;
        $data['advances'] = $advances;
        $data['fines'] = $fines;
        $data['month'] = $month;
        $data['showLeft'] = $showLeft;
        $data['leftCount'] = User::employee()->whereHas('employee_detail', fn ($q) => $q->where('status', 'left'))->count();
        return view('admin.employees.index', $data);
    }

    public function create()
    {
        $data['header_title'] = 'Add Employee';
        return view('admin.employees.create', $data);
    }

    public function store(Request $request)
    {
        $validated = $this->validateEmployee($request);

        DB::beginTransaction();
        try {
            $user = User::create([
                'name'      => $validated['name'],
                'phone'     => $validated['phone'] ?? null,
                'address'   => $validated['address'] ?? null,
                // Email is the login; make a placeholder when none is given.
                'email'     => $validated['email'] ?? $this->placeholderEmail($validated['name']),
                'user_type' => $this->employeeRoleId(),
                'is_active' => 1,
                // Without a password the account cannot be used to log in.
                'password'  => Hash::make($validated['password'] ?? Str::random(40)),
            ]);
            $user->assignRole('employee');
            $user->employee_detail()->create($this->detailFields($validated));
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            ErrorLog::create(['error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Something went wrong');
        }

        return redirect()->route('admin.employees.show', $user->id)->with('success', 'Employee "' . ucwords($user->name) . '" added');
    }

    public function show(Request $request, $id)
    {
        $user = User::employee()->with('employee_detail')->findOrFail($id);
        $month = $this->month($request);
        [$from, $to] = [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()];

        $data['header_title'] = ucwords($user->name);
        $data['employee'] = $user;
        $data['detail'] = $user->employee_detail ?? new EmployeeDetail(['status' => 'active']);
        $data['month'] = $month;
        $data['advances'] = Expense::where('user_id', $user->id)->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at')->get();
        $data['fines'] = Fine::with('user_vehicle.vehicle')->where('user_id', $user->id)
            ->whereBetween('created_at', [$from, $to])->orderBy('created_at')->get();
        $data['allTimeAdvances'] = (float) Expense::where('user_id', $user->id)->sum('amount');
        $data['allTimeFines'] = (float) Fine::where('user_id', $user->id)->sum('amount');
        return view('admin.employees.show', $data);
    }

    public function edit($id)
    {
        $data['header_title'] = 'Edit Employee';
        $data['record'] = User::employee()->with('employee_detail')->findOrFail($id);
        return view('admin.employees.edit', $data);
    }

    public function update(Request $request, $id)
    {
        $user = User::employee()->with('employee_detail')->findOrFail($id);
        $validated = $this->validateEmployee($request, $user);

        DB::beginTransaction();
        try {
            $user->name = $validated['name'];
            $user->phone = $validated['phone'] ?? null;
            $user->address = $validated['address'] ?? null;
            if (!empty($validated['email'])) {
                $user->email = $validated['email'];
            }
            if (!empty($validated['password'])) {
                $user->password = Hash::make($validated['password']);
            }
            $user->user_type = $this->employeeRoleId();
            $user->save();
            if (!$user->hasRole('employee')) {
                $user->assignRole('employee');
            }
            $user->employee_detail()->updateOrCreate(['user_id' => $user->id], $this->detailFields($validated));
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            ErrorLog::create(['error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Something went wrong');
        }

        return redirect()->route('admin.employees.show', $user->id)->with('success', 'Employee details updated');
    }

    private function validateEmployee(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name'              => ['required', 'string', 'max:100'],
            'phone'             => ['nullable', 'string', 'max:30'],
            'email'             => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'password'          => ['nullable', 'string', 'min:6', 'max:100'],
            'address'           => ['nullable', 'string', 'max:255'],
            'designation'       => ['nullable', 'string', 'max:100'],
            'cnic'              => ['nullable', 'string', 'max:20', 'regex:/^[0-9-]+$/'],
            'emergency_contact' => ['nullable', 'string', 'max:100'],
            'joining_date'      => ['nullable', 'date'],
            'basic_salary'      => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'allowance'         => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'status'            => ['required', Rule::in(array_keys(EmployeeDetail::STATUSES))],
            'leaving_date'      => ['nullable', 'date', 'required_if:status,left'],
            'leaving_reason'    => ['nullable', 'string', 'max:255'],
            'notes'             => ['nullable', 'string', 'max:2000'],
        ], [
            'email.unique'              => 'Another account already uses this email.',
            'cnic.regex'                => 'CNIC may only contain digits and dashes, e.g. 35202-1234567-1.',
            'leaving_date.required_if'  => 'Enter the date the employee left.',
        ]);
    }

    private function detailFields(array $v): array
    {
        $left = $v['status'] === 'left';
        return [
            'designation'       => $v['designation'] ?? null,
            'cnic'              => $v['cnic'] ?? null,
            'emergency_contact' => $v['emergency_contact'] ?? null,
            'joining_date'      => $v['joining_date'] ?? null,
            'basic_salary'      => $v['basic_salary'] ?? 0,
            'allowance'         => $v['allowance'] ?? 0,
            'status'            => $v['status'],
            'leaving_date'      => $left ? ($v['leaving_date'] ?? null) : null,
            'leaving_reason'    => $left ? ($v['leaving_reason'] ?? null) : null,
            'notes'             => $v['notes'] ?? null,
        ];
    }

    private function month(Request $request): Carbon
    {
        try {
            return $request->filled('month')
                ? Carbon::createFromFormat('Y-m', $request->month)->startOfMonth()
                : now()->startOfMonth();
        } catch (\Exception $e) {
            return now()->startOfMonth();
        }
    }

    private function employeeRoleId(): ?int
    {
        return Role::where('name', 'employee')->value('id');
    }

    private function placeholderEmail(string $name): string
    {
        $base = Str::slug($name, '.') ?: 'employee';
        $email = $base . '@employee.com';
        for ($i = 2; User::withTrashed()->where('email', $email)->exists(); $i++) {
            $email = $base . $i . '@employee.com';
        }
        return $email;
    }
}
