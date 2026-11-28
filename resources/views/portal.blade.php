@extends('layouts.app')

@section('title', 'Portal Guest - Supermarket API')

@section('content')
<div class="space-y-6">
    <x-ui.card>
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Portal Publik Supermarket API</h1>
                <p class="text-sm text-slate-600 mt-1">
                    Role <span class="font-semibold text-indigo-600">Guest</span> mengakses endpoint <code>GET</code> menggunakan header <code>X-API-KEY</code> di port <code>3111</code>.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.badge color="slate">Port API: 3111</x-ui.badge>
                <x-ui.badge color="amber">Rate Limit: {{ config('jwt.api_key_rate_limit', 60) }}/menit</x-ui.badge>
                <x-ui.badge color="emerald">Enkripsi Aktif</x-ui.badge>
            </div>
        </div>

        <div class="mt-5 grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <div class="p-4 rounded-lg bg-slate-50 border border-slate-200">
                <div class="font-semibold text-slate-900">1. Role Guest</div>
                <p class="text-slate-600 mt-1 text-xs">Read-only endpoint <code>GET /api/sales</code> memakai <code>X-API-KEY</code> dari Kasir/Admin.</p>
            </div>
            <div class="p-4 rounded-lg bg-slate-50 border border-slate-200">
                <div class="font-semibold text-slate-900">2. Role Kasir</div>
                <p class="text-slate-600 mt-1 text-xs">Basic Auth untuk generate kredensial, lalu JWT Bearer untuk cari, tambah, dan statistik.</p>
            </div>
            <div class="p-4 rounded-lg bg-slate-50 border border-slate-200">
                <div class="font-semibold text-slate-900">3. Role Admin</div>
                <p class="text-slate-600 mt-1 text-xs">CRUD penuh transaksi, kelola akun Kasir, revoke API Key/JWT, dan pantau Activity Log.</p>
            </div>
        </div>
    </x-ui.card>

    <x-ui.card title="Katalog Data Publik (Read-Only)" subtitle="Kolom sensitif (Invoice & Customer ID) terenkripsi di database dan disembunyikan" :noPadding="true">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200 text-xs uppercase">
                    <tr>
                        <th class="px-5 py-3">ID</th>
                        <th class="px-5 py-3">Stock Code</th>
                        <th class="px-5 py-3">Deskripsi</th>
                        <th class="px-5 py-3">Qty</th>
                        <th class="px-5 py-3">Harga</th>
                        <th class="px-5 py-3">Negara</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($sales as $sale)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-5 py-3 text-slate-500">#{{ $sale->id }}</td>
                            <td class="px-5 py-3 font-mono text-xs">{{ $sale->stock_code }}</td>
                            <td class="px-5 py-3">{{ $sale->description ?? '-' }}</td>
                            <td class="px-5 py-3">{{ $sale->quantity }}</td>
                            <td class="px-5 py-3 font-medium">${{ number_format((float) $sale->price, 2) }}</td>
                            <td class="px-5 py-3">{{ $sale->country }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada data transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($sales->hasPages())
            <div class="px-5 py-3 border-t border-slate-200">{{ $sales->links() }}</div>
        @endif
    </x-ui.card>
</div>
@endsection
