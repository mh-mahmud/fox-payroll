@extends('layouts.master')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/device-panel.css') }}">

<main class="device-page">
    <header class="device-page-header">
        <div>
            <span class="device-eyebrow">ATTENDANCE / DEVICES / SYNC STATUS</span>
            <h1>Sync log</h1>
            <p>Browse synchronization events reported by attendance devices.</p>
        </div>
        <a class="device-button device-button--secondary" href="{{ route('device-sync.status') }}">Sync status</a>
    </header>

    <div class="device-alert device-alert--info" role="note">
        Sync events are recorded when a device agent or integration reports them. No device is contacted by this log page.
    </div>

    <section class="device-card">
        <form class="device-filter-bar device-filter-bar--logs" method="GET" action="{{ route('device-sync.logs') }}">
            <select name="device_id" aria-label="Filter by device">
                <option value="">All devices</option>
                @foreach ($devices as $device)
                    <option value="{{ $device->id }}" @selected((string) ($filters['device_id'] ?? '') === (string) $device->id)>{{ $device->name }} ({{ $device->device_uid }})</option>
                @endforeach
            </select>
            <select name="status" aria-label="Filter by sync status">
                <option value="">All statuses</option>
                @foreach (['pending' => 'Pending', 'running' => 'Running', 'success' => 'Success', 'failed' => 'Failed'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <label class="device-date-filter"><span>From</span><input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
            <label class="device-date-filter"><span>To</span><input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
            <button class="device-button device-button--secondary" type="submit">Filter</button>
            @if ($filters)
                <a class="device-clear-filter" href="{{ route('device-sync.logs') }}">Clear</a>
            @endif
        </form>

        @if ($errors->any())
            <div class="device-alert device-alert--error" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="device-table-wrap">
            <table class="device-table">
                <thead>
                    <tr>
                        <th>Date / time</th>
                        <th>Device</th>
                        <th>Event</th>
                        <th>Status</th>
                        <th>Records received</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td>{{ $log->occurred_at->format('d M Y, H:i:s') }}</td>
                            <td>
                                @if ($log->device)
                                    <strong>{{ $log->device->name }}</strong>
                                    <small class="device-cell-note">UID: {{ $log->device->device_uid }}</small>
                                @else
                                    Device removed
                                @endif
                            </td>
                            <td>{{ \Illuminate\Support\Str::headline($log->event_type) }}</td>
                            <td><span class="device-status device-status--{{ $log->status }}">{{ \Illuminate\Support\Str::headline($log->status) }}</span></td>
                            <td>{{ number_format($log->records_received) }}</td>
                            <td>{{ $log->message ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="device-empty-state"><strong>No sync events found</strong><p>Events will appear here after a connected device integration reports activity.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="device-pagination">{{ $logs->links() }}</div>
        @endif
    </section>
</main>
@endsection
