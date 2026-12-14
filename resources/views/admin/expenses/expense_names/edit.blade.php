@extends('layout.app')
@section('content')

@php $label = fn ($name) => \App\Http\Controllers\ExpenseNameController::label($name); @endphp

<div class="container-fluid flex-grow-1 container-p-y">
    @include('_messages')
    <h4 class="fw-bold py-3 mb-4"><span class="text-dark fw-light">{{ $header_title }}</span></h4>
    <div class="card mb-4">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.expense_name.update', $record->id) }}">
                @csrf
                <div class="row">
                    <div class="mb-3 col-md-5 col-12">
                        <label class="form-label" for="expense-type-id">Expense Type</label>
                        <select name="expense_type_id" id="expense-type-id" class="form-select @error('expense_type_id') is-invalid @enderror" required>
                            @foreach ($expenseTypes as $type)
                                <option value="{{ $type->id }}" {{ (string) old('expense_type_id', $record->expense_type_id) === (string) $type->id ? 'selected' : '' }}>{{ $label($type->name) }}</option>
                            @endforeach
                        </select>
                        @error('expense_type_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3 col-md-7 col-12">
                        <label class="form-label" for="expense-name">Name</label>
                        <input type="text" name="name" id="expense-name" value="{{ old('name', $label($record->name)) }}" maxlength="100" required
                            class="form-control @error('name') is-invalid @enderror">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="{{ route('admin.expense_name.list') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
