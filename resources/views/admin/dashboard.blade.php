@extends('layouts.app')

@section('title', 'Dashboard Admin - Supermarket API')

@section('content')
<div class="space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard Admin</h1>
            <p class="text-sm text-slate-600">Manipulasi data transaksi, buat akun Kasir, dan pantau Activity Log.</p>
        </div>
        <form method="POST" action="{{ route('kasir.credentials') }}">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold cursor-pointer">
                Generate API Key &amp; JWT Token
            </button>
        </form>
    </div>

    @if(session('generated_credentials'))
        @php($creds = session('generated_credentials'))
        <div class="bg-indigo-50 border border-indigo-200 rounded-xl p-4 space-y-2 text-xs">
            <div><span class="font-semibold">API Key:</span> <code class="break-all">{{ $creds['api_key'] }}</code></div>
            <div><span class="font-semibold">JWT Token:</span> <code class="break-all">{{ $creds['jwt_token'] }}</code></div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Buat Akun Kasir Baru</h2>
            <p class="text-xs text-slate-500 mt-1 mb-4">Akun role <code>admin</code> hanya dapat dibuat langsung dari backend.</p>
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3 text-sm">
                @csrf
                <input type="text" name="name" placeholder="Nama Kasir" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <input type="email" name="email" placeholder="Email Kasir" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <input type="password" name="password" placeholder="Password (min 8 karakter)" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <button type="submit" class="w-full py-2 px-4 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold cursor-pointer">
                    Tambah Kasir
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 font-semibold text-slate-900">Daftar Akun Terdaftar</div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5">Nama</th>
                            <th class="px-4 py-2.5">Email</th>
                            <th class="px-4 py-2.5">Role</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($users as $u)
                            <tr>
                                <td class="px-4 py-2.5">{{ $u->name }}</td>
                                <td class="px-4 py-2.5">{{ $u->email }}</td>
                                <td class="px-4 py-2.5 uppercase text-xs font-semibold">{{ $u->roleName() }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="px-2 py-0.5 rounded-full text-xs {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                        {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5">
                                    @if($u->roleName() !== 'admin')
                                        <form method="POST" action="{{ route('admin.users.toggle', $u->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-xs px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 cursor-pointer">
                                                {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">Backend only</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-lg font-semibold text-slate-900">Manajemen Data Transaksi</h2>
            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex gap-2 text-sm">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari produk/negara..." class="rounded-lg border border-slate-300 px-3 py-1.5">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white cursor-pointer">Cari</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5">ID</th>
                        <th class="px-4 py-2.5">Invoice</th>
                        <th class="px-4 py-2.5">Deskripsi</th>
                        <th class="px-4 py-2.5">Qty</th>
                        <th class="px-4 py-2.5">Harga</th>
                        <th class="px-4 py-2.5">Negara</th>
                        <th class="px-4 py-2.5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($sales as $sale)
                        <tr>
                            <td class="px-4 py-2.5">#{{ $sale->id }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $sale->invoice }}</td>
                            <td class="px-4 py-2.5">
                                <form id="update-{{ $sale->id }}" method="POST" action="{{ route('admin.sales.update', $sale->id) }}">
                                    @csrf
                                    @method('PUT')
                                </form>
                                <input type="text" name="description" value="{{ $sale->description }}" form="update-{{ $sale->id }}" class="border border-slate-300 rounded px-2 py-1 text-xs w-44">
                            </td>
                            <td class="px-4 py-2.5">
                                <input type="number" name="quantity" value="{{ $sale->quantity }}" form="update-{{ $sale->id }}" class="border border-slate-300 rounded px-2 py-1 text-xs w-16">
                            </td>
                            <td class="px-4 py-2.5">
                                <input type="number" step="0.01" name="price" value="{{ $sale->price }}" form="update-{{ $sale->id }}" class="border border-slate-300 rounded px-2 py-1 text-xs w-20">
                            </td>
                            <td class="px-4 py-2.5">
                                <input type="text" name="country" value="{{ $sale->country }}" form="update-{{ $sale->id }}" class="border border-slate-300 rounded px-2 py-1 text-xs w-28">
                            </td>
                            <td class="px-4 py-2.5 flex gap-1.5">
                                <button type="submit" form="update-{{ $sale->id }}" class="text-xs px-2.5 py-1 rounded bg-indigo-600 text-white hover:bg-indigo-700 cursor-pointer">Simpan</button>
                                <form method="POST" action="{{ route('admin.sales.destroy', $sale->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs px-2.5 py-1 rounded bg-rose-600 text-white hover:bg-rose-700 cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($sales->hasPages())
            <div class="p-4 border-t border-slate-200">{{ $sales->links() }}</div>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-slate-900">Activity Logs (Kasir &amp; Admin)</h2>
            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex gap-2 text-sm">
                <select name="log_role" class="rounded-lg border border-slate-300 px-3 py-1.5">
                    <option value="">Semua Role</option>
                    <option value="kasir" @selected(request('log_role') === 'kasir')>Kasir</option>
                    <option value="admin" @selected(request('log_role') === 'admin')>Admin</option>
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white cursor-pointer">Filter</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5">Waktu</th>
                        <th class="px-4 py-2.5">User</th>
                        <th class="px-4 py-2.5">Role</th>
                        <th class="px-4 py-2.5">Aksi</th>
                        <th class="px-4 py-2.5">Endpoint</th>
                        <th class="px-4 py-2.5">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr>
                            <td class="px-4 py-2.5 text-slate-500">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="px-4 py-2.5">{{ $log->user?->email ?? '-' }}</td>
                            <td class="px-4 py-2.5 uppercase font-semibold">{{ $log->role }}</td>
                            <td class="px-4 py-2.5 font-mono">{{ $log->action }}</td>
                            <td class="px-4 py-2.5 font-mono">{{ $log->method }} {{ $log->endpoint }}</td>
                            <td class="px-4 py-2.5">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada activity log.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="p-4 border-t border-slate-200">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection
