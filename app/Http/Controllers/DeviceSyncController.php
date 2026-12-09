<?php

namespace App\Http\Controllers;

use App\Models\AttendanceDevice;
use App\Models\DeviceSyncLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeviceSyncController extends Controller
{
    public function status(): View
    {
        return view('device_sync.status', [
            'devices' => AttendanceDevice::with(['branch', 'latestSyncLog'])
                ->latest()
                ->paginate(15),
            'totalDevices' => AttendanceDevice::count(),
            'authorizedDevices' => AttendanceDevice::where('sync_authorized', true)->count(),
            'successfulToday' => DeviceSyncLog::where('status', 'success')
                ->whereDate('occurred_at', today())
                ->count(),
            'failedToday' => DeviceSyncLog::where('status', 'failed')
                ->whereDate('occurred_at', today())
                ->count(),
        ]);
    }

    public function logs(Request $request): View
    {
        $filters = $request->validate([
            'device_id' => ['nullable', 'integer', 'exists:attendance_devices,id'],
            'status' => ['nullable', 'in:pending,running,success,failed'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $logs = DeviceSyncLog::with('device')
            ->when($filters['device_id'] ?? null, fn ($query, $deviceId) => $query->where('attendance_device_id', $deviceId))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('occurred_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('occurred_at', '<=', $to))
            ->latest('occurred_at')
            ->paginate(15)
            ->withQueryString();

        return view('device_sync.logs', [
            'logs' => $logs,
            'devices' => AttendanceDevice::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }
}
