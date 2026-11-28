@props([
    'credentials' => null,
    'title' => 'Kredensial Baru Tersimpan ke Database (Berlaku 1 Jam)',
])

@if($credentials)
    <x-ui.alert type="info" class="space-y-2.5">
        <div class="font-semibold">{{ $title }}</div>
        @if(!empty($credentials['api_key']))
            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                <span class="text-xs font-bold uppercase w-24 shrink-0">API Key:</span>
                <code class="flex-1 bg-white px-2.5 py-1 rounded border border-indigo-200 text-xs break-all">{{ $credentials['api_key'] }}</code>
                <x-ui.button size="sm" variant="ghost" onclick="copyText('{{ $credentials['api_key'] }}', 'API Key')">Salin</x-ui.button>
            </div>
        @endif
        @if(!empty($credentials['jwt_token']))
            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                <span class="text-xs font-bold uppercase w-24 shrink-0">JWT Token:</span>
                <code class="flex-1 bg-white px-2.5 py-1 rounded border border-indigo-200 text-xs break-all">{{ $credentials['jwt_token'] }}</code>
                <x-ui.button size="sm" variant="ghost" onclick="copyText('{{ $credentials['jwt_token'] }}', 'JWT Token')">Salin</x-ui.button>
            </div>
        @endif
    </x-ui.alert>
@endif
