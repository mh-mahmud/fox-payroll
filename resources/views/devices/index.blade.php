@extends('layouts.master')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/device-panel.css') }}">

<main class="device-page">
    <header class="device-page-header">
        <div>
            <span class="device-eyebrow">ATTENDANCE</span>
            <h1>Devices</h1>
            <p>Register and manage the devices used to collect attendance records.</p>
        </div>
        <a class="device-button device-button--primary" href="{{ route('devices.create') }}">+ Add device</a>
    </header>

    @if (session('success'))
        <div class="device-alert device-alert--success" role="status">{{ session('success') }}</div>
    @endif

    <section class="device-stats" aria-label="Device summary">
        <article class="device-stat-card">
            <span class="device-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h8M8 11h8M8 15h5"/></svg></span>
            <div><small>Registered devices</small><strong>{{ number_format($totalDevices) }}</strong></div>
        </article>
        <article class="device-stat-card">
            <span class="device-stat-icon device-stat-icon--green" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="m5 12 4 4L19 6"/></svg></span>
            <div><small>Enabled</small><strong>{{ number_format($enabledDevices) }}</strong></div>
        </article>
        <article class="device-stat-card">
            <span class="device-stat-icon device-stat-icon--blue" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 16V4m0 0L7 9m5-5 5 5M5 14v5h14v-5"/></svg></span>
            <div><small>Cloud push</small><strong>{{ number_format($cloudPushDevices) }}</strong></div>
        </article>
        <article class="device-stat-card">
            <span class="device-stat-icon device-stat-icon--amber" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="6" cy="12" r="2"/><circle cx="18" cy="6" r="2"/><circle cx="18" cy="18" r="2"/><path d="m8 11 8-4m-8 6 8 4"/></svg></span>
            <div><small>LAN agent</small><strong>{{ number_format($lanAgentDevices) }}</strong></div>
        </article>
    </section>

    <section class="device-card">
        <form class="device-filter-bar" method="GET" action="{{ route('devices.index') }}">
            <label class="device-search">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name, UID, or branch..." aria-label="Search devices">
            </label>
            <select name="connection_method" aria-label="Filter by connection method">
                <option value="">All connection methods</option>
                @foreach (\App\Models\AttendanceDevice::CONNECTION_METHODS as $value => $label)
                    <option value="{{ $value }}" @selected(request('connection_method') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="Filter by device status">
                <option value="">All devices</option>
                <option value="enabled" @selected(request('status') === 'enabled')>Enabled</option>
                <option value="disabled" @selected(request('status') === 'disabled')>Disabled</option>
            </select>
            <button class="device-button device-button--secondary" type="submit">Filter</button>
            @if (request()->hasAny(['search', 'connection_method', 'status']))
                <a class="device-clear-filter" href="{{ route('devices.index') }}">Clear</a>
            @endif
        </form>

        <div class="device-table-wrap">
            <table class="device-table">
                <thead>
                    <tr>
                        <th>Device</th>
                        <th>Branch</th>
                        <th>Type / driver</th>
                        <th>Connection</th>
                        <th>LAN endpoint</th>
                        <th>Sync state</th>
                        <th>Enabled</th>
                        <th class="device-actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($devices as $device)
                        <tr>
                            <td>
                                <div class="device-name-cell">
                                    <span class="device-fingerprint" aria-hidden="true">ID</span>
                                    <span><strong>{{ $device->name }}</strong><small>UID: {{ $device->device_uid }}</small></span>
                                </div>
                            </td>
                            <td>{{ $device->branch?->branch_name ?? 'Unassigned' }}</td>
                            <td>
                                <strong>{{ $device->device_type_label }}</strong>
                                @if ($device->agent_driver_label)
                                    <small class="device-cell-note">{{ $device->agent_driver_label }}</small>
                                @endif
                            </td>
                            <td><span class="device-connection-tag">{{ $device->connection_method === 'lan_agent' ? 'LAN Agent' : 'Cloud Push' }}</span></td>
                            <td>{{ $device->connection_method === 'lan_agent' ? "{$device->ip_address}:{$device->port}" : '-' }}</td>
                            <td>
                                @if ($device->latestSyncLog)
                                    <span class="device-status device-status--{{ $device->latestSyncLog->status }}">{{ \Illuminate\Support\Str::headline($device->latestSyncLog->status) }}</span>
                                    <small class="device-cell-note">{{ $device->latestSyncLog->occurred_at->diffForHumans() }}</small>
                                @else
                                    <span class="device-status device-status--waiting">Awaiting update</span>
                                @endif
                            </td>
                            <td>
                                <span class="device-status {{ $device->is_enabled ? 'device-status--success' : 'device-status--muted' }}">
                                    {{ $device->is_enabled ? 'Enabled' : 'Disabled' }}
                                </span>
                            </td>
                            <td class="device-actions">
                                <a class="device-action-link" href="{{ route('devices.edit', $device) }}">Edit</a>
                                <form method="POST" action="{{ route('devices.destroy', $device) }}" onsubmit="return confirm('Delete this device and its sync history?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="device-action-link device-action-link--danger" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="device-empty-state">
                                    <strong>No devices found</strong>
                                    <p>Add an attendance device or change your filters.</p>
                                    <a class="device-button device-button--primary" href="{{ route('devices.create') }}">Add your first device</a>
                                </div>
                            </td>
                        </tr>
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
