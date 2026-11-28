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
            <form method="POST" action="{{ route('guest.api_key') }}">
                @csrf
                <x-ui.button type="submit">Generate Guest API Key</x-ui.button>
            </form>
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            <x-ui.badge color="slate">Port API: 3111</x-ui.badge>
            <x-ui.badge color="amber">Rate Limit: {{ config('jwt.api_key_rate_limit', 60) }}/menit</x-ui.badge>
            <x-ui.badge color="indigo">Expiry: 1 Jam</x-ui.badge>
            <x-ui.badge color="emerald">Enkripsi Aktif</x-ui.badge>
        </div>
    </x-ui.card>

    <x-ui.credentials-banner :credentials="session('generated_guest_key')" title="API Key Guest Berhasil Dibuat (Berlaku 1 Jam)" />

    <x-ui.card title="Katalog Data Publik (Read-Only)" subtitle="Kolom sensitif (Invoice & Customer ID) terenkripsi di database dan disembunyikan" :noPadding="true">
        <x-ui.table :headers="['ID', 'Stock Code', 'Deskripsi', 'Qty', 'Harga', 'Negara']" :paginator="$sales">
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
        </x-ui.table>
    </x-ui.card>
</div>
@endsection
