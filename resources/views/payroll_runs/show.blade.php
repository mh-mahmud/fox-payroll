@extends('layouts.master')

@section('content')
<style>
.payroll-run-detail .summary-card { border:1px solid #dfe5ed; box-shadow:0 3px 12px rgba(23,32,51,.05); }
.payroll-run-detail .summary-value { color:#172033; font-size:26px; font-weight:750; }
.payroll-run-detail .detail-section { border:1px solid #e2e8f0; border-radius:10px; padding:18px; background:#fff; }
.payroll-run-detail .entry-details { border-top:1px solid #e5e9f0; padding:16px 10px 8px; }
.payroll-run-detail .entry-details h4 { font-size:15px; font-weight:700; }
.payroll-run-detail .calculation-reference { background:#eff8f7; border:1px solid #cce9e2; border-left:3px solid #48ad78; border-radius:9px; }
.payroll-run-detail .table td, .payroll-run-detail .table th { font-size:15px; }
</style>

<div class="toolbar py-2" id="kt_toolbar">
    <div class="container-fluid">
        <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-1">
            <li class="breadcrumb-item text-muted"><a href="{{ route('dashboard') }}" class="text-muted text-hover-primary">Dashboard</a></li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-muted"><a href="{{ route('payroll-runs.index') }}" class="text-muted text-hover-primary">Payroll Runs</a></li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-dark">{{ $run->title }}</li>
        </ul>
    </div>
</div>

<div class="container-fluid py-3 payroll-run-detail">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-5">
        <div>
            <h1 class="text-dark fw-bold my-1 fs-3">{{ $run->title }}</h1>
            <div class="text-muted fs-7">Payroll entries, earnings, and deductions for this run.</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($run->status === 'Draft')
                <form method="POST" action="{{ route('payroll-runs.process', $run) }}" onsubmit="return confirm('Process payroll for all eligible employees in this pay period?')">
                    @csrf
                    <button class="btn btn-success fw-bold"><i class="bi bi-calculator me-1"></i>Process Payroll</button>
                </form>
                <form method="POST" action="{{ route('payroll-runs.cancel', $run) }}" onsubmit="return confirm('Cancel this draft payroll run?')">
                    @csrf @method('PATCH')
                    <button class="btn btn-light-danger">Cancel Run</button>
                </form>
            @elseif($run->status === 'Completed' && $run->entries->isNotEmpty())
                @if($run->entries->contains(fn ($entry) => ! $entry->payslip))
                    <form method="POST" action="{{ route('payroll-runs.payslips.generate', $run) }}" onsubmit="return confirm('Generate payslips for all employees in this run?')">
                        @csrf
                        <button class="btn btn-success fw-bold"><i class="bi bi-file-earmark-text me-1"></i>Generate Payslips</button>
                    </form>
                @else
                    <a class="btn btn-success fw-bold" href="{{ route('payslips.index', ['month' => $run->period_start->month, 'year' => $run->period_start->year]) }}"><i class="bi bi-file-earmark-text me-1"></i>View Payslips</a>
                @endif
            @endif
            <a href="{{ route('payroll-runs.index', ['month' => $run->period_start->month, 'year' => $run->period_start->year]) }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Back</a>
        </div>
    </div>

    <div class="row g-4 mb-5">
        @foreach([
            ['Total Employees', number_format($run->employee_count), 'bi-people', 'text-gray-900'],
            ['Gross Pay', '৳ '.number_format((float) $run->gross_pay, 2), 'bi-graph-up-arrow', 'text-success'],
            ['Total Deductions', '৳ '.number_format((float) $run->total_deductions, 2), 'bi-graph-down-arrow', 'text-danger'],
            ['Net Pay', '৳ '.number_format((float) $run->net_pay, 2), 'bi-cash-stack', 'text-primary'],
        ] as [$label, $value, $icon, $color])
            <div class="col-sm-6 col-xl-3">
                <div class="card card-flush h-100 summary-card"><div class="card-body d-flex justify-content-between align-items-center">
                    <div><div class="text-muted fw-semibold mb-2">{{ $label }}</div><div class="summary-value {{ $color }}">{{ $value }}</div>@if($label === 'Total Employees')<div class="text-muted mt-1">In this run</div>@endif</div>
                    <span class="symbol symbol-45px"><span class="symbol-label bg-light-primary text-primary"><i class="bi {{ $icon }} fs-3"></i></span></span>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="card card-flush mb-5">
        <div class="card-body d-flex flex-wrap align-items-center gap-4 py-4">
            <span><i class="bi bi-calendar-range text-primary me-2"></i><strong>Pay Period:</strong> {{ $run->period_start->format('Y-m-d') }} – {{ $run->period_end->format('Y-m-d') }}</span>
            <span><i class="bi bi-calendar-event text-primary me-2"></i><strong>Pay Date:</strong> {{ $run->pay_date->format('Y-m-d') }}</span>
            <span class="badge badge-light-primary">{{ $run->frequency }}</span>
            <span class="badge {{ $run->status === 'Completed' ? 'badge-light-success' : ($run->status === 'Cancelled' ? 'badge-light-danger' : 'badge-light-warning') }}">{{ $run->status }}</span>
        </div>
    </div>

    <div class="card card-flush mb-5 calculation-reference">
        <div class="card-body">
            <h2 class="fs-5 fw-bold mb-4"><i class="bi bi-calculator text-success me-2"></i>Payroll Calculation Reference</h2>
            <div class="row g-3">
                <div class="col-md-4"><div class="detail-section"><strong>Gross Pay</strong><div class="text-muted mt-1">Total earnings − Loss of Pay deduction + Overtime</div></div></div>
                <div class="col-md-4"><div class="detail-section"><strong>Net Pay</strong><div class="text-muted mt-1">Gross Pay − Component Deductions</div></div></div>
                <div class="col-md-4"><div class="detail-section"><strong>Loss of Pay</strong><div class="text-muted mt-1">(Basic Salary ÷ Working Days) × Loss of Pay Days</div></div></div>
            </div>
        </div>
    </div>

    <div class="card card-flush">
        <div class="card-header pt-5">
            <div><h2 class="card-title fs-5 fw-bold mb-1">Employee Payroll Entries</h2><div class="text-muted">{{ $run->employee_count }} employees in this payroll run</div></div>
        </div>
        <div class="card-body pt-0">
            @if($run->status === 'Draft')
                <div class="alert alert-light-warning">This run is a draft. Process it to calculate and save employee payroll entries for this period.</div>
            @elseif($run->entries->isEmpty())
                <div class="alert alert-light-info">No employee entries are available for this payroll run.</div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle table-row-dashed gy-3">
                        <thead><tr class="text-gray-700 fw-bold text-uppercase"><th>Employee</th><th>Working Days</th><th>Present</th><th>LOP</th><th>Gross Pay</th><th>Deductions</th><th>Net Pay</th><th>Actions</th></tr></thead>
                        <tbody class="fw-semibold text-gray-800">
                            @foreach($run->entries as $entry)
                            @php
                                $details = $entry->details ?? [];
                            @endphp
                                <tr>
                                    <td><div class="fw-bold">{{ $entry->employee_name }}</div><small class="text-muted">{{ $entry->employee_code }}</small></td>
                                    <td>{{ number_format((float) $entry->working_days, 2) }}</td>
                                    <td class="text-success">{{ number_format((float) $entry->present_days, 2) }}</td>
                                    <td class="text-danger">{{ number_format((float) $entry->loss_of_pay_days, 2) }}</td>
                                    <td class="text-success fw-bold">৳ {{ number_format((float) $entry->gross_pay, 2) }}</td>
                                    <td class="text-danger">৳ {{ number_format((float) $entry->total_deductions, 2) }}</td>
                                    <td class="text-primary fw-bold">৳ {{ number_format((float) $entry->net_pay, 2) }}</td>
                                    <td>
                                        <details>
                                            <summary class="btn btn-sm btn-light">Details</summary>
                                            <div class="entry-details" style="min-width:320px">
                                                <div class="row g-4">
                                                    <div class="col-md-6">
                                                        <h4 class="text-success"><i class="bi bi-graph-up-arrow me-1"></i>Earnings</h4>
                                                        <div class="d-flex justify-content-between py-1"><span>Basic Salary</span><strong>৳ {{ number_format((float) $entry->base_salary, 2) }}</strong></div>
                                                        @foreach(collect($details['components'] ?? [])->where('type', 'earning') as $component)
                                                            <div class="d-flex justify-content-between py-1"><span>{{ $component['name'] }}</span><strong>৳ {{ number_format((float) $component['amount'], 2) }}</strong></div>
                                                        @endforeach
                                                        <div class="d-flex justify-content-between py-1"><span>Loss of Pay</span><strong class="text-danger">− ৳ {{ number_format((float) ($details['loss_of_pay'] ?? 0), 2) }}</strong></div>
                                                        <div class="d-flex justify-content-between py-1"><span>Overtime</span><strong>+ ৳ {{ number_format((float) ($details['overtime_pay'] ?? 0), 2) }}</strong></div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <h4 class="text-danger"><i class="bi bi-graph-down-arrow me-1"></i>Deductions</h4>
                                                        @forelse(collect($details['components'] ?? [])->where('type', 'deduction') as $component)
                                                            <div class="d-flex justify-content-between py-1"><span>{{ $component['name'] }}</span><strong class="text-danger">৳ {{ number_format((float) $component['amount'], 2) }}</strong></div>
                                                        @empty
                                                            <div class="text-muted py-1">No component deductions.</div>
                                                        @endforelse
                                                        <div class="d-flex justify-content-between border-top pt-2 mt-2"><strong>Net Pay</strong><strong class="text-primary">৳ {{ number_format((float) $entry->net_pay, 2) }}</strong></div>
                                                    </div>
                                                </div>
                                                <div class="mt-3 p-3 bg-light rounded">
                                                    <h4>Attendance Summary</h4>
                                                    <div class="d-flex flex-wrap gap-3">
                                                        <span>Working Days: {{ number_format((float) ($details['attendance']['working_days'] ?? 0), 2) }}</span>
                                                        <span>Present Days: {{ number_format((float) ($details['attendance']['present_days'] ?? 0), 2) }}</span>
                                                        <span>LOP Days: {{ number_format((float) ($details['attendance']['loss_of_pay_days'] ?? 0), 2) }}</span>
                                                        <span>Paid Leave: {{ number_format((float) ($details['attendance']['paid_leave'] ?? 0), 2) }}</span>
                                                        <span>Overtime: {{ number_format((float) ($details['attendance']['overtime_hours'] ?? 0), 2) }}h</span>
                                                    </div>
                                                </div>
                                                @if($entry->payslip)
                                                    <a class="btn btn-sm btn-light-primary mt-3" href="{{ route('payslips.show', ['payslip' => $entry->payslip->id, 'month' => $run->period_start->month, 'year' => $run->period_start->year]) }}">View Payslip</a>
                                                @endif
                                            </div>
                                        </details>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @if($run->notes)<div class="border-top pt-4 mt-4"><strong>Notes</strong><p class="mb-0 mt-1">{{ $run->notes }}</p></div>@endif
        </div>
    </div>
</div>
@endsection
