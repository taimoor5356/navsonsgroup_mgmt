@extends('layout.app')
@section('content')

@php
    $canAdd = Auth::user()->hasRole(['admin', 'manager']);
    $canManage = Auth::user()->hasRole(['admin']);
@endphp

<div class="container-fluid flex-grow-1 container-p-y">
    @include('_messages')
    <div class="row">
        <div class="col-12">
            <h4 class="fw-bold py-3 mb-4"><span class="text-dark fw-light">{{ $header_title }}</span></h4>
        </div>
    </div>

    @if ($canAdd)
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Add Payment Type</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.payment_modes.store') }}" class="row g-2 align-items-start">
                @csrf
                <div class="col-md-6 col-12">
                    <input type="text" name="name" value="{{ old('name') }}" maxlength="50"
                        class="form-control @error('name') is-invalid @enderror"
                        placeholder="e.g. Card Payment" required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-auto col-12">
                    <button type="submit" class="btn btn-primary w-100">Add</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Payment Types</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th>Name</th>
                            <th style="width: 160px;">Used by services</th>
                            @if ($canManage)
                            <th style="width: 150px;" class="text-center">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($paymentModes as $paymentMode)
                            @php
                                $used = (int) ($usage[$paymentMode->id] ?? 0);
                                $isProtected = in_array($paymentMode->id, $protectedIds);
                                $label = \App\Http\Controllers\PaymentModeController::label($paymentMode->name);
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="fw-medium">{{ $label }}</td>
                                <td>{{ number_format($used) }}</td>
                                @if ($canManage)
                                <td class="text-center text-nowrap">
                                    <a href="{{ route('admin.payment_modes.edit', $paymentMode->id) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bx bx-edit-alt"></i> Edit
                                    </a>
                                    @if (!$isProtected && $used === 0)
                                        <form method="POST" action="{{ route('admin.payment_modes.destroy') }}" class="d-inline"
                                            onsubmit="return confirm('Delete payment type &quot;{{ $label }}&quot;?');">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $paymentMode->id }}">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled
                                            title="{{ $isProtected ? 'Used for the dashboard cash total' : 'In use by services; rename instead' }}">
                                            <i class="bx bx-lock-alt"></i>
                                        </button>
                                    @endif
                                </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 4 : 3 }}">No payment types yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <small class="text-muted d-block mt-2">
                Payment types used by services can be renamed but not deleted, so past services keep their payment method.
            </small>
        </div>
    </div>
</div>

@endsection
