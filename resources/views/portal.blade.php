@extends('layouts.app')

@section('title', 'Portal Guest - Supermarket API')

@section('content')
<div class="space-y-8">
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Portal Publik Supermarket API</h1>
                <p class="text-sm text-slate-600 mt-1">
                    Akses role <span class="font-semibold text-indigo-600">Guest</span> bersifat <em>read-only</em> pada endpoint <code>GET</code> menggunakan header <code>X-API-KEY</code> (dibatasi rate limit per API Key di port <code>3111</code>).
                </p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <span class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-medium">Port API: 3111</span>
                <span class="px-3 py-1.5 rounded-lg bg-amber-50 text-amber-700 font-medium">Rate Limit: {{ config('jwt.api_key_rate_limit', 60) }} req/menit</span>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <div class="p-4 rounded-lg bg-slate-50 border border-slate-200">
                <div class="font-semibold text-slate-900">1. Role Guest</div>
                <p class="text-slate-600 mt-1">Memakai <code>X-API-KEY</code> dari Kasir/Admin untuk akses <code>GET /api/sales</code>.</p>
            </div>
            <div class="p-4 rounded-lg bg-slate-50 border border-slate-200">
                <div class="font-semibold text-slate-900">2. Role Kasir</div>
                <p class="text-slate-600 mt-1">Login via Basic Auth untuk generate kredensial, lalu pakai JWT untuk cari, tambah, dan lihat statistik.</p>
            </div>
            <div class="p-4 rounded-lg bg-slate-50 border border-slate-200">
                <div class="font-semibold text-slate-900">3. Role Admin</div>
                <p class="text-slate-600 mt-1">Akses penuh CRUD transaksi, buat akun Kasir baru, dan pantau Activity Log terenkripsi.</p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-slate-900">Katalog Data Publik (Read-Only)</h2>
            <span class="text-xs text-slate-500">Data sensitif (Invoice &amp; Customer ID) disembunyikan &amp; terenkripsi</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3 font-medium">ID</th>
                        <th class="px-6 py-3 font-medium">Stock Code</th>
                        <th class="px-6 py-3 font-medium">Deskripsi</th>
                        <th class="px-6 py-3 font-medium">Qty</th>
                        <th class="px-6 py-3 font-medium">Harga</th>
                        <th class="px-6 py-3 font-medium">Negara</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($sales as $sale)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-3 text-slate-500">#{{ $sale->id }}</td>
                            <td class="px-6 py-3 font-mono text-xs">{{ $sale->stock_code }}</td>
                            <td class="px-6 py-3">{{ $sale->description ?? '-' }}</td>
                            <td class="px-6 py-3">{{ $sale->quantity }}</td>
                            <td class="px-6 py-3 font-medium">${{ number_format((float) $sale->price, 2) }}</td>
                            <td class="px-6 py-3">{{ $sale->country }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-slate-500">Belum ada data transaksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($sales->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $sales->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
