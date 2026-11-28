<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Supermarket API')</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">
    <nav class="bg-white/95 backdrop-blur border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-6">
                <a href="{{ route('portal') }}" class="text-lg font-bold text-indigo-600 tracking-tight">
                    Supermarket API
                </a>
                <div class="hidden sm:flex items-center gap-4 text-sm font-medium text-slate-600">
                    <a href="{{ route('portal') }}" class="hover:text-indigo-600 transition">Portal Guest</a>
                    @auth
                        <a href="{{ route('kasir.dashboard') }}" class="hover:text-indigo-600 transition">Dashboard Kasir</a>
                        @if(auth()->user()->hasRole('admin'))
                            <a href="{{ route('admin.dashboard') }}" class="hover:text-indigo-600 transition">Dashboard Admin</a>
                        @endif
                    @endauth
                </div>
            </div>

            <div class="flex items-center gap-3">
                @auth
                    <x-ui.badge color="indigo" class="uppercase">{{ auth()->user()->roleName() }}</x-ui.badge>
                    <span class="text-sm text-slate-600 hidden md:inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-ui.button type="submit" variant="ghost" size="sm">Logout</x-ui.button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-sm px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold transition">
                        Login Kasir / Admin
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        @if(session('success'))
            <x-ui.alert type="success">{{ session('success') }}</x-ui.alert>
        @endif

        @if($errors->any())
            <x-ui.alert type="error">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-500">
        Supermarket API &bull; Stateful API Key &amp; JWT &bull; OpenTelemetry &amp; VoltTest
    </footer>

    <div id="toast" class="fixed bottom-5 right-5 z-50 hidden px-4 py-2.5 rounded-lg bg-slate-900 text-white text-xs font-medium shadow-lg transition"></div>

    <script>
        function showToast(message) {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.classList.remove('hidden');
            clearTimeout(window.__toastTimer);
            window.__toastTimer = setTimeout(() => toast.classList.add('hidden'), 2200);
        }

        function copyText(text, label = 'Teks') {
            navigator.clipboard.writeText(text).then(() => showToast(label + ' disalin ke clipboard!'));
        }

        document.querySelectorAll('[data-tab-group]').forEach(group => {
            const buttons = group.querySelectorAll('[data-tab-target]');
            const panels = group.querySelectorAll('[data-tab-panel]');
            const storageKey = 'tab_' + group.dataset.tabGroup;

            const activate = (target) => {
                buttons.forEach(btn => {
                    const active = btn.dataset.tabTarget === target;
                    btn.classList.toggle('bg-indigo-600', active);
                    btn.classList.toggle('text-white', active);
                    btn.classList.toggle('bg-white', !active);
                    btn.classList.toggle('text-slate-600', !active);
                });
                panels.forEach(panel => {
                    panel.classList.toggle('hidden', panel.dataset.tabPanel !== target);
                });
                localStorage.setItem(storageKey, target);
            };

            buttons.forEach(btn => btn.addEventListener('click', () => activate(btn.dataset.tabTarget)));
            const saved = localStorage.getItem(storageKey);
            if (saved && group.querySelector(`[data-tab-target="${saved}"]`)) {
                activate(saved);
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
