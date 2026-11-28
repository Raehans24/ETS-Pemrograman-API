<?php

namespace App\VoltTests;

use VoltTest\Laravel\Contracts\VoltTestCase;
use VoltTest\Laravel\VoltTestManager;

class KasirWorkflowVoltTest implements VoltTestCase
{
    public function define(VoltTestManager $manager): void
    {
        $scenario = $manager->scenario('Kasir Bearer JWT Flow');
        $basicAuth = 'Basic ' . base64_encode('kasir@supermarket.test:password123');

        $scenario->step('Kasir Login (Basic Auth)')
            ->post('/api/sales/auth/login', [], [
                'Accept' => 'application/json',
                'Authorization' => $basicAuth,
            ])
            ->expectStatus(200)
            ->extractJson('jwt_token', 'credentials.jwt_token');

        $scenario->step('Kasir Search Sales')
            ->post('/api/sales/search', [
                'country' => 'United Kingdom',
            ], [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ${jwt_token}',
            ])
            ->expectStatus(200);

        $scenario->step('Kasir Statistics')
            ->post('/api/sales/statistics', [], [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer ${jwt_token}',
            ])
            ->expectStatus(200);

        $scenario->step('Kasir Logout')
            ->post('/api/sales/auth/logout', [], [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer ${jwt_token}',
            ])
            ->expectStatus(200);
    }
}
