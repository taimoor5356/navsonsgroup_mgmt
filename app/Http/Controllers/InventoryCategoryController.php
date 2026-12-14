<?php

namespace App\Http\Controllers;

use App\Models\ErrorLog;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryCategoryController extends Controller
{
    public function index()
    {
        $data['header_title'] = 'Inventory Categories';
        $data['categories'] = InventoryCategory::withCount([
            'items',
            'items as available_count' => fn ($q) => $q->where('status', 'available'),
        ])->orderBy('name')->get();
        return view('admin.inventory.categories.index', $data);
    }

    public function store(Request $request)
    {
        $validated = $this->validateCategory($request);
        InventoryCategory::create($validated);
        return redirect()->route('admin.inventory.categories.list')
            ->with('success', 'Category "' . $validated['name'] . '" added');
    }

    public function edit($id)
    {
        $data['header_title'] = 'Edit Inventory Category';
        $data['record'] = InventoryCategory::findOrFail($id);
        return view('admin.inventory.categories.edit', $data);
    }

    public function update(Request $request, $id)
    {
        $category = InventoryCategory::findOrFail($id);
        $category->update($this->validateCategory($request, $category->id));
        return redirect()->route('admin.inventory.categories.list')
            ->with('success', 'Category "' . $category->name . '" updated');
    }

    public function destroy(Request $request)
    {
        $category = InventoryCategory::findOrFail($request->id);

        $itemCount = InventoryItem::where('inventory_category_id', $category->id)->count();
        if ($itemCount > 0) {
            return redirect()->route('admin.inventory.categories.list')
                ->with('error', 'Category "' . $category->name . '" still has ' . $itemCount . ' item(s). Move or delete them first.');
        }

        try {
            // Items deleted earlier still point at the category; remove them for good.
            InventoryItem::onlyTrashed()->where('inventory_category_id', $category->id)->forceDelete();
            $category->delete();
            return redirect()->route('admin.inventory.categories.list')
                ->with('success', 'Category "' . $category->name . '" deleted');
        } catch (\Exception $e) {
            ErrorLog::create(['error' => $e->getMessage()]);
            return redirect()->route('admin.inventory.categories.list')->with('error', 'Something went wrong');
        }
    }

    private function validateCategory(Request $request, $ignoreId = null): array
    {
        $request->merge(['name' => trim(preg_replace('/\s+/', ' ', (string) $request->name))]);

        return $request->validate([
            'name'        => ['required', 'string', 'max:100', Rule::unique('inventory_categories', 'name')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.unique' => 'A category with this name already exists.',
        ]);
    }
}
