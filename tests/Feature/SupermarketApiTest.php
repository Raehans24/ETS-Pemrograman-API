<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\ApiCredential;
use App\Models\Role;
use App\Models\SupermarketSale;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SupermarketApiTest extends TestCase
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
            'email' => 'admin@test.local',
            'password' => 'password123',
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        $this->kasir = User::factory()->create([
            'email' => 'kasir@test.local',
            'password' => 'password123',
            'role_id' => $kasirRole->id,
            'is_active' => true,
        ]);
    }

    private function basicAuthHeader(string $email, string $password): array
    {
        return [
            'Authorization' => 'Basic ' . base64_encode("{$email}:{$password}"),
        ];
    }

    private function issueCredentials(User $user): array
    {
        $response = $this->postJson('http://localhost:3111/api/sales/auth/token', [], $this->basicAuthHeader($user->email, 'password123'));
        $response->assertStatus(200);

        return $response->json('credentials');
    }

    public function test_all_api_endpoints_require_port_3111(): void
    {
        $this->postJson('http://localhost:8000/api/sales/auth/token')
            ->assertStatus(403);

        $this->getJson('http://localhost:8000/api/sales')
            ->assertStatus(403);
    }

    public function test_basic_auth_generates_credentials_and_logs_activity(): void
    {
        $this->postJson('http://localhost:3111/api/sales/auth/token')
            ->assertStatus(401);

        $response = $this->postJson(
            'http://localhost:3111/api/sales/auth/token',
            [],
            $this->basicAuthHeader($this->kasir->email, 'password123')
        );

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'user' => ['id', 'name', 'email', 'role'],
                'credentials' => ['api_key', 'jwt_token', 'expires_in'],
            ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->kasir->id,
            'role' => Role::KASIR,
            'action' => 'generate_credentials',
        ]);

        $this->assertDatabaseHas('api_credentials', [
            'user_id' => $this->kasir->id,
            'type' => ApiCredential::TYPE_API_KEY,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('api_credentials', [
            'user_id' => $this->kasir->id,
            'type' => ApiCredential::TYPE_JWT,
            'is_active' => true,
        ]);
    }

    public function test_guest_get_endpoints_are_rate_limited_per_api_key_and_not_logged(): void
    {
        config(['jwt.api_key_rate_limit' => 2]);

        SupermarketSale::create([
            'invoice' => 'INV-001',
            'stock_code' => 'STK-1',
            'description' => 'Coffee Mug',
            'quantity' => 5,
            'invoice_date' => '2026-11-28 10:00:00',
            'price' => 12.50,
            'customer_id' => 'CUST-99',
            'country' => 'Indonesia',
        ]);

        $creds1 = $this->issueCredentials($this->kasir);
        $creds2 = $this->issueCredentials($this->kasir);

        // Key 1: 2 allowed requests, 3rd returns 429
        $this->getJson('http://localhost:3111/api/sales', ['X-API-KEY' => $creds1['api_key']])->assertStatus(200);
        $this->getJson('http://localhost:3111/api/sales', ['X-API-KEY' => $creds1['api_key']])->assertStatus(200);
        $this->getJson('http://localhost:3111/api/sales', ['X-API-KEY' => $creds1['api_key']])->assertStatus(429);

        // Key 2 still has its own quota
        $this->getJson('http://localhost:3111/api/sales', ['X-API-KEY' => $creds2['api_key']])->assertStatus(200);

        // Guest activity must not be logged
        $this->assertSame(0, ActivityLog::where('role', Role::GUEST)->count());
    }

    public function test_rbac_kasir_and_admin_permissions(): void
    {
        $kasirCreds = $this->issueCredentials($this->kasir);
        $adminCreds = $this->issueCredentials($this->admin);

        // Kasir can store sale
        $storeResponse = $this->postJson('http://localhost:3111/api/sales/store', [
            'invoice' => 'INV-KASIR-1',
            'stock_code' => 'STK-10',
            'description' => 'Green Tea',
            'quantity' => 3,
            'invoice_date' => '2026-11-28 10:00:00',
            'price' => 4.50,
            'customer_id' => 'CUST-10',
            'country' => 'Indonesia',
        ], ['Authorization' => 'Bearer ' . $kasirCreds['jwt_token']]);

        $storeResponse->assertStatus(201);
        $saleId = $storeResponse->json('data.id');

        // Kasir cannot update or delete sale, or create user
        $this->putJson("http://localhost:3111/api/sales/{$saleId}", ['price' => 9.99], [
            'Authorization' => 'Bearer ' . $kasirCreds['jwt_token'],
        ])->assertStatus(403);

        $this->deleteJson("http://localhost:3111/api/sales/{$saleId}", [], [
            'Authorization' => 'Bearer ' . $kasirCreds['jwt_token'],
        ])->assertStatus(403);

        $this->postJson('http://localhost:3111/api/admin/users', [
            'name' => 'Kasir Baru',
            'email' => 'kasir2@test.local',
            'password' => 'password123',
        ], ['Authorization' => 'Bearer ' . $kasirCreds['jwt_token']])->assertStatus(403);

        // Admin can update, create kasir user, and view logs
        $this->putJson("http://localhost:3111/api/sales/{$saleId}", ['price' => 9.99], [
            'Authorization' => 'Bearer ' . $adminCreds['jwt_token'],
        ])->assertStatus(200);

        $this->postJson('http://localhost:3111/api/admin/users', [
            'name' => 'Kasir Baru',
            'email' => 'kasir2@test.local',
            'password' => 'password123',
        ], ['Authorization' => 'Bearer ' . $adminCreds['jwt_token']])->assertStatus(201);

        // Admin cannot create another admin via API
        $this->postJson('http://localhost:3111/api/admin/users', [
            'name' => 'Admin Palsu',
            'email' => 'admin2@test.local',
            'password' => 'password123',
            'role' => Role::ADMIN,
        ], ['Authorization' => 'Bearer ' . $adminCreds['jwt_token']])->assertStatus(403);

        $this->getJson('http://localhost:3111/api/admin/logs', [
            'Authorization' => 'Bearer ' . $adminCreds['jwt_token'],
        ])->assertStatus(200);

        // Admin can delete sale
        $this->deleteJson("http://localhost:3111/api/sales/{$saleId}", [], [
            'Authorization' => 'Bearer ' . $adminCreds['jwt_token'],
        ])->assertStatus(200);
    }

    public function test_sensitive_columns_are_encrypted_in_database(): void
    {
        $sale = SupermarketSale::create([
            'invoice' => 'INV-SECRET-123',
            'stock_code' => 'STK-ENC',
            'description' => 'Encrypted Item',
            'quantity' => 2,
            'invoice_date' => '2026-11-28 11:00:00',
            'price' => 15.00,
            'customer_id' => 'CUST-SECRET-456',
            'country' => 'Singapore',
        ]);

        $raw = DB::table('supermarket_sales')->where('id', $sale->id)->first();

        $this->assertNotSame('INV-SECRET-123', $raw->invoice);
        $this->assertNotSame('CUST-SECRET-456', $raw->customer_id);
        $this->assertSame('INV-SECRET-123', $sale->fresh()->invoice);
        $this->assertSame('CUST-SECRET-456', $sale->fresh()->customer_id);
    }

    public function test_web_views_respect_rbac(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/login')->assertStatus(200);

        $this->actingAs($this->kasir)
            ->get('/kasir/dashboard')
            ->assertStatus(200);

        $this->actingAs($this->kasir)
            ->get('/admin/dashboard')
            ->assertStatus(403);

        $this->actingAs($this->admin)
            ->get('/admin/dashboard')
            ->assertStatus(200);
    }

    public function test_api_credential_expiry_and_admin_revoke(): void
    {
        $kasirCreds = $this->issueCredentials($this->kasir);
        $adminCreds = $this->issueCredentials($this->admin);

        // Expire API key manually in DB
        $apiKeyRecord = ApiCredential::where('token_hash', hash('sha256', $kasirCreds['api_key']))->firstOrFail();
        $apiKeyRecord->update(['expires_at' => now()->subMinute()]);

        $this->getJson('http://localhost:3111/api/sales', ['X-API-KEY' => $kasirCreds['api_key']])
            ->assertStatus(401);

        // Admin lists credentials and revokes kasir JWT
        $this->getJson('http://localhost:3111/api/admin/credentials', [
            'Authorization' => 'Bearer ' . $adminCreds['jwt_token'],
        ])->assertStatus(200);

        $jwtRecord = ApiCredential::where('token_hash', hash('sha256', $kasirCreds['jwt_token']))->firstOrFail();
        $this->patchJson("http://localhost:3111/api/admin/credentials/{$jwtRecord->id}/revoke", [], [
            'Authorization' => 'Bearer ' . $adminCreds['jwt_token'],
        ])->assertStatus(200);

        $this->postJson('http://localhost:3111/api/sales/statistics', [], [
            'Authorization' => 'Bearer ' . $kasirCreds['jwt_token'],
        ])->assertStatus(401);
    }
}
