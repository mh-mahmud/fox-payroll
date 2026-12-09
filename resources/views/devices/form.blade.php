@extends('layouts.master')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/device-panel.css') }}">

@php
    $isEditing = $device->exists;
    $isLanAgent = old('connection_method', $device->connection_method) === 'lan_agent';
@endphp

<main class="device-page">
    <header class="device-page-header">
        <div>
            <a class="device-breadcrumb" href="{{ route('devices.index') }}">Devices</a>
            <h1>{{ $isEditing ? 'Edit device' : 'Add device' }}</h1>
            <p>Register an attendance device and configure how it connects.</p>
        </div>
    </header>

    @if ($errors->any())
        <div class="device-alert device-alert--error" role="alert">
            Please review the highlighted fields and try again.
        </div>
    @endif

    <form class="device-card device-form" method="POST" action="{{ $isEditing ? route('devices.update', $device) : route('devices.store') }}">
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif

        <div class="device-form-intro">
            <span class="device-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>
            </span>
            <div>
                <h2>Device details</h2>
                <p>Enter the device's identity and connection settings.</p>
            </div>
        </div>

        <div class="device-form-grid">
            <div class="device-field">
                <label for="name">Device name <span>*</span></label>
                <input id="name" name="name" value="{{ old('name', $device->name) }}" maxlength="191" required placeholder="e.g. Main entrance">
                @error('name') <small class="device-field-error">{{ $message }}</small> @enderror
            </div>

            <div class="device-field">
                <label for="device_uid">Device UID / serial number <span>*</span></label>
                <input id="device_uid" name="device_uid" value="{{ old('device_uid', $device->device_uid) }}" maxlength="191" required placeholder="Enter the serial number shown on the device">
                <small class="device-field-hint">Use the exact UID or serial number configured on the device.</small>
                @error('device_uid') <small class="device-field-error">{{ $message }}</small> @enderror
            </div>

            <div class="device-field">
                <label for="branch_id">Branch</label>
                <select id="branch_id" name="branch_id">
                    <option value="">Unassigned</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) old('branch_id', $device->branch_id) === (string) $branch->id)>
                            {{ $branch->branch_name }}
                        </option>
                    @endforeach
                </select>
                @error('branch_id') <small class="device-field-error">{{ $message }}</small> @enderror
            </div>

            <div class="device-field">
                <label for="device_type">Device type <span>*</span></label>
                <select id="device_type" name="device_type" required>
                    <option value="">Select a device type</option>
                    @foreach (\App\Models\AttendanceDevice::DEVICE_TYPES as $value => $label)
                        <option value="{{ $value }}" @selected(old('device_type', $device->device_type) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('device_type') <small class="device-field-error">{{ $message }}</small> @enderror
            </div>

            <div class="device-field">
                <label for="connection_method">Connection method <span>*</span></label>
                <select id="connection_method" name="connection_method" required>
                    @foreach (\App\Models\AttendanceDevice::CONNECTION_METHODS as $value => $label)
                        <option value="{{ $value }}" @selected(old('connection_method', $device->connection_method) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <small class="device-field-hint">Cloud push sends records from the device. A LAN agent polls a device on your local network.</small>
                @error('connection_method') <small class="device-field-error">{{ $message }}</small> @enderror
            </div>

            <div class="device-field" data-lan-setting @if (!$isLanAgent) hidden @endif>
                <label for="agent_driver">Agent driver <span>*</span></label>
                <select id="agent_driver" name="agent_driver" data-required-on-lan>
                    <option value="">Select a driver</option>
                    @foreach (\App\Models\AttendanceDevice::AGENT_DRIVERS as $value => $label)
                        <option value="{{ $value }}" @selected(old('agent_driver', $device->agent_driver) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('agent_driver') <small class="device-field-error">{{ $message }}</small> @enderror
            </div>
        </div>

        <fieldset class="device-lan-settings" data-lan-fieldset @if (!$isLanAgent) hidden @endif>
            <legend>LAN settings</legend>
            <p>Enter the address and port the local agent uses to reach the attendance device.</p>
            <div class="device-form-grid device-form-grid--lan">
                <div class="device-field" data-lan-setting>
                    <label for="ip_address">IP address <span>*</span></label>
                    <input id="ip_address" name="ip_address" value="{{ old('ip_address', $device->ip_address) }}" placeholder="192.168.1.44" inputmode="decimal" data-required-on-lan>
                    @error('ip_address') <small class="device-field-error">{{ $message }}</small> @enderror
                </div>
                <div class="device-field" data-lan-setting>
                    <label for="port">Port <span>*</span></label>
                    <input id="port" name="port" type="number" min="1" max="65535" value="{{ old('port', $device->port ?: 4370) }}" data-required-on-lan>
                    @error('port') <small class="device-field-error">{{ $message }}</small> @enderror
                </div>
            </div>
        </fieldset>

        <div class="device-form-options">
            <label class="device-toggle">
                <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $device->is_enabled ?? true))>
                <span><strong>Device enabled</strong><small>Disabled devices remain registered but are not available for sync.</small></span>
            </label>
            <label class="device-toggle">
                <input type="checkbox" name="sync_authorized" value="1" @checked(old('sync_authorized', $device->sync_authorized ?? false))>
                <span><strong>Authorize biometric sync</strong><small>Allow this device to participate in biometric synchronization.</small></span>
            </label>
        </div>

        <div class="device-form-actions">
            <a class="device-button device-button--secondary" href="{{ route('devices.index') }}">Cancel</a>
            <button class="device-button device-button--primary" type="submit">{{ $isEditing ? 'Save changes' : 'Add device' }}</button>
        </div>
    </form>
</main>
@endsection

@section('endScript')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const method = document.getElementById('connection_method');
        const lanSettings = document.querySelectorAll('[data-lan-setting]');
        const lanFieldset = document.querySelector('[data-lan-fieldset]');
        const lanInputs = document.querySelectorAll('[data-required-on-lan]');

        if (!method || !lanFieldset) {
            return;
        }

        const updateLanFields = function () {
            const isLanAgent = method.value === 'lan_agent';
            lanFieldset.hidden = !isLanAgent;
            lanSettings.forEach(field => {
                if (field.closest('[data-lan-fieldset]')) {
                    return;
                }
                field.hidden = !isLanAgent;
            });
            lanInputs.forEach(input => {
                input.required = isLanAgent;
                input.disabled = !isLanAgent;
            });
        };

        method.addEventListener('change', updateLanFields);
        updateLanFields();
    });
</script>
@endsection
