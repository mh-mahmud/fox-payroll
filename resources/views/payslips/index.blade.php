@extends('layouts.master')

@section('content')
<style>
.payslips-page .payroll-months { display:grid; grid-template-columns:repeat(12,minmax(54px,1fr)); border:1px solid #e1e6ee; border-radius:10px; overflow:hidden; }
.payslips-page .payroll-months a { padding:12px 6px; border-right:1px solid #e1e6ee; color:#111; font-size:14px; font-weight:700; text-align:center; text-decoration:none; }
.payslips-page .payroll-months a:last-child { border-right:0; }
.payslips-page .payroll-months a.active { color:#111; background:#49ad78; }
.payslips-page .table td,
.payslips-page .table th { font-size:15px; }
.payslips-page .payslips-title { color:#172033; font-size:24px; line-height:1.25; }
.payslips-page .status-tabs a { color:#526176; padding:10px 12px; text-decoration:none; border-bottom:2px solid transparent; }
.payslips-page .status-tabs a.active { color:#228b59; border-color:#49ad78; font-weight:700; }
.payslips-page .payslip-panel { position:sticky; top:16px; display:flex; flex-direction:column; max-height:calc(100vh - 32px); border:1px solid #dfe5ed; box-shadow:0 3px 14px rgba(23,32,51,.06); }
.payslips-page .payslip-panel .card-header { flex:0 0 auto; }
.payslips-page .payslip-panel .card-body { min-height:0; overflow-y:auto; }
.payslips-page .slip-section { border:1px solid #e6eaf0; border-radius:9px; padding:12px; margin-bottom:14px; }
.payslips-page .slip-section h3 { font-size:14px; font-weight:700; margin-bottom:10px; }
.payslips-page .slip-line { display:flex; justify-content:space-between; gap:12px; padding:5px 0; font-size:13px; }
.payslips-page .slip-total { background:#eff8f4; border:1px solid #cfe9dc; border-radius:8px; padding:11px; font-weight:700; }
.payslips-page .employee-cell small { display:block; color:#738197; font-size:12px; }
@media (max-width:1199.98px) {
    .payslips-page .payslip-panel { position:static; max-height:none; }
    .payslips-page .payslip-panel .card-body { overflow:visible; }
}
@media (max-width:767px) {
    .payslips-page .payroll-months { grid-template-columns:repeat(6,minmax(54px,1fr)); }
}
</style>

<div class="toolbar py-2" id="kt_toolbar">
    <div class="container-fluid">
        <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-1">
            <li class="breadcrumb-item text-muted"><a href="{{ route('dashboard') }}" class="text-muted text-hover-primary">Dashboard</a></li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-muted">Payroll Management</li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-dark">Payslips</li>
        </ul>
    </div>
</div>

<div class="container-fluid py-3 payslips-page">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="mb-5">
        <h1 class="payslips-title fw-bold my-1">Payslips</h1>
        <div class="text-muted fs-7">Browse, view, and download employee payslips.</div>
    </div>

    <div class="card card-flush mb-4">
        <div class="card-body p-3">
            <div class="payroll-months">
                @foreach(range(1, 12) as $monthNumber)
                    <a class="{{ $month === $monthNumber ? 'active' : '' }}" href="{{ route('payslips.index', array_merge(request()->except(['page', 'payslip']), ['month' => $monthNumber])) }}">
                        {{ \Carbon\Carbon::create()->month($monthNumber)->format('M') }}<small class="d-block">{{ $year }}</small>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('payslips.index') }}" class="card card-flush mb-4">
        <div class="card-body pb-0">
            <div class="row g-3 align-items-center mb-3">
                <div class="col-lg-4">
                    <div class="position-relative">
                        <i class="bi bi-search position-absolute top-50 translate-middle-y ms-4 text-muted"></i>
                        <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-solid ps-10" placeholder="Search employees...">
                    </div>
                </div>
                <div class="col-sm-4 col-lg-2">
                    <select name="year" class="form-select form-select-solid">
                        @foreach($years as $yearOption)<option value="{{ $yearOption }}" @selected($year === $yearOption)>{{ $yearOption }}</option>@endforeach
                    </select>
                </div>
                <div class="col-sm-4 col-lg-3">
                    <select name="employee_id" class="form-select form-select-solid">
                        <option value="">All Employees</option>
                        @foreach($employees as $employee)<option value="{{ $employee->id }}" @selected((int) ($filters['employee_id'] ?? 0) === $employee->id)>{{ $employee->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-sm-4 col-lg-2">
                    <input type="hidden" name="month" value="{{ $month }}">
                    @if(!empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
                    <button class="btn btn-light w-100" type="submit"><i class="bi bi-funnel me-1"></i>Filters</button>
                </div>
            </div>
            <div class="text-muted fs-8 mb-3">Year: {{ $year }}</div>
            <div class="d-flex flex-wrap border-top status-tabs">
                @foreach($counts as $label => $count)
                    <a class="{{ $statusFilter === $label ? 'active' : '' }}" href="{{ route('payslips.index', array_filter(array_merge(request()->except(['page', 'status', 'payslip']), ['status' => $label === 'All' ? null : $label]))) }}">
                        <i class="bi {{ $label === 'All' ? 'bi-grid' : ($label === 'Generated' ? 'bi-file-earmark-check' : 'bi-download') }} me-1"></i>{{ $label }}
                        <span class="badge badge-light ms-1">{{ $count }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </form>

    <div class="row g-4 align-items-start">
        <div class="{{ $selectedPayslip ? 'col-xl-8' : 'col-12' }}">
            <div class="card card-flush">
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed gy-3">
                            <thead><tr class="text-gray-700 fw-bold text-uppercase"><th>#</th><th>Employee</th><th>Pay Date</th><th>Net Pay</th><th>Status</th><th>Generated On</th><th class="text-end">Actions</th></tr></thead>
                            <tbody class="fw-semibold text-gray-800">
                                @forelse($payslips as $payslip)
                                    <tr>
                                        <td>{{ $payslips->firstItem() + $loop->index }}</td>
                                        <td class="employee-cell">
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="symbol symbol-35px symbol-circle">
                                                    @if($payslip->runEntry->employee?->profile_image)
                                                        <img src="{{ asset('storage/'.$payslip->runEntry->employee->profile_image) }}" alt="{{ $payslip->runEntry->employee_name }}">
                                                    @else
                                                        <span class="symbol-label bg-light-primary text-primary fw-bold">{{ strtoupper(substr($payslip->runEntry->employee_name, 0, 1)) }}</span>
                                                    @endif
                                                </span>
                                                <span><strong>{{ $payslip->runEntry->employee_name }}</strong><small>{{ $payslip->runEntry->employee_code }}</small></span>
                                            </div>
                                        </td>
                                        <td><i class="bi bi-calendar3 text-muted me-1"></i>{{ $payslip->runEntry->run->pay_date->format('Y-m-d') }}</td>
                                        <td class="fw-bold">৳ {{ number_format((float) $payslip->runEntry->net_pay, 2) }}</td>
                                        <td><span class="badge {{ $payslip->status === 'Downloaded' ? 'badge-light-info' : 'badge-light-primary' }}">{{ $payslip->status }}</span></td>
                                        <td><i class="bi bi-calendar3 text-muted me-1"></i>{{ $payslip->generated_at?->format('Y-m-d') }}</td>
                                        <td class="text-end text-nowrap">
                                            <a class="btn btn-icon btn-bg-light btn-sm" href="{{ route('payslips.show', array_merge(request()->except(['page', 'payslip']), ['payslip' => $payslip->id])) }}" title="View payslip"><i class="bi bi-eye"></i></a>
                                            <form method="POST" action="{{ route('payslips.download', $payslip) }}" class="d-inline">
                                                @csrf
                                                <button class="btn btn-icon btn-bg-light btn-sm" title="Download PDF"><i class="bi bi-download"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted py-10">No payslips found for this period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        {{ $payslips->onEachSide(1)->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>

        @if($selectedPayslip)
            @php
                $entry = $selectedPayslip->runEntry;
                $run = $entry->run;
                $employee = $entry->employee;
                $details = $entry->details ?? [];
                $attendance = $details['attendance'] ?? [];
                $components = collect($details['components'] ?? []);
                $earnings = $components->where('type', 'earning');
                $deductions = $components->where('type', 'deduction');
            @endphp
            <div class="col-xl-4">
                <div class="card card-flush payslip-panel">
                    <div class="card-header py-4">
                        <div><h2 class="card-title fs-5 fw-bold mb-1">Pay Stub</h2><small class="text-muted">{{ $run->period_start->format('Y-m-d') }} – {{ $run->period_end->format('Y-m-d') }}</small></div>
                        <div class="d-flex gap-1">
                            <form method="POST" action="{{ route('payslips.download', $selectedPayslip) }}">@csrf<button class="btn btn-icon btn-sm btn-light" title="Download PDF"><i class="bi bi-download"></i></button></form>
                            <a class="btn btn-icon btn-sm btn-light" href="{{ route('payslips.index', request()->except(['page', 'payslip'])) }}" aria-label="Close payslip details"><i class="bi bi-x-lg"></i></a>
                        </div>
                    </div>
                    <div class="card-body pt-0">
                        <div class="slip-section d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <span class="symbol symbol-35px symbol-circle">
                                    @if($employee?->profile_image)
                                        <img src="{{ asset('storage/'.$employee->profile_image) }}" alt="{{ $entry->employee_name }}">
                                    @else
                                        <span class="symbol-label bg-light-primary text-primary fw-bold">{{ strtoupper(substr($entry->employee_name, 0, 1)) }}</span>
                                    @endif
                                </span>
                                <span><strong>{{ $entry->employee_name }}</strong><small class="d-block text-muted">{{ $entry->employee_code }}</small></span>
                            </div>
                            <div class="text-end"><small class="text-muted">Pay Date</small><strong class="d-block">{{ $run->pay_date->format('Y-m-d') }}</strong></div>
                        </div>
                        <div class="slip-section">
                            <h3>Attendance</h3>
                            @foreach([
                                'Working Days' => $attendance['working_days'] ?? $entry->working_days,
                                'Present Days' => $attendance['present_days'] ?? $entry->present_days,
                                'Absent Days' => $attendance['absent'] ?? 0,
                                'Half Days' => $attendance['half_days'] ?? 0,
                                'Holiday Days' => $attendance['holidays'] ?? 0,
                                'Paid Leave' => $attendance['paid_leave'] ?? 0,
                                'Unpaid Leave' => $attendance['unpaid_leave'] ?? 0,
                                'LOP Days' => $attendance['loss_of_pay_days'] ?? $entry->loss_of_pay_days,
                                'Effective Paid Days' => $attendance['effective_paid_days'] ?? $entry->present_days,
                                'Overtime Hours' => $attendance['overtime_hours'] ?? 0,
                            ] as $label => $value)
                                <div class="slip-line"><span>{{ $label }}</span><strong>{{ number_format((float) $value, 2) }}</strong></div>
                            @endforeach
                        </div>
                        <div class="slip-section">
                            <h3>Gross Pay Calculation</h3>
                            <div class="slip-line"><span>Basic Salary</span><strong>৳ {{ number_format((float) $entry->base_salary, 2) }}</strong></div>
                            <div class="slip-line text-success"><span>Component Earnings</span><strong>+ ৳ {{ number_format((float) ($details['component_earnings'] ?? 0), 2) }}</strong></div>
                            <div class="slip-line text-danger"><span>LOP Deduction</span><strong>− ৳ {{ number_format((float) ($details['loss_of_pay'] ?? 0), 2) }}</strong></div>
                            <div class="slip-line text-success"><span>Overtime Earnings</span><strong>+ ৳ {{ number_format((float) ($details['overtime_pay'] ?? 0), 2) }}</strong></div>
                            <div class="slip-line slip-total"><span>Gross Pay</span><strong>৳ {{ number_format((float) $entry->gross_pay, 2) }}</strong></div>
                        </div>
                        @if($earnings->isNotEmpty())
                            <div class="slip-section">
                                <h3 class="text-success"><i class="bi bi-graph-up-arrow me-1"></i>Earnings / Allowances</h3>
                                @foreach($earnings as $component)<div class="slip-line text-success"><span>{{ $component['name'] }}</span><strong>+ ৳ {{ number_format((float) $component['amount'], 2) }}</strong></div>@endforeach
                                <div class="slip-line fw-bold border-top"><span>Total Allowances</span><strong>৳ {{ number_format((float) ($details['component_earnings'] ?? 0), 2) }}</strong></div>
                            </div>
                        @endif
                        <div class="slip-section">
                            <h3 class="text-danger"><i class="bi bi-graph-down-arrow me-1"></i>Deductions</h3>
                            @forelse($deductions as $component)<div class="slip-line text-danger"><span>{{ $component['name'] }}</span><strong>− ৳ {{ number_format((float) $component['amount'], 2) }}</strong></div>@empty<div class="text-muted">No component deductions</div>@endforelse
                            <div class="slip-line fw-bold border-top"><span>Total Deductions</span><strong class="text-danger">৳ {{ number_format((float) $entry->total_deductions, 2) }}</strong></div>
                        </div>
                        <div class="slip-total d-flex justify-content-between fs-5"><span>Net Pay</span><strong>৳ {{ number_format((float) $entry->net_pay, 2) }}</strong></div>
                        <div class="text-muted mt-3 small">Payroll Run: {{ $run->title }} · {{ $selectedPayslip->status }}</div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
