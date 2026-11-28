<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use VoltTest\Laravel\Contracts\VoltTestCase;

class VoltTestRunnerService
{
    public static function isNativeEngineSupported(): bool
    {
        return extension_loaded('pcntl');
    }

    public static function reportsPath(): string
    {
        return (string) config('volttest.reports_path', storage_path('volttest/reports'));
    }

    public static function scenariosPath(): string
    {
        return (string) config('volttest.test_paths', app_path('VoltTests'));
    }

    /**
     * Daftar skenario VoltTest di app/VoltTests/*.php.
     */
    public static function listScenarios(): array
    {
        $path = self::scenariosPath();
        if (!File::isDirectory($path)) {
            return [];
        }

        $scenarios = [];
        foreach (File::files($path) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $classShort = $file->getFilenameWithoutExtension();
            $fqcn = 'App\\VoltTests\\' . $classShort;

            if (class_exists($fqcn) && is_subclass_of($fqcn, VoltTestCase::class)) {
                $scenarios[] = [
                    'name' => $classShort,
                    'class' => $fqcn,
                    'file' => $file->getFilename(),
                    'modified_at' => date('Y-m-d H:i:s', $file->getMTime()),
                ];
            }
        }

        usort($scenarios, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return $scenarios;
    }

    /**
     * Jalankan skenario VoltTest (native Go engine di Linux/WSL2, atau fallback curl_multi di Windows).
     */
    public static function runScenario(
        string $scenarioName,
        int $users = 5,
        int $durationSeconds = 5,
        string $baseUrl = 'http://supermarket-api.test',
        bool $debug = false
    ): array {
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $scenarioName)) {
            throw new \InvalidArgumentException('Nama skenario tidak valid.');
        }

        if (self::isNativeEngineSupported()) {
            return self::runNativeCommand([
                PHP_BINARY,
                base_path('artisan'),
                'volttest:run',
                $scenarioName,
                '--users=' . $users,
                '--duration=' . $durationSeconds . 's',
                ...($debug ? ['--debug'] : []),
            ]);
        }

        $steps = self::resolveScenarioSteps($scenarioName);

