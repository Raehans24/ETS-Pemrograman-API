@extends('layouts.app')

@section('title', 'Dashboard Kasir - Supermarket API')

@section('content')
<div class="space-y-6" data-tab-group="kasir">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard Kasir</h1>
            <p class="text-sm text-slate-600">Generate Bearer Token (JWT), pantau statistik, dan catat transaksi.</p>
        </div>
        <form method="POST" action="{{ route('kasir.credentials') }}">
            @csrf
            <x-ui.button type="submit">Generate Bearer Token Baru</x-ui.button>
        </form>
    </div>

    <x-ui.credentials-banner :credentials="session('generated_credentials')" title="Bearer Token (JWT) Berhasil Dibuat (Berlaku 1 Jam)" />

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <x-ui.stat-card label="Total Transaksi" :value="number_format($statistics['total_transactions'])" />
        <x-ui.stat-card label="Rata-rata Harga" :value="'$' . number_format($statistics['average_price'], 2)" />
        <x-ui.stat-card label="Total Kuantitas" :value="number_format($statistics['total_quantity'])" />
    </div>

    <x-ui.tabs :tabs="['sales' => 'Data & Pencarian', 'pos' => 'Input Transaksi', 'creds' => 'Token Saya (' . $myCredentials->count() . ')']" />

    <div data-tab-panel="sales">
        <x-ui.card title="Daftar Transaksi" :noPadding="true">
            <x-slot:actions>
                <form method="GET" action="{{ route('kasir.dashboard') }}" class="flex flex-wrap gap-2">
                    <input type="text" name="description" value="{{ request('description') }}" placeholder="Produk..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <input type="text" name="country" value="{{ request('country') }}" placeholder="Negara..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <x-ui.button type="submit" variant="secondary" size="sm">Filter</x-ui.button>
                </form>
            </x-slot:actions>
            <x-ui.table :headers="['Invoice', 'Produk', 'Qty', 'Harga', 'Negara', 'Aksi']" :paginator="$sales">
                @forelse($sales as $sale)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3 font-mono text-xs">{{ $sale->invoice }}</td>
                        <td class="px-5 py-3">{{ $sale->description ?? '-' }}</td>
                        <td class="px-5 py-3">{{ $sale->quantity }}</td>
                        <td class="px-5 py-3">${{ number_format((float) $sale->price, 2) }}</td>
                        <td class="px-5 py-3">{{ $sale->country }}</td>
                        <td class="px-5 py-3">
                            <x-ui.button
                                size="sm"
                                variant="secondary"
                                data-sale="{{ json_encode(['id' => $sale->id, 'invoice' => $sale->invoice, 'stock_code' => $sale->stock_code, 'description' => $sale->description, 'quantity' => $sale->quantity, 'price' => $sale->price, 'country' => $sale->country, 'invoice_date' => $sale->invoice_date?->format('Y-m-d H:i:s'), 'customer_id' => $sale->customer_id]) }}"
                                onclick="openViewModal(JSON.parse(this.dataset.sale))"
                            >Lihat</x-ui.button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-6 text-center text-slate-500">Tidak ada data.</td></tr>
                @endforelse
            </x-ui.table>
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
        <x-ui.card title="Bearer Token Terbaru Saya" :noPadding="true">
            <x-ui.table :headers="['Tipe', 'Preview', 'Status', 'Kadaluarsa']" :compact="true">
                @forelse($myCredentials as $cred)
                    <tr>
                        <td class="px-5 py-3 font-semibold uppercase">{{ $cred->type }}</td>
                        <td class="px-5 py-3 font-mono">{{ $cred->token_preview }}</td>
                        <td class="px-5 py-3">
                            <x-ui.badge :color="$cred->isValid() ? 'emerald' : 'rose'">
                                {{ $cred->isValid() ? 'Aktif' : 'Nonaktif / Expired' }}
                            </x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-slate-500">{{ $cred->expires_at?->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-6 text-center text-slate-500">Belum ada token yang dibuat.</td></tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>
    </div>
</div>

@include('kasir.partials.view-modal')
@endsection
