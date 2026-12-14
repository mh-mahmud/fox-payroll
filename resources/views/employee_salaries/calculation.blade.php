@extends('layouts.master')

@section('content')
<style>
.payroll-calculation {
    color: #172033;
    font-size: 16px;
}

.payroll-calculation .fs-8 {
    font-size: 14px !important;
}

.payroll-calculation .fs-7 {
    font-size: 15px !important;
}

.payroll-calculation .fs-5 {
    font-size: 20px !important;
}

.payroll-calculation .fs-2 {
    font-size: 30px !important;
}

.payroll-calculation .card {
    border: 1px solid #d5dce7;
    box-shadow: 0 3px 12px rgba(23, 32, 51, 0.06);
}

.payroll-calculation .payroll-kpi-card {
    border-width: 2px;
}

.payroll-calculation .payroll-kpi--basic {
    border-color: #7aa7f8;
    background-color: #f3f7ff;
}

.payroll-calculation .payroll-kpi--gross,
.payroll-calculation .payroll-kpi--net {
    border-color: #69c99a;
    background-color: #f0fbf5;
}

.payroll-calculation .payroll-attendance-box {
    border: 2px solid #cbd5e1;
}

.payroll-calculation .payroll-attendance-box.bg-light-success {
    border-color: #69c99a;
    background-color: #f0fbf5 !important;
}

.payroll-calculation .payroll-attendance-box.bg-light-warning {
    border-color: #e6bd52;
    background-color: #fff9e8 !important;
}

.payroll-calculation .payroll-attendance-box.bg-light-primary {
    border-color: #7aa7f8;
    background-color: #f3f7ff !important;
}

.payroll-calculation .payroll-attendance-box.bg-light-info {
    border-color: #69b8d2;
    background-color: #effaff !important;
}

.payroll-calculation .payroll-attendance-box.bg-light-danger {
    border-color: #ed8a8a;
    background-color: #fff4f4 !important;
}

.payroll-calculation .payroll-attendance-box.bg-light {
    border-color: #aab5c4;
    background-color: #f5f7fa !important;
}

.payroll-calculation .table tbody td {
    font-size: 16px !important;
}

.payroll-calculation .table thead th {
    font-size: 15px !important;
}
</style>