        return self::executeConcurrentCurl(
            $scenarioName,
            $steps,
            $users,
            $durationSeconds,
            rtrim($baseUrl, '/')
        );
    }

    /**
     * Jalankan Quick URL Load Test (--url).
     */
    public static function runQuickUrl(array $params): array
    {
        $url = (string) $params['url'];
        $method = strtoupper((string) ($params['method'] ?? 'GET'));
        $users = max(1, min(100, (int) ($params['users'] ?? 5)));
        $durationSeconds = max(1, min(60, (int) ($params['duration_seconds'] ?? 5)));
        $expectedStatus = (int) ($params['expected_status'] ?? 200);
        $scenarioName = (string) ($params['scenario_name'] ?: 'Quick URL Test');
        $headers = is_array($params['headers'] ?? null) ? $params['headers'] : [];
        $body = (string) ($params['body'] ?? '');

        if (self::isNativeEngineSupported()) {
            $cmd = [
                PHP_BINARY,
                base_path('artisan'),
                'volttest:run',
                $url,
                '--url',
                '--users=' . $users,
                '--duration=' . $durationSeconds . 's',
                '--method=' . $method,
                '--code-status=' . $expectedStatus,
                '--scenario-name=' . $scenarioName,
            ];
            if (!empty($headers)) {
                $cmd[] = '--headers=' . json_encode($headers);
            }
            if ($body !== '') {
                $cmd[] = '--body=' . $body;
                $cmd[] = '--content-type=' . ($headers['Content-Type'] ?? 'application/json');
            }

            return self::runNativeCommand($cmd);
        }

        $steps = [[
            'name' => $scenarioName,
            'method' => $method,
            'url' => $url,
            'headers' => $headers,
            'body' => $body,
            'expected_status' => $expectedStatus,
            'extract' => [],
        ]];

        return self::executeConcurrentCurl($scenarioName, $steps, $users, $durationSeconds, '');
    }

    /**
     * Generate skenario VoltTest baru otomatis dari daftar route API Laravel.
     */
    public static function generateFromRoutes(string $name, string $filter = 'api/*'): array
    {
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $name)) {
            throw new \InvalidArgumentException('Nama class skenario hanya boleh huruf, angka, dan underscore.');
        }

        $process = new Process([
            PHP_BINARY,
            base_path('artisan'),
            'volttest:make',
            $name,
            '--routes',
            '--filter=' . $filter,
            '--no-interaction',
        ], base_path(), null, null, 30);

        $process->run();

        return [
            'success' => $process->isSuccessful(),
            'output' => trim($process->getOutput() . "\n" . $process->getErrorOutput()),
        ];
    }

    public static function listReports(): array
    {
        $dir = self::reportsPath();
        if (!File::isDirectory($dir)) {
            return [];
        }

        $reports = [];
        foreach (File::files($dir) as $file) {
            if ($file->getExtension() !== 'json') {
                continue;
            }
            $data = json_decode(File::get($file->getPathname()), true);
            if (!is_array($data)) {
                continue;
            }

            $reports[] = [
                'filename' => $file->getFilename(),
                'timestamp' => $data['timestamp'] ?? date('Y-m-d H:i:s', $file->getMTime()),
                'generator' => $data['metadata']['generator'] ?? 'VoltTest',
                'scenario_name' => $data['metadata']['scenario_name'] ?? '-',
                'summary' => $data['summary'] ?? [],
                'response_times' => $data['response_times'] ?? [],
                'metrics' => $data['metrics'] ?? [],
            ];
        }

        usort($reports, fn ($a, $b) => strcmp($b['filename'], $a['filename']));

        return $reports;
    }

    public static function getReport(string $filename): ?array
    {
        $path = self::resolveSafeReportPath($filename);
        if (!$path || !File::exists($path)) {
            return null;
        }

        $decoded = json_decode(File::get($path), true);

        return is_array($decoded) ? ['filename' => basename($path), 'data' => $decoded] : null;
    }

    public static function deleteReport(string $filename): bool
    {
        $path = self::resolveSafeReportPath($filename);
        if (!$path || !File::exists($path)) {
            return false;
        }

        return File::delete($path);
    }

    private static function resolveSafeReportPath(string $filename): ?string
    {
        $base = basename($filename);
        if (!preg_match('/^[A-Za-z0-9_.-]+\.json$/', $base)) {
            return null;
        }

        return self::reportsPath() . DIRECTORY_SEPARATOR . $base;
    }

    private static function runNativeCommand(array $cmd): array
    {
        $process = new Process($cmd, base_path(), null, null, 120);
        $process->run();
        $reports = self::listReports();

        return [
            'success' => $process->isSuccessful(),
            'engine' => 'VoltTest Native (Go)',
            'output' => trim($process->getOutput() . "\n" . $process->getErrorOutput()),
            'report' => $reports[0] ?? null,
        ];
    }

    /**
     * Definisi step untuk eksekusi skenario bawaan pada Windows Fallback Engine.
     */
    private static function resolveScenarioSteps(string $scenarioName): array
    {
        $kasirAuth = 'Basic ' . base64_encode('kasir@supermarket.test:password123');
        $adminAuth = 'Basic ' . base64_encode('admin@supermarket.test:password123');

        return match ($scenarioName) {
            'GuestPublicApiVoltTest' => [
                [
                    'name' => 'Generate Guest API Key',
                    'method' => 'POST',
                    'url' => '/api/sales/auth/guest-key',
                    'headers' => ['Accept' => 'application/json'],
                    'body' => '',
                    'expected_status' => 200,
                    'extract' => ['guest_key' => 'credentials.api_key'],
                ],
                [
                    'name' => 'Get Sales List (Guest)',
                    'method' => 'GET',
                    'url' => '/api/sales',
                    'headers' => ['Accept' => 'application/json', 'X-API-KEY' => '${guest_key}'],
                    'body' => '',
                    'expected_status' => 200,
                    'extract' => [],
                ],
            ],
            'KasirWorkflowVoltTest' => [
                [
                    'name' => 'Kasir Login',
                    'method' => 'POST',
                    'url' => '/api/sales/auth/login',
                    'headers' => ['Accept' => 'application/json', 'Authorization' => $kasirAuth],
                    'body' => '',
                    'expected_status' => 200,
                    'extract' => ['jwt_token' => 'credentials.jwt_token'],
                ],
                [
                    'name' => 'Kasir Search Sales',
                    'method' => 'POST',
                    'url' => '/api/sales/search',
                    'headers' => ['Accept' => 'application/json', 'Content-Type' => 'application/json', 'Authorization' => 'Bearer ${jwt_token}'],
                    'body' => json_encode(['country' => 'United Kingdom']),
                    'expected_status' => 200,
                    'extract' => [],
                ],
                [
                    'name' => 'Kasir Statistics',
                    'method' => 'POST',
                    'url' => '/api/sales/statistics',
                    'headers' => ['Accept' => 'application/json', 'Authorization' => 'Bearer ${jwt_token}'],
                    'body' => '',
                    'expected_status' => 200,
                    'extract' => [],
                ],
                [
                    'name' => 'Kasir Logout',
                    'method' => 'POST',
                    'url' => '/api/sales/auth/logout',
                    'headers' => ['Accept' => 'application/json', 'Authorization' => 'Bearer ${jwt_token}'],
                    'body' => '',
                    'expected_status' => 200,
                    'extract' => [],
                ],
            ],
            'AdminTelemetryVoltTest' => [
                [
                    'name' => 'Admin Login',
                    'method' => 'POST',
                    'url' => '/api/sales/auth/login',
                    'headers' => ['Accept' => 'application/json', 'Authorization' => $adminAuth],
                    'body' => '',
                    'expected_status' => 200,
                    'extract' => ['admin_jwt' => 'credentials.jwt_token'],
                ],
                [
                    'name' => 'Get Telemetry Summary',
                    'method' => 'GET',
                    'url' => '/api/admin/telemetry/summary?minutes=60',
                    'headers' => ['Accept' => 'application/json', 'Authorization' => 'Bearer ${admin_jwt}'],
                    'body' => '',
                    'expected_status' => 200,
                    'extract' => [],
                ],
                [
                    'name' => 'Get Activity Logs',
                    'method' => 'GET',
                    'url' => '/api/admin/logs',
                    'headers' => ['Accept' => 'application/json', 'Authorization' => 'Bearer ${admin_jwt}'],
                    'body' => '',
                    'expected_status' => 200,
                    'extract' => [],
                ],
                [
                    'name' => 'Admin Logout',
                    'method' => 'POST',
                    'url' => '/api/sales/auth/logout',
                    'headers' => ['Accept' => 'application/json', 'Authorization' => 'Bearer ${admin_jwt}'],
                    'body' => '',
                    'expected_status' => 200,
                    'extract' => [],
                ],
            ],
            default => [
                [
                    'name' => $scenarioName . ' (Health Probe)',
                    'method' => 'GET',
                    'url' => '/',
                    'headers' => ['Accept' => 'application/json'],
                    'body' => '',
                    'expected_status' => 200,
                    'extract' => [],
                ],
            ],
        };
    }

    /**
     * Concurrent Virtual-User Load Engine (Windows Fallback via curl_multi).
     * Menghasilkan file JSON report yang kompatibel 100% dengan format VoltTest.
     */
    private static function executeConcurrentCurl(
        string $scenarioName,
        array $steps,
        int $users,
        int $durationSeconds,
        string $baseUrl
    ): array {
        $startTime = microtime(true);
        $deadline = $startTime + max(1, $durationSeconds);

        $latenciesMs = [];
        $statusCounts = [];
        $errors = [];
        $totalRequests = 0;
        $successRequests = 0;
        $failedRequests = 0;

        // Setiap VU menjalankan iterasi skenario secara paralel per gelombang sampai deadline tercapai
        do {
            $vuVars = array_fill(0, $users, []);

            foreach ($steps as $step) {
                if (microtime(true) >= $deadline && $totalRequests > 0) {
                    break 2;
                }

                $mh = curl_multi_init();
                $handles = [];

                for ($vu = 0; $vu < $users; $vu++) {
                    $vars = $vuVars[$vu];
                    $targetUrl = str_starts_with($step['url'], 'http')
                        ? $step['url']
                        : $baseUrl . $step['url'];
                    $targetUrl = self::interpolate($targetUrl, $vars);

                    $headerLines = [];
                    foreach ($step['headers'] as $k => $v) {
                        $headerLines[] = $k . ': ' . self::interpolate((string) $v, $vars);
                    }

                    $ch = curl_init();
                    curl_setopt_array($ch, [
                        CURLOPT_URL => $targetUrl,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_CUSTOMREQUEST => $step['method'],
                        CURLOPT_HTTPHEADER => $headerLines,
                        CURLOPT_TIMEOUT => 10,
                        CURLOPT_CONNECTTIMEOUT => 5,
                    ]);

                    if ($step['body'] !== '' && in_array($step['method'], ['POST', 'PUT', 'PATCH'], true)) {
                        curl_setopt($ch, CURLOPT_POSTFIELDS, self::interpolate($step['body'], $vars));
                    }

                    curl_multi_add_handle($mh, $ch);
                    $handles[$vu] = $ch;
                }

                $running = null;
                do {
                    curl_multi_exec($mh, $running);
                    if ($running) {
                        curl_multi_select($mh, 0.05);
                    }
                } while ($running > 0);

                foreach ($handles as $vu => $ch) {
                    $info = curl_getinfo($ch);
                    $rawBody = curl_multi_getcontent($ch);
                    $curlErr = curl_error($ch);
                    $httpCode = (int) ($info['http_code'] ?? 0);
                    $latencyMs = round(((float) ($info['total_time'] ?? 0)) * 1000, 2);

                    $totalRequests++;
                    $latenciesMs[] = $latencyMs;
                    $statusKey = $httpCode > 0 ? (string) $httpCode : 'CONN_ERR';
                    $statusCounts[$statusKey] = ($statusCounts[$statusKey] ?? 0) + 1;

                    if ($curlErr === '' && $httpCode === (int) $step['expected_status']) {
                        $successRequests++;
                        if (!empty($step['extract']) && is_string($rawBody)) {
                            $decoded = json_decode($rawBody, true);
                            if (is_array($decoded)) {
                                foreach ($step['extract'] as $varName => $dotPath) {
                                    $vuVars[$vu][$varName] = (string) Arr::get($decoded, $dotPath, '');
                                }
                            }
                        }
                    } else {
                        $failedRequests++;
                        $errKey = $curlErr !== '' ? $curlErr : "HTTP {$httpCode} (expected {$step['expected_status']}) on {$step['name']}";
                        $errors[$errKey] = ($errors[$errKey] ?? 0) + 1;
                    }

                    curl_multi_remove_handle($mh, $ch);
                    curl_close($ch);
                }

                curl_multi_close($mh);
            }
        } while (microtime(true) < $deadline);

        $elapsed = max(0.01, microtime(true) - $startTime);
        sort($latenciesMs);

        $reportData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'metadata' => [
                'generator' => 'VoltTest Windows Fallback Engine (curl_multi)',
                'scenario_name' => $scenarioName,
                'virtual_users' => $users,
                'duration_requested' => $durationSeconds . 's',
            ],
            'summary' => [
                'duration' => round($elapsed, 2) . 's',
                'total_requests' => $totalRequests,
                'success_rate' => $totalRequests > 0 ? round(($successRequests / $totalRequests) * 100, 2) : 0,
                'requests_per_second' => round($totalRequests / $elapsed, 2),
                'success_requests' => $successRequests,
                'failed_requests' => $failedRequests,
            ],
            'response_times' => [
                'min' => ($latenciesMs[0] ?? 0) . 'ms',
                'max' => ($latenciesMs[count($latenciesMs) - 1] ?? 0) . 'ms',
                'avg' => ($totalRequests > 0 ? round(array_sum($latenciesMs) / $totalRequests, 2) : 0) . 'ms',
                'median' => self::percentile($latenciesMs, 50) . 'ms',
                'p95' => self::percentile($latenciesMs, 95) . 'ms',
                'p99' => self::percentile($latenciesMs, 99) . 'ms',
            ],
            'metrics' => [
                'status_codes' => $statusCounts,
                'errors' => $errors,
            ],
        ];

        $reportsDir = self::reportsPath();
        if (!File::isDirectory($reportsDir)) {
            File::makeDirectory($reportsDir, 0755, true);
        }

        $filename = 'volttest_report_' . date('Y-m-d_H-i-s') . '.json';
        File::put($reportsDir . DIRECTORY_SEPARATOR . $filename, json_encode($reportData, JSON_PRETTY_PRINT));

        $consoleOutput = sprintf(
            "[VoltTest Fallback Engine]\nScenario: %s | VUs: %d | Duration: %.2fs\nTotal Requests: %d | Success Rate: %.2f%% | RPS: %.2f\nLatency -> Min: %s | Avg: %s | P95: %s | P99: %s | Max: %s",
            $scenarioName,
            $users,
            $elapsed,
            $totalRequests,
            $reportData['summary']['success_rate'],
            $reportData['summary']['requests_per_second'],
            $reportData['response_times']['min'],
            $reportData['response_times']['avg'],
            $reportData['response_times']['p95'],
            $reportData['response_times']['p99'],
            $reportData['response_times']['max']
        );

        return [
            'success' => $failedRequests === 0 && $totalRequests > 0,
            'engine' => 'VoltTest Windows Fallback (curl_multi)',
            'output' => $consoleOutput,
            'report' => [
                'filename' => $filename,
                'data' => $reportData,
            ],
        ];
    }

    private static function interpolate(string $text, array $vars): string
    {
        foreach ($vars as $key => $val) {
            $text = str_replace('${' . $key . '}', $val, $text);
        }

        return $text;
    }

    private static function percentile(array $sorted, int $p): float
    {
        $n = count($sorted);
        if ($n === 0) {
            return 0.0;
        }
        $idx = max(0, min($n - 1, (int) ceil(($p / 100) * $n) - 1));

        return round((float) $sorted[$idx], 2);
    }
}
