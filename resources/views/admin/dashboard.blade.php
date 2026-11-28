@extends('layouts.app')

@section('title', 'Dashboard Admin - Supermarket API')

@section('content')
<div class="space-y-6" data-tab-group="admin">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard Admin</h1>
            <p class="text-sm text-slate-600">Kelola transaksi, akun kasir, kredensial aktif, audit log, dan monitoring API.</p>
        </div>
        <form method="POST" action="{{ route('kasir.credentials') }}">
            @csrf
            <x-ui.button type="submit">Generate Bearer Token Baru</x-ui.button>
        </form>
    </div>

    <x-ui.credentials-banner :credentials="session('generated_credentials')" />

    <x-ui.tabs :tabs="[
        'sales' => 'Transaksi',
        'users' => 'User Kasir (' . $users->count() . ')',
        'credentials' => 'API Key & JWT',
        'logs' => 'Activity Logs',
        'monitoring' => 'Monitoring (4 Golden Signals)',
        'volttest' => 'VoltTest Load Test',
    ]" />

    @include('admin.partials.sales-tab')
    @include('admin.partials.users-tab')
    @include('admin.partials.credentials-tab')
    @include('admin.partials.logs-tab')
    @include('admin.partials.monitoring-tab')
    @include('admin.partials.volttest-tab')
</div>

@include('admin.partials.edit-modal')
@endsection
