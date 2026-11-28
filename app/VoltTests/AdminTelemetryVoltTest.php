<?php

namespace App\VoltTests;

use VoltTest\Laravel\Contracts\VoltTestCase;
use VoltTest\Laravel\VoltTestManager;

class AdminTelemetryVoltTest implements VoltTestCase
{
    public function define(VoltTestManager $manager): void
    {
        $scenario = $manager->scenario('Admin Telemetry & Audit Logs Flow');
        $basicAuth = 'Basic ' . base64_encode('admin@supermarket.test:password123');

        $scenario->step('Admin Login (Basic Auth)')
            ->post('/api/sales/auth/login', [], [
                'Accept' => 'application/json',
                'Authorization' => $basicAuth,
            ])
            ->expectStatus(200)
            ->extractJson('admin_jwt', 'credentials.jwt_token');

        $scenario->step('Get Telemetry Summary')
            ->get('/api/admin/telemetry/summary?minutes=60', [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer ${admin_jwt}',
            ])
            ->expectStatus(200);

        $scenario->step('Get Activity Logs')
            ->get('/api/admin/logs', [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer ${admin_jwt}',
            ])
            ->expectStatus(200);

        $scenario->step('Admin Logout')
            ->post('/api/sales/auth/logout', [], [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer ${admin_jwt}',
            ])
            ->expectStatus(200);
    }
}
