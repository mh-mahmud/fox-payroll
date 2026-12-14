@extends('layouts.master')

@section('content')
@php
    $navigationFilters = request()->except(['date', 'page']);
    $previousMonth = $selectedDate->copy()->subMonthNoOverflow()->toDateString();
    $nextMonth = $selectedDate->copy()->addMonthNoOverflow()->toDateString();
    $previousWeek = $selectedDate->copy()->subWeek()->toDateString();
    $nextWeek = $selectedDate->copy()->addWeek()->toDateString();
@endphp

<main class="biometric-attendance-page">
    <header class="biometric-page-heading">
        <div>
            <h1>Biometric Attendance</h1>
            <p>View and manage biometric attendance logs.</p>
        </div>
    </header>

    @if ($hasDemoData)
        <div class="biometric-demo-notice">
            These sample punches are generated from attendance records; live device punch ingestion is not configured.
        </div>
    @endif

    <section class="biometric-calendar-card" aria-label="Attendance date selector">
        <div class="biometric-calendar-toolbar">
            <a href="{{ route('biometric-attendance.index', array_merge($navigationFilters, ['date' => $previousMonth])) }}" aria-label="Previous month">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
            </a>
            <div class="biometric-calendar-summary">
                <strong>{{ $monthLabel }}</strong>
                <span>Showing: {{ $selectedDate->toDateString() }}</span>
                <span class="biometric-record-count">{{ $records->total() }} records</span>
            </div>
            <a href="{{ route('biometric-attendance.index', array_merge($navigationFilters, ['date' => $nextMonth])) }}" aria-label="Next month">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        </div>
        <div class="biometric-week-strip">
            <a class="biometric-week-arrow" href="{{ route('biometric-attendance.index', array_merge($navigationFilters, ['date' => $previousWeek])) }}" aria-label="Previous week">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
            </a>
            @foreach ($weekDays as $date)
                <a
                    class="biometric-week-day {{ $date->isSameDay($selectedDate) ? 'is-selected' : '' }}"
                    href="{{ route('biometric-attendance.index', array_merge($navigationFilters, ['date' => $date->toDateString()])) }}"
                    aria-current="{{ $date->isSameDay($selectedDate) ? 'date' : 'false' }}"
                >
                    <span>{{ strtoupper($date->format('D')) }}</span>
                    <strong>{{ $date->format('d') }}</strong>
                    @if ($date->isToday())
                        <i aria-hidden="true"></i>
                    @endif
                </a>
            @endforeach
            <a class="biometric-week-arrow" href="{{ route('biometric-attendance.index', array_merge($navigationFilters, ['date' => $nextWeek])) }}" aria-label="Next week">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        </div>
    </section>

    <form class="biometric-filter-panel" method="GET" action="{{ route('biometric-attendance.index') }}">
        <input type="hidden" name="date" value="{{ $selectedDate->toDateString() }}">
        <label class="biometric-search-field">
            <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search by employee name or code">
        </label>
        <label class="visually-hidden" for="biometric-employee-filter">Employee</label>
        <select id="biometric-employee-filter" name="employee_id">
            <option value="">All Employees</option>
            @foreach ($employeeOptions as $employeeOption)
                <option value="{{ $employeeOption->id }}" @selected((string) request('employee_id') === (string) $employeeOption->id)>
                    {{ $employeeOption->name }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="biometric-filter-button">
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 5h16l-6.2 7.1v5.1l-3.6 1.8v-6.9L4 5Z"/></svg>
            Filters
        </button>
    </form>

    <section class="biometric-table-card" aria-label="Biometric attendance entries">
        <div class="biometric-table-scroll">
            <table class="biometric-table">
                <thead>
                    <tr>
                        <th class="biometric-number-column">#</th>
                        <th>Employee</th>
                        <th>Designation</th>
                        <th class="biometric-punch-column">Clock In &amp; Out</th>
                        <th class="biometric-actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        @php
                            $employee = $record->employee;
                            $statusLabel = \App\Models\AttendanceRecord::STATUSES[$record->status] ?? ucfirst($record->status);
                            $punchCount = ($record->check_in_at ? 1 : 0) + ($record->check_out_at ? 1 : 0);
                        @endphp
                        <tr>
                            <td class="biometric-row-number">{{ $records->firstItem() + $loop->index }}</td>
                            <td>
                                <div class="biometric-employee">
                                    @if ($employee?->profile_image)
                                        <img src="{{ route('employee-profile', $employee) }}" alt="">
                                    @else
                                        <span class="biometric-avatar-fallback" aria-hidden="true">
                                            {{ collect(explode(' ', trim($employee?->name ?? 'Employee')))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}
                                        </span>
                                    @endif
                                    <span>
                                        <strong>{{ $employee?->name ?? 'Unknown employee' }}</strong>
                                        <small>Employee Code: {{ $employee?->employee_code ?? '—' }}</small>
                                    </span>
                                </div>
                            </td>
                            <td class="biometric-designation">{{ $employee?->designationRecord?->name ?? '—' }}</td>
                            <td>
                                <div class="biometric-punch-track" aria-label="Clock in {{ $record->check_in_at ?? 'not recorded' }}, clock out {{ $record->check_out_at ?? 'not recorded' }}">
                                    <span class="biometric-punch-dot biometric-punch-dot--in"></span>
                                    <time>{{ $record->check_in_at ? substr($record->check_in_at, 0, 8) : '—' }}</time>
                                    <span class="biometric-punch-line"><i></i><i></i></span>
                                    <span class="biometric-punch-dot biometric-punch-dot--out"></span>
                                    <time>{{ $record->check_out_at ? substr($record->check_out_at, 0, 8) : '—' }}</time>
                                    <span class="biometric-punch-count">{{ $punchCount }}x</span>
                                </div>
                            </td>
                            <td>
                                <div class="biometric-row-actions">
                                    <button
                                        type="button"
                                        class="biometric-icon-button biometric-view-record"
                                        aria-label="View attendance details"
                                        data-bs-toggle="modal"
                                        data-bs-target="#biometric-record-modal"
                                        data-date="{{ $record->attendance_date->toDateString() }}"
                                        data-employee="{{ $employee?->name ?? 'Unknown employee' }}"
                                        data-status="{{ $statusLabel }}"
                                        data-check-in="{{ $record->check_in_at ? substr($record->check_in_at, 0, 8) : '—' }}"
                                        data-check-out="{{ $record->check_out_at ? substr($record->check_out_at, 0, 8) : '—' }}"
                                        data-total-hours="{{ $record->total_hours ?? '—' }}"
                                        data-device="{{ $record->device?->name ?? '—' }}"
                                    >
                                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/></svg>
                                    </button>
                                    <button type="button" class="biometric-icon-button is-disabled" aria-label="Device sync unavailable" title="Live device sync is not configured" disabled>
                                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20 7v5h-5"/><path d="M4.7 9A7.5 7.5 0 0 1 18 6.5L20 12M4 17v-5h5"/><path d="M19.3 15A7.5 7.5 0 0 1 6 17.5L4 12"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5"><div class="biometric-empty-state">No biometric attendance entries found for this date.</div></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="biometric-table-footer">
            <span>Showing {{ $records->firstItem() ?? 0 }} to {{ $records->lastItem() ?? 0 }} of {{ $records->total() }} results</span>
            <div class="biometric-pagination-controls">
                <form method="GET" action="{{ route('biometric-attendance.index') }}" class="biometric-per-page">
                    <input type="hidden" name="date" value="{{ $selectedDate->toDateString() }}">
                    @if (request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
                    @if (request('employee_id'))<input type="hidden" name="employee_id" value="{{ request('employee_id') }}">@endif
                    <label for="biometric-per-page">Rows per page:</label>
                    <select id="biometric-per-page" name="per_page" onchange="this.form.submit()">
                        @foreach ([10, 25, 50] as $pageSize)
                            <option value="{{ $pageSize }}" @selected($perPage === $pageSize)>{{ $pageSize }}</option>
                        @endforeach
                    </select>
                </form>
                {{ $records->onEachSide(1)->links('pagination::bootstrap-4') }}
            </div>
        </footer>
    </section>
</main>

<div class="modal fade" id="biometric-record-modal" tabindex="-1" aria-labelledby="biometric-record-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered biometric-details-dialog">
        <div class="modal-content biometric-details-modal">
            <div class="biometric-details-header">
                <h2 id="biometric-record-modal-title">Biometric Attendance Details</h2>
                <button type="button" class="biometric-details-close" data-bs-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <div class="biometric-details-body">
                <div><span>Employee</span><strong data-detail-employee></strong></div>
                <div><span>Date</span><strong data-detail-date></strong></div>
                <div><span>Status</span><strong data-detail-status></strong></div>
                <div><span>Clock In</span><strong data-detail-check-in></strong></div>
                <div><span>Clock Out</span><strong data-detail-check-out></strong></div>
                <div><span>Total Hours</span><strong data-detail-hours></strong></div>
                <div><span>Device</span><strong data-detail-device></strong></div>
            </div>
            <div class="biometric-details-footer">
                <button type="button" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const detailModal = document.getElementById('biometric-record-modal');
    const detailFields = {
        employee: detailModal.querySelector('[data-detail-employee]'),
        date: detailModal.querySelector('[data-detail-date]'),
        status: detailModal.querySelector('[data-detail-status]'),
        checkIn: detailModal.querySelector('[data-detail-check-in]'),
        checkOut: detailModal.querySelector('[data-detail-check-out]'),
        hours: detailModal.querySelector('[data-detail-hours]'),
        device: detailModal.querySelector('[data-detail-device]')
    };

    document.querySelectorAll('.biometric-view-record').forEach(function (button) {
        button.addEventListener('click', function () {
            detailFields.employee.textContent = button.dataset.employee || '—';
            detailFields.date.textContent = button.dataset.date || '—';
            detailFields.status.textContent = button.dataset.status || '—';
            detailFields.checkIn.textContent = button.dataset.checkIn || '—';
            detailFields.checkOut.textContent = button.dataset.checkOut || '—';
            detailFields.hours.textContent = button.dataset.totalHours || '—';
            detailFields.device.textContent = button.dataset.device || '—';
        });
    });
});
</script>
@endsection
