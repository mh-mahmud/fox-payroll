@extends('layouts.master')

@section('content')
<style>
.assets-page .table td,.assets-page .table th { font-size:13px; white-space:nowrap; }
.assets-page .table th { color:#718096; background:#f3f4f6; font-size:12px; text-transform:uppercase; }
.assets-page .page-title { color:#172033!important; font-size:24px!important; }
.assets-page .modal-title { color:#172033!important; }
.assets-page .asset-tabs { border-bottom:1px solid #e4e8ef; overflow-x:auto; }
.assets-page .asset-tabs a { display:inline-flex; align-items:center; gap:6px; padding:11px 12px; color:#637083; border-bottom:2px solid transparent; text-decoration:none; white-space:nowrap; }
.assets-page .asset-tabs a.active { color:#228b59; border-color:#49ad78; font-weight:700; }
.assets-page .asset-name { min-width:190px; white-space:normal; }
.assets-page .asset-name small { display:block; color:#718096; }
.assets-page .asset-actions { display:flex; justify-content:flex-end; gap:2px; }
.assets-page .asset-actions .btn { width:30px; height:30px; padding:0; }
.assets-page .asset-actions .asset-action-assign,
.assets-page .asset-actions .asset-action-maintenance { border:1px solid; }
.assets-page .asset-actions .asset-action-assign { background:#e9efff!important; border-color:#c3d0ff!important; }
.assets-page .asset-actions .asset-action-maintenance { background:#fff5df!important; border-color:#f0d99c!important; }
.assets-page .asset-actions .asset-action-assign i,
.assets-page .asset-actions .asset-action-maintenance i { font-size:15px; }
.assets-page .asset-modal .modal-content { border:0; border-radius:12px; box-shadow:0 12px 45px rgba(18,30,50,.22); }
.assets-page .asset-modal .modal-header { margin:0 24px; padding:20px 0 14px; border-bottom:1px solid #e5e7eb; }
.assets-page .asset-modal .modal-body { padding:18px 24px; }
.assets-page .asset-modal .modal-footer { margin:0 24px; padding:14px 0 20px; border-top:1px solid #e5e7eb; }
.assets-page .status-badge { border:1px solid transparent; }
.assets-page .status-available { color:#21834b; background:#edf9f0; border-color:#c8ecd1; }
.assets-page .status-assigned { color:#4655db; background:#f0f1ff; border-color:#d8dbff; }
.assets-page .status-under-maintenance { color:#986a0b; background:#fff8e7; border-color:#f4e3b2; }
.assets-page .status-disposed { color:#a03c3c; background:#fff0f0; border-color:#f1d0d0; }
@media(max-width:767px){.assets-page .toolbar-actions{width:100%; overflow-x:auto;}.assets-page .toolbar-actions .btn{flex:none;}}
</style>

<div class="toolbar py-2" id="kt_toolbar">
    <div class="container-fluid">
        <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-1">
            <li class="breadcrumb-item text-muted"><a href="{{ route('dashboard') }}" class="text-muted text-hover-primary">Dashboard</a></li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-muted">Asset Management</li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-dark">Assets</li>
        </ul>
    </div>
</div>

<div class="container-fluid py-3 assets-page">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div><h1 class="page-title fw-bold my-1">Assets</h1><div class="text-muted fs-7">Track and manage company assets and their assignments.</div></div>
        <div class="d-flex gap-2 toolbar-actions">
            <a href="{{ route('assets.export', request()->except(['page', 'edit'])) }}" class="btn btn-light"><i class="bi bi-file-earmark-arrow-down me-1"></i>Export</a>
            <button type="button" class="btn btn-light" data-bs-toggle="modal" data-bs-target="#assetImportModal"><i class="bi bi-file-earmark-arrow-up me-1"></i>Import</button>
            <a href="{{ route('assets.dashboard') }}" class="btn btn-light"><i class="bi bi-bar-chart me-1"></i>Dashboard</a>
            <a href="{{ route('assets.depreciation') }}" class="btn btn-light"><i class="bi bi-graph-down me-1"></i>Depreciation Report</a>
            <button type="button" class="btn btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#assetModal"><i class="bi bi-plus-lg me-1"></i>Add Asset</button>
        </div>
    </div>

    <div class="card card-flush mb-4">
        <div class="card-body p-0">
            <form method="GET" action="{{ route('assets-list') }}" class="row g-2 align-items-center p-3">
                @if(!empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
                <div class="col-lg-3"><input type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-solid" placeholder="Search name, code, serial..."></div>
                <div class="col-sm-6 col-lg-2">
                    <select name="condition" class="form-select form-select-solid">
                        <option value="">All Conditions</option>
                        @foreach(\App\Models\Asset::CONDITIONS as $condition)<option value="{{ $condition }}" @selected(($filters['condition'] ?? '') === $condition)>{{ $condition }}</option>@endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <select name="asset_type_id" class="form-select form-select-solid">
                        <option value="">All Types</option>
                        @foreach($assetTypes as $type)<option value="{{ $type->id }}" @selected((int) ($filters['asset_type_id'] ?? 0) === $type->id)>{{ $type->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2"><input type="date" name="purchase_from" value="{{ $filters['purchase_from'] ?? '' }}" class="form-control form-control-solid" aria-label="Purchase date from"></div>
                <div class="col-sm-6 col-lg-2"><input type="date" name="purchase_to" value="{{ $filters['purchase_to'] ?? '' }}" class="form-control form-control-solid" aria-label="Purchase date to"></div>
                <div class="col-lg-1 d-grid"><button class="btn btn-light" type="submit"><i class="bi bi-funnel me-1"></i>Filter</button></div>
            </form>
            <div class="d-flex asset-tabs px-2">
                @foreach($counts as $label => $count)
                    <a class="{{ ($filters['status'] ?? null) === ($label === 'All' ? null : $label) ? 'active' : '' }}" href="{{ route('assets-list', array_filter(array_merge(request()->except(['page','status','edit']), ['status' => $label === 'All' ? null : $label]))) }}">
                        <i class="bi {{ $label === 'All' ? 'bi-grid' : ($label === 'Available' ? 'bi-check-circle' : ($label === 'Assigned' ? 'bi-person-check' : ($label === 'Under Maintenance' ? 'bi-wrench-adjustable' : 'bi-trash'))) }}"></i>{{ $label }} <span class="badge badge-light">{{ $count }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card card-flush">
        <div class="table-responsive">
            <table class="table align-middle table-row-dashed gy-3 mb-0">
                <thead><tr><th>#</th><th>Name</th><th>Assigned To</th><th>Asset Code</th><th>Status</th><th>Purchase Date</th><th>Purchase Cost</th><th>Location</th><th class="text-end">Actions</th></tr></thead>
                <tbody class="fw-semibold text-gray-800">
                    @forelse($assets as $asset)
                        <tr>
                            <td>{{ $assets->firstItem() + $loop->index }}</td>
                            <td class="asset-name"><strong>{{ $asset->name }}</strong><small>{{ $asset->assetType->name }}</small></td>
                            <td>
                                @if($asset->currentAssignment?->employee)
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="symbol symbol-30px symbol-circle">
                                            @if($asset->currentAssignment->employee->profile_image)
                                                <img src="{{ asset('storage/'.$asset->currentAssignment->employee->profile_image) }}" alt="{{ $asset->currentAssignment->employee->name }}">
                                            @else
                                                <span class="symbol-label bg-light-primary text-primary fw-bold">{{ strtoupper(substr($asset->currentAssignment->employee->name, 0, 1)) }}</span>
                                            @endif
                                        </span>
                                        <span><strong>{{ $asset->currentAssignment->employee->name }}</strong><small>{{ $asset->currentAssignment->employee->email }}</small></span>
                                    </div>
                                @else -
                                @endif
                            </td>
                            <td>{{ $asset->asset_code }}<small class="d-block text-muted">{{ $asset->serial_number }}</small></td>
                            <td><span class="badge status-badge status-{{ \Illuminate\Support\Str::slug($asset->status) }}">{{ $asset->status }}</span></td>
                            <td><i class="bi bi-calendar3 text-muted me-1"></i>{{ $asset->purchase_date->format('Y-m-d') }}</td>
                            <td class="fw-bold">৳ {{ number_format((float) $asset->purchase_cost, 2) }}</td>
                            <td>{{ $asset->location ?: '—' }}</td>
                            <td>
                                <div class="asset-actions">
                                    <a class="btn btn-icon btn-bg-light btn-sm" href="{{ route('assets.show', $asset) }}" title="View"><i class="bi bi-eye"></i></a>
                                    @if(!$asset->currentAssignment && !$asset->scheduled_maintenance_count)
                                        <a class="btn btn-icon btn-bg-light btn-sm" href="{{ route('assets-list', array_merge(request()->except('page'), ['edit' => $asset->id])) }}" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                    @endif
                                    @if($asset->status === 'Available')
                                        @if($asset->condition !== 'Damaged')
                                            <button class="btn btn-icon btn-bg-light btn-sm asset-action-assign" data-bs-toggle="modal" data-bs-target="#assignAssetModal" data-action="{{ route('assets.assign', $asset) }}" data-asset="{{ $asset->name }}" title="Assign asset" aria-label="Assign asset"><i class="bi bi-person-plus"></i></button>
                                        @else
                                            <button class="btn btn-icon btn-bg-light btn-sm asset-action-assign" disabled title="Damaged assets cannot be assigned" aria-label="Damaged assets cannot be assigned"><i class="bi bi-person-plus"></i></button>
                                        @endif
                                        <button type="button" class="btn btn-icon btn-bg-light btn-sm asset-action-maintenance" data-bs-toggle="modal" data-bs-target="#maintenanceModal" data-action="{{ route('assets.maintenance', $asset) }}" data-asset="{{ $asset->name }}" title="Schedule maintenance" aria-label="Schedule maintenance"><i class="bi bi-tools"></i></button>
                                    @elseif($asset->status === 'Assigned')
                                        <button class="btn btn-icon btn-bg-light btn-sm" data-bs-toggle="modal" data-bs-target="#returnAssetModal" data-action="{{ route('assets.return', $asset) }}" data-asset="{{ $asset->name }}" title="Return"><i class="bi bi-box-arrow-in-left"></i></button>
                                    @elseif($asset->status === 'Under Maintenance')
                                        <form method="POST" action="{{ route('assets.maintenance.complete', $asset) }}" onsubmit="return confirm('Mark maintenance for this asset as complete?')">
                                            @csrf @method('PATCH')<button class="btn btn-icon btn-bg-light btn-sm" title="Complete maintenance"><i class="bi bi-check2-circle"></i></button>
                                        </form>
                                    @endif
                                    <button type="button" class="btn btn-icon btn-bg-light btn-sm text-danger" data-bs-toggle="modal" data-bs-target="#deleteAssetModal" data-action="{{ route('assets.destroy', $asset) }}" data-asset="{{ $asset->name }}" title="Delete"><i class="bi bi-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-10">No assets found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3 pt-3">
            <span class="text-muted">Showing {{ $assets->firstItem() ?? 0 }} to {{ $assets->lastItem() ?? 0 }} of {{ $assets->total() }} results</span>
            {{ $assets->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

<div class="modal fade asset-modal" id="assetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><div class="modal-content">
        <form method="POST" enctype="multipart/form-data" action="{{ $editingAsset ? route('assets.update', $editingAsset) : route('assets.store') }}">
            @csrf @if($editingAsset) @method('PUT') @endif
            <input type="hidden" name="asset_modal" value="assetModal">
            <div class="modal-header"><h2 class="modal-title fs-4 fw-bold">{{ $editingAsset ? 'Edit Asset' : 'Add New Asset' }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label required fw-semibold">Name</label><input name="name" class="form-control form-control-solid" value="{{ old('name', $editingAsset?->name) }}" placeholder='e.g. MacBook Pro 14"' required></div>
                    <div class="col-md-6"><label class="form-label required fw-semibold">Asset Type</label><select name="asset_type_id" class="form-select form-select-solid" required><option value="">Select Asset Type</option>@foreach($assetTypes as $type)<option value="{{ $type->id }}" @selected((int) old('asset_type_id', $editingAsset?->asset_type_id) === $type->id)>{{ $type->name }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label required fw-semibold">Serial Number</label><input name="serial_number" class="form-control form-control-solid" value="{{ old('serial_number', $editingAsset?->serial_number) }}" placeholder="e.g. SN-2024-001234" required></div>
                    <div class="col-md-6"><label class="form-label required fw-semibold">Asset Code</label><input name="asset_code" class="form-control form-control-solid" value="{{ old('asset_code', $editingAsset?->asset_code) }}" placeholder="e.g. AST-001" required></div>
                    <div class="col-md-6"><label class="form-label required fw-semibold">Purchase Date</label><input name="purchase_date" type="date" class="form-control form-control-solid" value="{{ old('purchase_date', $editingAsset?->purchase_date?->format('Y-m-d')) }}" required></div>
                    <div class="col-md-6"><label class="form-label required fw-semibold">Purchase Cost</label><input name="purchase_cost" type="number" step="0.01" min="0" class="form-control form-control-solid" value="{{ old('purchase_cost', $editingAsset?->purchase_cost) }}" placeholder="e.g. 1500.00" required></div>
                    <div class="col-md-6"><label class="form-label required fw-semibold">Status</label><select name="status" class="form-select form-select-solid" required>@foreach(\App\Models\Asset::STATUSES as $status)<option value="{{ $status }}" @selected(old('status', $editingAsset?->status ?? 'Available') === $status)>{{ $status }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label required fw-semibold">Condition</label><select name="condition" class="form-select form-select-solid" required><option value="">Select Condition</option>@foreach(\App\Models\Asset::CONDITIONS as $condition)<option value="{{ $condition }}" @selected(old('condition', $editingAsset?->condition ?? 'Good') === $condition)>{{ $condition }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="form-label fw-semibold">Description</label><textarea name="description" rows="2" class="form-control form-control-solid" placeholder="Additional details about the asset">{{ old('description', $editingAsset?->description) }}</textarea></div>
                    <div class="col-md-6"><label class="form-label required fw-semibold">Location</label><input name="location" class="form-control form-control-solid" value="{{ old('location', $editingAsset?->location) }}" placeholder="e.g. Head Office - Floor 2" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Supplier</label><input name="supplier" class="form-control form-control-solid" value="{{ old('supplier', $editingAsset?->supplier) }}" placeholder="e.g. Dell Technologies"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Warranty Information</label><input name="warranty_information" class="form-control form-control-solid" value="{{ old('warranty_information', $editingAsset?->warranty_information) }}" placeholder="e.g. 2 Year On-site Warranty"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Warranty Expiry Date</label><input name="warranty_expiry_date" type="date" class="form-control form-control-solid" value="{{ old('warranty_expiry_date', $editingAsset?->warranty_expiry_date?->format('Y-m-d')) }}"></div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Images</label>
                        <input name="image" type="file" accept="image/jpeg,image/png,image/webp" class="form-control form-control-solid">
                        @if($editingAsset?->image_path)<small class="d-block mt-1"><a href="{{ route('assets.image', $editingAsset) }}" target="_blank" rel="noopener">View current image</a></small>@endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Documents</label>
                        <input name="document" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="form-control form-control-solid">
                        @if($editingAsset?->document_path)<small class="d-block mt-1"><a href="{{ route('assets.document', $editingAsset) }}" target="_blank" rel="noopener">View current document</a></small>@endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required fw-semibold">Depreciation Method</label>
                        <select name="depreciation_method" class="form-select form-select-solid" required>
                            <option value="">Select Depreciation Method</option>
                            @foreach(\App\Models\Asset::DEPRECIATION_METHODS as $method)
                                <option value="{{ $method }}" @selected(old('depreciation_method', $editingAsset?->depreciation_method ?? \App\Models\Asset::DEFAULT_DEPRECIATION_METHOD) === $method)>{{ $method }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label required fw-semibold">Useful Life (Years)</label><input name="useful_life_years" type="number" min="1" max="100" step="1" class="form-control form-control-solid" value="{{ old('useful_life_years', $editingAsset?->useful_life_years ?? \App\Models\Asset::DEFAULT_USEFUL_LIFE_YEARS) }}" required></div>
                    <div class="col-md-6"><label class="form-label required fw-semibold">Salvage Value</label><input name="salvage_value" type="number" min="0" step="0.01" class="form-control form-control-solid" value="{{ old('salvage_value', $editingAsset?->salvage_value ?? \App\Models\Asset::DEFAULT_SALVAGE_VALUE) }}" placeholder="e.g. 200.00" required></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success fw-bold">{{ $editingAsset ? 'Save Changes' : 'Save' }}</button></div>
        </form>
    </div></div>
</div>

<div class="modal fade asset-modal" id="assignAssetModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form method="POST" action="{{ old('asset_id') ? route('assets.assign', old('asset_id')) : '' }}">
        @csrf
        <input type="hidden" name="asset_modal" value="assignAssetModal"><input type="hidden" name="asset_id" value="{{ old('asset_id') }}"><input type="hidden" name="asset_name" value="{{ old('asset_name') }}">
        <div class="modal-header"><h2 class="modal-title fs-4 fw-bold">Assign Asset</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <p class="text-muted mb-4" data-asset-title>{{ old('asset_name') }}</p>
            <div class="mb-3">
                <label class="form-label required fw-semibold" for="assignDepartment">Department</label>
                <select id="assignDepartment" name="department_id" class="form-select form-select-solid" required>
                    <option value="">Select Department</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->id }}" @selected((int) old('department_id') === $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label required fw-semibold" for="assignEmployee">Employee</label>
                <select id="assignEmployee" name="employee_id" class="form-select form-select-solid" data-employees-url="{{ route('assets.department-employees', ['department' => '__DEPARTMENT_ID__']) }}" required disabled>
                    <option value="">Select a department first</option>
                </select>
                <div id="assignEmployeeStatus" class="form-text" aria-live="polite">Select a department to load its employees.</div>
            </div>
            <div class="mb-3"><label class="form-label required fw-semibold">Checkout Date</label><input type="date" name="checkout_date" value="{{ old('checkout_date', now()->format('Y-m-d')) }}" class="form-control form-control-solid" required></div>
            <div class="mb-3"><label class="form-label required fw-semibold">Expected Return Date</label><input type="date" name="expected_return_date" value="{{ old('expected_return_date') }}" class="form-control form-control-solid" required></div>
            <div class="mb-3"><label class="form-label required fw-semibold">Checkout Condition</label><select name="checkout_condition" class="form-select form-select-solid" required>@foreach(\App\Models\Asset::CONDITIONS as $condition)<option value="{{ $condition }}" @selected(old('checkout_condition', 'Good') === $condition)>{{ $condition }}</option>@endforeach</select></div>
            <div><label class="form-label">Notes</label><textarea name="checkout_notes" rows="3" class="form-control form-control-solid" placeholder="Assignment notes">{{ old('checkout_notes') }}</textarea></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success fw-bold">Save</button></div>
    </form>
</div></div></div>

<div class="modal fade asset-modal" id="returnAssetModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form method="POST" action="{{ old('asset_id') ? route('assets.return', old('asset_id')) : '' }}">
        @csrf
        <input type="hidden" name="asset_modal" value="returnAssetModal"><input type="hidden" name="asset_id" value="{{ old('asset_id') }}"><input type="hidden" name="asset_name" value="{{ old('asset_name') }}">
        <div class="modal-header"><h2 class="modal-title fs-4 fw-bold">Return Asset</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <p class="text-muted mb-4" data-asset-title>{{ old('asset_name') }}</p>
            <div class="mb-3"><label class="form-label required fw-semibold">Check-in Date</label><input type="date" name="checkin_date" value="{{ old('checkin_date', now()->format('Y-m-d')) }}" class="form-control form-control-solid" required></div>
            <div class="mb-3"><label class="form-label required fw-semibold">Check-in Condition</label><select name="checkin_condition" class="form-select form-select-solid" required>@foreach(\App\Models\Asset::CONDITIONS as $condition)<option value="{{ $condition }}" @selected(old('checkin_condition', 'Good') === $condition)>{{ $condition }}</option>@endforeach</select></div>
            <div><label class="form-label">Notes</label><textarea name="checkin_notes" rows="3" class="form-control form-control-solid" placeholder="Return notes">{{ old('checkin_notes') }}</textarea></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success fw-bold">Save</button></div>
    </form>
</div></div></div>

<div class="modal fade asset-modal" id="maintenanceModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form method="POST" action="{{ old('asset_id') ? route('assets.maintenance', old('asset_id')) : '' }}">
        @csrf
        <input type="hidden" name="asset_modal" value="maintenanceModal"><input type="hidden" name="asset_id" value="{{ old('asset_id') }}"><input type="hidden" name="asset_name" value="{{ old('asset_name') }}">
        <div class="modal-header"><h2 class="modal-title fs-4 fw-bold">Schedule Maintenance</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label required fw-semibold" for="maintenanceType">Maintenance Type</label><select id="maintenanceType" name="maintenance_type" class="form-select form-select-solid" required><option value="">Select Maintenance Type</option>@foreach(\App\Models\AssetMaintenance::TYPES as $type)<option value="{{ $type }}" @selected(old('maintenance_type') === $type)>{{ $type }}</option>@endforeach</select></div>
            <div class="mb-3"><label class="form-label required fw-semibold">Start Date</label><input type="date" name="start_date" value="{{ old('start_date', now()->format('Y-m-d')) }}" class="form-control form-control-solid" required></div>
            <div class="mb-3"><label class="form-label required fw-semibold">End Date</label><input type="date" name="end_date" value="{{ old('end_date') }}" class="form-control form-control-solid" required></div>
            <div class="mb-3"><label class="form-label required fw-semibold">Cost</label><input type="number" step="0.01" min="0" name="cost" value="{{ old('cost') }}" class="form-control form-control-solid" placeholder="e.g. 250.00" required></div>
            <div class="mb-3"><label class="form-label required fw-semibold">Details</label><textarea name="details" rows="3" class="form-control form-control-solid" placeholder="Describe the planned maintenance" required>{{ old('details') }}</textarea></div>
            <div><label class="form-label">Supplier</label><input name="supplier" value="{{ old('supplier') }}" class="form-control form-control-solid" placeholder="e.g. Service provider"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success fw-bold">Save</button></div>
    </form>
</div></div></div>

<div class="modal fade asset-modal" id="assetImportModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form method="POST" action="{{ route('assets.import') }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="asset_modal" value="assetImportModal">
        <div class="modal-header"><h2 class="modal-title fs-4 fw-bold">Import Assets</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <p class="text-muted">Upload a CSV with columns: Name, Asset Type, Serial Number, Asset Code, Purchase Date, Purchase Cost, Status, Condition, Location.</p>
            <input type="file" name="file" class="form-control form-control-solid" accept=".csv,text/csv" required>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success fw-bold">Import</button></div>
    </form>
</div></div></div>

<div class="modal fade asset-modal" id="deleteAssetModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form method="POST" action="">
        @csrf @method('DELETE')
        <div class="modal-header"><h2 class="modal-title fs-4 fw-bold">Delete asset</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body"><p class="mb-0">Are you sure you want to delete <strong data-asset-title></strong>? This action cannot be undone.</p></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger fw-bold">Delete</button></div>
    </form>
</div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const departmentSelect = document.getElementById('assignDepartment');
    const employeeSelect = document.getElementById('assignEmployee');
    const employeeStatus = document.getElementById('assignEmployeeStatus');
    let employeeRequestId = 0;
    const loadEmployeesByDepartment = async function (departmentId, selectedEmployeeId = '') {
        const requestId = ++employeeRequestId;
        const departmentName = departmentSelect.selectedOptions[0]?.textContent.trim() || 'the selected department';
        employeeSelect.replaceChildren(new Option(departmentId ? 'Loading employees...' : 'Select a department first', ''));
        employeeSelect.disabled = true;
        employeeStatus.textContent = departmentId
            ? `Loading employees for ${departmentName}...`
            : 'Select a department to load its employees.';
        if (!departmentId) return;

        try {
            const url = employeeSelect.dataset.employeesUrl.replace('__DEPARTMENT_ID__', encodeURIComponent(departmentId));
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error(`Employee request failed with status ${response.status}`);
            const employees = await response.json();
            if (requestId !== employeeRequestId || departmentSelect.value !== departmentId) return;

            employeeSelect.replaceChildren(new Option(employees.length ? 'Select Employee' : 'No employees in this department', ''));
            employees.forEach(function (employee) {
                const label = employee.employee_code
                    ? `${employee.name} · ${employee.employee_code}`
                    : employee.name;
                employeeSelect.add(new Option(label, employee.id));
            });
            employeeSelect.disabled = employees.length === 0;
            if (employees.some(function (employee) {
                return String(employee.id) === String(selectedEmployeeId);
            })) {
                employeeSelect.value = String(selectedEmployeeId);
            }
            employeeStatus.textContent = employees.length
                ? `${employees.length} employee${employees.length === 1 ? '' : 's'} in ${departmentName}.`
                : `No employees found in ${departmentName}.`;
        } catch (error) {
            if (requestId !== employeeRequestId) return;
            employeeSelect.replaceChildren(new Option('Unable to load employees. Try again by selecting the department.', ''));
            employeeStatus.textContent = `Unable to load employees for ${departmentName}. Please try again.`;
            console.error(error);
        }
    };
    departmentSelect.addEventListener('change', function () {
        loadEmployeesByDepartment(departmentSelect.value);
    });
    if (departmentSelect.value) {
        loadEmployeesByDepartment(departmentSelect.value, @json(old('employee_id', '')));
    }
    document.querySelectorAll('#assignAssetModal, #returnAssetModal, #maintenanceModal').forEach(function (modal) {
        modal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const form = modal.querySelector('form');
            if (!button) {
                return;
            }
            form.reset();
            if (modal.id === 'assignAssetModal') {
                loadEmployeesByDepartment(departmentSelect.value, @json(old('employee_id', '')));
            }
            form.action = button.dataset.action;
            const assetTitle = modal.querySelector('[data-asset-title]');
            if (assetTitle) assetTitle.textContent = button.dataset.asset;
            form.elements.asset_id.value = button.dataset.action.match(/\/assets-list\/(\d+)\//)?.[1] || '';
            form.elements.asset_name.value = button.dataset.asset;
        });
    });
    document.getElementById('deleteAssetModal').addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        if (!button) return;
        this.querySelector('form').action = button.dataset.action;
        this.querySelector('[data-asset-title]').textContent = button.dataset.asset;
    });
    const failedModalId = @json(old('asset_modal'));
    const modalId = failedModalId || @json($editingAsset ? 'assetModal' : null);
    const modalToShow = modalId && document.getElementById(modalId);
    if (modalToShow && window.bootstrap) bootstrap.Modal.getOrCreateInstance(modalToShow).show();
});
</script>
@endsection
