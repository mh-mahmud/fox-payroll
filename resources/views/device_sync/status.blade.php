@extends('layouts.master')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/device-panel.css') }}">

<main class="device-page">
    <header class="device-page-header">
        <div>
            <span class="device-eyebrow">ATTENDANCE / DEVICES</span>
            <h1>Sync status</h1>
            <p>Review device authorization and the latest synchronization activity.</p>
        </div>
        <a class="device-button device-button--secondary" href="{{ route('device-sync.logs') }}">View sync log</a>
    </header>

    <div class="device-alert device-alert--info" role="note">
        Live status and sync history appear here when a connected device agent reports activity. Registering a device does not start a hardware connection.
    </div>

    <section class="device-stats" aria-label="Synchronization summary">
        <article class="device-stat-card">
            <span class="device-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h8M8 11h8M8 15h5"/></svg></span>
            <div><small>Registered devices</small><strong>{{ number_format($totalDevices) }}</strong></div>
        </article>
        <article class="device-stat-card">
            <span class="device-stat-icon device-stat-icon--green" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="m5 12 4 4L19 6"/></svg></span>
            <div><small>Authorized for sync</small><strong>{{ number_format($authorizedDevices) }}</strong></div>
        </article>
        <article class="device-stat-card">
            <span class="device-stat-icon device-stat-icon--blue" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M20 11a8 8 0 0 0-14-5L4 8m0 0V4m0 4h4m-4 5a8 8 0 0 0 14 5l2-2m0 0v4m0-4h-4"/></svg></span>
            <div><small>Successful today</small><strong>{{ number_format($successfulToday) }}</strong></div>
        </article>
        <article class="device-stat-card">
            <span class="device-stat-icon device-stat-icon--red" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9"/><path d="M12 7v6m0 4h.01"/></svg></span>
            <div><small>Failed today</small><strong>{{ number_format($failedToday) }}</strong></div>
        </article>
    </section>

    <section class="device-card">
        <div class="device-section-heading">
            <div><h2>Registered machines</h2><p>Latest known status for each configured attendance device.</p></div>
            <a href="{{ route('devices.index') }}">Manage devices <span aria-hidden="true">&rarr;</span></a>
        </div>
        <div class="device-table-wrap">
            <table class="device-table">
                <thead>
                    <tr>
                        <th>Device</th>
                        <th>Branch</th>
                        <th>Connection</th>
                        <th>Authorization</th>
                        <th>Last seen</th>
                        <th>Latest event</th>
                        <th>Records</th>
                        <th>State</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($devices as $device)
                        @php
                            $syncLog = $device->latestSyncLog;
                            $syncState = !$device->is_enabled ? 'disabled' : ($syncLog?->status ?? 'waiting');
                            $syncLabel = match ($syncState) {
                                'success' => 'Synced',
                                'failed' => 'Failed',
                                'running' => 'In progress',
                                'pending' => 'Pending',
                                'disabled' => 'Disabled',
                                default => 'Awaiting update',
                            };
                        @endphp
                        <tr>
                            <td><div class="device-name-cell"><span class="device-fingerprint" aria-hidden="true">ID</span><span><strong>{{ $device->name }}</strong><small>UID: {{ $device->device_uid }}</small></span></div></td>
                            <td>{{ $device->branch?->branch_name ?? 'Unassigned' }}</td>
                            <td>{{ $device->connection_method === 'lan_agent' ? 'LAN Agent' : 'Cloud Push' }}</td>
                            <td>
                                <span class="device-status {{ $device->sync_authorized ? 'device-status--success' : 'device-status--muted' }}">
                                    {{ $device->sync_authorized ? 'Authorized' : 'Not authorized' }}
                                </span>
                            </td>
                            <td>{{ $device->last_seen_at?->format('d M Y, H:i') ?? 'Never' }}</td>
                            <td>
                                @if ($syncLog)
                                    <strong>{{ \Illuminate\Support\Str::headline($syncLog->event_type) }}</strong>
                                    <small class="device-cell-note">{{ $syncLog->occurred_at->diffForHumans() }}</small>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ number_format($syncLog?->records_received ?? 0) }}</td>
                            <td><span class="device-status device-status--{{ $syncState }}">{{ $syncLabel }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="device-empty-state"><strong>No devices registered</strong><p>Add a device to see its synchronization status here.</p><a class="device-button device-button--primary" href="{{ route('devices.create') }}">Add device</a></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($devices->hasPages())
            <div class="device-pagination">{{ $devices->links() }}</div>
        @endif
    </section>
</main>
@endsection