<div class="toolbar py-2" id="kt_toolbar">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-1">
            <li class="breadcrumb-item text-muted"><a href="{{ route('dashboard') }}" class="text-muted text-hover-primary">Dashboard</a></li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-muted"><a href="{{ route('employee-salaries.index') }}" class="text-muted text-hover-primary">Employee Salaries</a></li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-dark">Payroll Calculation</li>
        </ul>
        <a href="{{ route('employee-salaries.index') }}" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="container-fluid py-3 payroll-calculation">
    <div class="mb-5">
        <h1 class="text-dark fw-bold my-1 fs-3">Payroll Calculation — {{ $employee->name }}</h1>
        <div class="text-muted fs-7">Monthly salary breakdown using the employee's base salary, assigned components, and attendance.</div>
    </div>
    <div class="alert alert-light-info fs-8">
        Only recorded absences, half days, and unpaid approved leave reduce pay; missing attendance is not automatically treated as absence. Overtime is valued at the base hourly rate with no multiplier.
    </div>

    <div class="card card-flush mb-5">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-4">
            <div class="d-flex align-items-center gap-3">
                <span class="symbol symbol-45px"><span class="symbol-label bg-light-success text-success"><i class="bi bi-person fs-3"></i></span></span>
                <div><div class="fw-bold text-gray-800">{{ $employee->name }}</div><div class="text-muted fs-8">{{ $employee->employee_code }}</div></div>
            </div>
            <form method="GET" action="{{ route('employee-salaries.calculation', $employee) }}" class="d-flex align-items-center gap-2">
                <label for="payroll_month" class="text-muted">Pay period</label>
                <select id="payroll_month" name="month" class="form-select form-select-solid w-150px">
                    @foreach(range(1, 12) as $monthNumber)
                        <option value="{{ $monthNumber }}" @selected($month === $monthNumber)>{{ \Carbon\Carbon::create()->month($monthNumber)->format('F') }}</option>
                    @endforeach
                </select>
                <select name="year" class="form-select form-select-solid w-100px">
                    @foreach($years as $yearOption)<option value="{{ $yearOption }}" @selected($year === $yearOption)>{{ $yearOption }}</option>@endforeach
                </select>
                <button class="btn btn-success">View</button>
            </form>
        </div>
    </div>

    <div class="row g-4 mb-5">
        @foreach([
            ['Basic Salary', $payroll['basic_salary'], 'bg-light-primary text-primary', 'bi-currency-dollar', 'payroll-kpi--basic'],
            ['Gross Pay', $payroll['gross_pay'], 'bg-light-success text-success', 'bi-graph-up-arrow', 'payroll-kpi--gross'],
            ['Net Salary', $payroll['net_salary'], 'bg-light-success text-success', 'bi-cash-stack', 'payroll-kpi--net'],
        ] as [$label, $amount, $theme, $icon, $boxTheme])
            <div class="col-md-4">
                <div class="card card-flush h-100 payroll-kpi-card {{ $boxTheme }}"><div class="card-body d-flex justify-content-between align-items-center">
                    <div><div class="text-muted fs-7">{{ $label }}</div><div class="fs-2 fw-bold {{ str_contains($theme, 'success') ? 'text-success' : 'text-gray-800' }}">৳ {{ number_format($amount, 2) }}</div></div>
                    <span class="symbol symbol-45px"><span class="symbol-label {{ $theme }}"><i class="bi {{ $icon }} fs-3"></i></span></span>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="card card-flush mb-5">
        <div class="card-header pt-5"><h2 class="card-title fs-5 fw-bold"><i class="bi bi-clock-history text-primary me-2"></i>Attendance Summary</h2><span class="text-muted">{{ $monthLabel }}</span></div>
        <div class="card-body pt-0">
            <div class="row g-3 text-center">
                @foreach([
                    ['Working Days', $summary['working_days'], 'bg-light'],
                    ['Full Present', $summary['present'], 'bg-light-success'],
                    ['Half Days', number_format($summary['half_days'], 2), 'bg-light-warning'],
                    ['Holidays', $summary['holidays'], 'bg-light-primary'],
                    ['Paid Leave', number_format($summary['paid_leave'], 2), 'bg-light-info'],
                    ['Unpaid Leave', number_format($summary['unpaid_leave'], 2), 'bg-light-warning'],
                    ['Absent', $summary['absent'], 'bg-light-danger'],
                    ['Overtime', number_format($payroll['overtime_hours'], 2).'h', 'bg-light-primary'],
                ] as [$label, $value, $theme])
                    <div class="col-6 col-md-3 col-xl">
                        <div class="payroll-attendance-box {{ $theme }} rounded p-3 h-100">
                            <div class="fs-2 fw-bold text-gray-800">{{ $value }}</div>
                            <div class="text-muted fs-8">{{ $label }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="text-muted fs-8 mt-4">
                Loss of pay days = {{ number_format($summary['absent'], 2) }} absent + {{ number_format($summary['half_days'] * 0.5, 2) }} half-day equivalent + {{ number_format($summary['unpaid_leave'], 2) }} unpaid leave.
            </div>
        </div>
    </div>

    <div class="row g-5 mb-5">
        <div class="col-lg-6">
            <div class="card card-flush h-100">
                <div class="card-header pt-5"><h2 class="card-title fs-5 fw-bold text-success"><i class="bi bi-graph-up-arrow me-2"></i>Earnings</h2></div>
                <div class="card-body pt-0">
                    <div class="d-flex justify-content-between border-bottom py-3"><span>Basic Salary</span><strong class="text-success">৳ {{ number_format($payroll['basic_salary'], 2) }}</strong></div>
                    @foreach($payroll['components']->where('component.type', 'earning') as $row)
                        <div class="d-flex justify-content-between border-bottom py-3"><span>{{ $row['component']->name }}</span><strong class="text-success">৳ {{ number_format($row['amount'], 2) }}</strong></div>
                    @endforeach
                    <div class="d-flex justify-content-between border-bottom py-3"><span>Total Component Earnings</span><strong class="text-success">৳ {{ number_format($payroll['component_earnings'], 2) }}</strong></div>
                    <div class="d-flex justify-content-between border-bottom py-3"><span>Loss of Pay Deduction ({{ number_format($payroll['loss_of_pay_days'], 2) }} days)</span><strong class="text-danger">− ৳ {{ number_format($payroll['loss_of_pay'], 2) }}</strong></div>
                    <div class="d-flex justify-content-between border-bottom py-3"><span>Overtime ({{ number_format($payroll['overtime_hours'], 2) }} hours)</span><strong class="text-success">+ ৳ {{ number_format($payroll['overtime_pay'], 2) }}</strong></div>
                    <div class="d-flex justify-content-between pt-4 fs-5"><strong>Gross Pay</strong><strong>৳ {{ number_format($payroll['gross_pay'], 2) }}</strong></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card card-flush h-100">
                <div class="card-header pt-5"><h2 class="card-title fs-5 fw-bold text-danger"><i class="bi bi-graph-down-arrow me-2"></i>Component Deductions</h2></div>
                <div class="card-body pt-0">
                    @forelse($payroll['components']->where('component.type', 'deduction') as $row)
                        <div class="d-flex justify-content-between border-bottom py-3"><span>{{ $row['component']->name }}</span><strong class="text-danger">৳ {{ number_format($row['amount'], 2) }}</strong></div>
                    @empty
                        <div class="text-muted py-4">No deduction components assigned.</div>
                    @endforelse
                    <div class="d-flex justify-content-between border-bottom py-3"><span>Total Deductions</span><strong class="text-danger">৳ {{ number_format($payroll['component_deductions'], 2) }}</strong></div>
                    <div class="d-flex justify-content-between pt-4 fs-5"><strong>Net Salary (Take Home)</strong><strong class="text-success">৳ {{ number_format($payroll['net_salary'], 2) }}</strong></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-flush mb-5">
        <div class="card-header pt-5"><h2 class="card-title fs-5 fw-bold"><i class="bi bi-calculator text-success me-2"></i>Final Calculation</h2></div>
        <div class="card-body pt-0">
            <div class="alert alert-light-primary fs-8 mb-4">
                <div><strong>Gross Pay</strong> = Basic Salary + Component Earnings − Loss of Pay Deduction + Overtime Earnings</div>
                <div><strong>Net Salary</strong> = Gross Pay − Component Deductions</div>
                <div><strong>Loss of Pay</strong> = Basic Salary ÷ Total Working Days × Loss of Pay Days</div>
                <div><strong>Overtime</strong> = Basic Salary ÷ Total Working Days ÷ 8 × Overtime Hours (base hourly rate)</div>
            </div>
            <div class="table-responsive">
                <table class="table table-row-dashed align-middle gy-3 mb-0">
                    <tbody>
                        <tr><td>Basic Salary</td><td class="text-end">৳ {{ number_format($payroll['basic_salary'], 2) }}</td></tr>
                        <tr><td>Component Earnings</td><td class="text-end text-success">+ ৳ {{ number_format($payroll['component_earnings'], 2) }}</td></tr>
                        <tr><td>Loss of Pay ({{ number_format($payroll['loss_of_pay_days'], 2) }} days)</td><td class="text-end text-danger">− ৳ {{ number_format($payroll['loss_of_pay'], 2) }}</td></tr>
                        <tr><td>Overtime Earnings</td><td class="text-end text-success">+ ৳ {{ number_format($payroll['overtime_pay'], 2) }}</td></tr>
                        <tr class="fw-bold"><td>Gross Pay</td><td class="text-end">৳ {{ number_format($payroll['gross_pay'], 2) }}</td></tr>
                        <tr><td>Component Deductions</td><td class="text-end text-danger">− ৳ {{ number_format($payroll['component_deductions'], 2) }}</td></tr>
                        <tr class="fw-bold border-top border-gray-800"><td>Net Salary (Take Home)</td><td class="text-end">৳ {{ number_format($payroll['net_salary'], 2) }}</td></tr>
                    </tbody>
                </table>
            </div>
            @if($summary['working_days'] === 0)
                <div class="text-warning fs-8 mt-3">No working days were found in this pay period. Attendance deductions and overtime pay are zero.</div>
            @endif
        </div>
    </div>

    <div class="card card-flush">
        <div class="card-header pt-5"><h2 class="card-title fs-5 fw-bold"><i class="bi bi-calendar-check text-success me-2"></i>Daily Attendance Records</h2></div>
        <div class="card-body pt-0">
            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-7 gy-3">
                    <thead><tr class="text-gray-500 fw-bold text-uppercase fs-8"><th>Date</th><th>Clock In</th><th>Clock Out</th><th>Total Hours</th><th>Overtime</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach($dailyAttendance as $day)
                            @php($record = $day['record'])
                            <tr>
                                <td>{{ $day['date']->format('Y-m-d') }}</td>
                                <td class="text-success">{{ $record?->check_in_at ? \Illuminate\Support\Carbon::parse($record->check_in_at)->format('H:i') : '—' }}</td>
                                <td class="text-danger">{{ $record?->check_out_at ? \Illuminate\Support\Carbon::parse($record->check_out_at)->format('H:i') : '—' }}</td>
                                <td>{{ $record?->total_hours ?? '0.00h' }}</td>
                                <td>{{ $record?->overtime_minutes ? number_format($record->overtime_minutes / 60, 2).'h' : '—' }}</td>
                                <td>
                                    <span class="badge {{ in_array($day['status'], ['present', 'holiday'], true) ? 'badge-light-success' : (in_array($day['status'], ['absent', 'half_day'], true) ? 'badge-light-danger' : 'badge-light-primary') }}">{{ $day['status_label'] }}</span>
                                    @if($record?->is_late)<span class="badge badge-light-warning ms-1">Late</span>@endif
                                    @if($record?->is_early_departure)<span class="badge badge-light-warning ms-1">Early</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
