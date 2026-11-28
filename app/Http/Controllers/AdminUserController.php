<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ApiCredential;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    public function index()
    {
        $users = User::with('role:id,name')
            ->select(['id', 'name', 'email', 'role_id', 'is_active', 'created_at'])
            ->orderByDesc('id')
            ->simplePaginate(15);

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar akun berhasil diambil',
            'data' => $users,
        ], 200);
    }

    /**
     * Create a new kasir user. Admin accounts can only be created directly from backend.
     */
    public function store(Request $request)
    {
        if ($request->filled('role') && $request->input('role') !== Role::KASIR) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pembuatan akun selain role kasir tidak diizinkan melalui API. Akun admin hanya dapat dibuat dari backend.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        $kasirRole = Role::firstOrCreate(
            ['name' => Role::KASIR],
            ['description' => 'Kasir dengan akses JWT']
        );

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role_id' => $kasirRole->id,
            'is_active' => true,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Akun kasir berhasil dibuat',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => Role::KASIR,
                'is_active' => $user->is_active,
            ],
        ], 201);
    }

    public function toggleStatus(Request $request, int $id)
    {
        $user = User::with('role')->find($id);

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'User tidak ditemukan',
            ], 404);
        }

        if ($user->roleName() === Role::ADMIN) {
            return response()->json([
                'status' => 'error',
                'message' => 'Status akun admin hanya dapat diubah langsung dari backend.',
            ], 403);
        }

        $user->is_active = $request->has('is_active')
            ? $request->boolean('is_active')
            : !$user->is_active;
        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Status akun kasir berhasil diperbarui',
            'data' => [
                'id' => $user->id,
                'email' => $user->email,
                'is_active' => $user->is_active,
            ],
        ], 200);
    }

    public function logs(Request $request)
    {
        $query = ActivityLog::with('user:id,name,email')->orderByDesc('id');

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('action')) {
            $query->where('action', 'like', '%' . $request->input('action') . '%');
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        $logs = $query->simplePaginate(10);

        return response()->json([
            'status' => 'success',
            'message' => 'Data activity log berhasil diambil',
            'data' => $logs,
        ], 200);
    }

    public function credentials(Request $request)
    {
        $query = ApiCredential::with('user:id,name,email,role_id')->orderByDesc('id');

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar kredensial berhasil diambil',
            'data' => $query->simplePaginate(10),
        ], 200);
    }

    public function revokeCredential(int $id)
    {
        $credential = ApiCredential::find($id);

        if (!$credential) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kredensial tidak ditemukan',
            ], 404);
        }

        $credential->update([
            'is_active' => false,
            'revoked_at' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Kredensial berhasil dicabut (revoked)',
            'data' => [
                'id' => $credential->id,
                'type' => $credential->type,
                'is_active' => $credential->is_active,
                'revoked_at' => $credential->revoked_at,
            ],
        ], 200);
    }
}
