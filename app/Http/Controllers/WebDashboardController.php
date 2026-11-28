<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\SupermarketSale;
use App\Models\User;
use App\Services\AuditLogger;
use Firebase\JWT\JWT;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class WebDashboardController extends Controller
{
    public function portal(Request $request)
    {
        $sales = SupermarketSale::select(['id', 'stock_code', 'description', 'quantity', 'invoice_date', 'price', 'country'])
            ->orderByDesc('id')
            ->paginate(10);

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

        $statsQuery = clone $query;
        $statistics = [
            'total_transactions' => $statsQuery->count(),
            'average_price' => round((float) ($statsQuery->avg('price') ?? 0), 2),
            'total_quantity' => (int) ($statsQuery->sum('quantity') ?? 0),
        ];

        $sales = $query->orderByDesc('id')->paginate(12)->withQueryString();

        return view('kasir.dashboard', compact('user', 'sales', 'statistics'));
    }

    public function generateWebCredentials(Request $request)
    {
        $user = Auth::user()->load('role');
        if (!$user->hasRole(Role::KASIR, Role::ADMIN)) {
            abort(403);
        }

        $secretKey = (string) config('jwt.secret');
        $ttl = (int) config('jwt.ttl', 3600);

        $randomBytes = bin2hex(random_bytes(24));
        $checksum = substr(hash_hmac('sha256', $randomBytes, $secretKey), 0, 8);
        $apiKey = 'sk_live_' . $randomBytes . '_' . $checksum;

        $issuedAt = time();
        $payload = [
            'iss' => 'supermarket-api',
            'sub' => $user->id,
            'iat' => $issuedAt,
            'exp' => $issuedAt + $ttl,
            'data' => [
                'user_id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'role' => $user->roleName(),
            ],
        ];
        $jwtToken = JWT::encode($payload, $secretKey, 'HS256');

        AuditLogger::log($request, 'web_generate_credentials', [
            'email' => $user->email,
        ], $user, $user->roleName());

        return back()->with('generated_credentials', [
            'api_key' => $apiKey,
            'jwt_token' => $jwtToken,
            'expires_in' => $ttl,
        ]);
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

        $sales = $salesQuery->orderByDesc('id')->paginate(10, ['*'], 'sales_page')->withQueryString();
        $users = User::with('role')->orderByDesc('id')->get();

        $logsQuery = ActivityLog::with('user:id,name,email')->orderByDesc('id');
        if ($request->filled('log_role')) {
            $logsQuery->where('role', $request->input('log_role'));
        }
        $logs = $logsQuery->paginate(12, ['*'], 'logs_page')->withQueryString();

        return view('admin.dashboard', compact('user', 'sales', 'users', 'logs'));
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

    private function redirectByRole(User $user)
    {
        return match ($user->roleName()) {
            Role::ADMIN => redirect()->route('admin.dashboard'),
            Role::KASIR => redirect()->route('kasir.dashboard'),
            default => redirect()->route('portal'),
        };
    }
}
