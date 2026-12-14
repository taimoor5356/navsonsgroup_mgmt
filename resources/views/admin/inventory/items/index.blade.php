@extends('layout.app')
@section('_styles')
<style>
    .inv-tabs .nav-link { display: flex; align-items: center; gap: .4rem; padding: .4rem .8rem; }
    .inv-tabs .nav-link.active .badge { background: rgba(255,255,255,.25) !important; color: #fff !important; }
    .inv-tabs .badge { font-size: .7rem; }
    .inv-table td, .inv-table th { vertical-align: middle; }
    .inv-table .item-name { font-weight: 600; color: #384551; }
    .inv-table .item-meta { font-size: .8rem; color: #8592a3; }
    .inv-status-form select { min-width: 10.5rem; font-size: .8rem; }
    .inv-summary .card-body { padding: 1rem 1.25rem; }
    .inv-summary .value { font-size: 1.35rem; font-weight: 600; }
</style>
@endsection
@section('content')

@php
    $statuses = \App\Models\InventoryItem::STATUSES;
    $canEdit = Auth::user()->hasRole(['admin', 'manager']);
    $canDelete = Auth::user()->hasRole(['admin']);
    $filterUrl = fn ($status) => route('admin.inventory.items.list', array_filter(['status' => $status, 'category' => $activeCategory]));
    $returnTo = request()->fullUrl();
@endphp

<div class="container-fluid flex-grow-1 container-p-y">
    @include('_messages')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="fw-bold py-2 mb-0"><span class="text-dark fw-light">{{ $header_title }}</span></h4>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.inventory.categories.list') }}" class="btn btn-outline-primary"><i class="bx bx-category me-1"></i> Categories</a>
            @if ($canEdit)
                <a href="{{ route('admin.inventory.items.create', array_filter(['category' => $activeCategory])) }}" class="btn btn-primary"><i class="bx bx-plus me-1"></i> Add Item</a>
            @endif
        </div>
    </div>

    {{-- Summary --}}
    <div class="row g-3 mb-3 inv-summary">
        <div class="col-6 col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Available</div>
                <div class="value text-success">{{ $statusCounts['available'] ?? 0 }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Out of Stock</div>
                <div class="value text-danger">{{ $statusCounts['out_of_stock'] ?? 0 }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Not Purchased Yet</div>
                <div class="value">{{ $statusCounts['not_purchased'] ?? 0 }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Running Low</div>
                <div class="value text-warning">{{ $lowCount }}</div>
            </div></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header pb-0">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                <ul class="nav nav-pills inv-tabs flex-wrap gap-1 mb-2">
                    <li class="nav-item"><a class="nav-link {{ !$activeStatus ? 'active' : '' }}" href="{{ $filterUrl(null) }}">All <span class="badge bg-label-primary">{{ $totalCount }}</span></a></li>
                    @foreach ($statuses as $key => $s)
                        <li class="nav-item"><a class="nav-link {{ $activeStatus === $key ? 'active' : '' }}" href="{{ $filterUrl($key) }}">{{ $s['label'] }} <span class="badge bg-label-{{ $s['badge'] }}">{{ $statusCounts[$key] ?? 0 }}</span></a></li>
                    @endforeach
                    <li class="nav-item"><a class="nav-link {{ $activeStatus === 'low' ? 'active' : '' }}" href="{{ $filterUrl('low') }}">Running Low <span class="badge bg-label-warning">{{ $lowCount }}</span></a></li>
                </ul>
                <form method="GET" action="{{ route('admin.inventory.items.list') }}" class="mb-2">
                    @if ($activeStatus)<input type="hidden" name="status" value="{{ $activeStatus }}">@endif
                    <select name="category" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Filter by category">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" {{ $activeCategory == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>
        <div class="card-body p-2">
            <div class="table-responsive">
                <table class="table inv-table" id="inventory-table" width="100%">
                    <thead>
                        <tr class="text-nowrap">
                            <th>Item</th>
                            <th>Category</th>
                            <th class="text-end">Quantity</th>
                            <th class="text-end">Unit Price</th>
                            <th>Last Purchased</th>
                            <th>Status</th>
                            @if ($canEdit)<th class="text-center">Actions</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td>
                                    <div class="item-name">{{ $item->name }}</div>
                                    @if ($item->brand || $item->notes)
                                        <div class="item-meta">{{ $item->brand }}{{ $item->brand && $item->notes ? ' · ' : '' }}{{ \Illuminate\Support\Str::limit($item->notes, 60) }}</div>
                                    @endif
                                </td>
                                <td class="text-nowrap">{{ $item->category?->name }}</td>
                                <td class="text-end text-nowrap" data-order="{{ (float) $item->quantity }}">
                                    @if ($item->status === 'available')
                                        {{ $item->qty() }} {{ $item->unit }}
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                    @if ($item->isLow())
                                        <span class="badge bg-label-warning ms-1" title="At or below the reorder level of {{ $item->qty($item->min_quantity) }}">Low</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap" data-order="{{ (float) $item->unit_price }}">{{ $item->unit_price !== null ? number_format((float) $item->unit_price) : '—' }}</td>
                                <td class="text-nowrap" data-order="{{ $item->last_purchased_at?->format('Y-m-d') }}">{{ $item->last_purchased_at?->format('d M, Y') ?? '—' }}</td>
                                <td data-order="{{ $item->status }}">
                                    @if ($canEdit)
                                        <form method="POST" action="{{ route('admin.inventory.items.status', $item->id) }}" class="inv-status-form">
                                            @csrf
                                            <input type="hidden" name="return_to" value="{{ $returnTo }}">
                                            <select name="status" class="form-select form-select-sm border-{{ $item->statusBadge() }} text-{{ $item->statusBadge() }}"
                                                onchange="this.form.submit()" aria-label="Status of {{ $item->name }}">
                                                @foreach ($statuses as $key => $s)
                                                    <option value="{{ $key }}" {{ $item->status === $key ? 'selected' : '' }}>{{ $s['label'] }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @else
                                        <span class="badge bg-label-{{ $item->statusBadge() }}">{{ $item->statusLabel() }}</span>
                                    @endif
                                </td>
                                @if ($canEdit)
                                <td class="text-center text-nowrap">
                                    <a href="{{ route('admin.inventory.items.edit', $item->id) }}?return_to={{ urlencode($returnTo) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bx bx-edit-alt"></i>
                                    </a>
                                    @if ($canDelete)
                                        <form method="POST" action="{{ route('admin.inventory.items.destroy') }}" class="d-inline"
                                            onsubmit="return confirm('Delete &quot;{{ $item->name }}&quot; from inventory?');">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $item->id }}">
                                            <input type="hidden" name="return_to" value="{{ $returnTo }}">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bx bx-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($stockValue > 0)
                <div class="text-end text-muted small px-2 pb-2">Value of available stock shown: <strong>{{ number_format($stockValue) }}</strong></div>
            @endif
        </div>
    </div>
    <small class="text-muted d-block mt-2">
        <strong>Available</strong>: we have it. <strong>Out of Stock</strong>: bought before, now finished, broken or lost.
        <strong>Not Purchased Yet</strong>: never bought, still needed. Changing the status here saves it straight away.
    </small>
</div>

@endsection

@section('_scripts')
<script>
    $(function () {
        $('#inventory-table').DataTable({
            pageLength: 25,
            lengthChange: false,
            order: [],
            language: { search: '', searchPlaceholder: 'Search items...', emptyTable: 'No items here yet.' },
            columnDefs: [{ targets: 'no-sort', orderable: false }]
        });
    });
</script>
@endsection
