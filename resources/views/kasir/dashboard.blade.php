@extends('layouts.app')

@section('title', 'Dashboard Kasir - Supermarket API')

@section('content')
<div class="space-y-6" data-tab-group="kasir">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard Kasir</h1>
            <p class="text-sm text-slate-600">Generate API Key/JWT, pantau statistik, dan catat transaksi.</p>
        </div>
        <form method="POST" action="{{ route('kasir.credentials') }}">
            @csrf
            <x-ui.button type="submit">Generate API Key &amp; JWT Baru</x-ui.button>
        </form>
    </div>

    @if(session('generated_credentials'))
        @php($creds = session('generated_credentials'))
        <x-ui.alert type="info" class="space-y-2.5">
            <div class="font-semibold">Kredensial Baru Tersimpan ke Database</div>
            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                <span class="text-xs font-semibold uppercase w-24 shrink-0">API Key:</span>
                <code class="flex-1 bg-white px-2.5 py-1 rounded border border-indigo-200 text-xs break-all">{{ $creds['api_key'] }}</code>
                <x-ui.button size="sm" variant="ghost" onclick="copyText('{{ $creds['api_key'] }}', 'API Key')">Salin</x-ui.button>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                <span class="text-xs font-semibold uppercase w-24 shrink-0">JWT Token:</span>
                <code class="flex-1 bg-white px-2.5 py-1 rounded border border-indigo-200 text-xs break-all">{{ $creds['jwt_token'] }}</code>
                <x-ui.button size="sm" variant="ghost" onclick="copyText('{{ $creds['jwt_token'] }}', 'JWT Token')">Salin</x-ui.button>
            </div>
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <x-ui.stat-card label="Total Transaksi" :value="number_format($statistics['total_transactions'])" />
        <x-ui.stat-card label="Rata-rata Harga" :value="'$' . number_format($statistics['average_price'], 2)" />
        <x-ui.stat-card label="Total Kuantitas" :value="number_format($statistics['total_quantity'])" />
    </div>

    <div class="flex flex-wrap gap-2">
        <button type="button" data-tab-target="sales" class="px-4 py-2 rounded-lg text-sm font-semibold border border-slate-200 bg-indigo-600 text-white cursor-pointer">Data &amp; Pencarian</button>
        <button type="button" data-tab-target="pos" class="px-4 py-2 rounded-lg text-sm font-semibold border border-slate-200 bg-white text-slate-600 cursor-pointer">Input Transaksi</button>
        <button type="button" data-tab-target="creds" class="px-4 py-2 rounded-lg text-sm font-semibold border border-slate-200 bg-white text-slate-600 cursor-pointer">Kredensial Saya ({{ $myCredentials->count() }})</button>
    </div>

    <div data-tab-panel="sales">
        <x-ui.card title="Daftar Transaksi" :noPadding="true">
            <x-slot:actions>
                <form method="GET" action="{{ route('kasir.dashboard') }}" class="flex flex-wrap gap-2">
                    <input type="text" name="description" value="{{ request('description') }}" placeholder="Produk..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <input type="text" name="country" value="{{ request('country') }}" placeholder="Negara..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <x-ui.button type="submit" variant="secondary" size="sm">Filter</x-ui.button>
                </form>
            </x-slot:actions>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200 text-xs uppercase">
                        <tr>
                            <th class="px-5 py-3">Invoice</th>
                            <th class="px-5 py-3">Produk</th>
                            <th class="px-5 py-3">Qty</th>
                            <th class="px-5 py-3">Harga</th>
                            <th class="px-5 py-3">Negara</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($sales as $sale)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-mono text-xs">{{ $sale->invoice }}</td>
                                <td class="px-5 py-3">{{ $sale->description ?? '-' }}</td>
                                <td class="px-5 py-3">{{ $sale->quantity }}</td>
                                <td class="px-5 py-3">${{ number_format((float) $sale->price, 2) }}</td>
                                <td class="px-5 py-3">{{ $sale->country }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-6 text-center text-slate-500">Tidak ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($sales->hasPages())
                <div class="px-5 py-3 border-t border-slate-200">{{ $sales->links() }}</div>
            @endif
        </x-ui.card>
    </div>

    <div data-tab-panel="pos" class="hidden">
        <x-ui.card title="Input Transaksi Baru" class="max-w-xl">
            <form method="POST" action="{{ route('kasir.sales.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <x-ui.input label="Nomor Invoice" name="invoice" required placeholder="INV-001" />
                    <x-ui.input label="Stock Code" name="stock_code" required placeholder="85123A" />
                </div>
                <x-ui.input label="Deskripsi Produk" name="description" placeholder="Nama produk" />
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <x-ui.input label="Qty" name="quantity" type="number" required />
                    <x-ui.input label="Harga" name="price" type="number" step="0.01" required />
                    <x-ui.input label="Negara" name="country" required placeholder="Indonesia" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <x-ui.input label="Tanggal Invoice" name="invoice_date" type="datetime-local" required />
                    <x-ui.input label="Customer ID (Opsional)" name="customer_id" placeholder="17850" />
                </div>
                <x-ui.button type="submit" variant="success">Simpan Transaksi</x-ui.button>
            </form>
        </x-ui.card>
    </div>

    <div data-tab-panel="creds" class="hidden">
        <x-ui.card title="Kredensial Terbaru Saya" :noPadding="true">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200 uppercase">
                        <tr>
                            <th class="px-5 py-3">Tipe</th>
                            <th class="px-5 py-3">Preview</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Hits / Limit</th>
                            <th class="px-5 py-3">Kadaluarsa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($myCredentials as $cred)
                            <tr>
                                <td class="px-5 py-3 font-semibold uppercase">{{ $cred->type }}</td>
                                <td class="px-5 py-3 font-mono">{{ $cred->token_preview }}</td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :color="$cred->isValid() ? 'emerald' : 'rose'">
                                        {{ $cred->isValid() ? 'Aktif' : 'Nonaktif / Expired' }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-3">
                                    {{ $cred->type === 'api_key' ? ($cred->rate_limit_hits . ' / ' . $cred->rate_limit_max) : '-' }}
                                </td>
                                <td class="px-5 py-3 text-slate-500">{{ $cred->expires_at?->format('Y-m-d H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-6 text-center text-slate-500">Belum ada kredensial yang dibuat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
</div>
@endsection
