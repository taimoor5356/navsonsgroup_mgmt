@extends('layout.app')
@section('content')

@php
    $canEdit = Auth::user()->hasRole(['admin', 'manager']);
    $canDelete = Auth::user()->hasRole(['admin']);
@endphp

<div class="container-fluid flex-grow-1 container-p-y">
    @include('_messages')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="fw-bold py-2 mb-0"><span class="text-dark fw-light">{{ $header_title }}</span></h4>
        <a href="{{ route('admin.inventory.items.list') }}" class="btn btn-outline-primary"><i class="bx bx-box me-1"></i> All Items</a>
    </div>

    @if ($canEdit)
    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">Add Category</h5></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.inventory.categories.store') }}" class="row g-2 align-items-start">
                @csrf
                <div class="col-md-4 col-12">
                    <input type="text" name="name" value="{{ old('name') }}" maxlength="100" required
                        class="form-control @error('name') is-invalid @enderror" placeholder="Category name, e.g. Wash Items">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 col-12">
                    <input type="text" name="description" value="{{ old('description') }}" maxlength="255"
                        class="form-control @error('description') is-invalid @enderror" placeholder="What goes in it (optional)">
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2 col-12">
                    <button type="submit" class="btn btn-primary w-100">Add</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th>Category</th>
                            <th class="text-center" style="width: 120px;">Items</th>
                            <th class="text-center" style="width: 120px;">Available</th>
                            @if ($canEdit)<th class="text-center" style="width: 150px;">Actions</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <a href="{{ route('admin.inventory.items.list', ['category' => $category->id]) }}" class="fw-semibold">{{ $category->name }}</a>
                                    @if ($category->description)
                                        <div class="small text-muted">{{ $category->description }}</div>
                                    @endif
                                </td>
                                <td class="text-center">{{ $category->items_count }}</td>
                                <td class="text-center">{{ $category->available_count }}</td>
                                @if ($canEdit)
                                <td class="text-center text-nowrap">
                                    <a href="{{ route('admin.inventory.categories.edit', $category->id) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bx bx-edit-alt"></i>
                                    </a>
                                    @if ($canDelete)
                                        @if ($category->items_count === 0)
                                            <form method="POST" action="{{ route('admin.inventory.categories.destroy') }}" class="d-inline"
                                                onsubmit="return confirm('Delete category &quot;{{ $category->name }}&quot;?');">
                                                @csrf
                                                <input type="hidden" name="id" value="{{ $category->id }}">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bx bx-trash"></i></button>
                                            </form>
                                        @else
                                            <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Has items; move or delete them first">
                                                <i class="bx bx-lock-alt"></i>
                                            </button>
                                        @endif
                                    @endif
                                </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canEdit ? 5 : 4 }}">No categories yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@endsection
