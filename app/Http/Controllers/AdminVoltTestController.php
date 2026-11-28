<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\VoltTestRunnerService;
use Illuminate\Http\Request;

class AdminVoltTestController extends Controller
{
    public function runScenario(Request $request)
    {
        $validated = $request->validate([
            'scenario' => 'required|string|regex:/^[A-Za-z][A-Za-z0-9_]*$/',
            'users' => 'required|integer|min:1|max:100',
            'duration_seconds' => 'required|integer|min:1|max:60',
            'base_url' => 'required|url',
            'debug' => 'nullable|boolean',
        ]);

        $result = VoltTestRunnerService::runScenario(
            $validated['scenario'],
            (int) $validated['users'],
            (int) $validated['duration_seconds'],
            $validated['base_url'],
            (bool) ($validated['debug'] ?? false)
        );

        AuditLogger::log($request, 'volttest_run_scenario', [
            'scenario' => $validated['scenario'],
            'users' => $validated['users'],
            'duration' => $validated['duration_seconds'] . 's',
        ]);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'result' => $result]);
        }

        return back()
            ->with('volttest_output', $result['output'])
            ->with('success', "VoltTest skenario {$validated['scenario']} selesai dijalankan ({$result['engine']}).");
    }

    public function runQuickUrl(Request $request)
    {
        $validated = $request->validate([
            'url' => 'required|url',
            'method' => 'required|in:GET,POST,PUT,PATCH,DELETE',
            'users' => 'required|integer|min:1|max:100',
            'duration_seconds' => 'required|integer|min:1|max:60',
            'expected_status' => 'required|integer|min:100|max:599',
            'scenario_name' => 'nullable|string|max:100',
            'headers_json' => 'nullable|string',
            'body' => 'nullable|string',
        ]);

        $headers = [];
        if (!empty($validated['headers_json'])) {
            $decoded = json_decode($validated['headers_json'], true);
            if (!is_array($decoded)) {
                return back()->withErrors(['headers_json' => 'Format Headers harus berupa JSON object yang valid.'])->withInput();
            }
            $headers = $decoded;
        }

        $result = VoltTestRunnerService::runQuickUrl([
            ...$validated,
            'headers' => $headers,
        ]);

        AuditLogger::log($request, 'volttest_run_url', [
            'url' => $validated['url'],
            'method' => $validated['method'],
            'users' => $validated['users'],
        ]);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'result' => $result]);
        }

        return back()
            ->with('volttest_output', $result['output'])
            ->with('success', "VoltTest URL ({$validated['method']} {$validated['url']}) selesai dijalankan.");
    }

    public function generateFromRoutes(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|regex:/^[A-Za-z][A-Za-z0-9_]*$/|max:60',
            'filter' => 'nullable|string|max:60',
        ]);

        $result = VoltTestRunnerService::generateFromRoutes(
            $validated['name'],
            $validated['filter'] ?: 'api/*'
        );

        AuditLogger::log($request, 'volttest_generate_from_routes', ['name' => $validated['name']]);

        if (!$result['success']) {
            return back()->withErrors(['volttest' => $result['output'] ?: 'Gagal generate skenario VoltTest.']);
        }

        return back()
            ->with('volttest_output', $result['output'])
            ->with('success', "Skenario app/VoltTests/{$validated['name']}.php berhasil dibuat dari routes.");
    }

    public function downloadReport(string $filename)
    {
        $report = VoltTestRunnerService::getReport($filename);
        if (!$report) {
            abort(404, 'Laporan VoltTest tidak ditemukan.');
        }

        return response()->streamDownload(function () use ($report) {
            echo json_encode($report['data'], JSON_PRETTY_PRINT);
        }, $report['filename'], ['Content-Type' => 'application/json']);
    }

    public function destroyReport(Request $request, string $filename)
    {
        if (!VoltTestRunnerService::deleteReport($filename)) {
            return back()->withErrors(['volttest' => 'Laporan tidak ditemukan.']);
        }

        AuditLogger::log($request, 'volttest_delete_report', ['filename' => $filename]);

        return back()->with('success', "Laporan {$filename} berhasil dihapus.");
    }

    public function apiScenarios()
    {
        return response()->json([
            'status' => 'success',
            'native_engine_supported' => VoltTestRunnerService::isNativeEngineSupported(),
            'scenarios' => VoltTestRunnerService::listScenarios(),
        ]);
    }

    public function apiReports()
    {
        return response()->json([
            'status' => 'success',
            'reports' => VoltTestRunnerService::listReports(),
        ]);
    }
}
