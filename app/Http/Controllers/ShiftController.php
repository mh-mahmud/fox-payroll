<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Models\Timetable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShiftController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:191'],
            'type' => ['nullable', Rule::in(['day', 'night'])],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'per_page' => ['nullable', 'integer', Rule::in([9, 18, 27, 36])],
        ]);
        $query = Shift::query()
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('is_night_shift', $type === 'night'))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status));

        return view('shifts.index', [
            'shifts' => $query->orderBy('name')->paginate((int) ($filters['per_page'] ?? 9))->withQueryString(),
            'filters' => $filters,
            'counts' => [
                'total' => Shift::count(),
                'active' => Shift::where('status', 'active')->count(),
                'inactive' => Shift::where('status', 'inactive')->count(),
                'night' => Shift::where('is_night_shift', true)->count(),
                'day' => Shift::where('is_night_shift', false)->count(),
            ],
        ]);
    }

    public function searchTimetable(Request $request)
    {
        $query = $request->get('query', '');

        $results = Timetable::where('name', 'LIKE', "%{$query}%")
            ->select('id', 'name', 'check_in', 'check_out')
            ->limit(10)
            ->get();

        return response()->json($results);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id' => ['nullable', 'integer', 'exists:shifts,id'],
            'name' => ['required', 'string', 'max:191', Rule::unique('shifts', 'name')->ignore($request->input('id'))],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'break_duration' => ['required', 'integer', 'min:0', 'max:1440'],
            'break_start_time' => ['nullable', 'required_with:break_end_time', 'date_format:H:i'],
            'break_end_time' => ['nullable', 'required_with:break_start_time', 'date_format:H:i'],
            'grace_period' => ['required', 'integer', 'min:0', 'max:1440'],
            'is_night_shift' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
        $data['is_night_shift'] = $request->boolean('is_night_shift');
        $shiftId = $data['id'] ?? null;
        unset($data['id']);
        if ($shiftId) {
            $shift = Shift::findOrFail($shiftId);
            $shift->update($data);
        } else {
            $shift = Shift::create($data);
        }

        return response()->json([
            'success' => true,
            'message' => $request->id ? 'Shift updated successfully.' : 'Shift created successfully.',
            'data' => $shift->fresh(),
        ]);
    }

    public function show(Shift $shift)
    {
        return response()->json([
            'success' => true,
            'data'    => $shift,
        ]);
    }

    public function destroy(Shift $shift)
    {
        $shift->delete();

        return response()->json([
            'success' => true,
            'message' => 'Shift deleted successfully.',
        ]);
    }
}