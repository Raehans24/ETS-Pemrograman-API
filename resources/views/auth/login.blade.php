@extends('layouts.app')

@section('title', 'Login Kasir / Admin - Supermarket API')

@section('content')
<div class="max-w-md mx-auto mt-8">
    <x-ui.card title="Login Kasir / Admin" subtitle="Masuk dengan akun yang terdaftar di database">
        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
            @csrf
            <x-ui.input label="Email" name="email" type="email" required placeholder="kasir@supermarket.test" />
            <x-ui.input label="Password" name="password" type="password" required placeholder="••••••••" />
            <x-ui.button type="submit" class="w-full">Masuk ke Dashboard</x-ui.button>
        </form>
    </x-ui.card>
</div>
@endsection
