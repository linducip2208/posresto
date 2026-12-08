<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ShopApi;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    use ShopApi;

    public function clockIn(Request $request): JsonResponse
    {
        $data = $request->validate([
            'outlet_id' => 'required|integer|exists:outlets,id',
            'notes' => 'nullable|string|max:500',
        ]);

        if (! in_array((int) $data['outlet_id'], $this->outletIds($request), true)) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke outlet ini.'], 403);
        }

        $existing = Attendance::where('user_id', $request->user()->id)
            ->whereDate('date', today())->first();
        if ($existing && $existing->clock_in) {
            return response()->json(['data' => $existing, 'message' => 'Sudah clock-in hari ini.']);
        }

        $row = Attendance::updateOrCreate(
            ['user_id' => $request->user()->id, 'date' => today()->toDateString()],
            [
                'outlet_id' => $data['outlet_id'],
                'clock_in' => now()->format('H:i:s'),
                'status' => now()->format('H:i') > '08:00' ? 'late' : 'present',
                'notes' => $data['notes'] ?? null,
            ]
        );

        return response()->json(['data' => $row], 201);
    }

    public function clockOut(Request $request): JsonResponse
    {
        $row = Attendance::where('user_id', $request->user()->id)
            ->whereDate('date', today())->first();
        if (! $row || ! $row->clock_in) {
            return response()->json(['message' => 'Belum clock-in hari ini.'], 422);
        }
        if ($row->clock_out) {
            return response()->json(['data' => $row, 'message' => 'Sudah clock-out hari ini.']);
        }

        $row->update(['clock_out' => now()->format('H:i:s')]);

        return response()->json(['data' => $row->fresh()]);
    }

    public function today(Request $request): JsonResponse
    {
        $row = Attendance::where('user_id', $request->user()->id)
            ->whereDate('date', today())->first();

        return response()->json(['data' => $row]);
    }

    /**
     * Riwayat absensi (kontrak mobile): GET /api/v1/attendances/history
     * Default milik sendiri; owner/admin boleh memfilter user_id/outlet_id.
     */
    public function history(Request $request): JsonResponse
    {
        $data = $request->validate([
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'user_id' => 'nullable|integer|exists:users,id',
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $start = $data['start_date'] ?? now()->subDays(30)->format('Y-m-d');
        $end = $data['end_date'] ?? now()->format('Y-m-d');

        $query = Attendance::with(['user', 'outlet'])
            ->whereBetween('date', [$start, $end])
            ->latest('date');

        if ($request->user()->hasPermission('*')) {
            $query->when(isset($data['user_id']), fn ($q) => $q->where('user_id', $data['user_id']))
                ->when(isset($data['outlet_id']), fn ($q) => $q->where('outlet_id', $data['outlet_id']));
        } else {
            $query->where('user_id', $request->user()->id);
        }

        return response()->json(['data' => $query->paginate($data['per_page'] ?? 20)]);
    }
}
