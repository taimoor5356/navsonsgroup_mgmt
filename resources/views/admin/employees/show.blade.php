@extends('layout.app')
@section('_styles')
<style>
    .emp-stat .card-body { padding: 1rem 1.25rem; }
    .emp-stat .value { font-size: 1.35rem; font-weight: 600; }
    .emp-facts dt { font-weight: 500; color: #8592a3; font-size: .8rem; text-transform: uppercase; }
    .emp-facts dd { margin-bottom: .85rem; }
</style>
@endsection
@section('content')

@php
    $isAdmin = Auth::user()->hasRole(['admin']);
    $status = \App\Models\EmployeeDetail::STATUSES[$detail->status ?? 'active'];
    $pay = $detail->monthlyPay();
    $advTotal = (float) $advances->sum('amount');
    $fineTotal = (float) $fines->sum('amount');
    $balance = $pay - $advTotal - $fineTotal;
    $monthParam = $month->format('Y-m');
@endphp

<div class="container-fluid flex-grow-1 container-p-y">
    @include('_messages')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-1">{{ ucwords($employee->name) }}
                <span class="badge bg-label-{{ $status['badge'] }} align-middle ms-1">{{ $status['label'] }}</span>
            </h4>
            <div class="text-muted">{{ $detail->designation ?: 'Employee' }}</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.employees.list', ['month' => $monthParam]) }}" class="btn btn-outline-secondary"><i class="bx bx-arrow-back me-1"></i> Employees</a>
            @if ($isAdmin)
                <a href="{{ route('admin.employees.edit', $employee->id) }}" class="btn btn-primary"><i class="bx bx-edit-alt me-1"></i> Edit</a>
            @endif
        </div>
    </div>

    <div class="row g-4">
        {{-- Details --}}
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0">Details</h5></div>
                <div class="card-body">
                    <dl class="emp-facts mb-0">
                        <dt>Phone</dt><dd>{{ $employee->phone ?: '—' }}</dd>
                        <dt>CNIC</dt><dd>{{ $detail->cnic ?: '—' }}</dd>
                        <dt>Address</dt><dd>{{ $employee->address ? ucwords($employee->address) : '—' }}</dd>
                        <dt>Emergency contact</dt><dd>{{ $detail->emergency_contact ?: '—' }}</dd>
                        <dt>Joined</dt>
                        <dd>
                            {{ $detail->joining_date?->format('d M, Y') ?? '—' }}
                            @if ($detail->joining_date)
                                <span class="text-muted small">({{ $detail->joining_date->diffForHumans(($detail->leaving_date ?? now()), \Carbon\CarbonInterface::DIFF_ABSOLUTE, false, 2) }})</span>
                            @endif
                        </dd>
                        <dt>Monthly pay</dt>
                        <dd>
                            @if ($pay > 0)
                                {{ number_format($pay) }}
                                <span class="text-muted small">(salary {{ number_format((float) $detail->basic_salary) }}@if ((float) $detail->allowance > 0) + allowance {{ number_format((float) $detail->allowance) }}@endif)</span>
                            @else
                                <span class="text-warning">Not set</span>
                            @endif
                        </dd>
                        @if (($detail->status ?? '') === 'left')
                            <dt>Left on</dt><dd>{{ $detail->leaving_date?->format('d M, Y') ?? '—' }}{{ $detail->leaving_reason ? ' — ' . $detail->leaving_reason : '' }}</dd>
                        @endif
                        @if ($detail->notes)
                            <dt>Notes</dt><dd>{{ $detail->notes }}</dd>
                        @endif
                        <dt>All time</dt>
                        <dd class="mb-0">Advances {{ number_format($allTimeAdvances) }} · Fines {{ number_format($allTimeFines) }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        {{-- Month --}}
        <div class="col-lg-8">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h5 class="mb-0">{{ $month->format('F Y') }}</h5>
                <form method="GET" class="d-flex gap-2 align-items-center">
                    <input type="month" name="month" value="{{ $monthParam }}" max="{{ now()->format('Y-m') }}"
                        class="form-control form-control-sm" onchange="this.form.submit()" aria-label="Month">
                </form>
            </div>
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3"><div class="card emp-stat h-100"><div class="card-body">
                    <div class="text-muted small">Monthly pay</div><div class="value">@if ($pay > 0){{ number_format($pay) }}@else<span class="text-warning fs-6">Not set</span>@endif</div>
                </div></div></div>
                <div class="col-6 col-md-3"><div class="card emp-stat h-100"><div class="card-body">
                    <div class="text-muted small">Advances</div><div class="value text-info">{{ number_format($advTotal) }}</div>
                </div></div></div>
                <div class="col-6 col-md-3"><div class="card emp-stat h-100"><div class="card-body">
                    <div class="text-muted small">Fines</div><div class="value text-danger">{{ number_format($fineTotal) }}</div>
                </div></div></div>
                <div class="col-6 col-md-3"><div class="card emp-stat h-100"><div class="card-body">
                    <div class="text-muted small">Balance</div><div class="value {{ $balance < 0 ? 'text-danger' : 'text-success' }}">@if ($pay > 0){{ number_format($balance) }}@else<span class="text-muted fs-6" title="Set the salary to see the balance">—</span>@endif</div>
                </div></div></div>
            </div>

            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Advances <span class="text-muted fw-normal">({{ $advances->count() }})</span></h6>
                    <a href="{{ route('admin.expenses.create', ['user_id' => $employee->id]) }}" class="btn btn-sm btn-outline-primary"><i class="bx bx-plus"></i> Record advance</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Date</th><th>Description</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                            @forelse ($advances as $advance)
                                <tr>
                                    <td class="text-nowrap">{{ $advance->created_at?->format('d M, Y') }}</td>
                                    <td>{{ $advance->description ?: $advance->name }}</td>
                                    <td class="text-end">{{ number_format((float) $advance->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted">No advances this month.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Fines <span class="text-muted fw-normal">({{ $fines->count() }})</span></h6>
                    <a href="{{ route('admin.fines.create') }}" class="btn btn-sm btn-outline-primary"><i class="bx bx-plus"></i> Add fine</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Date</th><th>Vehicle</th><th>Reason</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                            @forelse ($fines as $fine)
                                <tr>
                                    <td class="text-nowrap">{{ $fine->created_at?->format('d M, Y') }}</td>
                                    <td class="text-nowrap">{{ $fine->user_vehicle ? strtoupper($fine->user_vehicle->registration_number) : '—' }}</td>
                                    <td>{{ $fine->reason }}</td>
                                    <td class="text-end">{{ number_format((float) $fine->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">No fines this month.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
