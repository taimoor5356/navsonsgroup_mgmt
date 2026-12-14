@extends('layout.app')
@section('content')

@php
    $isAdmin = Auth::user()->hasRole(['admin']);
    $statuses = \App\Models\EmployeeDetail::STATUSES;
    $monthParam = $month->format('Y-m');
    $totals = ['pay' => 0, 'advances' => 0, 'fines' => 0, 'balance' => 0];
@endphp

<div class="container-fluid flex-grow-1 container-p-y">
    @include('_messages')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="fw-bold py-2 mb-0"><span class="text-dark fw-light">{{ $header_title }}</span></h4>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <form method="GET" action="{{ route('admin.employees.list') }}" class="d-flex gap-2 align-items-center">
                @if ($showLeft)<input type="hidden" name="show" value="left">@endif
                <label for="month" class="small text-muted text-nowrap mb-0">Month</label>
                <input type="month" id="month" name="month" value="{{ $monthParam }}" max="{{ now()->format('Y-m') }}"
                    class="form-control form-control-sm" onchange="this.form.submit()">
            </form>
            @if ($isAdmin)
                <a href="{{ route('admin.employees.create') }}" class="btn btn-primary"><i class="bx bx-user-plus me-1"></i> Add Employee</a>
            @endif
        </div>
    </div>

    <ul class="nav nav-tabs mb-0 border-0">
        <li class="nav-item"><a class="nav-link {{ !$showLeft ? 'active' : '' }}" href="{{ route('admin.employees.list', ['month' => $monthParam]) }}">Current</a></li>
        <li class="nav-item"><a class="nav-link {{ $showLeft ? 'active' : '' }}" href="{{ route('admin.employees.list', ['month' => $monthParam, 'show' => 'left']) }}">Left <span class="badge bg-label-secondary">{{ $leftCount }}</span></a></li>
    </ul>
    <div class="card">
        <div class="card-body p-2">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr class="text-nowrap">
                            <th>Employee</th>
                            <th>Phone</th>
                            <th>Joined</th>
                            <th class="text-end">Monthly Pay</th>
                            <th class="text-end">Advances <small class="text-muted">({{ $month->format('M') }})</small></th>
                            <th class="text-end">Fines <small class="text-muted">({{ $month->format('M') }})</small></th>
                            <th class="text-end">Balance</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($employees as $employee)
                            @php
                                $detail = $employee->employee_detail;
                                $pay = $detail?->monthlyPay() ?? 0;
                                $adv = (float) ($advances[$employee->id] ?? 0);
                                $fine = (float) ($fines[$employee->id] ?? 0);
                                $balance = $pay - $adv - $fine;
                                $totals['pay'] += $pay; $totals['advances'] += $adv; $totals['fines'] += $fine;
                                if ($pay > 0) { $totals['balance'] += $balance; }
                                $status = $statuses[$detail->status ?? 'active'];
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('admin.employees.show', [$employee->id, 'month' => $monthParam]) }}" class="fw-semibold">{{ ucwords($employee->name) }}</a>
                                    @if (($detail->status ?? 'active') !== 'active')
                                        <span class="badge bg-label-{{ $status['badge'] }} ms-1">{{ $status['label'] }}</span>
                                    @endif
                                    <div class="small text-muted">{{ $detail?->designation ?: 'No designation' }}</div>
                                </td>
                                <td class="text-nowrap">{{ $employee->phone ?: '—' }}</td>
                                <td class="text-nowrap">{{ $detail?->joining_date?->format('d M, Y') ?? '—' }}</td>
                                <td class="text-end text-nowrap">
                                    @if ($pay > 0) {{ number_format($pay) }} @else <span class="text-warning" title="Salary not set">Not set</span> @endif
                                </td>
                                <td class="text-end text-nowrap">{{ $adv ? number_format($adv) : '—' }}</td>
                                <td class="text-end text-nowrap">{{ $fine ? number_format($fine) : '—' }}</td>
                                <td class="text-end text-nowrap fw-semibold {{ $pay > 0 && $balance < 0 ? 'text-danger' : '' }}">{{ $pay > 0 ? number_format($balance) : '—' }}</td>
                                <td class="text-center text-nowrap">
                                    <a href="{{ route('admin.employees.show', [$employee->id, 'month' => $monthParam]) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="bx bx-show"></i></a>
                                    @if ($isAdmin)
                                        <a href="{{ route('admin.employees.edit', $employee->id) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bx bx-edit-alt"></i></a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">{{ $showLeft ? 'No former employees.' : 'No employees yet.' }}</td></tr>
                        @endforelse
                    </tbody>
                    @if ($employees->isNotEmpty())
                    <tfoot>
                        <tr class="fw-semibold">
                            <td colspan="3">Total</td>
                            <td class="text-end">{{ number_format($totals['pay']) }}</td>
                            <td class="text-end">{{ number_format($totals['advances']) }}</td>
                            <td class="text-end">{{ number_format($totals['fines']) }}</td>
                            <td class="text-end {{ $totals['balance'] < 0 ? 'text-danger' : '' }}" title="Employees with a salary set">{{ number_format($totals['balance']) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
    <small class="text-muted d-block mt-2">
        Balance = monthly pay (salary + allowance) − advances − fines for {{ $month->format('F Y') }}.
        Advances are expenses recorded against the employee.
    </small>
</div>

@endsection
