<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ApiCredential;
use App\Models\Role;
use App\Models\SupermarketSale;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CredentialService;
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

    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::with('role')->where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($password = $credentials['password'], $user->password)) {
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
        $user = Auth::user();
        if ($user) {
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
        if (!$user->hasRole(Role::KASIR, Role::ADMIN)) {
            abort(403, 'Akses ditolak.');
        }

        $query = SupermarketSale::query();
        $hasFilter = $request->filled('description') || $request->filled('country') || $request->filled('min_price') || $request->filled('max_price');

        if ($request->filled('description')) {
            $query->where('description', 'like', '%' . $request->input('description') . '%');
        }
        if ($request->filled('country')) {
            $query->where('country', 'like', '%' . $request->input('country') . '%');
        }
        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->input('min_price'));
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->input('max_price'));
        }

        $computeStats = function () use ($query) {
            $statsQuery = clone $query;
            return [
                'total_transactions' => $statsQuery->count(),
                'average_price' => round((float) ($statsQuery->avg('price') ?? 0), 2),
                'total_quantity' => (int) ($statsQuery->sum('quantity') ?? 0),
            ];
        };

        $statistics = $hasFilter
            ? $computeStats()
            : Cache::remember('kasir_global_stats', 60, $computeStats);

        $sales = $query->orderByDesc('id')->simplePaginate(10)->withQueryString();
        $myCredentials = $user->apiCredentials()->orderByDesc('id')->limit(6)->get();

        return view('kasir.dashboard', compact('user', 'sales', 'statistics', 'myCredentials'));
    }

    public function generateWebCredentials(Request $request)
    {
        $user = Auth::user()->load('role');
        if (!$user->hasRole(Role::KASIR, Role::ADMIN)) {
            abort(403);
        }

        $credentials = CredentialService::issueForUser($user);

        AuditLogger::log($request, 'web_generate_credentials', [
            'email' => $user->email,
        ], $user, $user->roleName());

        return back()->with('generated_credentials', $credentials);
    }

    public function storeSaleWeb(Request $request)
    {
        $user = Auth::user()->load('role');
        if (!$user->hasRole(Role::KASIR, Role::ADMIN)) {
            abort(403);
        }

        $validated = $request->validate([
            'invoice' => 'required|string',
            'stock_code' => 'required|string',
            'description' => 'nullable|string',
            'quantity' => 'required|integer',
            'invoice_date' => 'required|date',
            'price' => 'required|numeric',
            'customer_id' => 'nullable|string',
            'country' => 'required|string',
        ]);

        $sale = SupermarketSale::create($validated);
        Cache::forget('kasir_global_stats');

        AuditLogger::log($request, 'web_store_sale', [
            'sale_id' => $sale->id,
            'stock_code' => $sale->stock_code,
        ], $user, $user->roleName());

        return back()->with('success', 'Transaksi #' . $sale->id . ' berhasil ditambahkan.');
    }

    public function adminDashboard(Request $request)
    {
        $user = Auth::user()->load('role');
        if (!$user->hasRole(Role::ADMIN)) {
            abort(403, 'Hanya admin yang dapat mengakses halaman ini.');
        }

        $salesQuery = SupermarketSale::query();
        if ($request->filled('search')) {
            $term = $request->input('search');
            $salesQuery->where(function ($q) use ($term) {
                $q->where('description', 'like', '%' . $term . '%')
                  ->orWhere('country', 'like', '%' . $term . '%')
                  ->orWhere('stock_code', 'like', '%' . $term . '%');
            });
        }

        $sales = $salesQuery->orderByDesc('id')->simplePaginate(10, ['*'], 'sales_page')->withQueryString();
        $users = User::with('role')->orderByDesc('id')->get();
        $credentials = ApiCredential::with('user:id,name,email')->orderByDesc('id')->simplePaginate(10, ['*'], 'cred_page')->withQueryString();

        $logsQuery = ActivityLog::with('user:id,name,email')->orderByDesc('id');
        if ($request->filled('log_role')) {
            $logsQuery->where('role', $request->input('log_role'));
        }
        $logs = $logsQuery->paginate(10, ['*'], 'logs_page')->withQueryString();

        return view('admin.dashboard', compact('user', 'sales', 'users', 'credentials', 'logs'));
    }

    public function updateSaleWeb(Request $request, int $id)
    {
        $user = Auth::user()->load('role');
        if (!$user->hasRole(Role::ADMIN)) {
            abort(403);
        }

        $sale = SupermarketSale::findOrFail($id);

        $validated = $request->validate([
            'description' => 'nullable|string',
            'quantity' => 'required|integer',
            'price' => 'required|numeric',
            'country' => 'required|string',
        ]);

        $sale->update($validated);
        Cache::forget('kasir_global_stats');

        AuditLogger::log($request, 'web_update_sale', [
            'sale_id' => $sale->id,
        ], $user, $user->roleName());

        return back()->with('success', 'Transaksi #' . $sale->id . ' berhasil diperbarui.');
    }

    public function destroySaleWeb(Request $request, int $id)
    {
        $user = Auth::user()->load('role');
        if (!$user->hasRole(Role::ADMIN)) {
            abort(403);
        }

        $sale = SupermarketSale::findOrFail($id);
        $saleId = $sale->id;
        $sale->delete();
        Cache::forget('kasir_global_stats');

        AuditLogger::log($request, 'web_delete_sale', [
            'sale_id' => $saleId,
        ], $user, $user->roleName());

        return back()->with('success', 'Transaksi #' . $saleId . ' berhasil dihapus.');
    }

    public function storeKasirWeb(Request $request)
    {
        $admin = Auth::user()->load('role');
        if (!$admin->hasRole(Role::ADMIN)) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        $kasirRole = Role::firstOrCreate(['name' => Role::KASIR]);
        $kasir = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role_id' => $kasirRole->id,
            'is_active' => true,
        ]);

        AuditLogger::log($request, 'web_create_kasir', [
            'created_user_id' => $kasir->id,
            'created_email' => $kasir->email,
        ], $admin, $admin->roleName());

        return back()->with('success', 'Akun kasir ' . $kasir->email . ' berhasil dibuat.');
    }

    public function toggleKasirWeb(Request $request, int $id)
    {
        $admin = Auth::user()->load('role');
        if (!$admin->hasRole(Role::ADMIN)) {
            abort(403);
        }

        $target = User::with('role')->findOrFail($id);
        if ($target->roleName() === Role::ADMIN) {
            return back()->withErrors(['user' => 'Status akun admin hanya dapat diubah dari backend.']);
        }

        $target->is_active = !$target->is_active;
        $target->save();

        AuditLogger::log($request, 'web_toggle_kasir_status', [
            'target_user_id' => $target->id,
            'is_active' => $target->is_active,
        ], $admin, $admin->roleName());

        return back()->with('success', 'Status akun ' . $target->email . ' diperbarui.');
    }

    public function revokeCredentialWeb(Request $request, int $id)
    {
        $admin = Auth::user()->load('role');
        if (!$admin->hasRole(Role::ADMIN)) {
            abort(403);
        }

        $credential = ApiCredential::findOrFail($id);
        $credential->update([
            'is_active' => false,
            'revoked_at' => now(),
        ]);

        AuditLogger::log($request, 'web_revoke_credential', [
            'credential_id' => $credential->id,
            'type' => $credential->type,
        ], $admin, $admin->roleName());

        return back()->with('success', 'Kredensial #' . $credential->id . ' berhasil dicabut.');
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
