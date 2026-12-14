<?php

namespace Database\Seeders;

use App\Models\AttendanceDevice;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AttendanceRecordSeeder extends Seeder
{
    public function run(): void
    {
        $employees = Employee::query()->get(['id', 'branch_id']);
        $devices = AttendanceDevice::query()
            ->where('is_enabled', true)
            ->orderBy('id')
            ->get(['id', 'branch_id']);

        if ($employees->isEmpty()) {
            $this->command?->warn('No employees found; attendance demo records were not seeded.');

            return;
        }

        if ($devices->isEmpty()) {
            $this->command?->warn('No enabled attendance devices found; attendance demo records were not seeded.');

            return;
        }

        $today = Carbon::today();
        $firstDay = $today->copy()->startOfMonth();
        $lastDay = $firstDay->copy()->endOfMonth();
        $daysInMonth = $firstDay->daysInMonth;
        $timestamp = now();
        $rows = [];
        $existingDemoKeys = DB::table('attendance_records')
            ->where('source', 'seeded_demo')
            ->whereBetween('attendance_date', [$firstDay->toDateString(), $lastDay->toDateString()])
            ->get(['employee_id', 'attendance_date'])
            ->mapWithKeys(fn (object $record) => [$record->employee_id.':'.$record->attendance_date => true])
            ->all();

        foreach ($employees as $employee) {
            $branchDevices = $devices
                ->where('branch_id', $employee->branch_id)
                ->values();
            $employeeDevices = $branchDevices->isNotEmpty() ? $branchDevices : $devices;
            $device = $employeeDevices->get(((int) $employee->id - 1) % $employeeDevices->count());

            for ($offset = 0; $offset < $daysInMonth; $offset++) {
                $date = $firstDay->copy()->addDays($offset);
                $seed = (int) sprintf('%u', crc32($employee->id.':'.$date->toDateString()));
                $status = $this->statusFor($date, $seed);
                [$checkIn, $checkOut, $isLate, $isEarlyDeparture, $overtimeMinutes] = $this->punchesFor($status, $seed);

                $rows[] = [
                    'employee_id' => $employee->id,
                    'attendance_device_id' => $device->id,
                    'attendance_date' => $date->toDateString(),
                    'status' => $status,
                    'check_in_at' => $checkIn,
                    'check_out_at' => $checkOut,
                    'is_late' => $isLate,
                    'is_early_departure' => $isEarlyDeparture,
                    'overtime_minutes' => $overtimeMinutes,
                    'source' => 'seeded_demo',
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }
        }

        $inserted = 0;
        $updated = 0;
        foreach (array_chunk($rows, 500) as $chunk) {
            $demoRows = [];
            $newRows = [];

            foreach ($chunk as $row) {
                $key = $row['employee_id'].':'.$row['attendance_date'];
                if (isset($existingDemoKeys[$key])) {
                    $demoRows[] = $row;
                } else {
                    $newRows[] = $row;
                }
            }

            if ($demoRows !== []) {
                DB::table('attendance_records')->upsert(
                    $demoRows,
                    ['employee_id', 'attendance_date'],
                    [
                        'attendance_device_id',
                        'status',
                        'check_in_at',
                        'check_out_at',
                        'is_late',
                        'is_early_departure',
                        'overtime_minutes',
                        'updated_at',
                    ]
                );
                $updated += count($demoRows);
            }

            if ($newRows !== []) {
                $inserted += DB::table('attendance_records')->insertOrIgnore($newRows);
            }
        }

        $this->command?->info("Created {$inserted} and refreshed {$updated} demo attendance records linked to enabled devices.");
    }

    private function statusFor(Carbon $date, int $seed): string
    {
        if ($date->isWeekend()) {
            return 'day_off';
        }

        return match (true) {
            $seed % 100 < 4 => 'absent',
            $seed % 100 < 9 => 'half_day',
            $seed % 100 < 12 => 'on_leave',
            $seed % 100 < 15 => 'not_added',
            default => 'present',
        };
    }

    private function punchesFor(string $status, int $seed): array
    {
        if (! in_array($status, ['present', 'half_day'], true)) {
            return [null, null, false, false, 0];
        }

        $checkIn = Carbon::createFromTime(8, 30)
            ->addMinutes(($seed >> 8) % 70)
            ->format('H:i:s');

        if ($status === 'half_day') {
            $checkOut = Carbon::createFromTime(12, 0)
                ->addMinutes(($seed >> 16) % 45)
                ->format('H:i:s');

            return [$checkIn, $checkOut, $checkIn > '09:00:00', true, 0];
        }

        $departureSeed = ($seed >> 16) % 100;
        if ($departureSeed < 10) {
            $checkOut = Carbon::createFromTime(16, 0)
                ->addMinutes(($seed >> 24) % 60);
            $isEarlyDeparture = true;
        } elseif ($departureSeed > 90) {
            $checkOut = Carbon::createFromTime(18, 0)
                ->addMinutes(($seed >> 24) % 120);
            $isEarlyDeparture = false;
        } else {
            $checkOut = Carbon::createFromTime(17, 0)
                ->addMinutes(($seed >> 24) % 60);
            $isEarlyDeparture = false;
        }

        $shiftEnd = Carbon::createFromTime(17, 0);
        $overtimeMinutes = $checkOut->gt($shiftEnd)
            ? $shiftEnd->diffInMinutes($checkOut)
            : 0;

        return [
            $checkIn,
            $checkOut->format('H:i:s'),
            $checkIn > '09:00:00',
            $isEarlyDeparture,
            $overtimeMinutes,
        ];
    }
}
