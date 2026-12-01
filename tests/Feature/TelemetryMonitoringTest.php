<?php

namespace Tests\Feature;

use App\Models\ApiCredential;
use App\Models\Role;
use App\Models\TelemetryLog;
use App\Models\User;
use App\Services\CredentialService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TelemetryMonitoringTest extends TestCase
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
            'email' => 'admin-otel@test.local',
            'password' => 'password123',
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        $this->kasir = User::factory()->create([
            'email' => 'kasir-otel@test.local',
            'password' => 'password123',
            'role_id' => $kasirRole->id,
            'is_active' => true,
        ]);
    }

    public function test_api_requests_record_four_golden_signals_and_trace_header(): void
    {
        // Generate guest key (success 200)
        $guestRes = $this->postJson('http://localhost:3111/api/sales/auth/guest-key');
        $guestRes->assertStatus(200)->assertHeader('X-Trace-Id');

        // Trigger 401 error (missing API key)
        $errRes = $this->getJson('http://localhost:3111/api/sales');
        $errRes->assertStatus(401)->assertHeader('X-Trace-Id');

        $this->assertSame(2, TelemetryLog::count());

        $errorLog = TelemetryLog::where('is_error', true)->first();
        $this->assertNotNull($errorLog);
        $this->assertSame(401, $errorLog->status_code);
        $this->assertNotEmpty($errorLog->error_message);
        $this->assertGreaterThan(0, $errorLog->memory_mb);
        $this->assertGreaterThanOrEqual(1, $errorLog->concurrent_requests);
    }

    public function test_global_error_handler_returns_json_and_records_404_405_422_in_telemetry(): void
    {
        // 404 route tidak ditemukan
        $notFound = $this->getJson('/api/sales/endpoint-tidak-ada');
        $notFound->assertStatus(404)
            ->assertHeader('X-Trace-Id')
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('status_code', 404)
            ->assertJsonPath('error_type', 'NotFoundHttpException');

        // 405 method not allowed
        $methodNotAllowed = $this->putJson('/api/sales/auth/guest-key');
        $methodNotAllowed->assertStatus(405)
            ->assertHeader('X-Trace-Id')
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('status_code', 405)
            ->assertJsonPath('error_type', 'MethodNotAllowedHttpException');

        // 422 validation error (login sebagai kasir lalu kirim payload kosong ke /api/sales/store)
        $kasirAuth = $this->postJson('/api/sales/auth/login', [], [
            'Authorization' => 'Basic ' . base64_encode($this->kasir->email . ':password123'),
        ])->json('credentials');

        $validationError = $this->postJson('/api/sales/store', [], [
            'Authorization' => 'Bearer ' . $kasirAuth['jwt_token'],
        ]);
        $validationError->assertStatus(422)
            ->assertHeader('X-Trace-Id')
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('status_code', 422)
            ->assertJsonPath('error_type', 'ValidationException')
            ->assertJsonStructure(['errors']);

        $this->assertDatabaseHas('telemetry_logs', [
            'endpoint' => '/api/sales/endpoint-tidak-ada',
            'status_code' => 404,
            'is_error' => true,
            'error_type' => 'NotFoundHttpException',
        ]);

        $this->assertDatabaseHas('telemetry_logs', [
            'endpoint' => '/api/sales/auth/guest-key',
            'status_code' => 405,
            'is_error' => true,
            'error_type' => 'MethodNotAllowedHttpException',
        ]);

        $this->assertDatabaseHas('telemetry_logs', [
            'endpoint' => '/api/sales/store',
            'status_code' => 422,
            'is_error' => true,
            'error_type' => 'ValidationException',
        ]);
    }

    public function test_only_admin_can_access_telemetry_summary_traces_and_clear(): void
    {
        $kasirAuth = $this->postJson('http://localhost:3111/api/sales/auth/login', [], [
            'Authorization' => 'Basic ' . base64_encode($this->kasir->email . ':password123'),
        ])->json('credentials');

        $adminAuth = $this->postJson('http://localhost:3111/api/sales/auth/login', [], [
            'Authorization' => 'Basic ' . base64_encode($this->admin->email . ':password123'),
        ])->json('credentials');

        $this->getJson('http://localhost:3111/api/admin/telemetry/summary', [
            'Authorization' => 'Bearer ' . $kasirAuth['jwt_token'],
        ])->assertStatus(403);

        $this->getJson('http://localhost:3111/api/admin/telemetry/summary', [
            'Authorization' => 'Bearer ' . $adminAuth['jwt_token'],
        ])->assertStatus(200)
          ->assertJsonStructure([
              'status',
              'golden_signals' => [
                  'latency' => ['avg_ms', 'p95_ms', 'p99_ms', 'max_ms'],
                  'traffic' => ['total_requests', 'rps', 'top_endpoints'],
                  'errors' => ['total_errors', 'error_rate_percent', 'status_4xx', 'status_5xx'],
                  'saturation' => ['max_concurrency', 'avg_memory_mb', 'peak_memory_mb', 'avg_db_queries', 'avg_db_time_ms'],
              ],
          ]);

        $this->getJson('http://localhost:3111/api/admin/telemetry/traces', [
            'Authorization' => 'Bearer ' . $adminAuth['jwt_token'],
        ])->assertStatus(200);

        $this->deleteJson('http://localhost:3111/api/admin/telemetry/clear', [], [
            'Authorization' => 'Bearer ' . $adminAuth['jwt_token'],
        ])->assertStatus(200);
    }

    public function test_web_admin_routes_do_not_collide_with_api_jwt_routes(): void
    {
        $this->assertStringNotContainsString('/api/', route('admin.telemetry.clear'));
        $this->assertStringNotContainsString('/api/', route('admin.users.store'));
        $this->assertStringNotContainsString('/api/', route('admin.credentials.revoke', 1));

        // Seed 1 telemetry log and 1 credential
        $this->postJson('http://localhost:3111/api/sales/auth/guest-key')->assertStatus(200);
        $cred = ApiCredential::firstOrFail();

        $this->actingAs($this->admin)
            ->delete(route('admin.telemetry.clear'))
            ->assertRedirect();
        $this->assertSame(0, TelemetryLog::count());

        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Kasir Web',
                'email' => 'kasir-web@test.local',
                'password' => 'password123',
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'kasir-web@test.local']);

        $this->actingAs($this->admin)
            ->patch(route('admin.credentials.revoke', $cred->id))
            ->assertRedirect();
        $this->assertDatabaseHas('api_credentials', ['id' => $cred->id, 'is_active' => false]);
    }
}
