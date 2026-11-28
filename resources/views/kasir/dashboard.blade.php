@extends('layouts.app')

@section('title', 'Dashboard Kasir - Supermarket API')

@section('content')
<div class="space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard Kasir</h1>
            <p class="text-sm text-slate-600">Kelola kredensial API, cari transaksi, dan input penjualan baru.</p>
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
        <div class="bg-indigo-50 border border-indigo-200 rounded-xl p-5 space-y-3 text-sm">
            <div class="font-semibold text-indigo-900">Kredensial Baru Berhasil Dibuat (Berlaku {{ $creds['expires_in'] }} detik untuk JWT)</div>
            <div>
                <span class="text-xs font-medium text-indigo-700 uppercase">API Key (untuk Guest GET):</span>
                <div class="mt-1 p-2 bg-white rounded border border-indigo-200 font-mono text-xs break-all">{{ $creds['api_key'] }}</div>
            </div>
            <div>
                <span class="text-xs font-medium text-indigo-700 uppercase">JWT Token (Bearer):</span>
                <div class="mt-1 p-2 bg-white rounded border border-indigo-200 font-mono text-xs break-all">{{ $creds['jwt_token'] }}</div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-slate-500 uppercase">Total Transaksi</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($statistics['total_transactions']) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-slate-500 uppercase">Rata-rata Harga</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">${{ number_format($statistics['average_price'], 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-medium text-slate-500 uppercase">Total Kuantitas Terjual</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($statistics['total_quantity']) }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900 mb-4">Input Transaksi Baru</h2>
            <form method="POST" action="{{ route('kasir.sales.store') }}" class="space-y-3 text-sm">
                @csrf
                <input type="text" name="invoice" placeholder="Nomor Invoice" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <input type="text" name="stock_code" placeholder="Stock Code" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <input type="text" name="description" placeholder="Deskripsi Produk" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" name="quantity" placeholder="Qty" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <input type="number" step="0.01" name="price" placeholder="Harga" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <input type="datetime-local" name="invoice_date" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <input type="text" name="customer_id" placeholder="Customer ID (opsional)" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <input type="text" name="country" placeholder="Negara" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <button type="submit" class="w-full py-2 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold cursor-pointer">
                    Simpan Transaksi
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-200">
                <form method="GET" action="{{ route('kasir.dashboard') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 text-sm">
                    <input type="text" name="description" value="{{ request('description') }}" placeholder="Cari deskripsi..." class="rounded-lg border border-slate-300 px-3 py-1.5">
                    <input type="text" name="country" value="{{ request('country') }}" placeholder="Negara..." class="rounded-lg border border-slate-300 px-3 py-1.5">
                    <input type="number" step="0.01" name="min_price" value="{{ request('min_price') }}" placeholder="Min harga" class="rounded-lg border border-slate-300 px-3 py-1.5">
                    <button type="submit" class="rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-medium px-3 py-1.5 cursor-pointer">Filter</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5">Invoice</th>
                            <th class="px-4 py-2.5">Produk</th>
                            <th class="px-4 py-2.5">Qty</th>
                            <th class="px-4 py-2.5">Harga</th>
                            <th class="px-4 py-2.5">Negara</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($sales as $sale)
                            <tr>
                                <td class="px-4 py-2.5 font-mono text-xs">{{ $sale->invoice }}</td>
                                <td class="px-4 py-2.5">{{ $sale->description ?? '-' }}</td>
                                <td class="px-4 py-2.5">{{ $sale->quantity }}</td>
                                <td class="px-4 py-2.5">${{ number_format((float) $sale->price, 2) }}</td>
                                <td class="px-4 py-2.5">{{ $sale->country }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Tidak ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($sales->hasPages())
                <div class="p-4 border-t border-slate-200">{{ $sales->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
