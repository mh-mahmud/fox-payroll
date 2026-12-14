@extends('layouts.master')

@section('content')
<div class="toolbar py-2" id="kt_toolbar">
    <div class="container-fluid">
        <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-1">
            <li class="breadcrumb-item text-muted"><a href="{{ route('dashboard') }}" class="text-muted text-hover-primary">Dashboard</a></li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-muted">Payroll Management</li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-dark">Employee Salaries</li>
        </ul>
    </div>
</div>

<div class="container-fluid py-3">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="mb-5">
        <h1 class="text-dark fw-bold my-1 fs-3">Employee Salaries</h1>
        <div class="text-muted fs-7">Manage salary structures and components for employees.</div>
    </div>

    <div class="card card-flush mb-5">
        <div class="card-body pb-0">
            <form method="GET" action="{{ route('employee-salaries.index') }}" class="d-flex flex-wrap gap-3 align-items-center mb-4">
                <div class="position-relative w-md-300px">
                    <i class="bi bi-search position-absolute top-50 translate-middle-y ms-4 text-muted"></i>
                    <input name="search" value="{{ request('search') }}" class="form-control form-control-solid ps-10" placeholder="Search employees...">
                </div>
                <select name="status" class="form-select form-select-solid w-md-200px">
                    <option value="" @selected($statusFilter === 'All')>All Employees</option>
                    <option value="Active" @selected($statusFilter === 'Active')>Active Salaries</option>
                    <option value="Inactive" @selected($statusFilter === 'Inactive')>Inactive Salaries</option>
                </select>
                <button class="btn btn-light fw-bold" type="submit"><i class="bi bi-funnel me-1"></i>Filters</button>
            </form>
            <div class="d-flex gap-5 border-top">
                @foreach($counts as $label => $count)
                    <a class="py-4 fw-bold {{ $statusFilter === $label ? 'text-success border-bottom border-success border-3' : 'text-muted' }}" href="{{ route('employee-salaries.index', array_filter(['search' => request('search'), 'status' => $label === 'All' ? null : $label])) }}">
                        <i class="bi {{ $label === 'All' ? 'bi-grid' : ($label === 'Active' ? 'bi-check-circle' : 'bi-x-circle') }} me-1"></i>{{ $label }}
                        <span class="badge badge-light-success ms-1">{{ $count }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card card-flush">
        <div class="card-body pt-0">
            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-3">
                    <thead>
                        <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase">
                            <th class="w-50px">#</th><th>Employee</th><th class="text-end">Basic Salary</th><th>Status</th><th>Created At</th><th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="fw-semibold text-gray-700">
                        @forelse($employees as $employee)
                            @php
                                $salary = $employee->salaryProfile;
                                $componentData = $employee->salary_component_totals['components']->map(fn ($row) => [
                                    'id' => $row['component']->id,
                                    'name' => $row['component']->name,
                                    'type' => $row['component']->type,
                                    'calculation_type' => $row['component']->calculation_type,
                                    'configured_amount' => (float) $row['component']->amount,
                                    'amount' => $row['amount'],
                                ])->values();
                                $basicSalary = (float) ($employee->base_salary ?? 0);
                            @endphp
                            <tr>
                                <td>{{ $employees->firstItem() + $loop->index }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="symbol symbol-40px symbol-circle me-3">
                                            @if($employee->profile_image)<img src="{{ asset('storage/'.$employee->profile_image) }}" alt="{{ $employee->name }}">
                                            @else <span class="symbol-label bg-light-success text-success fw-bold">{{ strtoupper(substr($employee->name, 0, 1)) }}</span>@endif
                                        </div>
                                        <div class="d-flex flex-column">
                                            <span class="text-gray-800 fw-bold">{{ $employee->name }}</span>
                                            <span class="text-muted fs-8">{{ $employee->employee_code }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-end text-success fw-bold">৳ {{ number_format($basicSalary, 2) }}</td>
                                <td><span class="badge {{ ($salary?->status ?? 'Active') === 'Active' ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $salary?->status ?? 'Active' }}</span></td>
                                <td class="text-muted"><i class="bi bi-calendar3 me-2"></i>{{ ($salary?->created_at ?? $employee->created_at)?->format('Y-m-d') ?? '—' }}</td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <button type="button" class="btn btn-icon btn-bg-light btn-sm js-view-salary" title="View"
                                            data-name="{{ $employee->name }}" data-code="{{ $employee->employee_code }}"
                                            data-basic="{{ number_format($basicSalary, 2, '.', '') }}"
                                            data-status="{{ $salary?->status ?? 'Active' }}"
                                            data-created="{{ ($salary?->created_at ?? $employee->created_at)?->format('Y-m-d') ?? '—' }}"
                                            data-notes="{{ $salary?->notes ?? '' }}"
                                            data-components="{{ $componentData->toJson() }}"
                                            data-bs-toggle="modal" data-bs-target="#salaryDetailsModal"><i class="bi bi-eye"></i></button>
                                        <button type="button" class="btn btn-icon btn-bg-light btn-sm js-edit-salary" title="Edit"
                                            data-id="{{ $employee->id }}" data-name="{{ $employee->name }}"
                                            data-basic="{{ number_format($basicSalary, 2, '.', '') }}"
                                            data-status="{{ $salary?->status ?? 'Active' }}"
                                            data-notes="{{ $salary?->notes ?? '' }}"
                                            data-components="{{ $salary?->components->pluck('id')->values()->toJson() ?? '[]' }}"
                                            data-bs-toggle="modal" data-bs-target="#editSalaryModal"><i class="bi bi-pencil"></i></button>
                                        <form method="POST" action="{{ route('employee-salaries.status', $employee) }}">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-icon btn-bg-light btn-sm" title="{{ ($salary?->status ?? 'Active') === 'Active' ? 'Deactivate salary' : 'Activate salary' }}"><i class="bi bi-lock"></i></button>
                                        </form>
                                        <a href="{{ route('employee-salaries.calculation', $employee) }}" class="btn btn-icon btn-bg-light btn-sm" title="Payroll Calculation"><i class="bi bi-bar-chart-line"></i></a>
                                        <form method="POST" action="{{ route('employee-salaries.destroy', $employee) }}" onsubmit="return confirm('Remove this employee salary setup and assigned components? The employee basic salary will not change.')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-icon btn-bg-light btn-active-color-danger btn-sm" title="Remove salary setup" {{ $salary ? '' : 'disabled' }}><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-10">No employees found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-between align-items-center flex-wrap mt-4">
                <span class="text-muted">Showing {{ $employees->firstItem() ?? 0 }} to {{ $employees->lastItem() ?? 0 }} of {{ $employees->total() }} employees</span>
                {{ $employees->links() }}
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="salaryDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-3"><span class="symbol symbol-45px"><span class="symbol-label bg-light-success text-success"><i class="bi bi-currency-dollar fs-3"></i></span></span><h2 class="modal-title fs-3">Employee Salary Details</h2></div>
                <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="row g-5 mb-5">
                    <div class="col-md-6"><div class="text-muted mb-1"><i class="bi bi-person me-2"></i>Employee</div><div class="fw-bold" id="detailEmployee"></div><div class="text-muted fs-8" id="detailCode"></div></div>
                    <div class="col-md-6"><div class="text-muted mb-1"><i class="bi bi-currency-dollar me-2"></i>Basic Salary</div><div class="fw-bold" id="detailBasic"></div></div>
                    <div class="col-md-6"><div class="text-muted mb-1"><i class="bi bi-lock me-2"></i>Status</div><span class="badge badge-light-success" id="detailStatus"></span></div>
                    <div class="col-md-6"><div class="text-muted mb-1"><i class="bi bi-calendar3 me-2"></i>Created At</div><div class="fw-bold" id="detailCreated"></div></div>
                </div>
                <div class="text-muted mb-2"><i class="bi bi-layers me-2"></i>Salary Components</div>
                <div id="detailComponents" class="d-flex flex-column gap-2"></div>
                <div class="mt-4 text-muted" id="detailNotes"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editSalaryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" action="{{ route('employee-salaries.store') }}">
                @csrf
                <input type="hidden" name="employee_id" id="salaryEmployeeId">
                <div class="modal-header">
                    <h2 class="modal-title fs-3">Edit Employee Salary</h2>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="modal-body">
                    <div class="mb-5">
                        <label class="form-label">Employee</label>
                        <input id="salaryEmployeeName" class="form-control form-control-solid" readonly>
                    </div>
                    <div class="mb-5">
                        <label class="form-label">Basic Salary <span class="text-muted">(from employee record)</span></label>
                        <div class="input-group"><span class="input-group-text">৳</span><input id="salaryBasic" class="form-control form-control-solid" readonly></div>
                    </div>
                    <div class="mb-5">
                        <label class="form-label">Salary Components</label>
                        <select id="salaryComponentIds" name="component_ids[]" class="form-select form-select-solid" multiple
                            data-placeholder="Search and select salary components">
                            @foreach($components->where('type', 'earning') as $component)
                                <option value="{{ $component->id }}">{{ $component->name }} — {{ $component->calculation_type === 'percentage' ? number_format((float) $component->amount, 2).'%' : '৳ '.number_format((float) $component->amount, 2) }}{{ $component->calculation_type === 'percentage' ? ' of basic salary' : ' fixed amount' }} (Earning)</option>
                            @endforeach
                            @foreach($components->where('type', 'deduction') as $component)
                                <option value="{{ $component->id }}">{{ $component->name }} — {{ $component->calculation_type === 'percentage' ? number_format((float) $component->amount, 2).'%' : '৳ '.number_format((float) $component->amount, 2) }}{{ $component->calculation_type === 'percentage' ? ' of basic salary' : ' fixed amount' }} (Deduction)</option>
                            @endforeach
                        </select>
                        @if($components->isEmpty())
                            <div class="text-muted fs-8 mt-2">No active salary components are available.</div>
                        @endif
                    </div>
                    <div class="mb-5">
                        <label class="form-label">Status</label>
                        <select name="status" id="salaryStatus" class="form-select form-select-solid">
                            <option value="Active">Active</option><option value="Inactive">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Notes</label>
                        <textarea name="notes" id="salaryNotes" rows="3" class="form-control form-control-solid" placeholder="Notes about this salary setup"></textarea>
                    </div>
                    <div class="alert alert-light-primary mt-5 mb-0">Basic salary is maintained in the employee record. Component percentages are calculated from that basic salary.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success fw-bold">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const componentSelect = document.getElementById('salaryComponentIds');
    if (window.jQuery && jQuery.fn.select2) {
        jQuery(componentSelect).select2({
            dropdownParent: jQuery('#editSalaryModal'),
            placeholder: 'Search and select salary components',
            width: '100%',
            closeOnSelect: false,
            allowClear: true
        });
    }

    document.querySelectorAll('.js-view-salary').forEach(button => {
        button.addEventListener('click', function () {
            document.getElementById('detailEmployee').textContent = this.dataset.name;
            document.getElementById('detailCode').textContent = this.dataset.code || '';
            document.getElementById('detailBasic').textContent = '৳ ' + Number(this.dataset.basic).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
            document.getElementById('detailStatus').textContent = this.dataset.status;
            document.getElementById('detailCreated').textContent = this.dataset.created;
            document.getElementById('detailNotes').textContent = this.dataset.notes ? 'Notes: ' + this.dataset.notes : '';
            const list = document.getElementById('detailComponents');
            list.replaceChildren();
            const components = JSON.parse(this.dataset.components || '[]');
            if (!components.length) {
                const basicOnly = document.createElement('span');
                basicOnly.textContent = 'Basic only';
                list.appendChild(basicOnly);
            }
            components.forEach(component => {
                const row = document.createElement('div');
                row.className = 'd-flex justify-content-between border-bottom pb-2';
                const name = document.createElement('span');
                name.textContent = component.name + ' (' + component.type + ')';
                const amount = document.createElement('span');
                amount.className = component.type === 'earning' ? 'text-success fw-bold' : 'text-danger fw-bold';
                amount.textContent = '৳ ' + Number(component.amount).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                row.append(name, amount);
                list.appendChild(row);
            });
        });
    });

    document.querySelectorAll('.js-edit-salary').forEach(button => {
        button.addEventListener('click', function () {
            document.getElementById('salaryEmployeeId').value = this.dataset.id;
            document.getElementById('salaryEmployeeName').value = this.dataset.name;
            document.getElementById('salaryBasic').value = Number(this.dataset.basic).toFixed(2);
            document.getElementById('salaryStatus').value = this.dataset.status;
            document.getElementById('salaryNotes').value = this.dataset.notes;
            const selected = new Set(JSON.parse(this.dataset.components || '[]').map(String));
            Array.from(componentSelect.options).forEach(option => {
                option.selected = selected.has(option.value);
            });
            if (window.jQuery && jQuery.fn.select2) {
                jQuery(componentSelect).trigger('change');
            }
        });
    });
});
</script>
@endsection
