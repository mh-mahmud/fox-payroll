@extends('layouts.master')

@section('content')
<div class="toolbar py-2" id="kt_toolbar">
    <div class="container-fluid">
        <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-1">
            <li class="breadcrumb-item text-muted"><a href="{{ route('dashboard') }}" class="text-muted text-hover-primary">Dashboard</a></li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-muted">Payroll Management</li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-dark">Salary Components</li>
        </ul>
    </div>
</div>

<div class="container-fluid py-3">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="mb-6">
        <h1 class="text-dark fw-bold my-1 fs-3">Salary Components</h1>
        <div class="text-muted fs-7">Define earnings and deductions used in payroll calculations.</div>
    </div>

    <div class="row g-6 align-items-start">
        <div class="col-xl-4">
            <div class="card card-flush">
                <div class="card-header pt-5">
                    <div class="card-title flex-column">
                        <h3 class="fw-bold text-dark fs-4">{{ $editingComponent ? 'Edit Component' : 'Add New Component' }}</h3>
                        <span class="text-muted fs-7">Fill in the details to create a salary component.</span>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <form method="POST" action="{{ $editingComponent ? route('salary-components.update', $editingComponent) : route('salary-components.store') }}">
                        @csrf
                        @if($editingComponent) @method('PUT') @endif
                        <div class="mb-4">
                            <label class="form-label required fw-semibold">Component Name</label>
                            <input name="name" class="form-control form-control-solid" value="{{ old('name', $editingComponent?->name) }}" placeholder="e.g., Basic Salary, HRA, Tax" required>
                            @error('name')<div class="text-danger fs-8 mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Description</label>
                            <textarea name="description" rows="3" class="form-control form-control-solid" placeholder="Brief description of the component">{{ old('description', $editingComponent?->description) }}</textarea>
                            @error('description')<div class="text-danger fs-8 mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label required fw-semibold">Type</label>
                            <select name="type" class="form-select form-select-solid" required>
                                <option value="earning" @selected(old('type', $editingComponent?->type ?? 'earning') === 'earning')>Earning</option>
                                <option value="deduction" @selected(old('type', $editingComponent?->type) === 'deduction')>Deduction</option>
                            </select>
                            @error('type')<div class="text-danger fs-8 mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label required fw-semibold">Calculation Type</label>
                            <select name="calculation_type" id="calculation_type" class="form-select form-select-solid" required>
                                <option value="fixed" @selected(old('calculation_type', $editingComponent?->calculation_type ?? 'fixed') === 'fixed')>Fixed Amount</option>
                                <option value="percentage" @selected(old('calculation_type', $editingComponent?->calculation_type) === 'percentage')>% of Basic Salary</option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label required fw-semibold" id="amount_label">Fixed Amount</label>
                            <input name="amount" type="number" step="0.01" min="0" max="999999999999.99" class="form-control form-control-solid" value="{{ old('amount', $editingComponent?->amount ?? '0.00') }}" required>
                            @error('amount')<div class="text-danger fs-8 mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-6">
                            <label class="form-label required fw-semibold">Status</label>
                            <select name="status" class="form-select form-select-solid" required>
                                <option value="Active" @selected(old('status', $editingComponent?->status ?? 'Active') === 'Active')>Active</option>
                                <option value="Inactive" @selected(old('status', $editingComponent?->status) === 'Inactive')>Inactive</option>
                            </select>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success flex-grow-1 fw-bold">{{ $editingComponent ? 'Save Changes' : 'Add Component' }}</button>
                            @if($editingComponent)<a href="{{ route('salary-components.index') }}" class="btn btn-light">Cancel</a>@endif
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card card-flush">
                <div class="card-header pt-5">
                    <form method="GET" action="{{ route('salary-components.index') }}" class="row g-3 w-100 align-items-center">
                        <div class="col-lg-5">
                            <input name="search" value="{{ request('search') }}" class="form-control form-control-solid" placeholder="Search components...">
                        </div>
                        <div class="col-sm-4 col-lg-2">
                            <select name="type" class="form-select form-select-solid">
                                <option value="">All Types</option>
                                <option value="earning" @selected(request('type') === 'earning')>Earning</option>
                                <option value="deduction" @selected(request('type') === 'deduction')>Deduction</option>
                            </select>
                        </div>
                        <div class="col-sm-4 col-lg-2">
                            <select name="calculation_type" class="form-select form-select-solid">
                                <option value="">All Calculations</option>
                                <option value="fixed" @selected(request('calculation_type') === 'fixed')>Fixed Amount</option>
                                <option value="percentage" @selected(request('calculation_type') === 'percentage')>% of Basic</option>
                            </select>
                        </div>
                        <div class="col-sm-4 col-lg-2">
                            <select name="status" class="form-select form-select-solid">
                                <option value="">All Statuses</option>
                                <option value="Active" @selected(request('status') === 'Active')>Active</option>
                                <option value="Inactive" @selected(request('status') === 'Inactive')>Inactive</option>
                            </select>
                        </div>
                        <div class="col-lg-1 d-grid">
                            <button type="submit" class="btn btn-success">Go</button>
                        </div>
                    </form>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed fs-7 gy-4">
                            <thead><tr class="text-gray-500 fw-bold fs-8 text-uppercase">
                                <th>Component</th><th>Type</th><th>Amount</th><th>Status</th><th class="text-end">Actions</th>
                            </tr></thead>
                            <tbody class="fw-semibold text-gray-700">
                                @forelse($components as $component)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <span class="symbol symbol-35px me-3"><span class="symbol-label {{ $component->type === 'earning' ? 'bg-light-success text-success' : 'bg-light-danger text-danger' }}"><i class="bi {{ $component->type === 'earning' ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow' }}"></i></span></span>
                                                <div class="d-flex flex-column">
                                                    <span class="text-gray-800 fw-bold">{{ $component->name }}</span>
                                                    @if($component->description)<span class="text-muted fs-8">{{ $component->description }}</span>@endif
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="badge {{ $component->type === 'earning' ? 'badge-light-success' : 'badge-light-danger' }}">{{ ucfirst($component->type) }}</span></td>
                                        <td class="fw-bold">
                                            {{ $component->calculation_type === 'percentage' ? number_format((float) $component->amount, 2).'%' : '৳ '.number_format((float) $component->amount, 2) }}
                                            <div class="text-muted fs-8">{{ $component->calculation_type === 'percentage' ? 'Of basic salary' : 'Fixed amount' }}</div>
                                        </td>
                                        <td><span class="badge {{ $component->status === 'Active' ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $component->status }}</span></td>
                                        <td class="text-end">
                                            <div class="d-flex justify-content-end gap-1">
                                                <a href="{{ route('salary-components.edit', $component) }}" class="btn btn-icon btn-bg-light btn-sm" title="Edit"><i class="bi bi-pencil"></i></a>
                                                <form method="POST" action="{{ route('salary-components.status', $component) }}">
                                                    @csrf @method('PATCH')
                                                    <button class="btn btn-icon btn-bg-light btn-sm" title="{{ $component->status === 'Active' ? 'Deactivate' : 'Activate' }}"><i class="bi bi-lock"></i></button>
                                                </form>
                                                <form method="POST" action="{{ route('salary-components.destroy', $component) }}" onsubmit="return confirm('Delete this salary component?')">
                                                    @csrf @method('DELETE')
                                                    <button class="btn btn-icon btn-bg-light btn-active-color-danger btn-sm" title="Delete"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-10">No salary components found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($components->hasPages())<div class="mt-4">{{ $components->links() }}</div>@endif
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const calculation = document.getElementById('calculation_type');
    const label = document.getElementById('amount_label');
    const updateAmountLabel = () => {
        label.textContent = calculation.value === 'percentage' ? 'Percentage of Basic Salary' : 'Fixed Amount';
    };
    calculation.addEventListener('change', updateAmountLabel);
    updateAmountLabel();
});
</script>
@endsection
