@extends('layouts.master')

@section('content')
<main class="attendance-records-page">
    <header class="attendance-page-header">
        <div>
            <h1>Attendance Records</h1>
            <p>
                View and manage monthly attendance records.
                @if ($hasDemoData)
                    <span class="attendance-demo-badge" title="Generated sample data, not live device punches">Demo data · not live device punches</span>
                @endif
            </p>
        </div>
        <div class="attendance-header-actions">
            <button type="button" class="attendance-action-button" disabled title="Export is not available yet">
                <span aria-hidden="true">⇩</span> Export
            </button>
            <button type="button" class="attendance-action-button" disabled title="Import is not available yet">
                <span aria-hidden="true">⇧</span> Import
            </button>
            <button type="button" id="attendance-add-record" class="attendance-action-button attendance-action-button--add">
                <span aria-hidden="true">＋</span> Add Record
            </button>
        </div>
    </header>

    @if (session('success'))
        <div class="attendance-alert attendance-alert--success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="attendance-alert attendance-alert--error">
            Please review the attendance form: {{ $errors->first() }}
        </div>
    @endif

    <form class="attendance-filter-panel" method="GET" action="{{ route('attendance-records.index') }}">
        <div class="attendance-filter-row">
            <div class="attendance-filter-fields">
                <label class="visually-hidden" for="attendance-employee">Employee</label>
                <select id="attendance-employee" name="employee_id" aria-label="Employee">
                    <option value="">All Employees</option>
                    @foreach ($employeeOptions as $option)
                        <option value="{{ $option->id }}" @selected((string) request('employee_id') === (string) $option->id)>
                            {{ $option->name }}{{ $option->employee_code ? ' ('.$option->employee_code.')' : '' }}
                        </option>
                    @endforeach
                </select>
                <label class="visually-hidden" for="attendance-month">Month</label>
                <select id="attendance-month" name="month" aria-label="Month">
                    @foreach (range(1, 12) as $monthNumber)
                        <option value="{{ $monthNumber }}" @selected($month === $monthNumber)>
                            {{ \Illuminate\Support\Carbon::createFromDate(2000, $monthNumber, 1)->format('F') }}
                        </option>
                    @endforeach
                </select>
                <label class="visually-hidden" for="attendance-year">Year</label>
                <select id="attendance-year" name="year" aria-label="Year">
                    @foreach ($years as $yearOption)
                        <option value="{{ $yearOption }}" @selected($year === $yearOption)>{{ $yearOption }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="attendance-filter-button">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 5h16l-6.2 7.1v5.1l-3.6 1.8v-6.9L4 5Z"/></svg>
                Filters
            </button>
        </div>
        <div class="attendance-filter-chips">
            <span>Month: {{ $monthName }}</span>
            <span>Year: {{ $year }}</span>
        </div>
    </form>

    <div class="attendance-legend" aria-label="Attendance status legend">
        @foreach ($statuses as $status => $label)
            <span class="attendance-legend-item">
                <i class="attendance-status-icon attendance-status-icon--{{ $status }}" aria-hidden="true"></i>{{ $label }}
            </span>
        @endforeach
        <span class="attendance-legend-item"><i class="attendance-mini-icon attendance-mini-icon--late" aria-hidden="true"></i>Late</span>
        <span class="attendance-legend-item"><i class="attendance-mini-icon attendance-mini-icon--early" aria-hidden="true"></i>Early Departure</span>
        <span class="attendance-legend-item"><i class="attendance-mini-icon attendance-mini-icon--overtime" aria-hidden="true"></i>Overtime</span>
    </div>

    <section class="attendance-table-panel" aria-label="Monthly attendance records">
        <div class="attendance-table-scroll">
            <table class="attendance-grid">
                <thead>
                    <tr class="attendance-month-row">
                        <th></th>
                        <th colspan="{{ $monthDays->count() }}">{{ $monthLabel }}</th>
                        <th></th>
                    </tr>
                    <tr class="attendance-date-row">
                        <th class="attendance-employee-heading">Employee</th>
                        @foreach ($monthDays as $date)
                            <th class="attendance-day-heading {{ $date->isWeekend() ? 'is-weekend' : '' }}">
                                <span>{{ $date->day }}</span>
                                <small>{{ $date->format('D') }}</small>
                            </th>
                        @endforeach
                        <th class="attendance-total-heading">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($employees as $employee)
                        <tr>
                            <th class="attendance-employee-cell">
                                <div class="attendance-employee">
                                    @if ($employee->profile_image)
                                        <img src="{{ route('employee-profile', $employee) }}" alt="">
                                    @else
                                        <span class="attendance-employee-initials" aria-hidden="true">
                                            {{ collect(explode(' ', trim($employee->name)))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}
                                        </span>
                                    @endif
                                    <span class="attendance-employee-copy">
                                        <strong>{{ $employee->name }}</strong>
                                        <small>{{ $employee->designationRecord?->name ?? $employee->departmentRecord?->name ?? 'Employee' }}</small>
                                    </span>
                                </div>
                            </th>
                            @foreach ($monthDays as $date)
                                @php
                                    $cell = $employee->attendance_grid->get($date->day);
                                    $status = $cell['status'];
                                    $record = $cell['record'];
                                    $statusLabel = $statuses[$status] ?? 'Attendance Not Added';
                                    $checkIn = $record?->check_in_at ? substr($record->check_in_at, 0, 5) : '';
                                    $checkOut = $record?->check_out_at ? substr($record->check_out_at, 0, 5) : '';
                                @endphp
                                <td class="attendance-day-cell {{ $date->isWeekend() ? 'is-weekend' : '' }}">
                                    <button
                                        type="button"
                                        class="attendance-cell-content js-attendance-trigger"
                                        aria-label="{{ $date->format('F j, Y') }}: {{ $statusLabel }}. Hover for details; click to edit."
                                        aria-describedby="attendance-hover-card"
                                        aria-haspopup="dialog"
                                        data-record-id="{{ $record?->id ?? '' }}"
                                        data-update-url="{{ $record ? route('attendance-records.update', $record) : '' }}"
                                        data-employee-id="{{ $employee->id }}"
                                        data-date="{{ $date->toDateString() }}"
                                        data-status="{{ $status }}"
                                        data-status-label="{{ $statusLabel }}"
                                        data-check-in="{{ $checkIn }}"
                                        data-check-out="{{ $checkOut }}"
                                        data-total-hours="{{ $record?->total_hours ?? '' }}"
                                        data-is-late="{{ $record?->is_late ? '1' : '0' }}"
                                        data-is-early-departure="{{ $record?->is_early_departure ? '1' : '0' }}"
                                        data-overtime-minutes="{{ $record?->overtime_minutes ?? 0 }}"
                                        data-notes="{{ $record?->notes ?? '' }}"
                                    >
                                        <i class="attendance-status-icon attendance-status-icon--{{ $status }}" aria-hidden="true"></i>
                                        <span class="attendance-cell-flags">
                                            @if ($record?->is_late)
                                                <i class="attendance-mini-icon attendance-mini-icon--late" aria-label="Late"></i>
                                            @endif
                                            @if ($record?->is_early_departure)
                                                <i class="attendance-mini-icon attendance-mini-icon--early" aria-label="Early departure"></i>
                                            @endif
                                            @if ($record?->overtime_minutes > 0)
                                                <i class="attendance-mini-icon attendance-mini-icon--overtime" aria-label="{{ $record->overtime_minutes }} overtime minutes"></i>
                                            @endif
                                        </span>
                                    </button>
                                </td>
                            @endforeach
                            <td class="attendance-total-cell">{{ $employee->attendance_total }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $monthDays->count() + 2 }}">
                                <div class="attendance-empty-state">No employees found.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="attendance-pagination">
            <span class="attendance-result-count">
                Showing {{ $employees->firstItem() ?? 0 }} to {{ $employees->lastItem() ?? 0 }}
                of {{ $employees->total() }} results
            </span>
            <div class="attendance-pagination-controls">
                <form method="GET" action="{{ route('attendance-records.index') }}" class="attendance-per-page">
                    @if (request('employee_id'))
                        <input type="hidden" name="employee_id" value="{{ request('employee_id') }}">
                    @endif
                    <input type="hidden" name="month" value="{{ $month }}">
                    <input type="hidden" name="year" value="{{ $year }}">
                    <label for="attendance-per-page">Rows per page:</label>
                    <select id="attendance-per-page" name="per_page" onchange="this.form.submit()">
                        @foreach ([10, 25, 50] as $pageSize)
                            <option value="{{ $pageSize }}" @selected($perPage === $pageSize)>{{ $pageSize }}</option>
                        @endforeach
                    </select>
                </form>
                {{ $employees->onEachSide(1)->links('pagination::bootstrap-4') }}
            </div>
        </footer>
    </section>

    <div class="modal fade" id="attendance-record-modal" tabindex="-1" aria-labelledby="attendance-record-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered attendance-modal-dialog">
            <div class="modal-content attendance-record-modal">
                <form id="attendance-record-form" method="POST" action="{{ route('attendance-records.store') }}" data-store-url="{{ route('attendance-records.store') }}" data-default-date="{{ $defaultDate }}">
                    @csrf
                    <input type="hidden" name="_method" id="attendance-form-method" value="POST">
                    <input type="hidden" name="record_id" id="attendance-record-id" value="{{ old('record_id') }}">
                    <input type="hidden" name="return_employee_id" value="{{ request('employee_id') }}">
                    <input type="hidden" name="return_month" value="{{ $month }}">
                    <input type="hidden" name="return_year" value="{{ $year }}">
                    <input type="hidden" name="return_per_page" value="{{ $perPage }}">

                    <div class="attendance-modal-header">
                        <h2 id="attendance-record-modal-title">Add New Attendance Record</h2>
                        <button type="button" class="attendance-modal-close" data-bs-dismiss="modal" aria-label="Close">&times;</button>
                    </div>
                    <div class="attendance-modal-body">
                        <label for="attendance-form-employee">Employee <span>*</span></label>
                        <select id="attendance-form-employee" name="employee_id" required>
                            <option value="">Select Employee</option>
                            @foreach ($employeeOptions as $option)
                                <option value="{{ $option->id }}" @selected((string) old('employee_id') === (string) $option->id)>
                                    {{ $option->name }}{{ $option->employee_code ? ' ('.$option->employee_code.')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('employee_id')<small class="attendance-field-error">{{ $message }}</small>@enderror

                        <label for="attendance-form-date">Date <span>*</span></label>
                        <input id="attendance-form-date" name="attendance_date" type="date" value="{{ old('attendance_date', $defaultDate) }}" required>
                        @error('attendance_date')<small class="attendance-field-error">{{ $message }}</small>@enderror

                        <label for="attendance-form-status">Attendance Status <span>*</span></label>
                        <select id="attendance-form-status" name="status" required>
                            @foreach ($statuses as $statusValue => $statusLabel)
                                <option value="{{ $statusValue }}" @selected(old('status', 'present') === $statusValue)>{{ $statusLabel }}</option>
                            @endforeach
                        </select>
                        @error('status')<small class="attendance-field-error">{{ $message }}</small>@enderror

                        <label for="attendance-form-check-in">Clock In Time <span class="attendance-time-required">*</span></label>
                        <input id="attendance-form-check-in" name="check_in_at" type="time" value="{{ old('check_in_at') }}" required>
                        @error('check_in_at')<small class="attendance-field-error">{{ $message }}</small>@enderror

                        <label for="attendance-form-check-out">Clock Out Time <span class="attendance-time-required">*</span></label>
                        <input id="attendance-form-check-out" name="check_out_at" type="time" value="{{ old('check_out_at') }}" required>
                        @error('check_out_at')<small class="attendance-field-error">{{ $message }}</small>@enderror

                        <div class="attendance-marker-options" id="attendance-marker-options">
                            <label class="attendance-marker-option">
                                <input id="attendance-form-late" name="is_late" type="checkbox" value="1" @checked(old('is_late'))>
                                <span>Late</span>
                            </label>
                            <label class="attendance-marker-option">
                                <input id="attendance-form-early" name="is_early_departure" type="checkbox" value="1" @checked(old('is_early_departure'))>
                                <span>Early Departure</span>
                            </label>
                            <label class="attendance-marker-option">
                                <input id="attendance-form-overtime" name="has_overtime" type="checkbox" value="1" @checked(old('has_overtime'))>
                                <span>Overtime</span>
                            </label>
                            <div class="attendance-overtime-input">
                                <label for="attendance-form-overtime-minutes">Overtime Minutes</label>
                                <input id="attendance-form-overtime-minutes" name="overtime_minutes" type="number" min="1" max="65535" value="{{ old('overtime_minutes') }}">
                                @error('overtime_minutes')<small class="attendance-field-error">{{ $message }}</small>@enderror
                            </div>
                        </div>
                        @error('is_late')<small class="attendance-field-error">{{ $message }}</small>@enderror
                        @error('is_early_departure')<small class="attendance-field-error">{{ $message }}</small>@enderror
                        @error('has_overtime')<small class="attendance-field-error">{{ $message }}</small>@enderror

                        <label for="attendance-form-notes">Notes</label>
                        <textarea id="attendance-form-notes" name="notes" rows="3" placeholder="e.g. Working from home...">{{ old('notes') }}</textarea>
                        @error('notes')<small class="attendance-field-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="attendance-modal-footer">
                        <button type="button" class="attendance-cancel-button" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="attendance-save-button">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="attendance-hover-card" class="attendance-hover-card" role="dialog" aria-label="Attendance details" hidden>
        <div><span>Date:</span><strong data-hover-date></strong></div>
        <div><span>Status:</span><strong data-hover-status></strong></div>
        <div><span>Clock In:</span><strong data-hover-check-in></strong></div>
        <div><span>Clock Out:</span><strong data-hover-check-out></strong></div>
        <div><span>Total Hours:</span><strong data-hover-total-hours></strong></div>
        <button type="button" data-hover-edit>Click to edit</button>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalElement = document.getElementById('attendance-record-modal');
    const form = document.getElementById('attendance-record-form');
    const hoverCard = document.getElementById('attendance-hover-card');
    const formMethod = document.getElementById('attendance-form-method');
    const recordId = document.getElementById('attendance-record-id');
    const statusInput = document.getElementById('attendance-form-status');
    const employeeSelect = document.getElementById('attendance-form-employee');
    const dateInput = document.getElementById('attendance-form-date');
    const checkInInput = document.getElementById('attendance-form-check-in');
    const checkOutInput = document.getElementById('attendance-form-check-out');
    const lateInput = document.getElementById('attendance-form-late');
    const earlyInput = document.getElementById('attendance-form-early');
    const overtimeInput = document.getElementById('attendance-form-overtime');
    const overtimeMinutesInput = document.getElementById('attendance-form-overtime-minutes');
    const notesInput = document.getElementById('attendance-form-notes');
    const clockedStatuses = ['present', 'half_day'];
    const editableStatuses = @json(array_keys($statuses));
    const hoverFields = {
        date: hoverCard.querySelector('[data-hover-date]'),
        status: hoverCard.querySelector('[data-hover-status]'),
        checkIn: hoverCard.querySelector('[data-hover-check-in]'),
        checkOut: hoverCard.querySelector('[data-hover-check-out]'),
        totalHours: hoverCard.querySelector('[data-hover-total-hours]')
    };
    let activeTrigger = null;
    let hideTimer;

    function updateStatusFields() {
        const requiresTimes = clockedStatuses.includes(statusInput.value);
        checkInInput.required = requiresTimes;
        checkOutInput.required = requiresTimes;
        document.querySelectorAll('.attendance-time-required').forEach(function (marker) {
            marker.hidden = !requiresTimes;
        });

        overtimeMinutesInput.disabled = !overtimeInput.checked;
        overtimeMinutesInput.required = overtimeInput.checked;
    }

    function showHoverCard(trigger) {
        activeTrigger = trigger;
        hoverFields.date.textContent = trigger.dataset.date || '—';
        hoverFields.status.textContent = trigger.dataset.statusLabel || 'Attendance Not Added';
        hoverFields.status.className = 'attendance-hover-status attendance-hover-status--' + (trigger.dataset.status || 'not_added');
        hoverFields.checkIn.textContent = trigger.dataset.checkIn || '—';
        hoverFields.checkOut.textContent = trigger.dataset.checkOut || '—';
        hoverFields.totalHours.textContent = trigger.dataset.totalHours || '—';
        hoverCard.querySelector('[data-hover-edit]').textContent = trigger.dataset.recordId ? 'Click to edit' : 'Click to add record';
        hoverCard.hidden = false;

        const bounds = trigger.getBoundingClientRect();
        const left = Math.max(8, Math.min(
            bounds.left + (bounds.width - hoverCard.offsetWidth) / 2,
            window.innerWidth - hoverCard.offsetWidth - 8
        ));
        let top = bounds.top - hoverCard.offsetHeight - 8;
        if (top < 8) {
            top = Math.min(bounds.bottom + 8, window.innerHeight - hoverCard.offsetHeight - 8);
        }

        hoverCard.style.left = left + 'px';
        hoverCard.style.top = top + 'px';
    }

    function openModal(trigger, adding = false) {
        window.clearTimeout(hideTimer);
        hoverCard.hidden = true;
        form.reset();

        if (adding) {
            form.action = form.dataset.storeUrl;
            formMethod.value = 'POST';
            recordId.value = '';
            statusInput.value = 'present';
            document.getElementById('attendance-record-modal-title').textContent = 'Add New Attendance Record';
            employeeSelect.value = '';
            dateInput.value = form.dataset.defaultDate;
            checkInInput.value = '';
            checkOutInput.value = '';
            lateInput.checked = false;
            earlyInput.checked = false;
            overtimeInput.checked = false;
            overtimeMinutesInput.value = '';
            notesInput.value = '';
        } else {
            const isExisting = Boolean(trigger.dataset.recordId);
            form.action = isExisting ? trigger.dataset.updateUrl : form.dataset.storeUrl;
            formMethod.value = isExisting ? 'PUT' : 'POST';
            recordId.value = trigger.dataset.recordId || '';
            statusInput.value = isExisting && editableStatuses.includes(trigger.dataset.status)
                ? trigger.dataset.status
                : 'present';
            document.getElementById('attendance-record-modal-title').textContent = isExisting
                ? 'Edit Attendance Record'
                : 'Add New Attendance Record';
            employeeSelect.value = trigger.dataset.employeeId || '';
            dateInput.value = trigger.dataset.date || form.dataset.defaultDate;
            checkInInput.value = trigger.dataset.checkIn || '';
            checkOutInput.value = trigger.dataset.checkOut || '';
            lateInput.checked = trigger.dataset.isLate === '1';
            earlyInput.checked = trigger.dataset.isEarlyDeparture === '1';
            const overtimeMinutes = Number(trigger.dataset.overtimeMinutes || 0);
            overtimeInput.checked = overtimeMinutes > 0;
            overtimeMinutesInput.value = overtimeMinutes > 0 ? String(overtimeMinutes) : '';
            notesInput.value = trigger.dataset.notes || '';
        }

        updateStatusFields();
        bootstrap.Modal.getOrCreateInstance(modalElement).show();
    }

    function scheduleHide() {
        hideTimer = window.setTimeout(function () {
            hoverCard.hidden = true;
            activeTrigger = null;
        }, 250);
    }

    document.querySelectorAll('.js-attendance-trigger').forEach(function (trigger) {
        trigger.addEventListener('mouseenter', function () {
            window.clearTimeout(hideTimer);
            showHoverCard(trigger);
        });
        trigger.addEventListener('mouseleave', scheduleHide);
        trigger.addEventListener('focus', function () {
            showHoverCard(trigger);
        });
        trigger.addEventListener('blur', scheduleHide);
        trigger.addEventListener('click', function () {
            openModal(trigger);
        });
    });

    hoverCard.addEventListener('mouseenter', function () {
        window.clearTimeout(hideTimer);
    });
    hoverCard.addEventListener('mouseleave', scheduleHide);
    hoverCard.querySelector('[data-hover-edit]').addEventListener('click', function () {
        if (activeTrigger) {
            openModal(activeTrigger);
        }
    });

    document.getElementById('attendance-add-record').addEventListener('click', function () {
        openModal(null, true);
    });
    statusInput.addEventListener('change', function () {
        updateStatusFields();
    });
    overtimeInput.addEventListener('change', function () {
        updateStatusFields();
    });
    window.addEventListener('scroll', function () {
        hoverCard.hidden = true;
    }, true);

    if (@json($errors->any())) {
        const oldRecordId = @json(old('record_id'));
        const trigger = oldRecordId
            ? Array.from(document.querySelectorAll('.js-attendance-trigger')).find(function (item) {
                return item.dataset.recordId === String(oldRecordId);
            })
            : null;
        if (trigger) {
            openModal(trigger);
        } else {
            openModal(null, true);
        }
        employeeSelect.value = @json(old('employee_id', ''));
        dateInput.value = @json(old('attendance_date', $defaultDate));
        checkInInput.value = @json(old('check_in_at', ''));
        checkOutInput.value = @json(old('check_out_at', ''));
        statusInput.value = @json(old('status', 'present'));
        lateInput.checked = @json((bool) old('is_late'));
        earlyInput.checked = @json((bool) old('is_early_departure'));
        overtimeInput.checked = @json((bool) old('has_overtime'));
        overtimeMinutesInput.value = @json(old('overtime_minutes', ''));
        notesInput.value = @json(old('notes', ''));
        updateStatusFields();
        bootstrap.Modal.getOrCreateInstance(modalElement).show();
    }
});
</script>
@endsection
