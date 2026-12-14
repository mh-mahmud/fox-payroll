@extends('layouts.master')

@section('content')
<style>
.payroll-runs-page .payroll-months,
.payslips-page .payroll-months { display:grid; grid-template-columns:repeat(12,minmax(54px,1fr)); border:1px solid #e1e6ee; border-radius:10px; overflow:hidden; }
.payroll-runs-page .payroll-months a,
.payslips-page .payroll-months a { padding:12px 6px; border-right:1px solid #e1e6ee; color:#526176; font-size:14px; text-align:center; text-decoration:none; }
.payroll-runs-page .payroll-months a:last-child,
.payslips-page .payroll-months a:last-child { border-right:0; }
.payroll-runs-page .payroll-months a.active,
.payslips-page .payroll-months a.active { color:#fff; background:#49ad78; font-weight:700; }
.payroll-runs-page .table td,
.payroll-runs-page .table th { font-size:15px; }
.payroll-runs-page .status-tabs a { color:#526176; padding:10px 12px; text-decoration:none; border-bottom:2px solid transparent; }
.payroll-runs-page .status-tabs a.active { color:#228b59; border-color:#49ad78; font-weight:700; }
@media (max-width:767px) {
    .payroll-runs-page .payroll-months,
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
            <li class="breadcrumb-item text-dark">Payroll Runs</li>
        </ul>
    </div>
</div>

<div class="container-fluid py-3 payroll-runs-page">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-5">
        <div>
            <h1 class="text-dark fw-bold my-1 fs-3">Payroll Runs</h1>
            <div class="text-muted fs-7">Process and manage payroll runs for each pay period.</div>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-light" href="{{ route('payroll-runs.export', request()->query()) }}"><i class="bi bi-file-earmark-arrow-down me-1"></i>Export</a>
            <button type="button" class="btn btn-light" data-bs-toggle="modal" data-bs-target="#importPayrollRunsModal"><i class="bi bi-file-earmark-arrow-up me-1"></i>Import</button>
            <button type="button" class="btn btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#createPayrollRunModal"><i class="bi bi-plus-lg me-1"></i>Add Payroll Run</button>
        </div>
    </div>

    <div class="card card-flush mb-4">
        <div class="card-body p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <a class="btn btn-icon btn-light btn-sm" aria-label="Previous year" href="{{ route('payroll-runs.index', array_merge(request()->except('page'), ['year' => $year - 1])) }}"><i class="bi bi-chevron-left"></i></a>
                <strong class="fs-5">{{ $year }}</strong>
                <a class="btn btn-icon btn-light btn-sm" aria-label="Next year" href="{{ route('payroll-runs.index', array_merge(request()->except('page'), ['year' => $year + 1])) }}"><i class="bi bi-chevron-right"></i></a>
            </div>
            <div class="payroll-months">
                @foreach(range(1, 12) as $monthNumber)
                    <a class="{{ $month === $monthNumber ? 'active' : '' }}" href="{{ route('payroll-runs.index', array_merge(request()->except('page'), ['month' => $monthNumber])) }}">{{ \Carbon\Carbon::create()->month($monthNumber)->format('M') }}</a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card card-flush">
        <div class="card-body pb-0">
            <form method="GET" action="{{ route('payroll-runs.index') }}" class="d-flex flex-wrap gap-3 align-items-center mb-3">
                <div class="position-relative flex-grow-1" style="max-width:300px">
                    <i class="bi bi-search position-absolute top-50 translate-middle-y ms-4 text-muted"></i>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-solid ps-10" placeholder="Search payroll runs...">
                </div>
                <input type="hidden" name="month" value="{{ $month }}">
                <select name="year" class="form-select form-select-solid w-125px">
                    @foreach($years as $yearOption)<option value="{{ $yearOption }}" @selected($year === $yearOption)>{{ $yearOption }}</option>@endforeach
                </select>
                @if($statusFilter !== 'All')<input type="hidden" name="status" value="{{ $statusFilter }}">@endif
                <button class="btn btn-light fw-bold" type="submit"><i class="bi bi-search me-1"></i>Search</button>
            </form>

            <div class="d-flex flex-wrap border-top status-tabs">
                @foreach($counts as $label => $count)
                    <a class="{{ $statusFilter === $label ? 'active' : '' }}" href="{{ route('payroll-runs.index', array_filter(array_merge(request()->except(['page', 'status']), ['status' => $label === 'All' ? null : $label]))) }}">
                        <i class="bi {{ $label === 'All' ? 'bi-grid' : ($label === 'Completed' ? 'bi-check-circle' : ($label === 'Cancelled' ? 'bi-x-circle' : 'bi-file-earmark-text')) }} me-1"></i>{{ $label }}
                        <span class="badge badge-light ms-1">{{ $count }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="card-body pt-3">
            <div class="table-responsive">
                <table class="table align-middle table-row-dashed gy-3">
                    <thead><tr class="text-gray-700 fw-bold text-uppercase">
                        <th>#</th><th>Title</th><th>Frequency</th><th>Pay Period</th><th>Pay Date</th>
                        <th>Employees</th><th>Gross Pay</th><th>Net Pay</th><th>Status</th><th class="text-end">Actions</th>
                    </tr></thead>
                    <tbody class="fw-semibold text-gray-800">
                        @forelse($runs as $run)
                            @php
                                $statusClass = match($run->status) {
                                    'Completed' => 'badge-light-success',
                                    'Processing' => 'badge-light-primary',
                                    'Cancelled' => 'badge-light-danger',
                                    default => 'badge-light-warning',
                                };
                            @endphp
                            <tr>
                                <td>{{ $runs->firstItem() + $loop->index }}</td>
                                <td><a href="{{ route('payroll-runs.show', $run) }}" class="text-gray-900 fw-bold text-hover-primary">{{ $run->title }}</a></td>
                                <td><span class="badge badge-light-primary">{{ $run->frequency }}</span></td>
                                <td><div><i class="bi bi-calendar3 text-muted me-1"></i>{{ $run->period_start->format('Y-m-d') }}</div><div><i class="bi bi-calendar3 text-muted me-1"></i>{{ $run->period_end->format('Y-m-d') }}</div></td>
                                <td><i class="bi bi-calendar-event text-muted me-1"></i>{{ $run->pay_date->format('Y-m-d') }}</td>
                                <td>{{ number_format($run->employee_count) }}</td>
                                <td class="text-success fw-bold">৳ {{ number_format((float) $run->gross_pay, 2) }}</td>
                                <td class="text-primary fw-bold">৳ {{ number_format((float) $run->net_pay, 2) }}</td>
                                <td><span class="badge {{ $statusClass }}">{{ $run->status }}</span></td>
                                <td class="text-end">
                                    <a class="btn btn-icon btn-bg-light btn-sm" href="{{ route('payroll-runs.show', $run) }}" title="View payroll run"><i class="bi bi-eye"></i></a>
                                    @if($run->status === 'Completed' && $run->employee_count > 0)
                                        <a class="btn btn-icon btn-bg-light btn-sm" href="{{ route('payslips.index', ['month' => $run->period_start->month, 'year' => $run->period_start->year]) }}" title="View payslips"><i class="bi bi-file-earmark-text"></i></a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="text-center text-muted py-10">No payroll runs found for this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-between align-items-center flex-wrap mt-3">
                <span class="text-muted">Showing {{ $runs->firstItem() ?? 0 }} to {{ $runs->lastItem() ?? 0 }} of {{ $runs->total() }} payroll runs</span>
                {{ $runs->links() }}
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="importPayrollRunsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('payroll-runs.import') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <div><h2 class="modal-title fs-3">Import Payroll Runs</h2><div class="text-muted mt-1">Imported runs are saved as drafts and must be processed separately.</div></div>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="modal-body">
                    <a href="{{ route('payroll-runs.template') }}" class="btn btn-sm btn-light-primary mb-4"><i class="bi bi-download me-1"></i>Download CSV Template</a>
                    <label class="form-label required fw-semibold" for="payrollRunImportFile">CSV File</label>
                    <input id="payrollRunImportFile" type="file" name="file" accept=".csv,text/csv" class="form-control form-control-solid" required>
                    <div class="form-text">Required columns: Title, Frequency, Pay Period Start, Pay Period End, Pay Date, Notes. Use YYYY-MM-DD dates. Maximum 500 rows per import.</div>
                    @error('file')<div class="text-danger mt-2">{{ $message }}</div>@enderror
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success fw-bold">Import Runs</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="createPayrollRunModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('payroll-runs.store') }}">
                @csrf
                <div class="modal-header">
                    <div><h2 class="modal-title fs-3">Add New Payroll Run</h2><div class="text-muted mt-1">New payroll runs are saved as drafts and calculated after you process them.</div></div>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="modal-body">
                    <div class="mb-5">
                        <label class="form-label required fw-semibold">Title</label>
                        <input name="title" value="{{ old('title') }}" class="form-control form-control-solid" placeholder="e.g. December 2026 Monthly Payroll" required>
                        @error('title')<div class="text-danger mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-5">
                        <label class="form-label required fw-semibold">Payroll Frequency</label>
                        <select name="frequency" class="form-select form-select-solid" required>
                            <option value="">Select Payroll Frequency</option>
                            @foreach(['Monthly', 'Bi-weekly', 'Weekly', 'Custom'] as $frequency)<option value="{{ $frequency }}" @selected(old('frequency') === $frequency)>{{ $frequency }}</option>@endforeach
                        </select>
                        @error('frequency')<div class="text-danger mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-5">
                            <label class="form-label required fw-semibold">Pay Period Start</label>
                            <input type="date" name="pay_period_start" value="{{ old('pay_period_start', now()->startOfMonth()->format('Y-m-d')) }}" class="form-control form-control-solid" required>
                            @error('pay_period_start')<div class="text-danger mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-5">
                            <label class="form-label required fw-semibold">Pay Period End</label>
                            <input type="date" name="pay_period_end" value="{{ old('pay_period_end', now()->endOfMonth()->format('Y-m-d')) }}" class="form-control form-control-solid" required>
                            @error('pay_period_end')<div class="text-danger mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="mb-5">
                        <label class="form-label required fw-semibold">Pay Date</label>
                        <input type="date" name="pay_date" value="{{ old('pay_date', now()->endOfMonth()->addDays(5)->format('Y-m-d')) }}" class="form-control form-control-solid" required>
                        @error('pay_date')<div class="text-danger mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label fw-semibold">Notes</label>
                        <textarea name="notes" rows="3" class="form-control form-control-solid" placeholder="Additional notes about this payroll run">{{ old('notes') }}</textarea>
                        @error('notes')<div class="text-danger mt-1">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success fw-bold">Save Payroll Run</button>
                </div>
            </form>
        </div>
    </div>
</div>
@if($errors->any())
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modalId = @json($errors->has('file') ? 'importPayrollRunsModal' : 'createPayrollRunModal');
            bootstrap.Modal.getOrCreateInstance(document.getElementById(modalId)).show();
        });
    </script>
@endif
@endsection
