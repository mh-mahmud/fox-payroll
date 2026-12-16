@extends('layouts.master')

@section('content')
<style>
.shift-list-page { color:#172033; font-size:14px; }
.shift-list-page .page-title { color:#172033; font-size:24px; }
.shift-list-page .summary-card,.shift-list-page .shift-card,.shift-list-page .filter-panel,.shift-list-page .pagination-panel { border:1px solid #e0e5ed; border-radius:12px; background:#fff; box-shadow:0 2px 5px rgba(20,35,55,.07); }
.shift-list-page .summary-card { position:relative; min-height:112px; overflow:hidden; padding:18px 20px; }
.shift-list-page .summary-card small { display:block; color:#64748b; font-size:13px; }
.shift-list-page .summary-card strong { display:block; margin-top:5px; font-size:23px; }
.shift-list-page .summary-card span { display:block; margin-top:4px; color:#64748b; font-size:11px; }
.shift-list-page .summary-icon { position:absolute; top:-11px; right:-8px; display:grid!important; width:70px; height:70px; place-items:center; border-radius:50%; background:#f0f3f8; color:#66758a!important; font-size:22px!important; }
.shift-list-page .summary-active .summary-icon { background:#e9fbef; color:#42a966!important; }
.shift-list-page .summary-night .summary-icon { background:#f1f3f8; color:#53627b!important; }
.shift-list-page .summary-day .summary-icon { background:#eaf2ff; color:#397af0!important; }
.shift-list-page .filter-panel { overflow:hidden; }
.shift-list-page .filter-panel form { display:flex; align-items:center; gap:9px; flex-wrap:wrap; padding:13px; }
.shift-list-page .filter-search { min-width:220px; flex:1; }
.shift-list-page .filter-type { width:160px; }
.shift-list-page .status-tabs { display:flex; gap:8px; padding:0 13px; border-top:1px solid #edf0f4; }
.shift-list-page .status-tabs a { display:inline-flex; align-items:center; gap:7px; padding:12px 10px; border-bottom:2px solid transparent; color:#66758a; text-decoration:none; white-space:nowrap; }
.shift-list-page .status-tabs a.active { color:#299a65; border-color:#4bb47c; font-weight:700; }
.shift-list-page .status-count { padding:2px 7px; border-radius:12px; background:#eef1f5; color:#66758a; font-size:11px; }
.shift-list-page .shift-card { height:100%; padding:20px; }
.shift-list-page .shift-card-header { display:flex; justify-content:space-between; gap:12px; }
.shift-list-page .shift-name-wrap { display:flex; gap:11px; min-width:0; }
.shift-list-page .shift-symbol { display:grid; width:40px; height:40px; flex:0 0 40px; place-items:center; border-radius:10px; background:#f0f3f8; color:#66758a; font-size:18px; }
.shift-list-page .shift-card h2 { margin:2px 0 8px; color:#172033; font-size:17px; font-weight:700; }
.shift-list-page .shift-badges { display:flex; flex-wrap:wrap; gap:6px; }
.shift-list-page .type-badge,.shift-list-page .status-badge { padding:4px 8px; border:1px solid; border-radius:7px; font-size:11px; }
.shift-list-page .type-day { border-color:#f7dfaa; background:#fff8e7; color:#96640c; }
.shift-list-page .type-night { border-color:#d5dce7; background:#f1f4f8; color:#40516c; }
.shift-list-page .status-active { border-color:#c5ebd3; background:#edf9f1; color:#21834b; }
.shift-list-page .status-inactive { border-color:#dce1e8; background:#f6f7f9; color:#687588; }
.shift-list-page .shift-actions { display:flex; align-items:flex-start; gap:3px; }
.shift-list-page .shift-actions button { width:28px; height:28px; padding:0; border:0; border-radius:5px; background:transparent; color:#748197; }
.shift-list-page .shift-actions button:hover { background:#f0f3f8; color:#263448; }
.shift-list-page .shift-details-grid { display:grid; grid-template-columns:1fr 1fr; gap:17px 12px; margin-top:22px; }
.shift-list-page .detail-item { display:flex; align-items:flex-start; gap:9px; min-width:0; }
.shift-list-page .detail-item i { margin-top:2px; color:#77859a; }
.shift-list-page .detail-item strong { display:block; color:#263448; font-size:13px; }
.shift-list-page .detail-item small { display:block; margin-top:2px; color:#718096; font-size:11px; }
.shift-list-page .shift-description { min-height:43px; margin-top:17px; padding-top:14px; border-top:1px solid #edf0f4; color:#59687d; font-size:13px; line-height:1.5; }
.shift-list-page .pagination-panel { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-top:18px; padding:13px 15px; color:#718096; font-size:12px; }
.shift-list-page .modal-content { border:0; border-radius:12px; box-shadow:0 12px 45px rgba(18,30,50,.22); }
.shift-list-page .modal-header { margin:0 22px; padding:18px 0 13px; border-bottom:1px solid #e5e7eb; }
.shift-list-page .modal-body { padding:18px 22px; }
.shift-list-page .modal-footer { margin:0 22px; padding:13px 0 18px; border-top:1px solid #e5e7eb; }
.shift-list-page .detail-view-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px 24px; padding:8px 0; }
.shift-list-page .detail-view-label { display:block; margin-bottom:5px; color:#68778e; }
.shift-list-page .detail-view-value { color:#172033; font-weight:600; }
.shift-details-dialog { width:calc(100% - 24px); max-width:680px; }
.shift-details-modal .modal-content { overflow:hidden; border:1px solid #e1e5eb; border-radius:12px; box-shadow:0 20px 55px rgba(15,23,42,.22); }
.shift-details-modal .modal-header { display:flex; align-items:center; gap:12px; min-height:78px; margin:0; padding:17px 24px; border-bottom:1px solid #e5e9ef; }
.shift-details-heading { display:flex; align-items:center; gap:12px; margin:0; color:#111827; font-size:20px; font-weight:700; }
.shift-details-heading-icon { display:grid; width:36px; height:36px; flex:0 0 36px; place-items:center; border-radius:10px; background:#eff3f8; color:#43536c; font-size:17px; }
.shift-details-modal .modal-header .btn-close { margin-left:auto; }
.shift-details-modal .modal-body { padding:22px 24px 25px; }
.shift-details-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px 26px; }
.shift-details-item { min-width:0; }
.shift-details-label { display:flex; align-items:center; gap:8px; margin-bottom:5px; color:#68778e; font-size:14px; font-weight:500; }
.shift-details-label i { color:#77869b; font-size:14px; }
.shift-details-value { min-height:20px; color:#111827; font-size:14px; font-weight:500; overflow-wrap:anywhere; }
.shift-details-value.time-value { font-family:ui-monospace,SFMono-Regular,Menlo,monospace; }
.shift-details-value.working-hours { color:#35a653; }
.shift-details-value.grace-period { color:#397af0; }
.shift-details-type,.shift-details-status { display:inline-block; padding:3px 8px; border:1px solid #d3dae5; border-radius:8px; background:#f3f5f8; color:#35445d; font-size:12px; line-height:1.25; }
.shift-details-status.status-active { border-color:#c5ebd3; background:#f0fbf4; color:#238444; }
.shift-details-status.status-inactive { border-color:#dce1e8; background:#f6f7f9; color:#687588; }
.shift-details-description { grid-column:1 / -1; }
.shift-details-description .shift-details-value { font-weight:400; line-height:1.5; }
@media(max-width:767px) {
    .shift-list-page .filter-search,.shift-list-page .filter-type { width:100%; min-width:100%; }
    .shift-list-page .filter-panel form > .btn { flex:1; }
    .shift-list-page .pagination-panel { align-items:flex-start; flex-direction:column; }
}
@media(max-width:575px) {
    .shift-details-modal .modal-header { padding:15px 18px; }
    .shift-details-modal .modal-body { padding:19px 18px; }
    .shift-details-grid { gap:18px 12px; }
    .shift-details-heading { font-size:18px; }
}
</style>

<div class="toolbar py-2" id="kt_toolbar">
    <div class="container-fluid">
        <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-1">
            <li class="breadcrumb-item text-muted"><a href="{{ route('dashboard') }}" class="text-muted text-hover-primary">Dashboard</a></li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-muted">Attendance</li>
            <li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
            <li class="breadcrumb-item text-dark">Shift List</li>
        </ul>
    </div>
</div>

<div class="container-fluid py-3 shift-list-page">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div><h1 class="page-title fw-bold my-1">Shifts</h1><div class="text-muted">Manage work shifts and schedules.</div></div>
        <button type="button" class="btn btn-success fw-bold" id="addShiftButton"><i class="bi bi-plus-lg me-1"></i>Add Shift</button>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(isset($errors) && $errors->any() && !old('shift_form'))<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3"><div class="summary-card h-100"><small>Total Shifts</small><strong>{{ number_format($counts['total']) }}</strong><span>All shifts</span><span class="summary-icon"><i class="bi bi-people"></i></span></div></div>
        <div class="col-6 col-xl-3"><div class="summary-card summary-active h-100"><small>Active Shifts</small><strong>{{ number_format($counts['active']) }}</strong><span>Currently active</span><span class="summary-icon"><i class="bi bi-sun"></i></span></div></div>
        <div class="col-6 col-xl-3"><div class="summary-card summary-night h-100"><small>Night Shifts</small><strong>{{ number_format($counts['night']) }}</strong><span>Night schedule</span><span class="summary-icon"><i class="bi bi-moon"></i></span></div></div>
        <div class="col-6 col-xl-3"><div class="summary-card summary-day h-100"><small>Day Shifts</small><strong>{{ number_format($counts['day']) }}</strong><span>Day schedule</span><span class="summary-icon"><i class="bi bi-sun"></i></span></div></div>
    </div>

    <section class="filter-panel mb-3">
        <form method="GET" action="{{ route('shifts.index') }}">
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-solid filter-search" placeholder="Search..." aria-label="Search shifts">
            <select name="type" class="form-select form-select-solid filter-type" aria-label="Filter by shift type">
                <option value="">All Types</option>
                <option value="day" @selected(($filters['type'] ?? '') === 'day')>Day Shift</option>
                <option value="night" @selected(($filters['type'] ?? '') === 'night')>Night Shift</option>
            </select>
            @if(!empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
            @if(!empty($filters['per_page']))<input type="hidden" name="per_page" value="{{ $filters['per_page'] }}">@endif
            <button type="submit" class="btn btn-light"><i class="bi bi-funnel me-1"></i>Filters</button>
            @if($filters)<a href="{{ route('shifts.index') }}" class="btn btn-light" title="Clear filters" aria-label="Clear filters"><i class="bi bi-x-lg"></i></a>@endif
        </form>
        <nav class="status-tabs" aria-label="Shift status filters">
            <a class="{{ empty($filters['status']) ? 'active' : '' }}" href="{{ route('shifts.index', request()->except(['page', 'status'])) }}"><i class="bi bi-grid"></i>All <span class="status-count">{{ $counts['total'] }}</span></a>
            <a class="{{ ($filters['status'] ?? '') === 'active' ? 'active' : '' }}" href="{{ route('shifts.index', array_merge(request()->except(['page', 'status']), ['status' => 'active'])) }}"><i class="bi bi-check-circle"></i>Active <span class="status-count">{{ $counts['active'] }}</span></a>
            <a class="{{ ($filters['status'] ?? '') === 'inactive' ? 'active' : '' }}" href="{{ route('shifts.index', array_merge(request()->except(['page', 'status']), ['status' => 'inactive'])) }}"><i class="bi bi-x-circle"></i>Inactive <span class="status-count">{{ $counts['inactive'] }}</span></a>
        </nav>
    </section>

    <div class="row g-3">
        @forelse($shifts as $shift)
            <div class="col-12 col-xl-4 col-md-6">
                <article class="shift-card">
                    <div class="shift-card-header">
                        <div class="shift-name-wrap">
                            <span class="shift-symbol"><i class="bi {{ $shift->is_night_shift ? 'bi-moon' : 'bi-sun' }}"></i></span>
                            <div>
                                <h2>{{ $shift->name }}</h2>
                                <div class="shift-badges">
                                    <span class="type-badge {{ $shift->is_night_shift ? 'type-night' : 'type-day' }}">{{ $shift->type }}</span>
                                    <span class="status-badge status-{{ $shift->status }}">{{ ucfirst($shift->status) }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="shift-actions">
                            <button type="button" data-shift-view="{{ route('shifts.show', $shift) }}" aria-label="View shift" title="View"><i class="bi bi-eye"></i></button>
                            <button type="button" data-shift-edit="{{ route('shifts.show', $shift) }}" aria-label="Edit shift" title="Edit"><i class="bi bi-pencil-square"></i></button>
                            <button type="button" data-shift-delete="{{ route('shifts.destroy', $shift) }}" aria-label="Delete shift" title="Delete"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>
                    <div class="shift-details-grid">
                        <div class="detail-item"><i class="bi bi-clock"></i><div><strong>{{ \Illuminate\Support\Carbon::parse($shift->start_time)->format('H:i') }} - {{ \Illuminate\Support\Carbon::parse($shift->end_time)->format('H:i') }}</strong><small>Shift Hours</small></div></div>
                        <div class="detail-item"><i class="bi bi-stopwatch"></i><div><strong>{{ $shift->break_duration }} minutes</strong><small>Break Duration</small></div></div>
                        <div class="detail-item"><i class="bi bi-calendar3"></i><div><strong>{{ number_format($shift->working_hours, 1) }} hours</strong><small>Working Time</small></div></div>
                        <div class="detail-item"><i class="bi bi-clock-history"></i><div><strong>{{ $shift->grace_period }} minutes</strong><small>Grace Period</small></div></div>
                    </div>
                    <div class="shift-description">{{ $shift->description ?: 'No description provided.' }}</div>
                </article>
            </div>
        @empty
            <div class="col-12"><div class="text-center bg-white rounded-3 border p-10"><i class="bi bi-clock-history fs-2 text-muted"></i><h2 class="h5 mt-3">No shifts found</h2><p class="text-muted mb-0">No shifts match your current search or filters.</p></div></div>
        @endforelse
    </div>

    <div class="pagination-panel">
        <span>Showing {{ $shifts->firstItem() ?? 0 }} to {{ $shifts->lastItem() ?? 0 }} of {{ $shifts->total() }} results</span>
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <form method="GET" action="{{ route('shifts.index') }}" class="d-flex align-items-center gap-2">
                @foreach(['search', 'type', 'status'] as $key)
                    @if(!empty($filters[$key]))<input type="hidden" name="{{ $key }}" value="{{ $filters[$key] }}">@endif
                @endforeach
                <label for="shiftPageSize" class="text-nowrap">Rows per page:</label>
                <select id="shiftPageSize" name="per_page" class="form-select form-select-solid form-select-sm" onchange="this.form.submit()">
                    @foreach([9, 18, 27, 36] as $pageSize)<option value="{{ $pageSize }}" @selected((int) ($filters['per_page'] ?? 9) === $pageSize)>{{ $pageSize }}</option>@endforeach
                </select>
            </form>
            {{ $shifts->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

<div class="modal fade" id="shiftFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form id="shiftForm" method="POST" action="{{ route('shifts.store') }}">
                @csrf
                <input type="hidden" name="id" id="shiftId" value="{{ old('id') }}">
                <input type="hidden" name="shift_form" value="1">
                <div class="modal-header"><h2 class="modal-title fs-4 fw-bold" id="shiftFormTitle">Add New Shift</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" id="shiftFormErrors" role="alert"></div>
                    <div class="mb-3"><label class="form-label required fw-semibold" for="shiftName">Shift Name</label><input id="shiftName" name="name" class="form-control form-control-solid" value="{{ old('name') }}" placeholder="e.g. Morning Shift" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold" for="shiftDescription">Description</label><textarea id="shiftDescription" name="description" rows="2" class="form-control form-control-solid" placeholder="e.g. Standard morning shift for office staff...">{{ old('description') }}</textarea></div>
                    <div class="mb-3"><label class="form-label required fw-semibold" for="shiftStartTime">Start Time</label><input id="shiftStartTime" type="time" name="start_time" class="form-control form-control-solid" value="{{ old('start_time') }}" required></div>
                    <div class="mb-3"><label class="form-label required fw-semibold" for="shiftEndTime">End Time</label><input id="shiftEndTime" type="time" name="end_time" class="form-control form-control-solid" value="{{ old('end_time') }}" required></div>
                    <div class="mb-3"><label class="form-label required fw-semibold" for="breakDuration">Break Duration (minutes)</label><input id="breakDuration" type="number" min="0" max="1440" name="break_duration" class="form-control form-control-solid" value="{{ old('break_duration', 60) }}" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold" for="breakStartTime">Break Start Time</label><input id="breakStartTime" type="time" name="break_start_time" class="form-control form-control-solid" value="{{ old('break_start_time') }}"></div>
                    <div class="mb-3"><label class="form-label fw-semibold" for="breakEndTime">Break End Time</label><input id="breakEndTime" type="time" name="break_end_time" class="form-control form-control-solid" value="{{ old('break_end_time') }}"></div>
                    <div class="mb-3"><label class="form-label required fw-semibold" for="gracePeriod">Grace Period (minutes)</label><input id="gracePeriod" type="number" min="0" max="1440" name="grace_period" class="form-control form-control-solid" value="{{ old('grace_period', 15) }}" required></div>
                    <div class="form-check form-switch mb-3"><input type="checkbox" class="form-check-input" id="nightShift" name="is_night_shift" value="1" @checked(old('is_night_shift'))><label class="form-check-label" for="nightShift">Night Shift</label></div>
                    <div><label class="form-label required fw-semibold" for="shiftStatus">Status</label><select id="shiftStatus" name="status" class="form-select form-select-solid" required><option value="active" @selected(old('status', 'active') === 'active')>Active</option><option value="inactive" @selected(old('status') === 'inactive')>Inactive</option></select></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success fw-bold" id="shiftSaveButton">Save</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade shift-details-modal" id="shiftDetailsModal" tabindex="-1" aria-labelledby="shiftDetailsTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered shift-details-dialog"><div class="modal-content">
        <div class="modal-header">
            <h2 class="shift-details-heading" id="shiftDetailsTitle"><span class="shift-details-heading-icon"><i class="bi bi-moon" id="detailsIcon"></i></span>Shift Details</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <div class="shift-details-grid">
                <div class="shift-details-item"><span class="shift-details-label"><i class="bi bi-clock"></i>Shift Name</span><div class="shift-details-value" id="detailsName"></div></div>
                <div class="shift-details-item"><span class="shift-details-label"><i class="bi bi-clock"></i>Type</span><div class="shift-details-value"><span class="shift-details-type" id="detailsType"></span></div></div>
                <div class="shift-details-item"><span class="shift-details-label"><i class="bi bi-clock"></i>Start Time</span><div class="shift-details-value time-value" id="detailsStart"></div></div>
                <div class="shift-details-item"><span class="shift-details-label"><i class="bi bi-clock"></i>End Time</span><div class="shift-details-value time-value" id="detailsEnd"></div></div>
                <div class="shift-details-item"><span class="shift-details-label"><i class="bi bi-stopwatch"></i>Break Duration</span><div class="shift-details-value time-value" id="detailsBreakDuration"></div></div>
                <div class="shift-details-item"><span class="shift-details-label"><i class="bi bi-stopwatch"></i>Grace Period</span><div class="shift-details-value grace-period time-value" id="detailsGrace"></div></div>
                <div class="shift-details-item"><span class="shift-details-label"><i class="bi bi-clock"></i>Working Hours</span><div class="shift-details-value working-hours time-value" id="detailsWorking"></div></div>
                <div class="shift-details-item"><span class="shift-details-label"><i class="bi bi-lock"></i>Status</span><div class="shift-details-value"><span class="shift-details-status" id="detailsStatus"></span></div></div>
                <div class="shift-details-item"><span class="shift-details-label"><i class="bi bi-clock"></i>Break Start Time</span><div class="shift-details-value time-value" id="detailsBreakStart"></div></div>
                <div class="shift-details-item"><span class="shift-details-label"><i class="bi bi-clock"></i>Break End Time</span><div class="shift-details-value time-value" id="detailsBreakEnd"></div></div>
                <div class="shift-details-item shift-details-description"><span class="shift-details-label"><i class="bi bi-file-earmark-text"></i>Description</span><div class="shift-details-value" id="detailsDescription"></div></div>
            </div>
        </div>
    </div></div>
</div>
@endsection

@section('endScript')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const formModalElement = document.getElementById('shiftFormModal');
    const formModal = bootstrap.Modal.getOrCreateInstance(formModalElement);
    const detailsModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('shiftDetailsModal'));
    const form = document.getElementById('shiftForm');
    const csrf = form.querySelector('input[name="_token"]').value;
    const errorBox = document.getElementById('shiftFormErrors');

    function setFormValue(name, value) {
        const field = form.elements.namedItem(name);
        if (field.type === 'checkbox') {
            field.checked = Boolean(Number(value));
        } else {
            field.value = value ?? '';
        }
    }

    function resetShiftForm() {
        form.reset();
        document.getElementById('shiftId').value = '';
        document.getElementById('shiftFormTitle').textContent = 'Add New Shift';
        document.getElementById('breakDuration').value = '60';
        document.getElementById('gracePeriod').value = '15';
        document.getElementById('shiftStatus').value = 'active';
        errorBox.classList.add('d-none');
        errorBox.replaceChildren();
    }

    async function getShift(url) {
        const response = await fetch(url, {headers: {'Accept': 'application/json'}});
        if (!response.ok) throw new Error('Unable to load shift details.');
        return (await response.json()).data;
    }

    document.getElementById('addShiftButton').addEventListener('click', function () {
        resetShiftForm();
        formModal.show();
    });

    document.querySelectorAll('[data-shift-edit]').forEach(function (button) {
        button.addEventListener('click', async function () {
            try {
                resetShiftForm();
                const shift = await getShift(button.dataset.shiftEdit);
                document.getElementById('shiftFormTitle').textContent = 'Edit Shift';
                document.getElementById('shiftId').value = shift.id;
                ['name', 'description', 'start_time', 'end_time', 'break_duration', 'break_start_time', 'break_end_time', 'grace_period', 'is_night_shift', 'status'].forEach(function (field) {
                    setFormValue(field, shift[field]);
                });
                formModal.show();
            } catch (error) {
                window.alert(error.message);
            }
        });
    });

    document.querySelectorAll('[data-shift-view]').forEach(function (button) {
        button.addEventListener('click', async function () {
            try {
                const shift = await getShift(button.dataset.shiftView);
                const text = function (id, value) {
                    document.getElementById(id).textContent = value;
                };
                text('detailsName', shift.name);
                text('detailsType', shift.type);
                text('detailsStart', shift.start_time.slice(0, 5));
                text('detailsEnd', shift.end_time.slice(0, 5));
                text('detailsBreakDuration', shift.break_duration + ' minutes');
                text('detailsGrace', shift.grace_period + ' minutes');
                text('detailsWorking', Number(shift.working_hours).toFixed(1) + ' hours');
                const status = document.getElementById('detailsStatus');
                status.textContent = shift.status.charAt(0).toUpperCase() + shift.status.slice(1);
                status.className = 'shift-details-status status-' + shift.status;
                text('detailsBreakStart', shift.break_start_time ? shift.break_start_time.slice(0, 5) : '—');
                text('detailsBreakEnd', shift.break_end_time ? shift.break_end_time.slice(0, 5) : '—');
                text('detailsDescription', shift.description || 'No description provided.');
                document.getElementById('detailsIcon').className = 'bi ' + (shift.is_night_shift ? 'bi-moon' : 'bi-sun');
                detailsModal.show();
            } catch (error) {
                window.alert(error.message);
            }
        });
    });

    document.querySelectorAll('[data-shift-delete]').forEach(function (button) {
        button.addEventListener('click', async function () {
            if (!window.confirm('Delete this shift?')) return;
            try {
                const response = await fetch(button.dataset.shiftDelete, {
                    method: 'DELETE',
                    headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'Unable to delete shift.');
                window.location.reload();
            } catch (error) {
                window.alert(error.message);
            }
        });
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        errorBox.classList.add('d-none');
        errorBox.replaceChildren();
        const saveButton = document.getElementById('shiftSaveButton');
        saveButton.disabled = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
            });
            const result = await response.json();
            if (!response.ok) {
                const messages = Object.values(result.errors || {}).flat();
                if (!messages.length) messages.push(result.message || 'Unable to save shift.');
                messages.forEach(function (message) {
                    const item = document.createElement('div');
                    item.textContent = message;
                    errorBox.appendChild(item);
                });
                errorBox.classList.remove('d-none');
                return;
            }
            if (!result.success) throw new Error(result.message || 'Unable to save shift.');
            window.location.reload();
        } catch (error) {
            const item = document.createElement('div');
            item.textContent = error.message;
            errorBox.appendChild(item);
            errorBox.classList.remove('d-none');
        } finally {
            saveButton.disabled = false;
        }
    });

    @if(isset($errors) && $errors->any() && old('shift_form'))
        formModal.show();
    @endif
});
</script>
@endsection
