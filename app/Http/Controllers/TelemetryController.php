<?php

namespace App\Http\Controllers;

use App\Models\TelemetryLog;
use App\Services\TelemetryService;
use Illuminate\Http\Request;

class TelemetryController extends Controller
{
    public function summary(Request $request)
    {
        $minutes = max(1, (int) $request->input('minutes', 60));

        return response()->json([
            'status' => 'success',
            'message' => 'Ringkasan 4 Golden Signals berhasil diambil',
            'golden_signals' => TelemetryService::summary($minutes),
        ], 200);
    }

    public function traces(Request $request)
    {
        $query = TelemetryLog::query()->orderByDesc('id');

        if ($request->has('is_error')) {
            $query->where('is_error', $request->boolean('is_error'));
        }

        if ($request->filled('endpoint')) {
            $query->where('endpoint', 'like', '%' . $request->input('endpoint') . '%');
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar trace OpenTelemetry berhasil diambil',
            'data' => $query->paginate(10),
        ], 200);
    }

    public function clear()
    {
        $deleted = TelemetryLog::query()->delete();

        return response()->json([
            'status' => 'success',
            'message' => "Berhasil menghapus {$deleted} data telemetri.",
        ], 200);
    }
}
