<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ApiCredential;
use App\Models\Role;
use App\Models\SupermarketSale;
use App\Models\TelemetryLog;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CredentialService;
use App\Services\TelemetryService;
use App\Services\VoltTestRunnerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class WebDashboardController extends Controller
{
    public function portal()
    {
        $sales = SupermarketSale::select(['id', 'stock_code', 'description', 'quantity', 'invoice_date', 'price', 'country'])
            ->orderByDesc('id')
            ->simplePaginate(10);

        return view('portal', compact('sales'));
    }

    public function generateGuestApiKeyWeb(Request $request)
    {
        $credentials = CredentialService::issueGuestApiKey();

        AuditLogger::logGuestKeyGeneration($request, [
            'source' => 'web_portal',
            'token_preview' => substr($credentials['api_key'], 0, 16) . '...',
        ]);

        return back()->with('generated_guest_key', $credentials);
    }

    public function showLogin()
    {
        return Auth::check() ? $this->redirectByRole(Auth::user()) : view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::with('role')->where('email', $credentials['email'])->first();
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->withInput();
        }
        if (!$user->is_active) {
            return back()->withErrors(['email' => 'Akun Anda sedang dinonaktifkan.'])->withInput();
        }
        if (!$user->hasRole(Role::KASIR, Role::ADMIN)) {
            return back()->withErrors(['email' => 'Role akun tidak memiliki akses dashboard.'])->withInput();
        }

        Auth::login($user);
        $request->session()->regenerate();
        AuditLogger::log($request, 'web_login', ['email' => $user->email], $user, $user->roleName());

        return $this->redirectByRole($user);
    }

    public function logout(Request $request)
    {
        if ($user = Auth::user()) {
            AuditLogger::log($request, 'web_logout', ['email' => $user->email], $user, $user->roleName());
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal');
    }

    public function kasirDashboard(Request $request)
    {
        $user = Auth::user()->load('role');
        $filters = $request->only(['description', 'country', 'min_price', 'max_price']);
        $query = SupermarketSale::filter($filters);

        $computeStats = function () use ($query) {
            $statsQuery = clone $query;
            return [
                'total_transactions' => $statsQuery->count(),
                'average_price' => round((float) ($statsQuery->avg('price') ?? 0), 2),
                'total_quantity' => (int) ($statsQuery->sum('quantity') ?? 0),
            ];
        };

        // Hindari full-table aggregate pada 541rb+ baris saat tidak ada filter aktif
        $statistics = array_filter($filters) ? $computeStats() : Cache::remember('kasir_global_stats', 60, $computeStats);
        $sales = $query->orderByDesc('id')->simplePaginate(10)->withQueryString();
        $myCredentials = $user->apiCredentials()->orderByDesc('id')->limit(6)->get();

        return view('kasir.dashboard', compact('user', 'sales', 'statistics', 'myCredentials'));
    }

    public function generateWebCredentials(Request $request)
    {
        $user = Auth::user()->load('role');
        $credentials = CredentialService::issueJwtForUser($user);

        AuditLogger::log($request, 'web_generate_jwt', ['email' => $user->email], $user, $user->roleName());

        return back()->with('generated_credentials', $credentials);
    }

    public function storeSaleWeb(Request $request)
    {
        $sale = SupermarketSale::create($request->validate(SupermarketSale::validationRules()));
        Cache::forget('kasir_global_stats');

        AuditLogger::log($request, 'web_store_sale', ['sale_id' => $sale->id, 'stock_code' => $sale->stock_code]);

        return back()->with('success', "Transaksi #{$sale->id} berhasil ditambahkan.");
    }

    public function adminDashboard(Request $request)
    {
        $sales = SupermarketSale::filter($request->only(['search']))
            ->orderByDesc('id')
            ->simplePaginate(10, ['*'], 'sales_page')
            ->withQueryString();

        $users = User::with('role')->orderByDesc('id')->get();
        $credentials = ApiCredential::with('user:id,name,email')
            ->orderByDesc('id')
            ->simplePaginate(10, ['*'], 'cred_page')
            ->withQueryString();

        $logs = ActivityLog::with('user:id,name,email')
            ->when($request->filled('log_role'), fn ($q) => $q->where('role', $request->input('log_role')))
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'logs_page')
            ->withQueryString();

        $telemetryMinutes = max(1, (int) $request->input('telemetry_minutes', 60));
        $telemetrySummary = TelemetryService::summary($telemetryMinutes);
        $traces = TelemetryLog::query()
            ->when($request->boolean('only_errors'), fn ($q) => $q->where('is_error', true))
            ->orderByDesc('id')
            ->simplePaginate(10, ['*'], 'trace_page')
            ->withQueryString();

        $voltTestScenarios = VoltTestRunnerService::listScenarios();
        $voltTestReports = VoltTestRunnerService::listReports();
        $voltTestNativeSupported = VoltTestRunnerService::isNativeEngineSupported();

        return view('admin.dashboard', compact(
            'sales',
            'users',
            'credentials',
            'logs',
            'telemetrySummary',
            'traces',
            'voltTestScenarios',
            'voltTestReports',
            'voltTestNativeSupported'
        ));
    }

    public function clearTelemetryWeb(Request $request)
    {
        TelemetryLog::query()->delete();
        AuditLogger::log($request, 'web_clear_telemetry');

        return back()->with('success', 'Data telemetri OpenTelemetry berhasil direset.');
    }

    public function updateSaleWeb(Request $request, int $id)
    {
        $sale = SupermarketSale::findOrFail($id);
        $sale->update($request->validate([
            'description' => 'nullable|string',
            'quantity' => 'required|integer',
            'price' => 'required|numeric',
            'country' => 'required|string',
        ]));
        Cache::forget('kasir_global_stats');

        AuditLogger::log($request, 'web_update_sale', ['sale_id' => $sale->id]);

        return back()->with('success', "Transaksi #{$sale->id} berhasil diperbarui.");
    }

    public function destroySaleWeb(Request $request, int $id)
    {
        $sale = SupermarketSale::findOrFail($id);
        $sale->delete();
        Cache::forget('kasir_global_stats');

        AuditLogger::log($request, 'web_delete_sale', ['sale_id' => $id]);

        return back()->with('success', "Transaksi #{$id} berhasil dihapus.");
    }

    public function storeKasirWeb(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        $kasirRole = Role::firstOrCreate(['name' => Role::KASIR]);
        $kasir = User::create([
            ...$validated,
            'role_id' => $kasirRole->id,
            'is_active' => true,
        ]);

        AuditLogger::log($request, 'web_create_kasir', ['created_user_id' => $kasir->id, 'created_email' => $kasir->email]);

        return back()->with('success', "Akun kasir {$kasir->email} berhasil dibuat.");
    }

    public function toggleKasirWeb(Request $request, int $id)
    {
        $target = User::with('role')->findOrFail($id);
        if ($target->roleName() === Role::ADMIN) {
            return back()->withErrors(['user' => 'Status akun admin hanya dapat diubah dari backend.']);
        }

        $target->update(['is_active' => !$target->is_active]);
        AuditLogger::log($request, 'web_toggle_kasir_status', ['target_user_id' => $target->id, 'is_active' => $target->is_active]);

        return back()->with('success', "Status akun {$target->email} diperbarui.");
    }

    public function revokeCredentialWeb(Request $request, int $id)
    {
        $credential = ApiCredential::findOrFail($id);
        $credential->update(['is_active' => false, 'revoked_at' => now()]);

        AuditLogger::log($request, 'web_revoke_credential', ['credential_id' => $credential->id, 'type' => $credential->type]);

        return back()->with('success', "Kredensial #{$credential->id} berhasil dicabut.");
    }

    private function redirectByRole(User $user)
    {
        return match ($user->roleName()) {
            Role::ADMIN => redirect()->route('admin.dashboard'),
            Role::KASIR => redirect()->route('kasir.dashboard'),
            default => redirect()->route('portal'),
        };
    }
}
