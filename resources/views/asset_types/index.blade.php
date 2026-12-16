@extends('layouts.master')

@section('content')
<style>
.asset-types-page .asset-type-icon { width:38px; height:38px; display:inline-flex; align-items:center; justify-content:center; border-radius:9px; color:#6865f2; background:#e5e9ff; }
.asset-types-page .asset-type-description { max-width:380px; white-space:normal; color:#718096; }
.asset-types-page .asset-type-form-card { position:sticky; top:16px; }
.asset-types-page .page-title { color:#172033!important; font-size:24px!important; }
.asset-types-page .form-heading { color:#172033!important; font-size:19px!important; }
.asset-types-page .table th { color:#718096; background:#f3f4f6; font-size:12px; text-transform:uppercase; }
</style>

<div class="toolbar py-2" id="kt_toolbar">
    <div class="container-fluid">
        <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-1">
            <li class="breadcrumb-item text-muted"><a href="{{ route('dashboard') }}" class="text-muted text-hover-primary">Dashboard</a></li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-muted">Asset Management</li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-dark">Asset Types</li>
        </ul>
    </div>
</div>

<div class="container-fluid py-3 asset-types-page">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="mb-5">
        <h1 class="page-title fw-bold my-1">Asset Types</h1>
        <div class="text-muted fs-7">Categorize assets by type for better organization.</div>
    </div>

    <div class="row g-5 align-items-start">
        <div class="col-xl-4">
            <div class="card card-flush asset-type-form-card">
                <div class="card-header border-bottom pt-5 pb-4">
                    <div class="card-title flex-column">
                        <h3 class="form-heading fw-bold">{{ $editingAssetType ? 'Edit Asset Type' : 'Add New Asset Type' }}</h3>
                        <span class="text-muted fs-7">Fill in the details to create a new asset type.</span>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ $editingAssetType ? route('asset-types.update', $editingAssetType) : route('asset-types.store') }}">
                        @csrf
                        @if($editingAssetType) @method('PUT') @endif
                        <div class="mb-4">
                            <label class="form-label required fw-semibold">Asset Type Name</label>
                            <input name="name" class="form-control form-control-solid" value="{{ old('name', $editingAssetType?->name) }}" placeholder="e.g., Laptop, Furniture, Vehicle" required>
                            @error('name')<div class="text-danger fs-8 mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Description</label>
                            <textarea name="description" rows="3" class="form-control form-control-solid" placeholder="Brief description of the asset type">{{ old('description', $editingAssetType?->description) }}</textarea>
                            @error('description')<div class="text-danger fs-8 mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="border-top pt-4 d-flex gap-2">
                            <button type="submit" class="btn btn-success flex-grow-1 fw-bold">{{ $editingAssetType ? 'Save Changes' : 'Add Asset Type' }}</button>
                            @if($editingAssetType)<a href="{{ route('asset-types.index') }}" class="btn btn-light">Cancel</a>@endif
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card card-flush mb-3">
                <form method="GET" action="{{ route('asset-types.index') }}" class="card-body d-flex gap-2">
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-solid" placeholder="Search asset types...">
                    <button class="btn btn-success" type="submit"><i class="bi bi-search me-1"></i>Search</button>
                </form>
            </div>
            <div class="card card-flush">
                <div class="table-responsive">
                    <table class="table align-middle table-row-dashed gy-3 mb-0">
                        <thead><tr><th>Name</th><th>Assets</th><th class="text-end">Actions</th></tr></thead>
                        <tbody class="fw-semibold text-gray-800">
                            @forelse($assetTypes as $assetType)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="asset-type-icon"><i class="bi bi-boxes fs-4"></i></span>
                                            <div>
                                                <strong>{{ $assetType->name }}</strong>
                                                @if($assetType->description)<div class="asset-type-description">{{ $assetType->description }}</div>@endif
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge badge-light">{{ $assetType->assets_count }} {{ \Illuminate\Support\Str::plural('asset', $assetType->assets_count) }}</span></td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('asset-types.index', array_merge(request()->except('page'), ['edit' => $assetType->id])) }}" class="btn btn-icon btn-bg-light btn-sm" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                        <form method="POST" action="{{ route('asset-types.destroy', $assetType) }}" class="d-inline" onsubmit="return confirm('Delete this asset type? This action cannot be undone.')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-icon btn-bg-light btn-sm" title="Delete"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-10">No asset types found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-body pt-3">{{ $assetTypes->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
