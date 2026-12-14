<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Payslip - {{ $payslip->runEntry->employee_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color:#172033; font-size:12px; }
        h1 { font-size:22px; margin:0 0 5px; }
        h2 { font-size:14px; margin:18px 0 8px; border-bottom:1px solid #dbe2ea; padding-bottom:6px; }
        .muted { color:#66758a; }
        .header, .summary, .totals { width:100%; border-collapse:collapse; }
        .header td { vertical-align:top; padding:8px 0; }
        .summary td { padding:7px; border:1px solid #e1e6ee; }
        .items { width:100%; border-collapse:collapse; }
        .items th, .items td { text-align:left; padding:8px; border-bottom:1px solid #e1e6ee; }
        .items th { background:#f3f6fa; }
        .right { text-align:right !important; }
        .totals { margin-top:14px; }
        .totals td { padding:8px; }
        .net { background:#eef8f3; font-size:15px; font-weight:bold; }
    </style>
</head>
<body>
    @php
        $entry = $payslip->runEntry;
        $run = $entry->run;
        $details = $entry->details ?? [];
        $components = collect($details['components'] ?? []);
    @endphp
    <table class="header">
        <tr><td><h1>Employee Payslip</h1><div class="muted">{{ $run->title }}</div></td><td class="right"><strong>Pay Date</strong><br>{{ $run->pay_date->format('d M Y') }}</td></tr>
    </table>
    <table class="summary">
        <tr><td><strong>Employee</strong><br>{{ $entry->employee_name }}<br><span class="muted">{{ $entry->employee_code }}</span></td><td><strong>Pay Period</strong><br>{{ $run->period_start->format('d M Y') }} – {{ $run->period_end->format('d M Y') }}</td><td><strong>Frequency</strong><br>{{ $run->frequency }}</td></tr>
    </table>
    <h2>Attendance Summary</h2>
    <table class="summary">
        <tr><td><strong>Working Days</strong><br>{{ number_format((float) ($details['attendance']['working_days'] ?? $entry->working_days), 2) }}</td><td><strong>Present Days</strong><br>{{ number_format((float) ($details['attendance']['present_days'] ?? $entry->present_days), 2) }}</td><td><strong>LOP Days</strong><br>{{ number_format((float) ($details['attendance']['loss_of_pay_days'] ?? $entry->loss_of_pay_days), 2) }}</td><td><strong>Overtime</strong><br>{{ number_format((float) ($details['attendance']['overtime_hours'] ?? 0), 2) }} hours</td></tr>
    </table>
    <h2>Earnings</h2>
    <table class="items">
        <thead><tr><th>Description</th><th class="right">Amount</th></tr></thead>
        <tbody>
            <tr><td>Basic Salary</td><td class="right">৳ {{ number_format((float) $entry->base_salary, 2) }}</td></tr>
            @foreach($components->where('type', 'earning') as $component)<tr><td>{{ $component['name'] }}</td><td class="right">৳ {{ number_format((float) $component['amount'], 2) }}</td></tr>@endforeach
            <tr><td>Loss of Pay Deduction</td><td class="right">− ৳ {{ number_format((float) ($details['loss_of_pay'] ?? 0), 2) }}</td></tr>
            <tr><td>Overtime Earnings</td><td class="right">+ ৳ {{ number_format((float) ($details['overtime_pay'] ?? 0), 2) }}</td></tr>
            <tr><th>Gross Pay</th><th class="right">৳ {{ number_format((float) $entry->gross_pay, 2) }}</th></tr>
        </tbody>
    </table>
    <h2>Deductions</h2>
    <table class="items">
        <thead><tr><th>Description</th><th class="right">Amount</th></tr></thead>
        <tbody>
            @forelse($components->where('type', 'deduction') as $component)<tr><td>{{ $component['name'] }}</td><td class="right">৳ {{ number_format((float) $component['amount'], 2) }}</td></tr>@empty<tr><td colspan="2" class="muted">No component deductions.</td></tr>@endforelse
            <tr><th>Total Deductions</th><th class="right">৳ {{ number_format((float) $entry->total_deductions, 2) }}</th></tr>
        </tbody>
    </table>
    <table class="totals"><tr class="net"><td>Net Pay (Take Home)</td><td class="right">৳ {{ number_format((float) $entry->net_pay, 2) }}</td></tr></table>
</body>
</html>
