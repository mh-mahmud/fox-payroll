@extends('layouts.master')

@section('content')
<style>
.asset-depreciation-page { color:#172033; font-size:14px; }
.asset-depreciation-page .page-title { color:#172033; font-size:24px; }
.asset-depreciation-page .report-card { overflow:hidden; border:1px solid #d8dee8; border-radius:12px; background:#fff; box-shadow:0 2px 6px rgba(20,35,55,.07); }
.asset-depreciation-page .summary-card { display:flex; min-height:110px; align-items:center; justify-content:space-between; padding:18px 20px; border:1px solid; border-radius:12px; box-shadow:0 3px 8px rgba(20,35,55,.07); }
.asset-depreciation-page .summary-card small { display:block; font-size:13px; font-weight:600; }
.asset-depreciation-page .summary-card strong { display:block; margin-top:7px; color:#172033; font-size:22px; font-weight:800; }
.asset-depreciation-page .summary-card span { display:block; margin-top:5px; font-size:11px; }
.asset-depreciation-page .summary-icon { display:flex; width:48px; height:48px; flex:0 0 48px; align-items:center; justify-content:center; border-radius:14px; font-size:20px; }
.asset-depreciation-page .summary-cost { border-color:#c8dcfb; background:#edf5ff; color:#4264cb; }
.asset-depreciation-page .summary-cost .summary-icon { background:#dfeaff; }
.asset-depreciation-page .summary-book { border-color:#c6ead5; background:#eaf8f1; color:#269254; }
.asset-depreciation-page .summary-book .summary-icon { background:#d9f2e3; }
.asset-depreciation-page .summary-depreciation { border-color:#f0d0ce; background:#fff0ef; color:#d64b45; }
.asset-depreciation-page .summary-depreciation .summary-icon { background:#ffdfdd; }
.asset-depreciation-page .depreciation-filters { display:flex; align-items:flex-end; flex-wrap:wrap; gap:12px; padding:15px; }
.asset-depreciation-page .filter-field { min-width:180px; }
.asset-depreciation-page .filter-field label { margin-bottom:5px; color:#45546a; font-size:12px; font-weight:600; }
.asset-depreciation-page .filter-actions { display:flex; gap:8px; margin-left:auto; }
.asset-depreciation-page .report-heading { padding:17px 18px; border-bottom:1px solid #d8dee8; color:#263448; font-size:15px; font-weight:700; }
.asset-depreciation-page .depreciation-table thead th { padding:13px 14px; border-bottom:2px solid #d8dee8; background:#edf1f6; color:#344256; font-size:12px; font-weight:700; white-space:nowrap; }
.asset-depreciation-page .depreciation-table tbody td { padding:13px 14px; border-bottom:1px solid #e8ecf1; color:#263448; font-size:13px; vertical-align:middle; white-space:nowrap; }
.asset-depreciation-page .depreciation-table tbody tr:nth-child(even) { background:#f8fafc; }
.asset-depreciation-page .depreciation-table tbody tr:hover { background:#eef5ff; }
.asset-depreciation-page .depreciation-table tbody tr:last-child td { border-bottom:0; }
.asset-depreciation-page .asset-name-cell { min-width:190px; white-space:normal!important; }
.asset-depreciation-page .asset-type-icon { display:flex; width:34px; height:34px; flex:0 0 34px; align-items:center; justify-content:center; border:1px solid #dbe5f1; border-radius:50%; background:#edf5ff; color:#4568bb; }
.asset-depreciation-page .asset-name-cell small { display:block; color:#64748b; font-size:11px; }
.asset-depreciation-page .pagination-footer { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; padding:14px 16px; border-top:1px solid #e5e9ef; color:#64748b; font-size:12px; }
.asset-depreciation-page .page-size-form { display:flex; align-items:center; gap:7px; }
.asset-depreciation-page .page-size-form label { margin:0; white-space:nowrap; }
.asset-depreciation-page .page-size-form select { min-width:68px; padding:6px 26px 6px 9px; font-size:12px; }
.asset-depreciation-page .pagination { margin:0; }
.asset-depreciation-page .assumption-note { padding:12px 16px; border-top:1px solid #e5e9ef; color:#64748b; font-size:12px; }
@media(max-width:767px) {
    .asset-depreciation-page .filter-field { width:100%; }
    .asset-depreciation-page .filter-actions { width:100%; margin-left:0; }
    .asset-depreciation-page .filter-actions .btn { flex:1; }
    .asset-depreciation-page .pagination-footer { align-items:flex-start; flex-direction:column; }
}
</style>

<div class="toolbar py-2" id="kt_toolbar">
    <div class="container-fluid">
        <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-1">
            <li class="breadcrumb-item text-muted"><a href="{{ route('dashboard') }}" class="text-muted text-hover-primary">Dashboard</a></li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-muted">Asset Management</li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-dark">Depreciation</li>
        </ul>
    </div>
</div>

<div class="container-fluid py-3 asset-depreciation-page">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h1 class="page-title fw-bold my-1">Asset Depreciation</h1>
            <div class="text-muted">Review asset cost, accumulated depreciation, and current book value.</div>
        </div>
        <a href="{{ route('assets-list') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Asset List</a>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="summary-card summary-cost h-100">
                <div><small>Original Cost</small><strong>৳ {{ number_format((float) $totalCost, 2) }}</strong><span>Original cost of filtered assets</span></div>
                <span class="summary-icon"><i class="bi bi-currency-dollar"></i></span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="summary-card summary-book h-100">
                <div><small>Book Value</small><strong>৳ {{ number_format((float) $totalBookValue, 2) }}</strong><span>{{ number_format($totalCost > 0 ? $totalBookValue / $totalCost * 100 : 0, 0) }}% of original cost</span></div>
                <span class="summary-icon"><i class="bi bi-box-seam"></i></span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="summary-card summary-depreciation h-100">
                <div><small>Accumulated Depreciation</small><strong>৳ {{ number_format((float) $totalDepreciation, 2) }}</strong><span>{{ number_format($totalDepreciationPercentage, 0) }}% of original cost</span></div>
                <span class="summary-icon"><i class="bi bi-graph-down"></i></span>
            </div>
        </div>
    </div>

    <section class="report-card mb-3">
        <form method="GET" action="{{ route('assets.depreciation') }}" class="depreciation-filters">
            @if(!empty($filters['as_of']))<input type="hidden" name="as_of" value="{{ $filters['as_of'] }}">@endif
            @if(!empty($filters['per_page']))<input type="hidden" name="per_page" value="{{ $filters['per_page'] }}">@endif
            <div class="filter-field">
                <label for="depreciationType">Asset Type</label>
                <select id="depreciationType" name="asset_type_id" class="form-select form-select-solid">
                    <option value="">All Types</option>
                    @foreach($assetTypes as $type)
                        <option value="{{ $type->id }}" @selected((int) ($filters['asset_type_id'] ?? 0) === $type->id)>{{ $type->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-field">
                <label for="purchaseFrom">Purchase Date From</label>
                <input id="purchaseFrom" type="date" name="purchase_from" value="{{ $filters['purchase_from'] ?? '' }}" class="form-control form-control-solid">
            </div>
            <div class="filter-field">
                <label for="purchaseTo">Purchase Date To</label>
                <input id="purchaseTo" type="date" name="purchase_to" value="{{ $filters['purchase_to'] ?? '' }}" class="form-control form-control-solid">
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-light"><i class="bi bi-funnel me-1"></i>Filters</button>
                <a href="{{ route('assets.depreciation') }}" class="btn btn-light" title="Clear filters" aria-label="Clear filters"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </section>

    <section class="report-card">
        <div class="report-heading">Asset Depreciation Details</div>
        <div class="table-responsive">
            <table class="table depreciation-table align-middle mb-0">
                <thead>
                    <tr><th>#</th><th>Asset Name</th><th>Purchase Date</th><th>Purchase Cost</th><th>Depreciation Method</th><th>Current Value</th><th>Depreciation</th><th>Depreciation %</th></tr>
                </thead>
                <tbody>
                    @forelse($assets as $asset)
                        <tr>
                            <td>{{ $assets->firstItem() + $loop->index }}</td>
                            <td class="asset-name-cell">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="asset-type-icon"><i class="bi bi-box-seam"></i></span>
                                    <span><a href="{{ route('assets.show', $asset) }}" class="text-gray-800 text-hover-primary fw-bold">{{ $asset->name }}</a><small>{{ $asset->assetType->name }}</small></span>
                                </div>
                            </td>
                            <td><i class="bi bi-calendar3 text-muted me-1"></i>{{ $asset->purchase_date->format('Y-m-d') }}</td>
                            <td class="fw-semibold">৳ {{ number_format((float) $asset->purchase_cost, 2) }}</td>
                            <td>{{ $asset->depreciation_method }}</td>
                            <td class="fw-bold text-success">৳ {{ number_format((float) $asset->net_book_value, 2) }}</td>
                            <td class="fw-semibold text-danger">৳ {{ number_format((float) $asset->depreciation, 2) }}</td>
                            <td>{{ number_format((float) $asset->depreciation_percentage, 2) }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-10">No non-disposed assets match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-footer">
            <span>Showing {{ $assets->firstItem() ?? 0 }} to {{ $assets->lastItem() ?? 0 }} of {{ $assets->total() }} results</span>
            <form method="GET" action="{{ route('assets.depreciation') }}" class="page-size-form">
                @foreach(['asset_type_id', 'purchase_from', 'purchase_to', 'as_of'] as $filterKey)
                    @if(!empty($filters[$filterKey]))<input type="hidden" name="{{ $filterKey }}" value="{{ $filters[$filterKey] }}">@endif
                @endforeach
                <label for="depreciationPageSize">Rows per page:</label>
                <select id="depreciationPageSize" name="per_page" class="form-select form-select-solid" onchange="this.form.submit()">
                    @foreach([10, 25, 50, 100] as $pageSize)
                        <option value="{{ $pageSize }}" @selected((int) ($filters['per_page'] ?? 10) === $pageSize)>{{ $pageSize }}</option>
                    @endforeach
                </select>
            </form>
            {{ $assets->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
        <div class="assumption-note">Each asset uses its configured depreciation method, useful life, and salvage value. Depreciation begins on the purchase date; disposed assets are excluded. Values are calculated as of {{ $asOf->format('Y-m-d') }}.</div>
    </section>
</div>
@endsection
