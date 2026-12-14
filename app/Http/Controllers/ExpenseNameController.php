<?php

namespace App\Http\Controllers;

use App\Models\ErrorLog;
use App\Models\Expense;
use App\Models\ExpenseName;
use App\Models\ExpenseType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Expense names: the choices offered under each expense type on the expense
 * form (e.g. Rent -> "Shop rent"; Food -> "Lunch", "Tea").
 */
class ExpenseNameController extends Controller
{
    public function index()
    {
        $data['header_title'] = 'Expense Names';
        $data['expenseTypes'] = ExpenseType::orderBy('name')->get();
        $data['expenseNames'] = ExpenseName::with('expense_type')->get()
            ->sortBy(fn ($n) => [$n->expense_type?->name, $n->name])->values();
        $data['usage'] = Expense::whereNotNull('expense_name_id')
            ->groupBy('expense_name_id')->selectRaw('expense_name_id, count(*) c')->pluck('c', 'expense_name_id');
        return view('admin.expenses.expense_names.index', $data);
    }

    /** Adding happens on the list page. */
    public function create(Request $request)
    {
        return redirect()->route('admin.expense_name.list', $request->only('expense_type_id'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateName($request);
        $name = ExpenseName::create($validated);

        // Came from the expense form: go back to it.
        if ($request->input('return') === 'expense_form') {
            return redirect()->route('admin.expenses.create')
                ->with('success', 'Expense name "' . self::label($name->name) . '" added');
        }
        return redirect()->route('admin.expense_name.list')
            ->with('success', 'Expense name "' . self::label($name->name) . '" added');
    }

    public function edit($id)
    {
        $data['header_title'] = 'Edit Expense Name';
        $data['record'] = ExpenseName::findOrFail($id);
        $data['expenseTypes'] = ExpenseType::orderBy('name')->get();
        return view('admin.expenses.expense_names.edit', $data);
    }

    public function update(Request $request, $id)
    {
        $expenseName = ExpenseName::findOrFail($id);
        $validated = $this->validateName($request, $expenseName->id);

        $used = Expense::where('expense_name_id', $expenseName->id)->exists();
        if ($used && (int) $validated['expense_type_id'] !== (int) $expenseName->expense_type_id) {
            return back()->withInput()->with('error', 'This name is used by expenses, so its expense type cannot be changed. You can still rename it.');
        }

        $expenseName->update($validated);
        // Keep the text copy on expenses in step with the new name.
        Expense::where('expense_name_id', $expenseName->id)->update(['name' => $expenseName->name]);

        return redirect()->route('admin.expense_name.list')
            ->with('success', 'Expense name "' . self::label($expenseName->name) . '" updated');
    }

    public function destroy(Request $request)
    {
        $expenseName = ExpenseName::findOrFail($request->id);

        $used = Expense::where('expense_name_id', $expenseName->id)->count();
        if ($used > 0) {
            return redirect()->route('admin.expense_name.list')
                ->with('error', '"' . self::label($expenseName->name) . '" is used by ' . $used . ' expense(s) and cannot be deleted. You can rename it instead.');
        }

        try {
            $expenseName->delete();
            return redirect()->route('admin.expense_name.list')
                ->with('success', 'Expense name "' . self::label($expenseName->name) . '" deleted');
        } catch (\Exception $e) {
            ErrorLog::create(['error' => $e->getMessage()]);
            return redirect()->route('admin.expense_name.list')->with('error', 'Something went wrong');
        }
    }

    /** Names for one expense type (used by the expense form). */
    public function fetchExpenseNames(Request $request)
    {
        $expenseNames = ExpenseName::where('expense_type_id', $request->expense_type_id)->orderBy('name')->get()
            ->map(fn ($n) => ['id' => $n->id, 'name' => self::label($n->name)]);
        return response()->json([
            'status' => true,
            'data' => $expenseNames,
        ]);
    }

    public static function label(?string $name): string
    {
        return ucwords(str_replace('_', ' ', (string) $name));
    }

    private function validateName(Request $request, $ignoreId = null): array
    {
        $request->merge(['name' => trim(preg_replace('/\s+/', ' ', (string) $request->name))]);

        return $request->validate([
            'expense_type_id' => ['required', 'exists:expense_types,id'],
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('expense_names', 'name')
                    ->where('expense_type_id', $request->expense_type_id)
                    ->ignore($ignoreId),
            ],
        ], [
            'expense_type_id.required' => 'Please choose the expense type.',
            'name.required'            => 'Please enter the expense name.',
            'name.unique'              => 'This expense type already has that name.',
        ]);
    }
}
