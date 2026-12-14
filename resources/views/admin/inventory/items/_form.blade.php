@php
    $statuses = \App\Models\InventoryItem::STATUSES;
    $units = \App\Models\InventoryItem::UNITS;
    $val = fn ($field, $default = '') => old($field, isset($record) ? $record->{$field} : $default);
    $currentStatus = $val('status', 'available');
    $purchased = old('last_purchased_at', isset($record) && $record->last_purchased_at ? $record->last_purchased_at->format('Y-m-d') : '');
    $numVal = function ($field) use ($val) {
        $v = $val($field);
        return ($v === null || $v === '') ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    };
@endphp
<input type="hidden" name="return_to" value="{{ request('return_to') }}">
<div class="row">
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label" for="item-name">Item Name</label>
        <input type="text" name="name" id="item-name" value="{{ $val('name') }}" maxlength="150" required
            class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Screwdriver Set">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label" for="item-category">Category</label>
        <select name="inventory_category_id" id="item-category" required class="form-select @error('inventory_category_id') is-invalid @enderror">
            <option value="" disabled {{ $val('inventory_category_id', $defaultCategory) ? '' : 'selected' }}>Select Category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" {{ (string) $val('inventory_category_id', $defaultCategory) === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
            @endforeach
        </select>
        @error('inventory_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3 col-12">
        <label class="form-label d-block">Status</label>
        <div class="d-flex flex-wrap gap-3">
            @foreach ($statuses as $key => $s)
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="status" id="status-{{ $key }}" value="{{ $key }}" {{ $currentStatus === $key ? 'checked' : '' }}>
                    <label class="form-check-label" for="status-{{ $key }}">
                        <span class="badge bg-label-{{ $s['badge'] }}">{{ $s['label'] }}</span>
                        <small class="text-muted">{{ $s['hint'] }}</small>
                    </label>
                </div>
            @endforeach
        </div>
        @error('status')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3 col-md-3 col-6 stock-field">
        <label class="form-label" for="item-quantity">Quantity in stock</label>
        <input type="number" step="any" min="0" name="quantity" id="item-quantity" value="{{ $numVal('quantity') }}"
            class="form-control @error('quantity') is-invalid @enderror" placeholder="0">
        @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-3 col-6">
        <label class="form-label" for="item-unit">Unit</label>
        <select name="unit" id="item-unit" class="form-select @error('unit') is-invalid @enderror">
            @foreach ($units as $unit)
                <option value="{{ $unit }}" {{ $val('unit', 'pcs') === $unit ? 'selected' : '' }}>{{ $unit }}</option>
            @endforeach
        </select>
        @error('unit')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-3 col-6">
        <label class="form-label" for="item-min">Reorder at <small class="text-muted">(optional)</small></label>
        <input type="number" step="any" min="0" name="min_quantity" id="item-min" value="{{ $numVal('min_quantity') }}"
            class="form-control @error('min_quantity') is-invalid @enderror" placeholder="e.g. 2">
        @error('min_quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <small class="text-muted">Shown as "Low" at or below this.</small>
    </div>
    <div class="mb-3 col-md-3 col-6">
        <label class="form-label" for="item-price">Unit price <small class="text-muted">(optional)</small></label>
        <input type="number" step="any" min="0" name="unit_price" id="item-price" value="{{ $numVal('unit_price') }}"
            class="form-control @error('unit_price') is-invalid @enderror" placeholder="Rs.">
        @error('unit_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="item-brand">Brand <small class="text-muted">(optional)</small></label>
        <input type="text" name="brand" id="item-brand" value="{{ $val('brand') }}" maxlength="100"
            class="form-control @error('brand') is-invalid @enderror" placeholder="e.g. Stanley">
        @error('brand')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="item-purchased">Last purchased <small class="text-muted">(optional)</small></label>
        <input type="date" name="last_purchased_at" id="item-purchased" value="{{ $purchased }}" max="{{ now()->toDateString() }}"
            class="form-control @error('last_purchased_at') is-invalid @enderror">
        @error('last_purchased_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="item-notes">Notes <small class="text-muted">(optional)</small></label>
        <input type="text" name="notes" id="item-notes" value="{{ $val('notes') }}" maxlength="2000"
            class="form-control @error('notes') is-invalid @enderror" placeholder="Size, where it is kept, ...">
        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<script>
    // Quantity only means something while the item is available.
    (function () {
        function syncQuantity() {
            var checked = document.querySelector('input[name="status"]:checked');
            var available = checked && checked.value === 'available';
            var qty = document.getElementById('item-quantity');
            qty.disabled = !available;
            if (!available) { qty.value = ''; qty.placeholder = '0 (not in stock)'; } else { qty.placeholder = '0'; }
        }
        document.querySelectorAll('input[name="status"]').forEach(function (r) { r.addEventListener('change', syncQuantity); });
        syncQuantity();
    })();
</script>
