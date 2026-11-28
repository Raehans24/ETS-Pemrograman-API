@extends('layouts.app')

@section('title', 'Dashboard Admin - Supermarket API')

@section('content')
<div class="space-y-6" data-tab-group="admin">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard Admin</h1>
            <p class="text-sm text-slate-600">Kelola transaksi, akun kasir, API Key/JWT aktif, dan audit log.</p>
        </div>
        <form method="POST" action="{{ route('kasir.credentials') }}">
            @csrf
            <x-ui.button type="submit">Generate API Key &amp; JWT Baru</x-ui.button>
        </form>
    </div>

    @if(session('generated_credentials'))
        @php($creds = session('generated_credentials'))
        <x-ui.alert type="info" class="space-y-2">
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold uppercase">API Key:</span>
                <code class="text-xs break-all flex-1">{{ $creds['api_key'] }}</code>
                <x-ui.button size="sm" variant="ghost" onclick="copyText('{{ $creds['api_key'] }}', 'API Key')">Salin</x-ui.button>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold uppercase">JWT:</span>
                <code class="text-xs break-all flex-1">{{ $creds['jwt_token'] }}</code>
                <x-ui.button size="sm" variant="ghost" onclick="copyText('{{ $creds['jwt_token'] }}', 'JWT Token')">Salin</x-ui.button>
            </div>
        </x-ui.alert>
    @endif

    <div class="flex flex-wrap gap-2">
        <button type="button" data-tab-target="sales" class="px-4 py-2 rounded-lg text-sm font-semibold border border-slate-200 bg-indigo-600 text-white cursor-pointer">Transaksi</button>
        <button type="button" data-tab-target="users" class="px-4 py-2 rounded-lg text-sm font-semibold border border-slate-200 bg-white text-slate-600 cursor-pointer">User Kasir ({{ $users->count() }})</button>
        <button type="button" data-tab-target="credentials" class="px-4 py-2 rounded-lg text-sm font-semibold border border-slate-200 bg-white text-slate-600 cursor-pointer">API Key &amp; JWT</button>
        <button type="button" data-tab-target="logs" class="px-4 py-2 rounded-lg text-sm font-semibold border border-slate-200 bg-white text-slate-600 cursor-pointer">Activity Logs</button>
    </div>

    <div data-tab-panel="sales">
        <x-ui.card title="Manajemen Data Transaksi" :noPadding="true">
            <x-slot:actions>
                <form method="GET" action="{{ route('admin.dashboard') }}" class="flex gap-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari produk/negara..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <x-ui.button type="submit" variant="secondary" size="sm">Cari</x-ui.button>
                </form>
            </x-slot:actions>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200 text-xs uppercase">
                        <tr>
                            <th class="px-5 py-3">ID</th>
                            <th class="px-5 py-3">Invoice</th>
                            <th class="px-5 py-3">Deskripsi</th>
                            <th class="px-5 py-3">Qty</th>
                            <th class="px-5 py-3">Harga</th>
                            <th class="px-5 py-3">Negara</th>
                            <th class="px-5 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($sales as $sale)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 text-slate-500">#{{ $sale->id }}</td>
                                <td class="px-5 py-3 font-mono text-xs">{{ $sale->invoice }}</td>
                                <td class="px-5 py-3">{{ $sale->description ?? '-' }}</td>
                                <td class="px-5 py-3">{{ $sale->quantity }}</td>
                                <td class="px-5 py-3">${{ number_format((float) $sale->price, 2) }}</td>
                                <td class="px-5 py-3">{{ $sale->country }}</td>
                                <td class="px-5 py-3 flex gap-1.5">
                                    <x-ui.button size="sm" variant="primary" onclick='openEditModal(@json($sale))'>Edit</x-ui.button>
                                    <form method="POST" action="{{ route('admin.sales.destroy', $sale->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" size="sm" variant="danger">Hapus</x-ui.button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-6 text-center text-slate-500">Tidak ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($sales->hasPages())
                <div class="px-5 py-3 border-t border-slate-200">{{ $sales->links() }}</div>
            @endif
        </x-ui.card>
    </div>

    <div data-tab-panel="users" class="hidden">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <x-ui.card title="Buat Akun Kasir Baru" subtitle="Akun admin hanya dapat dibuat dari backend">
                <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3">
                    @csrf
                    <x-ui.input label="Nama Kasir" name="name" required />
                    <x-ui.input label="Email Kasir" name="email" type="email" required />
                    <x-ui.input label="Password (min 8 karakter)" name="password" type="password" required />
                    <x-ui.button type="submit" class="w-full">Tambah Kasir</x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card title="Daftar Akun Terdaftar" class="lg:col-span-2" :noPadding="true">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-slate-600 border-b border-slate-200 text-xs uppercase">
                            <tr>
                                <th class="px-5 py-3">Nama</th>
                                <th class="px-5 py-3">Email</th>
                                <th class="px-5 py-3">Role</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($users as $u)
                                <tr>
                                    <td class="px-5 py-3">{{ $u->name }}</td>
                                    <td class="px-5 py-3">{{ $u->email }}</td>
                                    <td class="px-5 py-3 uppercase text-xs font-semibold">{{ $u->roleName() }}</td>
                                    <td class="px-5 py-3">
                                        <x-ui.badge :color="$u->is_active ? 'emerald' : 'rose'">
                                            {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </x-ui.badge>
                                    </td>
                                    <td class="px-5 py-3">
                                        @if($u->roleName() !== 'admin')
                                            <form method="POST" action="{{ route('admin.users.toggle', $u->id) }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-ui.button type="submit" size="sm" variant="ghost">
                                                    {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </x-ui.button>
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
            </x-ui.card>
        </div>
    </div>

    <div data-tab-panel="credentials" class="hidden">
        <x-ui.card title="Daftar API Key & JWT Token Aktif" :noPadding="true">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200 uppercase">
                        <tr>
                            <th class="px-5 py-3">Pembuat</th>
                            <th class="px-5 py-3">Tipe</th>
                            <th class="px-5 py-3">Preview</th>
                            <th class="px-5 py-3">Hits / Limit</th>
                            <th class="px-5 py-3">Kadaluarsa</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($credentials as $cred)
                            <tr>
                                <td class="px-5 py-3">{{ $cred->user?->email ?? '-' }}</td>
                                <td class="px-5 py-3 font-semibold uppercase">{{ $cred->type }}</td>
                                <td class="px-5 py-3 font-mono">{{ $cred->token_preview }}</td>
                                <td class="px-5 py-3">{{ $cred->type === 'api_key' ? ($cred->rate_limit_hits . ' / ' . $cred->rate_limit_max) : '-' }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $cred->expires_at?->format('Y-m-d H:i') }}</td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :color="$cred->isValid() ? 'emerald' : 'rose'">
                                        {{ $cred->isValid() ? 'Aktif' : 'Revoked / Expired' }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-3">
                                    @if($cred->is_active && $cred->revoked_at === null)
                                        <form method="POST" action="{{ route('admin.credentials.revoke', $cred->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-ui.button type="submit" size="sm" variant="danger">Revoke</x-ui.button>
                                        </form>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-6 text-center text-slate-500">Belum ada kredensial tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($credentials->hasPages())
                <div class="px-5 py-3 border-t border-slate-200">{{ $credentials->links() }}</div>
            @endif
        </x-ui.card>
    </div>

    <div data-tab-panel="logs" class="hidden">
        <x-ui.card title="Activity Logs (Kasir & Admin)" subtitle="10 aktivitas per halaman" :noPadding="true">
            <x-slot:actions>
                <form method="GET" action="{{ route('admin.dashboard') }}" class="flex gap-2">
                    <select name="log_role" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                        <option value="">Semua Role</option>
                        <option value="kasir" @selected(request('log_role') === 'kasir')>Kasir</option>
                        <option value="admin" @selected(request('log_role') === 'admin')>Admin</option>
                    </select>
                    <x-ui.button type="submit" variant="secondary" size="sm">Filter</x-ui.button>
                </form>
            </x-slot:actions>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200 uppercase">
                        <tr>
                            <th class="px-5 py-3">Waktu</th>
                            <th class="px-5 py-3">User</th>
                            <th class="px-5 py-3">Role</th>
                            <th class="px-5 py-3">Aksi</th>
                            <th class="px-5 py-3">Endpoint</th>
                            <th class="px-5 py-3">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($logs as $log)
                            <tr>
                                <td class="px-5 py-3 text-slate-500">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                                <td class="px-5 py-3">{{ $log->user?->email ?? '-' }}</td>
                                <td class="px-5 py-3 uppercase font-semibold">{{ $log->role }}</td>
                                <td class="px-5 py-3 font-mono">{{ $log->action }}</td>
                                <td class="px-5 py-3 font-mono">{{ $log->method }} {{ $log->endpoint }}</td>
                                <td class="px-5 py-3">{{ $log->ip_address }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-6 text-center text-slate-500">Belum ada activity log.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($logs->hasPages())
                <div class="px-5 py-3 border-t border-slate-200">{{ $logs->links() }}</div>
            @endif
        </x-ui.card>
    </div>
</div>

<div id="editModal" class="fixed inset-0 z-50 hidden bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl border border-slate-200 max-w-md w-full p-6 shadow-xl">
        <h3 class="text-lg font-bold text-slate-900 mb-4">Edit Transaksi <span id="editSaleLabel"></span></h3>
        <form id="editSaleForm" method="POST" class="space-y-3">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Deskripsi</label>
                <input id="editDesc" type="text" name="description" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Qty</label>
                    <input id="editQty" type="number" name="quantity" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Harga</label>
                    <input id="editPrice" type="number" step="0.01" name="price" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Negara</label>
                <input id="editCountry" type="text" name="country" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <x-ui.button type="button" variant="ghost" onclick="closeEditModal()">Batal</x-ui.button>
                <x-ui.button type="submit">Simpan Perubahan</x-ui.button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openEditModal(sale) {
        document.getElementById('editSaleLabel').textContent = '#' + sale.id;
        document.getElementById('editSaleForm').action = '/admin/sales/' + sale.id;
        document.getElementById('editDesc').value = sale.description ?? '';
        document.getElementById('editQty').value = sale.quantity ?? 0;
        document.getElementById('editPrice').value = sale.price ?? 0;
        document.getElementById('editCountry').value = sale.country ?? '';
        document.getElementById('editModal').classList.remove('hidden');
    }

    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
    }
</script>
@endpush
@endsection
