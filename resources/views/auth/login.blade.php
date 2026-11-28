@extends('layouts.app')

@section('title', 'Login Kasir / Admin - Supermarket API')

@section('content')
<div class="max-w-md mx-auto mt-8 bg-white rounded-xl border border-slate-200 p-8 shadow-sm">
    <h1 class="text-xl font-bold text-slate-900">Login Kasir / Admin</h1>
    <p class="text-sm text-slate-600 mt-1">Masuk dengan akun yang terdaftar di database.</p>

    <form method="POST" action="{{ route('login.submit') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
            <input type="password" id="password" name="password" required
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
        </div>

        <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold cursor-pointer">
            Masuk
        </button>
    </form>
</div>
@endsection
