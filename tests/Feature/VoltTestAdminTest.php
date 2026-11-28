<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\VoltTestRunnerService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class VoltTestAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $adminRole = Role::where('name', Role::ADMIN)->firstOrFail();
        $kasirRole = Role::where('name', Role::KASIR)->firstOrFail();

        $this->admin = User::factory()->create([
            'email' => 'admin-vt@test.local',
            'password' => 'password123',
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        $this->kasir = User::factory()->create([
            'email' => 'kasir-vt@test.local',
            'password' => 'password123',
            'role_id' => $kasirRole->id,
            'is_active' => true,
        ]);
    }

    public function test_only_admin_can_access_volttest_web_and_api_routes(): void
    {
        // Guest unauthenticated -> redirect to login (web) & 401 (API)
        $this->post('/admin/volttest/run')->assertRedirect('/login');
        $this->getJson('http://localhost:3111/api/admin/volttest/scenarios')->assertStatus(401);

        // Kasir -> 403
        $this->actingAs($this->kasir)
            ->post('/admin/volttest/run', ['scenario' => 'GuestPublicApiVoltTest'])
            ->assertStatus(403);

        $kasirJwt = $this->postJson('http://localhost:3111/api/sales/auth/login', [], [
            'Authorization' => 'Basic ' . base64_encode($this->kasir->email . ':password123'),
        ])->json('credentials.jwt_token');

        $this->getJson('http://localhost:3111/api/admin/volttest/scenarios', [
            'Authorization' => 'Bearer ' . $kasirJwt,
        ])->assertStatus(403);

        // Admin -> 200 and lists built-in scenarios
        $adminJwt = $this->postJson('http://localhost:3111/api/sales/auth/login', [], [
            'Authorization' => 'Basic ' . base64_encode($this->admin->email . ':password123'),
        ])->json('credentials.jwt_token');

        $this->getJson('http://localhost:3111/api/admin/volttest/scenarios', [
            'Authorization' => 'Bearer ' . $adminJwt,
        ])->assertStatus(200)
          ->assertJsonFragment(['name' => 'GuestPublicApiVoltTest'])
          ->assertJsonFragment(['name' => 'KasirWorkflowVoltTest'])
          ->assertJsonFragment(['name' => 'AdminTelemetryVoltTest']);
    }

    public function test_admin_can_download_and_delete_volttest_report_safely(): void
    {
        $reportsDir = VoltTestRunnerService::reportsPath();
        File::ensureDirectoryExists($reportsDir);

        $filename = 'volttest_test_report_phpunit.json';
        $filePath = $reportsDir . DIRECTORY_SEPARATOR . $filename;

        File::put($filePath, json_encode([
            'timestamp' => '2026-11-28 15:00:00',
            'metadata' => ['generator' => 'PHPUnit', 'scenario_name' => 'Test'],
            'summary' => ['total_requests' => 10, 'success_rate' => 100, 'requests_per_second' => 5],
            'response_times' => ['avg' => '10ms', 'p95' => '15ms', 'p99' => '20ms'],
            'metrics' => [],
        ]));

        // Path traversal attempt must fail 404
        $this->actingAs($this->admin)
            ->get('/admin/volttest/reports/..%2F..%2F.env')
            ->assertStatus(404);

        // Download succeeds
        $this->actingAs($this->admin)
            ->get("/admin/volttest/reports/{$filename}")
            ->assertStatus(200);

        // Delete succeeds
        $this->actingAs($this->admin)
            ->delete("/admin/volttest/reports/{$filename}")
            ->assertRedirect();

        $this->assertFileDoesNotExist($filePath);
    }
}
