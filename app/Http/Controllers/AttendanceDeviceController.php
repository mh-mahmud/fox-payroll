<?php

namespace App\Http\Controllers;

use App\Models\AttendanceDevice;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceDeviceController extends Controller
{
    public function index(Request $request): View
    {
        $query = AttendanceDevice::with(['branch', 'latestSyncLog']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('device_uid', 'like', "%{$search}%")
                    ->orWhereHas('branch', function ($branchQuery) use ($search) {
                        $branchQuery->where('branch_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('connection_method')
            && array_key_exists($request->input('connection_method'), AttendanceDevice::CONNECTION_METHODS)) {
            $query->where('connection_method', $request->input('connection_method'));
        }

        if ($request->input('status') === 'enabled') {
            $query->where('is_enabled', true);
        } elseif ($request->input('status') === 'disabled') {
            $query->where('is_enabled', false);
        }

        return view('devices.index', [
            'devices' => $query->latest()->paginate(12)->withQueryString(),
            'totalDevices' => AttendanceDevice::count(),
            'enabledDevices' => AttendanceDevice::where('is_enabled', true)->count(),
            'cloudPushDevices' => AttendanceDevice::where('connection_method', 'cloud_push')->count(),
            'lanAgentDevices' => AttendanceDevice::where('connection_method', 'lan_agent')->count(),
        ]);
    }

    public function create(): View
    {
        return view('devices.form', [
            'device' => new AttendanceDevice(['connection_method' => 'cloud_push', 'is_enabled' => true]),
            'branches' => Branch::query()->orderBy('branch_name')->get(['id', 'branch_name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $device = AttendanceDevice::create($this->validatedData($request));

        return redirect()->route('devices.index')
            ->with('success', "{$device->name} was added successfully.");
    }

    public function edit(AttendanceDevice $device): View
    {
        return view('devices.form', [
            'device' => $device,
            'branches' => Branch::query()->orderBy('branch_name')->get(['id', 'branch_name']),
        ]);
    }

    public function update(Request $request, AttendanceDevice $device): RedirectResponse
    {
        $device->update($this->validatedData($request, $device));

        return redirect()->route('devices.index')
            ->with('success', "{$device->name} was updated successfully.");
    }

    public function destroy(AttendanceDevice $device): RedirectResponse
    {
        $deviceName = $device->name;
        $device->delete();

        return redirect()->route('devices.index')
            ->with('success', "{$deviceName} was deleted.");
    }

    private function validatedData(Request $request, ?AttendanceDevice $device = null): array
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:191'],
            'device_uid' => [
                'required',
                'string',
                'max:191',
                Rule::unique('attendance_devices', 'device_uid')->ignore($device?->id),
            ],
            'device_type' => ['required', Rule::in(array_keys(AttendanceDevice::DEVICE_TYPES))],
            'connection_method' => ['required', Rule::in(array_keys(AttendanceDevice::CONNECTION_METHODS))],
            'agent_driver' => [
                'nullable',
                'required_if:connection_method,lan_agent',
                Rule::in(array_keys(AttendanceDevice::AGENT_DRIVERS)),
            ],
            'ip_address' => ['nullable', 'required_if:connection_method,lan_agent', 'ip'],
            'port' => ['nullable', 'required_if:connection_method,lan_agent', 'integer', 'between:1,65535'],
            'is_enabled' => ['nullable', 'boolean'],
            'sync_authorized' => ['nullable', 'boolean'],
        ]);

        $isLanAgent = $validated['connection_method'] === 'lan_agent';
        $validated['agent_driver'] = $isLanAgent ? $validated['agent_driver'] : null;
        $validated['ip_address'] = $isLanAgent ? $validated['ip_address'] : null;
        $validated['port'] = $isLanAgent ? $validated['port'] : null;
        $validated['is_enabled'] = $request->boolean('is_enabled');
        $validated['sync_authorized'] = $request->boolean('sync_authorized');

        return $validated;
    }
}
