@extends('layout.app')
@section('content')

@php
    $canAdd = Auth::user()->hasRole(['admin', 'manager']);
    $canManage = Auth::user()->hasRole(['admin']);
    $label = fn ($name) => \App\Http\Controllers\ExpenseNameController::label($name);
    $selectedType = old('expense_type_id', request('expense_type_id'));
@endphp

<div class="container-fluid flex-grow-1 container-p-y">
    @include('_messages')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="fw-bold py-2 mb-0"><span class="text-dark fw-light">{{ $header_title }}</span></h4>
        <a href="{{ route('admin.expenses.list') }}" class="btn btn-outline-primary"><i class="bx bx-arrow-back me-1"></i> Expenses</a>
    </div>

    @if ($canAdd)
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-1">Add Expense Name</h5>
            <small class="text-muted">These are the choices under each expense type when you add an expense.</small>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.expense_name.store') }}" class="row g-2 align-items-start">
                @csrf
                <div class="col-md-4 col-12">
                    <select name="expense_type_id" class="form-select @error('expense_type_id') is-invalid @enderror" required aria-label="Expense type">
                        <option value="" disabled {{ $selectedType ? '' : 'selected' }}>Expense Type</option>
                        @foreach ($expenseTypes as $type)
                            <option value="{{ $type->id }}" {{ (string) $selectedType === (string) $type->id ? 'selected' : '' }}>{{ $label($type->name) }}</option>
                        @endforeach
                    </select>
                    @error('expense_type_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 col-12">
                    <input type="text" name="name" value="{{ old('name') }}" maxlength="100" required
                        class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Lunch, Shop rent, Shampoo" aria-label="Expense name">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
                            <th>Expense Type</th>
                            <th>Expense Name</th>
                            <th class="text-center" style="width: 150px;">Used by expenses</th>
                            @if ($canManage)<th class="text-center" style="width: 150px;">Actions</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($expenseNames as $expenseName)
                            @php $used = (int) ($usage[$expenseName->id] ?? 0); @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $label($expenseName->expense_type?->name) ?: '—' }}</td>
                                <td class="fw-medium">{{ $label($expenseName->name) }}</td>
                                <td class="text-center">{{ number_format($used) }}</td>
                                @if ($canManage)
                                <td class="text-center text-nowrap">
                                    <a href="{{ route('admin.expense_name.edit', $expenseName->id) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bx bx-edit-alt"></i> Edit
                                    </a>
                                    @if ($used === 0)
                                        <form method="POST" action="{{ route('admin.expense_name.destroy') }}" class="d-inline"
                                            onsubmit="return confirm('Delete expense name &quot;{{ $label($expenseName->name) }}&quot;?');">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $expenseName->id }}">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bx bx-trash"></i></button>
                                        </form>
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Used by expenses; rename instead">
                                            <i class="bx bx-lock-alt"></i>
                                        </button>
                                    @endif
                                </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canManage ? 5 : 4 }}" class="text-muted">No expense names yet. Add the first one above.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@endsection
