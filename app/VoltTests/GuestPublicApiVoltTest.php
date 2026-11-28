<?php

namespace App\VoltTests;

use VoltTest\Laravel\Contracts\VoltTestCase;
use VoltTest\Laravel\VoltTestManager;

class GuestPublicApiVoltTest implements VoltTestCase
{
    public function define(VoltTestManager $manager): void
    {
        $scenario = $manager->scenario('Guest Public API Flow');

        $scenario->step('Generate Guest API Key')
            ->post('/api/sales/auth/guest-key', [], [
                'Accept' => 'application/json',
            ])
            ->expectStatus(200)
            ->extractJson('guest_key', 'credentials.api_key');

        $scenario->step('Get Sales List (Guest)')
            ->get('/api/sales', [
                'Accept' => 'application/json',
                'X-API-KEY' => '${guest_key}',
            ])
            ->expectStatus(200);
    }
}
