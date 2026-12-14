<?php

namespace App\Http\Controllers;

use App\Models\ErrorLog;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryItemController extends Controller
{
    public function index(Request $request)
    {
        $status = array_key_exists($request->status, InventoryItem::STATUSES) || $request->status === 'low'
            ? $request->status : null;
        $categoryId = $request->integer('category') ?: null;

        $base = InventoryItem::query()
            ->when($categoryId, fn ($q) => $q->where('inventory_category_id', $categoryId));

        // Counts for the status tabs, within the chosen category.
        $counts = (clone $base)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $lowCount = (clone $base)->where('status', 'available')->whereNotNull('min_quantity')
            ->whereColumn('quantity', '<=', 'min_quantity')->count();

        $items = $base->with('category')
            ->when($status === 'low', fn ($q) => $q->where('status', 'available')->whereNotNull('min_quantity')
                ->whereColumn('quantity', '<=', 'min_quantity'))
            ->when($status && $status !== 'low', fn ($q) => $q->where('status', $status))
            ->orderBy('name')
            ->get();

        $data['header_title'] = 'Inventory Items';
        $data['items'] = $items;
        $data['categories'] = InventoryCategory::orderBy('name')->get();
        $data['statusCounts'] = $counts;
        $data['lowCount'] = $lowCount;
        $data['totalCount'] = $counts->sum();
        $data['activeStatus'] = $status;
        $data['activeCategory'] = $categoryId;
        $data['stockValue'] = $items->where('status', 'available')
            ->sum(fn ($i) => (float) $i->quantity * (float) $i->unit_price);
        return view('admin.inventory.items.index', $data);
    }

    public function create(Request $request)
    {
        $data['header_title'] = 'Add Inventory Item';
        $data['categories'] = InventoryCategory::orderBy('name')->get();
        $data['defaultCategory'] = $request->integer('category') ?: null;
        if ($data['categories']->isEmpty()) {
            return redirect()->route('admin.inventory.categories.list')
                ->with('warning', 'Add a category first, then add items to it.');
        }
        return view('admin.inventory.items.create', $data);
    }

    public function store(Request $request)
    {
        $item = InventoryItem::create($this->validateItem($request));

        if ($request->input('after_save') === 'another') {
            return redirect()->route('admin.inventory.items.create', ['category' => $item->inventory_category_id])
                ->with('success', '"' . $item->name . '" added. Add the next item.');
        }
        return redirect()->route('admin.inventory.items.list')->with('success', '"' . $item->name . '" added');
    }

    public function edit($id)
    {
        $data['header_title'] = 'Edit Inventory Item';
        $data['record'] = InventoryItem::findOrFail($id);
        $data['categories'] = InventoryCategory::orderBy('name')->get();
        $data['defaultCategory'] = null;
        return view('admin.inventory.items.edit', $data);
    }

    public function update(Request $request, $id)
    {
        $item = InventoryItem::findOrFail($id);
        $item->update($this->validateItem($request, $item));
        return redirect()->to($this->backToList($request))->with('success', '"' . $item->name . '" updated');
    }

    /** Quick status change from the list. */
    public function updateStatus(Request $request, $id)
    {
        $item = InventoryItem::findOrFail($id);
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(InventoryItem::STATUSES))],
        ]);

        $changes = ['status' => $validated['status']];
        // Marking an item available means it was (re)bought: record when, and
        // count at least one if no quantity was being kept.
        if ($validated['status'] === 'available' && $item->status !== 'available') {
            $changes['last_purchased_at'] = now()->toDateString();
            if ((float) $item->quantity <= 0) {
                $changes['quantity'] = 1;
            }
        }
        if ($validated['status'] !== 'available') {
            $changes['quantity'] = 0;
        }
        $item->update($changes);

        return redirect()->to($this->backToList($request))
            ->with('success', '"' . $item->name . '" marked ' . $item->statusLabel());
    }

    public function destroy(Request $request)
    {
        $item = InventoryItem::findOrFail($request->id);
        try {
            $item->delete();
            return redirect()->to($this->backToList($request))->with('success', '"' . $item->name . '" deleted');
        } catch (\Exception $e) {
            ErrorLog::create(['error' => $e->getMessage()]);
            return redirect()->route('admin.inventory.items.list')->with('error', 'Something went wrong');
        }
    }

    private function validateItem(Request $request, ?InventoryItem $item = null): array
    {
        $request->merge(['name' => trim(preg_replace('/\s+/', ' ', (string) $request->name))]);

        $validated = $request->validate([
            'inventory_category_id' => ['required', 'exists:inventory_categories,id'],
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('inventory_items', 'name')
                    ->where('inventory_category_id', $request->inventory_category_id)
                    ->whereNull('deleted_at')
                    ->ignore($item?->id),
            ],
            'brand'             => ['nullable', 'string', 'max:100'],
            'unit'              => ['required', Rule::in(InventoryItem::UNITS)],
            'quantity'          => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'min_quantity'      => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'unit_price'        => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'status'            => ['required', Rule::in(array_keys(InventoryItem::STATUSES))],
            'last_purchased_at' => ['nullable', 'date', 'before_or_equal:today'],
            'notes'             => ['nullable', 'string', 'max:2000'],
        ], [
            'inventory_category_id.required' => 'Please choose a category.',
            'name.unique'                    => 'This category already has an item with this name.',
            'last_purchased_at.before_or_equal' => 'The purchase date cannot be in the future.',
        ]);

        $validated['quantity'] = $validated['quantity'] ?? 0;
        // Nothing on hand unless it is available.
        if ($validated['status'] !== 'available') {
            $validated['quantity'] = 0;
        }
        return $validated;
    }

    /** Return to the list with the same filters the user came from. */
    private function backToList(Request $request): string
    {
        $back = (string) $request->input('return_to');
        $list = route('admin.inventory.items.list');
        return str_starts_with($back, $list) ? $back : $list;
    }
}
