<?php

namespace App\Http\Controllers;

use App\Models\ErrorLog;
use App\Models\Expense;
use App\Models\ExpenseName;
use App\Models\ExpenseType;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use DataTables;

class ExpenseController extends Controller
{
    public function datatables($request, $records, $trashed = null)
    {
        $records = $records['records'];
        if (!empty($request->search['value'])) {
            $searchValue = $request->search['value'];
            $records = $records->where(function ($query) use ($searchValue) {
                $query->where('name', 'LIKE', "%$searchValue%")
                    ->orWhere('description', 'LIKE', "%$searchValue%")
                    ->orWhereHas('expense_name', fn ($q) => $q->where('name', 'LIKE', "%$searchValue%"));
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
            ->addColumn('expense_type', function ($row) {
                return ucwords(str_replace('_', ' ', $row->expense_type?->name));
            })
            ->addColumn('expense_name', function ($row) {
                // Older expenses have no expense name record, only their text name.
                return e(ucwords(str_replace('_', ' ', $row->expense_name?->name ?? $row->name)));
            })
            ->addColumn('expense_amount', function ($row) {
                return $row->amount;
            })
            ->addColumn('description', function ($row) {
                return $row->description;
            })
            ->addColumn('actions', function ($row) use ($trashed) {
                if ($trashed !== null || !Auth::user()->hasRole(['admin'])) {
                    return '';
                }
                return '<div class="actionb-btns-menu d-flex justify-content-center">
                        <a class="btn btns m-0 p-1" href="' . route('admin.expenses.edit', $row->id) . '" title="Edit">
                            <i class="align-middle text-primary" data-feather="edit"></i>
                        </a>
                        <form method="POST" action="' . route('admin.expenses.destroy') . '" class="d-inline m-0"
                            onsubmit="return confirm(\'Delete this expense?\');">
                            <input type="hidden" name="_token" value="' . csrf_token() . '">
                            <input type="hidden" name="id" value="' . $row->id . '">
                            <button type="submit" class="btn btns m-0 p-1 border-0 bg-transparent" title="Delete">
                                <i class="align-middle text-danger" data-feather="trash-2"></i>
                            </button>
                        </form>
                    </div>';
            })
            ->rawColumns(['sr_no', 'checkbox', 'email', 'expense_name', 'role', 'actions'])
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
        $data['header_title'] = 'Expenses List';
        if ($request->ajax()) {
            $data['records'] = Expense::with('expense_type', 'expense_name')->orderBy('created_at', 'desc');
            return $this->datatables($request, $data);
        }
        return view('admin.expenses.index', $data);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
        $data['header_title'] = 'Add New Expense';
        $data['expenseTypes'] = ExpenseType::get();
        return view('admin.expenses.create', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $this->validateExpense($request);

        try {
            $date = !empty($validated['date']) ? Carbon::parse($validated['date']) : Carbon::now();
            Expense::create($this->expenseFields($validated) + ['created_at' => $date, 'updated_at' => $date]);
            return redirect()->route('admin.expenses.create')->with('success', 'Expense added');
        } catch (\Exception $e) {
            ErrorLog::create(['error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Something went wrong');
        }
    }

    private function validateExpense(Request $request): array
    {
        return $request->validate([
            'expense_type_id' => ['required', 'exists:expense_types,id'],
            // The name must belong to the chosen type.
            'expense_name_id' => ['required', Rule::exists('expense_names', 'id')->where('expense_type_id', $request->expense_type_id)],
            'user_id'         => ['nullable', 'exists:users,id'],
            'amount'          => ['required', 'numeric', 'min:0'],
            'description'     => ['required', 'string', 'max:1000'],
            'payment_mode_id' => ['required', 'exists:payment_modes,id'],
            'date'            => ['nullable', 'date'],
        ], [
            'expense_name_id.required' => 'Please choose the expense name. Add names for this type under Expense Names if there are none.',
            'expense_name_id.exists'   => 'The chosen expense name does not belong to this expense type.',
        ]);
    }

    private function expenseFields(array $v): array
    {
        return [
            'expense_type_id' => $v['expense_type_id'],
            'expense_name_id' => $v['expense_name_id'],
            // Text copy of the name, as older expenses store it.
            'name'            => ExpenseName::whereKey($v['expense_name_id'])->value('name'),
            'user_id'         => $v['user_id'] ?? null,
            'amount'          => $v['amount'],
            'description'     => $v['description'],
            'payment_mode_id' => $v['payment_mode_id'],
        ];
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
        $data['header_title'] = 'Edit Expense';
        $data['expenseTypes'] = ExpenseType::get();
        $data['record'] = Expense::findOrFail($id);
        return view('admin.expenses.edit', $data);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $expense = Expense::findOrFail($id);
        $validated = $this->validateExpense($request);

        try {
            $fields = $this->expenseFields($validated);
            // Keep the original date unless a new one is given.
            if (!empty($validated['date'])) {
                $fields['created_at'] = Carbon::parse($validated['date']);
            }
            $expense->update($fields);
            return redirect()->route('admin.expenses.list')->with('success', 'Expense updated');
        } catch (\Exception $e) {
            ErrorLog::create(['error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Something went wrong');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $expense = Expense::findOrFail($request->id);
        $expense->delete();
        return redirect()->route('admin.expenses.list')->with('success', 'Expense deleted');
    }
}
