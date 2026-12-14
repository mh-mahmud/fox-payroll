@extends('layouts.master')

@section('content')
<main class="attendance-regularization-page">
    <header class="ar-page-header">
        <div>
            <h1>Attendance Regularizations</h1>
            <p>Review and manage employee attendance correction requests.</p>
        </div>
        <button type="button" class="ar-button ar-button--primary" data-bs-toggle="modal" data-bs-target="#ar-add-modal">
            <span aria-hidden="true">＋</span> Add Request
        </button>
    </header>

    @if (session('success'))
        <div class="ar-alert ar-alert--success" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="ar-alert ar-alert--error" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <section class="ar-summary-grid" aria-label="Regularization request summary">
        <article class="ar-summary-card">
            <span class="ar-summary-icon ar-summary-icon--blue" aria-hidden="true">▤</span>
            <div><small>Total Requests</small><strong>{{ number_format($totalRequests) }}</strong><span>All requests</span></div>
        </article>
        <article class="ar-summary-card">
            <span class="ar-summary-icon ar-summary-icon--orange" aria-hidden="true">◷</span>
            <div><small>Pending</small><strong>{{ number_format($counts->get('pending', 0)) }}</strong><span>Needs review</span></div>
        </article>
        <article class="ar-summary-card">
            <span class="ar-summary-icon ar-summary-icon--green" aria-hidden="true">✓</span>
            <div><small>Approved</small><strong>{{ number_format($counts->get('approved', 0)) }}</strong><span>{{ $approvedRate }}% approval rate</span></div>
        </article>
        <article class="ar-summary-card">
            <span class="ar-summary-icon ar-summary-icon--red" aria-hidden="true">×</span>
            <div><small>Rejected</small><strong>{{ number_format($counts->get('rejected', 0)) }}</strong><span>Declined requests</span></div>
        </article>
    </section>

    <form class="ar-filter-panel" method="GET" action="{{ route('attendance-regularizations.index') }}">
        <div class="ar-filter-row">
            <label class="ar-search-field">
                <span aria-hidden="true">⌕</span>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search employee or ID..." aria-label="Search employee or ID">
            </label>
            <label class="visually-hidden" for="ar-filter-employee">Employee</label>
            <select id="ar-filter-employee" name="employee_id">
                <option value="">All Employees</option>
                @foreach ($employeeOptions as $employee)
                    <option value="{{ $employee->id }}" @selected((string) request('employee_id') === (string) $employee->id)>
                        {{ $employee->name }}{{ $employee->employee_code ? ' ('.$employee->employee_code.')' : '' }}
                    </option>
                @endforeach
            </select>
            <label class="ar-date-field">
                <span>From</span>
                <input type="date" name="from_date" value="{{ request('from_date') }}" aria-label="From date">
            </label>
            <label class="ar-date-field">
                <span>To</span>
                <input type="date" name="to_date" value="{{ request('to_date') }}" aria-label="To date">
            </label>
            <input type="hidden" name="status" value="{{ $activeStatus }}">
            <input type="hidden" name="per_page" value="{{ $perPage }}">
            <button type="submit" class="ar-button ar-button--filter">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 5h16l-6.2 7.1v5.1l-3.6 1.8v-6.9L4 5Z"/></svg>
                Filters
            </button>
        </div>
        <nav class="ar-status-tabs" aria-label="Filter requests by status">
            @foreach (['all' => 'All Requests', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $tab => $label)
                @php
                    $tabCount = $tab === 'all' ? $totalRequests : $counts->get($tab, 0);
                    $tabUrl = route('attendance-regularizations.index', array_merge(request()->except('page'), ['status' => $tab]));
                @endphp
                <a class="{{ $activeStatus === $tab ? 'is-active' : '' }}" href="{{ $tabUrl }}" @if($activeStatus === $tab) aria-current="page" @endif>
                    {{ $label }} <span>{{ $tabCount }}</span>
                </a>
            @endforeach
        </nav>
    </form>

    <section class="ar-requests-section" aria-label="Attendance regularization requests">
        <div class="ar-request-grid">
            @forelse ($requests as $regularization)
                @php
                    $employee = $regularization->employee;
                    $record = $regularization->attendanceRecord;
                    $initials = collect(explode(' ', trim($employee?->name ?? 'Employee')))
                        ->filter()
                        ->take(2)
                        ->map(fn ($part) => mb_substr($part, 0, 1))
                        ->implode('');
                    $statusLabel = \App\Models\AttendanceRegularizationRequest::STATUSES[$regularization->status] ?? ucfirst($regularization->status);
                    $reviewFilters = request()->only(['status', 'q', 'employee_id', 'from_date', 'to_date', 'per_page']);
                @endphp
                <article class="ar-request-card">
                    <div class="ar-card-heading">
                        <div class="ar-person">
                            <span class="ar-avatar" aria-hidden="true">{{ $initials }}</span>
                            <span class="ar-person-copy">
                                <strong>{{ $employee?->name ?? 'Deleted employee' }}</strong>
                                <small>{{ $employee?->employee_code ?? 'No employee ID' }} · {{ $employee?->designationRecord?->name ?? 'Employee' }}</small>
                            </span>
                        </div>
                        <span class="ar-status-badge ar-status-badge--{{ $regularization->status }}">{{ $statusLabel }}</span>
                    </div>

                    <div class="ar-card-meta">
                        <span><i aria-hidden="true">▦</i> {{ $record?->attendance_date?->format('M d, Y') ?? 'Attendance record unavailable' }}</span>
                        <span>Requested {{ $regularization->created_at?->format('M d, Y') }}</span>
                    </div>

                    <div class="ar-time-comparison">
                        <div class="ar-time-block ar-time-block--original">
                            <small>Original Time</small>
                            <span>In <strong>{{ $regularization->original_check_in_at ? substr($regularization->original_check_in_at, 0, 5) : '—' }}</strong></span>
                            <span>Out <strong>{{ $regularization->original_check_out_at ? substr($regularization->original_check_out_at, 0, 5) : '—' }}</strong></span>
                        </div>
                        <span class="ar-time-arrow" aria-hidden="true">→</span>
                        <div class="ar-time-block ar-time-block--requested">
                            <small>Requested Time</small>
                            <span>In <strong>{{ substr($regularization->requested_check_in_at, 0, 5) }}</strong></span>
                            <span>Out <strong>{{ substr($regularization->requested_check_out_at, 0, 5) }}</strong></span>
                        </div>
                    </div>

                    <div class="ar-reason">
                        <small>Reason</small>
                        <p>{{ $regularization->reason }}</p>
                    </div>

                    <footer class="ar-card-actions">
                        <button
                            type="button"
                            class="ar-icon-button ar-icon-button--view js-ar-view"
                            aria-label="View request from {{ $employee?->name ?? 'employee' }}"
                            title="View request"
                            data-bs-toggle="modal"
                            data-bs-target="#ar-view-modal"
                            data-employee="{{ $employee?->name ?? 'Deleted employee' }}"
                            data-employee-code="{{ $employee?->employee_code ?? 'No employee ID' }}"
                            data-date="{{ $record?->attendance_date?->format('M d, Y') ?? 'Unavailable' }}"
                            data-requested-on="{{ $regularization->created_at?->format('M d, Y') }}"
                            data-status="{{ $statusLabel }}"
                            data-status-key="{{ $regularization->status }}"
                            data-original-in="{{ $regularization->original_check_in_at ? substr($regularization->original_check_in_at, 0, 5) : '—' }}"
                            data-original-out="{{ $regularization->original_check_out_at ? substr($regularization->original_check_out_at, 0, 5) : '—' }}"
                            data-requested-in="{{ substr($regularization->requested_check_in_at, 0, 5) }}"
                            data-requested-out="{{ substr($regularization->requested_check_out_at, 0, 5) }}"
                            data-reason="{{ $regularization->reason }}"
                        >
                            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                            View
                        </button>
                        @if ($regularization->status === 'pending')
                            <form method="POST" action="{{ route('attendance-regularizations.approve', $regularization) }}" class="ar-review-form" data-confirm="Approve this attendance correction?">
                                @csrf
                                @foreach ($reviewFilters as $key => $value)
                                    @if (is_scalar($value))
                                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                    @endif
                                @endforeach
                                <button type="submit" class="ar-icon-button ar-icon-button--approve" aria-label="Approve request" title="Approve request">
                                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m5 12 4.5 4.5L19 7"/></svg>
                                    Approve
                                </button>
                            </form>
                            <form method="POST" action="{{ route('attendance-regularizations.reject', $regularization) }}" class="ar-review-form" data-confirm="Reject this attendance correction?">
                                @csrf
                                @foreach ($reviewFilters as $key => $value)
                                    @if (is_scalar($value))
                                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                    @endif
                                @endforeach
                                <button type="submit" class="ar-icon-button ar-icon-button--reject" aria-label="Reject request" title="Reject request">
                                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></svg>
                                    Reject
                                </button>
                            </form>
                        @endif
                    </footer>
                </article>
            @empty
                <div class="ar-empty-state">
                    <span aria-hidden="true">▤</span>
                    <strong>No regularization requests found</strong>
                    <p>Requests will appear here after an employee submits an attendance correction.</p>
                </div>
            @endforelse
        </div>

        @if ($requests->hasPages() || $requests->total() > 0)
            <footer class="ar-pagination">
                <span>Showing {{ $requests->firstItem() ?? 0 }} to {{ $requests->lastItem() ?? 0 }} of {{ $requests->total() }} results</span>
                <div class="ar-pagination-controls">
                    <form method="GET" action="{{ route('attendance-regularizations.index') }}">
                        @foreach (request()->except(['page', 'per_page']) as $key => $value)
                            @if (is_scalar($value))
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endif
                        @endforeach
                        <label for="ar-per-page">Rows per page:</label>
                        <select id="ar-per-page" name="per_page" onchange="this.form.submit()">
                            @foreach ([9, 18, 27] as $pageSize)
                                <option value="{{ $pageSize }}" @selected($perPage === $pageSize)>{{ $pageSize }}</option>
                            @endforeach
                        </select>
                    </form>
                    {{ $requests->onEachSide(1)->links('pagination::bootstrap-4') }}
                </div>
            </footer>
        @endif
    </section>

    <div class="modal fade" id="ar-add-modal" tabindex="-1" aria-labelledby="ar-add-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered ar-modal-dialog">
            <div class="modal-content ar-modal">
                <form method="POST" action="{{ route('attendance-regularizations.store') }}" id="ar-add-form" data-records-url="{{ route('attendance-regularizations.attendance-records') }}">
                    @csrf
                    @foreach (request()->only(['status', 'q', 'employee_id', 'from_date', 'to_date', 'per_page']) as $key => $value)
                        @if (is_scalar($value))
                            <input type="hidden" name="{{ 'return_'.$key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <header class="ar-modal-header">
                        <div><h2 id="ar-add-title">Add Regularization Request</h2><p>Enter the corrected attendance information.</p></div>
                        <button type="button" class="ar-modal-close" data-bs-dismiss="modal" aria-label="Close">&times;</button>
                    </header>
                    <div class="ar-modal-body">
                        <div class="ar-form-field">
                            <label for="ar-employee">Employee <span>*</span></label>
                            <select id="ar-employee" name="employee_id" required>
                                <option value="">Select an employee</option>
                                @foreach ($employeeOptions as $employee)
                                    <option value="{{ $employee->id }}" @selected((string) old('employee_id') === (string) $employee->id)>
                                        {{ $employee->name }}{{ $employee->employee_code ? ' ('.$employee->employee_code.')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="ar-form-field">
                            <label for="ar-attendance-record">Attendance Record <span>*</span></label>
                            <select id="ar-attendance-record" name="attendance_record_id" required disabled data-selected="{{ old('attendance_record_id') }}">
                                <option value="">Select an employee first</option>
                            </select>
                            <small id="ar-record-help" class="ar-field-help">Choose the date to correct.</small>
                        </div>
                        <div class="ar-form-columns">
                            <div class="ar-form-field">
                                <label for="ar-requested-in">Requested Clock In <span>*</span></label>
                                <input type="time" id="ar-requested-in" name="requested_check_in_at" value="{{ old('requested_check_in_at') }}" required>
                            </div>
                            <div class="ar-form-field">
                                <label for="ar-requested-out">Requested Clock Out <span>*</span></label>
                                <input type="time" id="ar-requested-out" name="requested_check_out_at" value="{{ old('requested_check_out_at') }}" required>
                            </div>
                        </div>
                        <div class="ar-form-field">
                            <label for="ar-reason">Reason <span>*</span></label>
                            <textarea id="ar-reason" name="reason" rows="4" maxlength="2000" placeholder="Explain why this attendance correction is needed..." required>{{ old('reason') }}</textarea>
                        </div>
                    </div>
                    <footer class="ar-modal-footer">
                        <button type="button" class="ar-button ar-button--secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="ar-button ar-button--primary">Submit Request</button>
                    </footer>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="ar-view-modal" tabindex="-1" aria-labelledby="ar-view-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered ar-modal-dialog">
            <div class="modal-content ar-modal">
                <header class="ar-modal-header">
                    <div><h2 id="ar-view-title">Regularization Request</h2><p id="ar-view-employee"></p></div>
                    <button type="button" class="ar-modal-close" data-bs-dismiss="modal" aria-label="Close">&times;</button>
                </header>
                <div class="ar-modal-body">
                    <div class="ar-view-meta">
                        <div><small>Attendance Date</small><strong id="ar-view-date"></strong></div>
                        <div><small>Requested On</small><strong id="ar-view-requested-on"></strong></div>
                        <div><small>Status</small><span id="ar-view-status" class="ar-status-badge"></span></div>
                    </div>
                    <div class="ar-time-comparison ar-time-comparison--modal">
                        <div class="ar-time-block ar-time-block--original">
                            <small>Original Time</small>
                            <span>Clock In <strong id="ar-view-original-in"></strong></span>
                            <span>Clock Out <strong id="ar-view-original-out"></strong></span>
                        </div>
                        <span class="ar-time-arrow" aria-hidden="true">→</span>
                        <div class="ar-time-block ar-time-block--requested">
                            <small>Requested Time</small>
                            <span>Clock In <strong id="ar-view-requested-in"></strong></span>
                            <span>Clock Out <strong id="ar-view-requested-out"></strong></span>
                        </div>
                    </div>
                    <div class="ar-view-reason"><small>Reason</small><p id="ar-view-reason"></p></div>
                </div>
                <footer class="ar-modal-footer">
                    <button type="button" class="ar-button ar-button--secondary" data-bs-dismiss="modal">Close</button>
                </footer>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const addForm = document.getElementById('ar-add-form');
    const employeeSelect = document.getElementById('ar-employee');
    const recordSelect = document.getElementById('ar-attendance-record');
    const recordHelp = document.getElementById('ar-record-help');
    const selectedRecordId = recordSelect.dataset.selected;
    let attendanceRecords = [];

    async function loadAttendanceRecords(employeeId, selectedId = '') {
        recordSelect.replaceChildren(new Option('Loading attendance records...', ''));
        recordSelect.disabled = true;
        recordHelp.textContent = 'Loading records for this employee...';
        attendanceRecords = [];

        try {
            const response = await fetch(addForm.dataset.recordsUrl + '?employee_id=' + encodeURIComponent(employeeId), {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) {
                throw new Error('The attendance records could not be loaded (HTTP ' + response.status + ').');
            }
            attendanceRecords = await response.json();
            recordSelect.replaceChildren(new Option('Select an attendance date', ''));

            attendanceRecords.forEach(function (record) {
                const label = record.date + ' · In ' + (record.check_in || '—') + ' · Out ' + (record.check_out || '—');
                const option = new Option(label, record.id);
                if (String(record.id) === String(selectedId)) {
                    option.selected = true;
                }
                recordSelect.add(option);
            });

            recordSelect.disabled = attendanceRecords.length === 0;
            recordHelp.textContent = attendanceRecords.length
                ? 'Select the attendance date to correct.'
                : 'No attendance records were found for this employee.';
            if (!attendanceRecords.length) {
                recordSelect.replaceChildren(new Option('No attendance records available', ''));
            }
        } catch (error) {
            recordSelect.replaceChildren(new Option('Unable to load records', ''));
            recordHelp.textContent = error.message || 'Attendance records could not be loaded. Please try again.';
            recordSelect.disabled = true;
        }
    }

    employeeSelect.addEventListener('change', function () {
        if (this.value) {
            loadAttendanceRecords(this.value);
        } else {
            recordSelect.replaceChildren(new Option('Select an employee first', ''));
            recordSelect.disabled = true;
            recordHelp.textContent = 'Choose an employee to load attendance records.';
        }
    });

    recordSelect.addEventListener('change', function () {
        const selected = attendanceRecords.find(function (record) {
            return String(record.id) === String(recordSelect.value);
        });
        if (!selected) {
            return;
        }
        document.getElementById('ar-requested-in').value = selected.check_in || '';
        document.getElementById('ar-requested-out').value = selected.check_out || '';
    });

    document.querySelectorAll('.js-ar-view').forEach(function (button) {
        button.addEventListener('click', function () {
            const data = this.dataset;
            document.getElementById('ar-view-employee').textContent = data.employee + ' · ' + data.employeeCode;
            document.getElementById('ar-view-date').textContent = data.date;
            document.getElementById('ar-view-requested-on').textContent = data.requestedOn;
            document.getElementById('ar-view-original-in').textContent = data.originalIn;
            document.getElementById('ar-view-original-out').textContent = data.originalOut;
            document.getElementById('ar-view-requested-in').textContent = data.requestedIn;
            document.getElementById('ar-view-requested-out').textContent = data.requestedOut;
            document.getElementById('ar-view-reason').textContent = data.reason;
            const status = document.getElementById('ar-view-status');
            status.textContent = data.status;
            status.className = 'ar-status-badge ar-status-badge--' + data.statusKey;
        });
    });

    document.querySelectorAll('.ar-review-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    @if (old('employee_id'))
        loadAttendanceRecords(@json(old('employee_id')), selectedRecordId);
        if (window.bootstrap && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('ar-add-modal')).show();
        }
    @endif
});
</script>
@endsection
