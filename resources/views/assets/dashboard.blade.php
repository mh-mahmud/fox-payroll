@extends('layouts.master')

@section('content')
<style>
.asset-dashboard-page { color:#172033; font-size:14px; }
.asset-dashboard-page .dashboard-title { color:#172033; font-size:24px; }
.asset-dashboard-page .dashboard-card { overflow:hidden; border:1px solid #d8dee8; border-radius:12px; background:#fff; box-shadow:0 2px 6px rgba(20,35,55,.07); }
.asset-dashboard-page .dashboard-card-header { display:flex; align-items:center; justify-content:space-between; gap:12px; min-height:48px; padding:13px 17px; border-bottom:1px solid #d8dee8; color:#263448; font-size:14px; font-weight:700; }
.asset-dashboard-page .dashboard-card-header i { color:#47aa75; font-size:15px; }
.asset-dashboard-page .summary-card { display:flex; min-height:104px; align-items:center; justify-content:space-between; padding:16px; border:1px solid; border-radius:12px; box-shadow:0 3px 8px rgba(20,35,55,.07); }
.asset-dashboard-page .summary-label { color:#45546a; font-size:14px; font-weight:600; }
.asset-dashboard-page .summary-value { margin-top:5px; color:#172033; font-size:25px; font-weight:800; line-height:1.1; }
.asset-dashboard-page .summary-caption { margin-top:5px; color:#566982; font-size:12px; }
.asset-dashboard-page .summary-icon { display:flex; width:48px; height:48px; flex:0 0 48px; align-items:center; justify-content:center; border-radius:14px; font-size:21px; }
.asset-dashboard-page .summary-total { background:#f3f6fa; border-color:#dbe1e9; }
.asset-dashboard-page .summary-total .summary-icon { color:#556476; background:#e4e9f0; }
.asset-dashboard-page .summary-available { background:#ecf9f1; border-color:#caebd7; }
.asset-dashboard-page .summary-available .summary-icon { color:#23864c; background:#d8f3e2; }
.asset-dashboard-page .summary-assigned { background:#eff3ff; border-color:#d5ddff; }
.asset-dashboard-page .summary-assigned .summary-icon { color:#3e58dc; background:#dfe6ff; }
.asset-dashboard-page .summary-maintenance { background:#fff8e9; border-color:#f3e3bc; }
.asset-dashboard-page .summary-maintenance .summary-icon { color:#b27408; background:#ffefc9; }
.asset-dashboard-page .summary-disposed { background:#fff0f0; border-color:#f1d1d1; }
.asset-dashboard-page .summary-disposed .summary-icon { color:#c14848; background:#ffdddd; }
.asset-dashboard-page .status-chart-content { display:flex; min-height:178px; align-items:center; justify-content:center; gap:28px; padding:18px; }
.asset-dashboard-page .status-donut { display:flex; width:138px; height:138px; flex:0 0 138px; align-items:center; justify-content:center; border-radius:50%; }
.asset-dashboard-page .status-donut-center { display:flex; width:92px; height:92px; flex-direction:column; align-items:center; justify-content:center; border-radius:50%; background:#fff; box-shadow:0 1px 5px rgba(20,35,55,.08); }
.asset-dashboard-page .status-donut-center strong { color:#172033; font-size:22px; }
.asset-dashboard-page .status-donut-center span { color:#64748b; font-size:11px; }
.asset-dashboard-page .status-legend { width:100%; max-width:245px; }
.asset-dashboard-page .status-legend-row { display:grid; grid-template-columns:12px 1fr auto auto; align-items:center; gap:8px; padding:5px 0; color:#344256; font-size:12px; }
.asset-dashboard-page .legend-dot { width:9px; height:9px; border-radius:50%; }
.asset-dashboard-page .status-percent { min-width:36px; color:#718096; text-align:right; }
.asset-dashboard-page .type-chart { display:flex; min-height:182px; align-items:flex-end; gap:12px; padding:18px 18px 10px; }
.asset-dashboard-page .type-chart-item { display:flex; min-width:0; flex:1; flex-direction:column; align-items:center; justify-content:flex-end; height:146px; }
.asset-dashboard-page .type-chart-count { margin-bottom:5px; color:#566982; font-size:11px; font-weight:600; }
.asset-dashboard-page .type-chart-track { display:flex; width:100%; height:104px; align-items:flex-end; justify-content:center; border-bottom:1px solid #cbd4df; background:repeating-linear-gradient(to top,transparent 0,transparent 24px,#e9edf2 25px,#e9edf2 26px); }
.asset-dashboard-page .type-chart-bar { width:min(48px,72%); min-height:3px; border-radius:5px 5px 0 0; }
.asset-dashboard-page .type-chart-label { width:100%; margin-top:7px; overflow:hidden; color:#566176; font-size:11px; text-align:center; text-overflow:ellipsis; white-space:nowrap; }
.asset-dashboard-page .dashboard-list { padding:7px 16px; }
.asset-dashboard-page .dashboard-list-row { display:flex; min-height:48px; align-items:center; gap:10px; padding:8px 0; border-bottom:1px solid #edf0f4; }
.asset-dashboard-page .dashboard-list-row:last-child { border-bottom:0; }
.asset-dashboard-page .list-avatar { display:flex; width:34px; height:34px; flex:0 0 34px; align-items:center; justify-content:center; overflow:hidden; border:1px solid #dce5f1; border-radius:50%; background:#eff5ff; color:#4058be; font-size:12px; font-weight:700; }
.asset-dashboard-page .list-avatar img { width:100%; height:100%; object-fit:cover; }
.asset-dashboard-page .list-primary { color:#263448; font-size:12px; font-weight:700; }
.asset-dashboard-page .list-secondary { color:#718096; font-size:11px; }
.asset-dashboard-page .list-meta { margin-left:auto; text-align:right; white-space:nowrap; }
.asset-dashboard-page .list-meta small { display:block; margin-top:3px; color:#718096; font-size:10px; }
.asset-dashboard-page .small-link { color:#28955b; font-size:11px; font-weight:600; text-decoration:none; white-space:nowrap; }
.asset-dashboard-page .small-link:hover { color:#167642; text-decoration:underline; }
.asset-dashboard-page .asset-value-chart { padding:14px 16px 8px; }
.asset-dashboard-page .asset-value-chart svg { display:block; width:100%; height:auto; overflow:visible; }
.asset-dashboard-page .asset-value-chart text { fill:#566176; font-family:inherit; font-size:11px; }
.asset-dashboard-page .depreciation-summary-card { min-height:92px; padding:14px 16px; border:1px solid; border-radius:11px; }
.asset-dashboard-page .depreciation-summary-card small { display:block; font-size:11px; font-weight:600; }
.asset-dashboard-page .depreciation-summary-card strong { display:block; margin-top:7px; color:#172033; font-size:17px; letter-spacing:.2px; }
.asset-dashboard-page .depreciation-purchase { border-color:#c8dcfb; background:#edf5ff; color:#4264cb; }
.asset-dashboard-page .depreciation-accumulated { border-color:#f0d0ce; background:#fff0ef; color:#d64b45; }
.asset-dashboard-page .depreciation-book { border-color:#c6ead5; background:#eaf8f1; color:#269254; }
.asset-dashboard-page .depreciation-monthly { border-color:#e4d3ff; background:#f6efff; color:#8d54cb; }
.asset-dashboard-page .recent-assets-table thead th { padding:12px 13px; border-bottom:2px solid #d8dee8; background:#edf1f6; color:#344256; font-size:12px; font-weight:700; white-space:nowrap; }
.asset-dashboard-page .recent-assets-table tbody td { padding:12px 13px; border-bottom:1px solid #e8ecf1; color:#263448; font-size:12px; vertical-align:middle; }
.asset-dashboard-page .recent-assets-table tbody tr:nth-child(even) { background:#f8fafc; }
.asset-dashboard-page .recent-assets-table tbody tr:hover { background:#eef5ff; }
.asset-dashboard-page .recent-assets-table tbody tr:last-child td { border-bottom:0; }
.asset-dashboard-page .recent-assets-table small { color:#64748b!important; font-size:11px; }
.asset-dashboard-page .status-pill { display:inline-block; padding:4px 8px; border:1px solid; border-radius:12px; font-size:10px; font-weight:600; white-space:nowrap; }
.asset-dashboard-page .status-available { color:#21834b; border-color:#c8ecd1; background:#edf9f0; }
.asset-dashboard-page .status-assigned { color:#4655db; border-color:#d8dbff; background:#f0f1ff; }
.asset-dashboard-page .status-under-maintenance { color:#986a0b; border-color:#f4e3b2; background:#fff8e7; }
.asset-dashboard-page .status-disposed { color:#a03c3c; border-color:#f1d0d0; background:#fff0f0; }
@media(max-width:1199px) {
    .asset-dashboard-page .status-chart-content { gap:16px; }
}
@media(max-width:767px) {
    .asset-dashboard-page .status-chart-content { flex-direction:column; }
    .asset-dashboard-page .type-chart { gap:5px; padding-right:8px; padding-left:8px; }
    .asset-dashboard-page .asset-value-chart { overflow-x:auto; }
    .asset-dashboard-page .asset-value-chart svg { min-width:720px; }
}
</style>

@php
    $statuses = [
        'Available' => ['color' => '#59b97d', 'icon' => 'bi-check-circle'],
        'Assigned' => ['color' => '#3f7df1', 'icon' => 'bi-person-check'],
        'Under Maintenance' => ['color' => '#f2a329', 'icon' => 'bi-wrench'],
        'Disposed' => ['color' => '#f04444', 'icon' => 'bi-trash'],
    ];
    $availableEnd = $statusPercentages['Available'];
    $assignedEnd = $availableEnd + $statusPercentages['Assigned'];
    $maintenanceEnd = $assignedEnd + $statusPercentages['Under Maintenance'];
    $donutStyle = $totalCount
        ? "conic-gradient(#59b97d 0% {$availableEnd}%, #3f7df1 {$availableEnd}% {$assignedEnd}%, #f2a329 {$assignedEnd}% {$maintenanceEnd}%, #f04444 {$maintenanceEnd}% 100%)"
        : 'conic-gradient(#e9eef4 0% 100%)';
    $typeColors = ['#5bb980', '#4685f4', '#f2a329', '#ef4f4f', '#6576e8', '#9b5de5'];
    $chartLeft = 72;
    $chartRight = 940;
    $chartTop = 18;
    $chartBottom = 174;
    $chartMax = max(1, (float) $assetValueHistory->max('value'));
    $chartPoints = $assetValueHistory->values()->map(function ($point, $index) use ($chartLeft, $chartRight, $chartTop, $chartBottom, $chartMax, $assetValueHistory) {
        $x = $chartLeft + ($chartRight - $chartLeft) * $index / max(1, $assetValueHistory->count() - 1);
        $y = $chartBottom - ((float) $point['value'] / $chartMax) * ($chartBottom - $chartTop);
        return ['x' => round($x, 1), 'y' => round($y, 1), 'label' => $point['label'], 'value' => $point['value']];
    });
    $linePath = '';
    foreach ($chartPoints as $index => $point) {
        $linePath .= ($index === 0 ? 'M' : ' L').$point['x'].' '.$point['y'];
    }
    $firstPoint = $chartPoints->first() ?? ['x' => $chartLeft, 'y' => $chartBottom];
    $lastPoint = $chartPoints->last() ?? ['x' => $chartRight, 'y' => $chartBottom];
    $areaPath = 'M'.$firstPoint['x'].' '.$chartBottom.' L'.$firstPoint['x'].' '.$firstPoint['y']
        .substr($linePath, strlen('M'.$firstPoint['x'].' '.$firstPoint['y']))
        .' L'.$lastPoint['x'].' '.$chartBottom.' Z';
@endphp

<div class="toolbar py-2" id="kt_toolbar">
    <div class="container-fluid">
        <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-1">
            <li class="breadcrumb-item text-muted"><a href="{{ route('dashboard') }}" class="text-muted text-hover-primary">Dashboard</a></li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-muted">Asset Management</li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-dark">Asset Dashboard</li>
        </ul>
    </div>
</div>

<div class="container-fluid py-3 asset-dashboard-page">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div><h1 class="dashboard-title fw-bold my-1">Asset Dashboard</h1><div class="text-muted">Overview of all company assets and their status.</div></div>
        <div class="d-flex gap-2">
            <a href="{{ route('assets-list') }}" class="btn btn-light"><i class="bi bi-list-ul me-1"></i>Asset List</a>
            <a href="{{ route('assets.depreciation') }}" class="btn btn-light"><i class="bi bi-graph-down me-1"></i>Depreciation Report</a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl">
            <div class="summary-card summary-total h-100">
                <div><div class="summary-label">Total Assets</div><div class="summary-value">{{ number_format($totalCount) }}</div><div class="summary-caption">All registered assets</div></div>
                <span class="summary-icon"><i class="bi bi-box-seam"></i></span>
            </div>
        </div>
        @foreach(['Available', 'Assigned', 'Under Maintenance', 'Disposed'] as $status)
            @php
                $cardClass = match($status) {
                    'Available' => 'summary-available',
                    'Assigned' => 'summary-assigned',
                    'Under Maintenance' => 'summary-maintenance',
                    default => 'summary-disposed',
                };
                $statusCaption = $totalCount ? number_format($statusPercentages[$status], 0).'% of total' : '0% of total';
            @endphp
            <div class="col-6 col-xl">
                <div class="summary-card {{ $cardClass }} h-100">
                    <div><div class="summary-label">{{ $status }}</div><div class="summary-value">{{ number_format($counts[$status]) }}</div><div class="summary-caption">{{ $statusCaption }}</div></div>
                    <span class="summary-icon"><i class="bi {{ $statuses[$status]['icon'] }}"></i></span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-6">
            <section class="dashboard-card h-100">
                <div class="dashboard-card-header"><span><i class="bi bi-pie-chart me-2"></i>Asset Status Overview</span></div>
                <div class="status-chart-content">
                    <div class="status-donut" style="background:{{ $donutStyle }}">
                        <div class="status-donut-center"><strong>{{ number_format($totalCount) }}</strong><span>Total Assets</span></div>
                    </div>
                    <div class="status-legend">
                        @foreach($statuses as $status => $details)
                            <div class="status-legend-row">
                                <span class="legend-dot" style="background:{{ $details['color'] }}"></span>
                                <span>{{ $status }}</span>
                                <strong>{{ number_format($counts[$status]) }}</strong>
                                <span class="status-percent">{{ number_format($statusPercentages[$status], 0) }}%</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>
        <div class="col-xl-6">
            <section class="dashboard-card h-100">
                <div class="dashboard-card-header"><span><i class="bi bi-bar-chart me-2"></i>Assets by Type</span></div>
                @if($typeCounts->isNotEmpty())
                    <div class="type-chart">
                        @foreach($typeCounts as $index => $type)
                            @php $barHeight = $type->assets_count ? max(4, round($type->assets_count / $maxTypeCount * 100)) : 0; @endphp
                            <div class="type-chart-item" title="{{ $type->name }}: {{ $type->assets_count }}">
                                <span class="type-chart-count">{{ $type->assets_count }}</span>
                                <div class="type-chart-track"><span class="type-chart-bar" style="height:{{ $barHeight }}%;background:{{ $typeColors[$index % count($typeColors)] }}"></span></div>
                                <span class="type-chart-label">{{ $type->name }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-muted text-center py-8">No asset types to display.</div>
                @endif
            </section>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-6">
            <section class="dashboard-card h-100">
                <div class="dashboard-card-header">
                    <span><i class="bi bi-person-check me-2"></i>Recent Assignments</span>
                    <a class="small-link" href="{{ route('assets-list', ['status' => 'Assigned']) }}">View All</a>
                </div>
                <div class="dashboard-list">
                    @forelse($recentAssignments as $assignment)
                        <div class="dashboard-list-row">
                            <span class="list-avatar">
                                @if($assignment->employee?->profile_image)
                                    <img src="{{ asset('storage/'.$assignment->employee->profile_image) }}" alt="{{ $assignment->employee->name }}">
                                @else
                                    {{ strtoupper(substr($assignment->employee?->name ?? 'E', 0, 1)) }}
                                @endif
                            </span>
                            <span class="min-w-0">
                                <span class="list-primary d-block">{{ $assignment->employee?->name ?? 'Employee removed' }}</span>
                                <span class="list-secondary d-block">{{ $assignment->asset?->name ?? 'Asset removed' }}</span>
                            </span>
                            <span class="list-meta"><span class="status-pill status-Assigned">Assigned</span><small>{{ $assignment->checkout_date->format('Y-m-d') }}</small></span>
                        </div>
                    @empty
                        <div class="text-center text-muted py-5">No recent assignments.</div>
                    @endforelse
                </div>
            </section>
        </div>
        <div class="col-xl-6">
            <section class="dashboard-card h-100">
                <div class="dashboard-card-header">
                    <span><i class="bi bi-wrench me-2"></i>Maintenance Schedule</span>
                    <a class="small-link" href="{{ route('assets-list', ['status' => 'Under Maintenance']) }}">View All</a>
                </div>
                <div class="dashboard-list">
                    @forelse($maintenanceSchedule as $maintenance)
                        <div class="dashboard-list-row">
                            <span class="list-avatar text-success"><i class="bi bi-wrench"></i></span>
                            <span class="min-w-0">
                                <span class="list-primary d-block">{{ $maintenance->asset?->name ?? 'Asset removed' }}</span>
                                <span class="list-secondary d-block">{{ $maintenance->maintenance_type }}</span>
                            </span>
                            <span class="list-meta">
                                <span class="status-pill {{ $maintenance->start_date->isFuture() ? 'status-assigned' : 'status-under-maintenance' }}">{{ $maintenance->start_date->isFuture() ? 'Upcoming' : 'Scheduled' }}</span>
                                <small>{{ $maintenance->start_date->format('Y-m-d') }}</small>
                            </span>
                        </div>
                    @empty
                        <div class="text-center text-muted py-5">No maintenance scheduled.</div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    <section class="dashboard-card mb-3">
        <div class="dashboard-card-header"><span><i class="bi bi-graph-up me-2"></i>Asset Value Overview (12 Months)</span></div>
        @php
            $gridLines = 4;
            $plotHeight = $chartBottom - $chartTop;
        @endphp
        <div class="asset-value-chart">
            <svg viewBox="0 0 960 220" role="img" aria-label="Asset value over the last 12 months">
                <defs><linearGradient id="assetValueFill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#57b980" stop-opacity=".35"/><stop offset="100%" stop-color="#57b980" stop-opacity=".04"/></linearGradient></defs>
                @for($gridIndex = 0; $gridIndex < $gridLines; $gridIndex++)
                    @php
                        $gridY = $chartTop + $plotHeight * $gridIndex / ($gridLines - 1);
                        $gridValue = $chartMax * (1 - $gridIndex / ($gridLines - 1));
                    @endphp
                    <line x1="{{ $chartLeft }}" y1="{{ $gridY }}" x2="{{ $chartRight }}" y2="{{ $gridY }}" stroke="#e4e9ef" stroke-dasharray="3 4"/>
                    <text x="4" y="{{ $gridY + 4 }}">৳{{ number_format($gridValue / 1000, 0) }}k</text>
                @endfor
                <path d="{{ $areaPath }}" fill="url(#assetValueFill)"/>
                <path d="{{ $linePath }}" fill="none" stroke="#45ad74" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>
                @foreach($chartPoints as $point)
                    <text x="{{ $point['x'] }}" y="202" text-anchor="middle">{{ $point['label'] }}</text>
                @endforeach
            </svg>
        </div>
    </section>

    <section class="dashboard-card mb-3">
        <div class="dashboard-card-header"><span><i class="bi bi-graph-down me-2"></i>Depreciation Summary</span></div>
        <div class="row g-3 p-3">
            <div class="col-6 col-xl-3"><div class="depreciation-summary-card depreciation-purchase"><small><i class="bi bi-currency-dollar me-1"></i>Purchase Value</small><strong>৳ {{ number_format($purchaseValue, 2) }}</strong></div></div>
            <div class="col-6 col-xl-3"><div class="depreciation-summary-card depreciation-accumulated"><small><i class="bi bi-graph-down me-1"></i>Accumulated Depreciation</small><strong>৳ {{ number_format($accumulatedDepreciation, 2) }}</strong></div></div>
            <div class="col-6 col-xl-3"><div class="depreciation-summary-card depreciation-book"><small><i class="bi bi-box-seam me-1"></i>Book Value</small><strong>৳ {{ number_format($bookValue, 2) }}</strong></div></div>
            <div class="col-6 col-xl-3"><div class="depreciation-summary-card depreciation-monthly"><small><i class="bi bi-arrow-down-right me-1"></i>Monthly Depreciation</small><strong>৳ {{ number_format($monthlyDepreciation, 2) }}</strong></div></div>
        </div>
    </section>

    <section class="dashboard-card">
        <div class="dashboard-card-header">
            <span><i class="bi bi-box-seam me-2"></i>Recent Assets</span>
            <a class="small-link" href="{{ route('assets-list') }}">View All</a>
        </div>
        <div class="table-responsive">
            <table class="table recent-assets-table align-middle mb-0">
                <thead><tr><th>#</th><th>Name</th><th>Asset Code / Serial</th><th>Status</th><th>Assigned To</th><th>Location</th><th>Purchase Date</th><th>Value</th></tr></thead>
                <tbody>
                    @forelse($recentAssets as $asset)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><a href="{{ route('assets.show', $asset) }}" class="text-gray-800 text-hover-primary fw-bold">{{ $asset->name }}</a><small class="d-block">{{ $asset->assetType->name }}</small></td>
                            <td>{{ $asset->asset_code }}<small class="d-block">{{ $asset->serial_number }}</small></td>
                            <td><span class="status-pill status-{{ \Illuminate\Support\Str::slug($asset->status) }}">{{ $asset->status }}</span></td>
                            <td>
                                @if($asset->currentAssignment?->employee)
                                    <span class="fw-semibold">{{ $asset->currentAssignment->employee->name }}</span>
                                    <small class="d-block">{{ $asset->currentAssignment->employee->email }}</small>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>{{ $asset->location ?: '—' }}</td>
                            <td>{{ $asset->purchase_date->format('Y-m-d') }}</td>
                            <td class="fw-bold">৳ {{ number_format((float) $asset->purchase_cost, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-8">No assets have been added.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
