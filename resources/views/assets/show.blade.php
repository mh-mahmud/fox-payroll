@extends('layouts.master')

@section('content')
<style>
.asset-detail-page { color:#172033; font-size:14px; }
.asset-detail-page .asset-page-title { font-size:24px; color:#172033; }
.asset-detail-page .asset-summary-card,
.asset-detail-page .asset-panel,
.asset-detail-page .asset-tabs,
.asset-detail-page .current-assignment-card { border:1px solid #d5dbe5; border-radius:12px; box-shadow:0 2px 4px rgba(20,35,55,.08); }
.asset-detail-page .asset-summary-card { overflow:hidden; }
.asset-detail-page .asset-image-column { display:flex; flex-direction:column; align-items:center; justify-content:center; padding:24px; border-right:1px solid #d5dbe5; background:#fafbfd; }
.asset-detail-page .asset-image-frame { display:flex; width:100%; max-width:290px; height:245px; align-items:center; justify-content:center; border:1px solid #e6e9ef; border-radius:14px; background:#fff; box-shadow:0 3px 8px rgba(20,35,55,.1); }
.asset-detail-page .asset-image-frame img { display:block; width:100%; height:100%; border-radius:14px; object-fit:cover; }
.asset-detail-page .asset-image-placeholder { display:flex; width:70%; height:86%; align-items:center; justify-content:center; background:#2580c9; color:#fff; }
.asset-detail-page .asset-image-placeholder i { font-size:72px; }
.asset-detail-page .asset-summary-content { padding:26px; }
.asset-detail-page .asset-title { color:#172033; font-size:25px; }
.asset-detail-page .asset-stat { min-height:100px; height:100%; padding:15px; border:1px solid #d5dbe5; border-radius:12px; box-shadow:0 3px 7px rgba(20,35,55,.08); }
.asset-detail-page .asset-stat-label { display:flex; align-items:center; gap:7px; color:#45546a; font-size:13px; font-weight:600; }
.asset-detail-page .asset-stat-label i { color:#566982; font-size:14px; }
.asset-detail-page .asset-stat-value { margin-top:8px; font-size:15px; font-weight:700; color:#172033; overflow-wrap:anywhere; }
.asset-detail-page .row.g-3 > div:nth-child(1) .asset-stat { background:#edf5ff; border-color:#c8dcfb; }
.asset-detail-page .row.g-3 > div:nth-child(2) .asset-stat { background:#f1efff; border-color:#d6d0fb; }
.asset-detail-page .row.g-3 > div:nth-child(3) .asset-stat { background:#eaf8f1; border-color:#c6ead5; }
.asset-detail-page .row.g-3 > div:nth-child(4) .asset-stat { background:#fff6e6; border-color:#f1dfb6; }
.asset-detail-page .row.g-3 > div:nth-child(5) .asset-stat { background:#eaf7fa; border-color:#c6e7ed; }
.asset-detail-page .row.g-3 > div:nth-child(6) .asset-stat { background:#fff0ef; border-color:#f0d0ce; }
.asset-detail-page .asset-notes { border-top:1px solid #d5dbe5; color:#45546a; font-size:14px; line-height:1.55; }
.asset-detail-page .asset-tabs { display:flex; gap:5px; padding:4px; background:#fff; }
.asset-detail-page .asset-tabs a { display:flex; min-height:42px; flex:1; align-items:center; justify-content:center; gap:8px; padding:8px 12px; border-radius:9px; color:#45546a; font-size:14px; font-weight:700; text-decoration:none; white-space:nowrap; }
.asset-detail-page .asset-tabs a.active { color:#fff; background:#58b77e; }
.asset-detail-page .status-available { color:#21834b; background:#edf9f0; border:1px solid #c8ecd1; }
.asset-detail-page .status-assigned { color:#4655db; background:#f0f1ff; border:1px solid #d8dbff; }
.asset-detail-page .status-under-maintenance { color:#986a0b; background:#fff8e7; border:1px solid #f4e3b2; }
.asset-detail-page .status-disposed { color:#a03c3c; background:#fff0f0; border:1px solid #f1d0d0; }
.asset-detail-page .asset-panel { overflow:hidden; background:#fff; }
.asset-detail-page .asset-panel-header { padding:20px 24px 16px; border-bottom:1px solid #d5dbe5; }
.asset-detail-page .asset-panel-header h2 { margin:0; color:#172033; font-size:18px; font-weight:700; }
.asset-detail-page .asset-panel-header p { margin:6px 0 0; color:#536176; font-size:13px; }
.asset-detail-page .asset-data-table { margin:0; }
.asset-detail-page .asset-data-table thead th { padding:14px 16px; border-bottom:2px solid #d8dee8; background:#edf1f6; color:#344256; font-size:13px; font-weight:700; white-space:nowrap; }
.asset-detail-page .asset-data-table tbody td { padding:15px 16px; border-bottom:1px solid #e5e9f0; color:#263448; font-size:14px; }
.asset-detail-page .asset-data-table tbody tr:nth-child(even) { background:#f8fafc; }
.asset-detail-page .asset-data-table tbody tr:hover { background:#eef5ff; }
.asset-detail-page .asset-data-table tbody tr:last-child td { border-bottom:0; }
.asset-detail-page .asset-data-table small { color:#64748b!important; font-size:12px; }
.asset-detail-page .current-assignment-card { overflow:hidden; border-color:#8bb7ff; background:#f6f9ff; }
.asset-detail-page .current-assignment-header { padding:17px 20px; border-bottom:1px solid #b8d2ff; color:#304bc6; font-size:15px; font-weight:700; }
.asset-detail-page .current-assignment-body { padding:20px; font-size:14px; }
.asset-detail-page .employee-avatar { display:flex; width:46px; height:46px; flex:0 0 46px; align-items:center; justify-content:center; overflow:hidden; border:2px solid #fff; border-radius:50%; background:#e9efff; color:#304bc6; font-weight:700; box-shadow:0 1px 3px rgba(20,35,55,.18); }
.asset-detail-page .employee-avatar img { width:100%; height:100%; object-fit:cover; }
.asset-detail-page .depreciation-overview { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; padding:20px; border-bottom:1px solid #d5dbe5; }
.asset-detail-page .depreciation-stat { min-width:0; min-height:82px; padding:14px; border:1px solid #c8dcfb; border-radius:11px; background:#edf5ff; }
.asset-detail-page .depreciation-stat:nth-child(2) { border-color:#c6ead5; background:#eaf8f1; }
.asset-detail-page .depreciation-stat:nth-child(3) { border-color:#f1dfb6; background:#fff6e6; }
.asset-detail-page .depreciation-stat:nth-child(4) { border-color:#f0d0ce; background:#fff0ef; }
.asset-detail-page .depreciation-stat small { display:block; color:#45546a; font-size:13px; font-weight:600; }
.asset-detail-page .depreciation-stat strong { display:block; margin-top:7px; font-size:16px; overflow-wrap:anywhere; }
.asset-detail-page .depreciation-cards { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px; padding:20px; }
.asset-detail-page .depreciation-card { min-height:96px; padding:15px; border:1px solid #c8dcfb; border-radius:11px; background:#edf5ff; box-shadow:0 3px 7px rgba(20,35,55,.07); }
.asset-detail-page .depreciation-card:nth-child(2) { border-color:#d6d0fb; background:#f1efff; }
.asset-detail-page .depreciation-card:nth-child(3) { border-color:#c6ead5; background:#eaf8f1; }
.asset-detail-page .depreciation-card:nth-child(4) { border-color:#f1dfb6; background:#fff6e6; }
.asset-detail-page .depreciation-card:nth-child(5) { border-color:#c6e7ed; background:#eaf7fa; }
.asset-detail-page .depreciation-card:nth-child(6) { border-color:#f0d0ce; background:#fff0ef; }
.asset-detail-page .depreciation-card small { display:block; color:#45546a; font-size:13px; font-weight:600; }
.asset-detail-page .depreciation-card strong { display:block; margin-top:8px; font-size:16px; }
.asset-detail-page .asset-progress { height:11px; overflow:hidden; border-radius:8px; background:#e5eaf0; }
.asset-detail-page .asset-progress-bar { height:100%; border-radius:8px; background:#58b77e; }
.asset-detail-page .documents-empty { min-height:190px; display:flex; flex-direction:column; align-items:center; justify-content:center; color:#8a94a5; }
.asset-detail-page .documents-empty i { font-size:32px; color:#c7ced9; }
@media(max-width:1199px) {
    .asset-detail-page .asset-image-column { border-right:0; border-bottom:1px solid #d5dbe5; }
}
@media(max-width:767px) {
    .asset-detail-page .asset-summary-content { padding:18px; }
    .asset-detail-page .asset-tabs { overflow-x:auto; }
    .asset-detail-page .asset-tabs a { flex:0 0 auto; }
    .asset-detail-page .depreciation-overview { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .asset-detail-page .depreciation-cards { grid-template-columns:repeat(2,minmax(0,1fr)); }
}
</style>

@php
    $tabs = [
        'assignments' => ['Assignments', 'bi-person'],
        'maintenance' => ['Maintenance', 'bi-wrench'],
        'depreciation' => ['Depreciation', 'bi-graph-down'],
        'documents' => ['Documents', 'bi-file-earmark-text'],
    ];
    $currentAssignment = $asset->currentAssignment;
    $money = fn ($amount) => '৳ '.number_format((float) $amount, 2);
@endphp

<div class="toolbar py-2" id="kt_toolbar">
    <div class="container-fluid">
        <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-1">
            <li class="breadcrumb-item text-muted"><a href="{{ route('dashboard') }}" class="text-muted text-hover-primary">Dashboard</a></li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-muted">Asset Management</li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-muted"><a href="{{ route('assets-list') }}" class="text-muted text-hover-primary">Assets</a></li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-dark">{{ $asset->name }}</li>
        </ul>
    </div>
</div>

<div class="container-fluid py-3 asset-detail-page">
    <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="asset-page-title fw-bold my-1">Asset Details</h1>
            <div class="text-muted fs-7">Full specs, current assignment, maintenance logs, and financial depreciation.</div>
        </div>
        <a href="{{ route('assets-list') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>

    <section class="card asset-summary-card mb-4">
        <div class="row g-0">
            <div class="col-xl-3 asset-image-column">
                <div class="asset-image-frame">
                    @if($asset->image_path)
                        <img src="{{ route('assets.image', $asset) }}" alt="{{ $asset->name }}" class="w-100 h-100 object-fit-cover">
                    @else
                        <div class="asset-image-placeholder" role="img" aria-label="Asset image unavailable"><i class="bi bi-box-seam"></i></div>
                    @endif
                </div>
                <div class="d-flex gap-2 mt-3">
                    <span class="badge rounded-pill status-{{ \Illuminate\Support\Str::slug($asset->status) }}">{{ $asset->status }}</span>
                    <span class="badge rounded-pill badge-light-success">{{ $asset->condition }}</span>
                </div>
            </div>
            <div class="col-xl-9">
                <div class="asset-summary-content">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-3 border-bottom">
                        <div>
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <h2 class="asset-title fw-bold mb-0">{{ $asset->name }}</h2>
                                <span class="badge badge-light border">{{ $asset->asset_code }}</span>
                            </div>
                            <div class="text-muted mt-1">
                                <i class="bi bi-box-seam me-1"></i>{{ $asset->assetType->name }}
                                <span class="mx-2">•</span>
                                <i class="bi bi-geo-alt me-1"></i>{{ $asset->location ?: 'No location set' }}
                            </div>
                        </div>
                        <div class="text-xl-end">
                            <small class="text-muted d-block">Original Cost</small>
                            <strong class="fs-4">{{ $money($originalCost) }}</strong>
                        </div>
                    </div>

                    <div class="row g-3 py-3">
                        <div class="col-6 col-md-4 col-xxl-2">
                            <div class="asset-stat"><div class="asset-stat-label"><i class="bi bi-hash"></i>Serial Number</div><div class="asset-stat-value">{{ $asset->serial_number }}</div></div>
                        </div>
                        <div class="col-6 col-md-4 col-xxl-2">
                            <div class="asset-stat"><div class="asset-stat-label"><i class="bi bi-calendar3"></i>Purchase Date</div><div class="asset-stat-value">{{ $asset->purchase_date->format('Y-m-d') }}</div></div>
                        </div>
                        <div class="col-6 col-md-4 col-xxl-2">
                            <div class="asset-stat"><div class="asset-stat-label"><i class="bi bi-shield-check"></i>Warranty</div><div class="asset-stat-value">{{ $asset->warranty_expiry_date?->format('Y-m-d') ?? 'Not recorded' }}</div></div>
                        </div>
                        <div class="col-6 col-md-4 col-xxl-2">
                            <div class="asset-stat"><div class="asset-stat-label"><i class="bi bi-clock"></i>Useful Life</div><div class="asset-stat-value">{{ $usefulLifeYears }} {{ \Illuminate\Support\Str::plural('Year', $usefulLifeYears) }}</div></div>
                        </div>
                        <div class="col-6 col-md-4 col-xxl-2">
                            <div class="asset-stat"><div class="asset-stat-label"><i class="bi bi-currency-dollar"></i>Salvage Value</div><div class="asset-stat-value">{{ $money($salvageValue) }}</div></div>
                        </div>
                        <div class="col-6 col-md-4 col-xxl-2">
                            <div class="asset-stat"><div class="asset-stat-label"><i class="bi bi-graph-down"></i>Depreciation Method</div><div class="asset-stat-value">{{ $asset->depreciation_method }}</div></div>
                        </div>
                    </div>

                    <div class="asset-notes pt-3">
                        <strong class="text-gray-800">Notes:</strong>
                        <div>{{ $asset->description ?: 'No description recorded.' }}</div>
                        @if($asset->supplier)<div class="text-muted mt-1">Supplier: {{ $asset->supplier }}</div>@endif
                        @if($asset->warranty_information)<div class="text-muted mt-1">Warranty: {{ $asset->warranty_information }}</div>@endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="row g-4 align-items-start">
        <div class="col-xl-8">
            <nav class="asset-tabs mb-3" aria-label="Asset detail sections">
                @foreach($tabs as $tabKey => [$tabLabel, $tabIcon])
                    <a href="{{ route('assets.show', ['asset' => $asset, 'tab' => $tabKey]) }}" class="{{ $activeTab === $tabKey ? 'active' : '' }}" @if($activeTab === $tabKey) aria-current="page" @endif>
                        <i class="bi {{ $tabIcon }}"></i>{{ $tabLabel }}
                    </a>
                @endforeach
            </nav>

            @if($activeTab === 'assignments')
                <section class="asset-panel">
                    <div class="asset-panel-header">
                        <h2>Assignment History</h2>
                        <p>Complete history of employees who have been assigned this asset.</p>
                    </div>
                    <div class="table-responsive">
                        <table class="table asset-data-table align-middle mb-0">
                            <thead><tr><th>Employee</th><th>Check-Out</th><th>Return Date</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse($asset->assignments->sortByDesc('checkout_date') as $assignment)
                                    <tr>
                                        <td>
                                            <strong>{{ $assignment->employee?->name ?? 'Employee removed' }}</strong>
                                            @if($assignment->employee?->email)<small class="d-block text-muted">{{ $assignment->employee->email }}</small>@endif
                                        </td>
                                        <td><i class="bi bi-calendar3 text-muted me-1"></i>{{ $assignment->checkout_date->format('Y-m-d') }}</td>
                                        <td>{{ $assignment->checkin_date?->format('Y-m-d') ?? '—' }}</td>
                                        <td><span class="badge {{ $assignment->checkin_date ? 'badge-light-success' : 'badge-light-primary' }}">{{ $assignment->checkin_date ? 'Returned' : 'Assigned' }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-8">No assignment history.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @elseif($activeTab === 'maintenance')
                <section class="asset-panel">
                    <div class="asset-panel-header">
                        <h2>Maintenance History</h2>
                        <p>Scheduled and past repairs or servicing for this asset.</p>
                    </div>
                    <div class="table-responsive">
                        <table class="table asset-data-table align-middle mb-0">
                            <thead><tr><th>Type</th><th>Dates</th><th>Status</th><th>Cost</th></tr></thead>
                            <tbody>
                                @forelse($asset->maintenances->sortByDesc('start_date') as $maintenance)
                                    <tr>
                                        <td><strong>{{ $maintenance->maintenance_type }}</strong><small class="d-block text-muted">{{ $maintenance->details }}</small></td>
                                        <td><i class="bi bi-calendar3 text-muted me-1"></i>{{ $maintenance->start_date->format('Y-m-d') }}<small class="d-block text-muted">To: {{ $maintenance->end_date->format('Y-m-d') }}</small></td>
                                        <td><span class="badge {{ $maintenance->status === 'Completed' ? 'badge-light-success' : 'badge-light-primary' }}">{{ $maintenance->status }}</span></td>
                                        <td class="fw-bold">{{ $money($maintenance->cost) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-8">No maintenance scheduled.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @elseif($activeTab === 'depreciation')
                <section class="asset-panel">
                    <div class="asset-panel-header">
                        <h2>Depreciation Analytics</h2>
                        <p>Estimated asset valuation over time.</p>
                    </div>
                    <div class="depreciation-overview">
                        <div class="depreciation-stat"><small>Depreciation Method</small><strong>{{ $asset->depreciation_method }}</strong></div>
                        <div class="depreciation-stat"><small>Current Value</small><strong class="text-success">{{ $money($currentValue) }}</strong></div>
                        <div class="depreciation-stat"><small>Salvage Value</small><strong>{{ $money($salvageValue) }}</strong></div>
                        <div class="depreciation-stat"><small>Total Depreciated</small><strong class="text-danger">{{ number_format($depreciationPercentage, 1) }}%</strong></div>
                    </div>
                    <div class="px-3 px-md-4 pt-3">
                        <div class="d-flex justify-content-between small mb-2"><span class="text-muted">Asset Life Consumed</span><strong>{{ number_format($lifeConsumedPercentage, 1) }}%</strong></div>
                        <div class="asset-progress"><div class="asset-progress-bar" style="width:{{ min(100, max(0, $lifeConsumedPercentage)) }}%"></div></div>
                    </div>
                    <div class="depreciation-cards">
                        <div class="depreciation-card"><small>Original Purchase Cost</small><strong>{{ $money($originalCost) }}</strong></div>
                        <div class="depreciation-card"><small>Total Depreciable Amount</small><strong>{{ $money($depreciableAmount) }}</strong></div>
                        <div class="depreciation-card"><small>Useful Life Expectancy</small><strong>{{ $usefulLifeMonths }} Months <small class="d-inline">({{ $usefulLifeYears }} Years)</small></strong></div>
                        <div class="depreciation-card"><small>Annual Depreciation</small><strong>{{ $money($annualDepreciation) }}</strong></div>
                        <div class="depreciation-card"><small>Monthly Depreciation</small><strong>{{ $money($monthlyDepreciation) }}</strong></div>
                        <div class="depreciation-card"><small>Accumulated Depreciation</small><strong class="text-danger">{{ $money($accumulatedDepreciation) }}</strong></div>
                    </div>
                </section>
            @else
                <section class="asset-panel">
                    <div class="asset-panel-header">
                        <h2>Attached Documents</h2>
                        <p>Invoices, manuals, or warranty documentation.</p>
                    </div>
                    @if($asset->document_path)
                        <div class="p-4">
                            <a class="btn btn-light-primary" href="{{ route('assets.document', $asset) }}" target="_blank" rel="noopener">
                                <i class="bi bi-file-earmark-text me-2"></i>View attached document
                            </a>
                        </div>
                    @else
                        <div class="documents-empty"><i class="bi bi-file-earmark-text"></i><div class="mt-2">No documents attached</div></div>
                    @endif
                </section>
            @endif
        </div>

        <aside class="col-xl-4">
            <section class="current-assignment-card">
                <div class="current-assignment-header"><i class="bi bi-person me-2"></i>Currently Assigned</div>
                <div class="current-assignment-body">
                    @if($currentAssignment?->employee)
                        <div class="d-flex align-items-center gap-3 pb-3 border-bottom">
                            <span class="employee-avatar">
                                @if($currentAssignment->employee->profile_image)
                                    <img src="{{ asset('storage/'.$currentAssignment->employee->profile_image) }}" alt="{{ $currentAssignment->employee->name }}">
                                @else
                                    {{ strtoupper(substr($currentAssignment->employee->name, 0, 1)) }}
                                @endif
                            </span>
                            <span><strong>{{ $currentAssignment->employee->name }}</strong><small class="d-block text-muted">{{ $currentAssignment->employee->email ?: 'No email recorded' }}</small></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center gap-2 py-2 small">
                            <span class="text-muted">Checkout Date:</span>
                            <strong><i class="bi bi-calendar3 text-muted me-1"></i>{{ $currentAssignment->checkout_date->format('Y-m-d') }}</strong>
                        </div>
                        @if($currentAssignment->checkout_notes)
                            <div class="text-muted small fst-italic">“{{ $currentAssignment->checkout_notes }}”</div>
                        @endif
                    @else
                        <div class="text-center text-muted py-4">This asset is not currently assigned.</div>
                    @endif
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
