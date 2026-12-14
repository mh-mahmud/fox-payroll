@extends('layouts.master')

@section('content')
<style>
    .leave-balances-panel { font-size: calc(1rem + 2px); }
    .leave-balances-panel .fs-3 { font-size: calc(1.26rem + 0.12vw + 2px) !important; }
    .leave-balances-panel .fs-5 { font-size: calc(1.15rem + 2px) !important; }
    .leave-balances-panel .fs-6 { font-size: calc(1.075rem + 2px) !important; }
    .leave-balances-panel .fs-7 { font-size: calc(0.95rem + 2px) !important; }
    .leave-balances-panel .fs-8 { font-size: calc(0.85rem + 2px) !important; }
    .leave-balances-panel .form-control-sm,
    .leave-balances-panel .form-select-sm,
    .leave-balances-panel .btn-sm { font-size: calc(0.925rem + 2px); }
    .leave-balances-panel .page-link { font-size: calc(1rem + 2px); }
</style>
<div class="leave-balances-panel">
<div class="toolbar py-2" id="kt_toolbar">
    <div class="container-fluid d-flex flex-stack flex-wrap">
        <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-1">
            <li class="breadcrumb-item text-muted">
                <a href="{{ route('dashboard') }}" class="text-muted text-hover-primary">Dashboard</a>
            </li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-muted">Leave Management</li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-dark">Leave Balances</li>
        </ul>
    </div>
</div>

<div class="container-fluid py-3">
    @if(session('success'))
        <div class="alert alert-success d-flex align-items-center p-4 mb-4">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="d-flex flex-stack flex-wrap mb-6">
        <div class="me-2">
            <h1 class="text-dark fw-bold my-1 fs-3">Leave Balances</h1>
            <div class="text-muted fs-7">View and manage leave balances.</div>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-light-primary fw-bold">Sync History</button>
            <form action="{{ route('leave-balances-sync') }}" method="POST" class="d-inline">
                @csrf
                <input type="hidden" name="year" value="{{ $year }}">
                <button type="submit" class="btn btn-sm btn-outline btn-outline-success btn-active-light-success fw-bold">
                    <i class="bi bi-arrow-repeat me-1"></i> Re-sync {{ $year }}
                </button>
            </form>
        </div>
    </div>

    <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center py-3 mb-6" role="alert">
        <i class="bi bi-exclamation-circle me-2"></i>
        <span>Note: If you add a new Employee, Leave Type, or Leave Policy, you must click the Sync Balances or Re-sync button to apply the changes for the current year.</span>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>

    <div class="card card-flush mb-6">
        <div class="card-body py-4">
            <form method="GET" action="{{ route('leave-balances') }}" class="row g-3 align-items-center">
                <div class="col-12 col-lg-3">
                    <div class="position-relative">
                        <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3 text-muted"></i>
                        <input type="search" name="search" class="form-control form-control-solid form-control-sm ps-10" placeholder="Search..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <select name="employee_id" class="form-select form-select-solid form-select-sm">
                        <option value="">All Employees</option>
                        @foreach($allEmployees as $employee)
                            <option value="{{ $employee->id }}" @selected(request('employee_id') == $employee->id)>{{ $employee->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <select name="department_id" class="form-select form-select-solid form-select-sm">
                        <option value="">All Departments</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" @selected(request('department_id') == $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <select name="designation_id" class="form-select form-select-solid form-select-sm">
                        <option value="">All Designations</option>
                        @foreach($designations as $designation)
                            <option value="{{ $designation->id }}" @selected(request('designation_id') == $designation->id)>{{ $designation->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-1">
                    <select name="year" class="form-select form-select-solid form-select-sm">
                        @foreach($years as $availableYear)
                            <option value="{{ $availableYear }}" @selected($year === $availableYear)>{{ $availableYear }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-lg-2">
                    <button type="submit" class="btn btn-light btn-sm fw-bold">
                        <i class="bi bi-funnel me-1"></i> Filters
                    </button>
                </div>
            </form>
            <div class="mt-3 fs-8 text-muted d-flex flex-wrap gap-4">
                <span class="badge badge-light-secondary px-3 py-2">Year: {{ $year }}</span>
                <span class="py-1">Last synced: {{ $lastSynced ? \Illuminate\Support\Carbon::parse($lastSynced)->format('Y-m-d H:i') : 'Never' }}</span>
            </div>
        </div>
    </div>

    <div class="row g-6">
        @forelse($employees as $employee)
            <div class="col-md-4">
                <div class="card card-flush h-100">
                    <div class="card-header pt-5">
                        <div class="d-flex align-items-center">
                            <div class="symbol symbol-45px symbol-circle me-3">
                                @if($employee->profile_image)
                                    <img src="{{ asset('storage/' . $employee->profile_image) }}" alt="{{ $employee->name }}">
                                @else
                                    <div class="symbol-label fs-5 fw-semibold bg-light-success text-success">
                                        {{ strtoupper(substr($employee->name, 0, 1)) }}
                                    </div>
                                @endif
                            </div>
                            <div class="d-flex flex-column">
                                <span class="text-gray-800 fw-bold fs-6">{{ $employee->name }}</span>
                                <span class="text-muted fs-8">{{ $employee->employee_code }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body pt-3">
                        <div class="table-responsive">
                            <table class="table align-middle table-row-dashed fs-7 gy-3 mb-0">
                                <thead>
                                    <tr class="text-gray-500 fw-bold fs-8 text-uppercase">
                                        <th>Leave Type</th>
                                        <th class="text-center">Total</th>
                                        <th class="text-center">Used</th>
                                        <th class="text-center">Available</th>
                                        <th class="w-10px"></th>
                                    </tr>
                                </thead>
                                <tbody class="fw-semibold text-gray-600">
                                    @foreach($formattedBalances[$employee->id] ?? [] as $balance)
                                        <tr>
                                            <td class="text-gray-800">{{ $balance->leaveType?->name }}</td>
                                            <td class="text-center">{{ $balance->total_days }}</td>
                                            <td class="text-center text-danger">{{ $balance->used_days }}</td>
                                            <td class="text-center text-success fw-bold">{{ $balance->available_days }}</td>
                                            <td><i class="bi bi-info-circle text-muted" title="Leave type rules apply."></i></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card card-flush py-10 text-center text-muted">No employees found.</div>
            </div>
        @endforelse
    </div>

    <div class="card card-flush mt-5">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3 py-4">
            <span class="text-muted fs-7">
                Showing {{ $employees->firstItem() ?? 0 }} to {{ $employees->lastItem() ?? 0 }} of {{ $employees->total() }} results
            </span>
            <div class="d-flex align-items-center flex-wrap gap-3 ms-auto">
                <span class="text-muted fs-8">30 per page</span>
                @if($employees->hasPages())
                    <div class="leave-balance-pagination">
                        {{ $employees->onEachSide(1)->links('pagination::bootstrap-4') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
</div>
@endsection
