<div data-tab-panel="credentials" class="hidden">
    <x-ui.card title="Daftar API Key & JWT Token Aktif" :noPadding="true">
        <x-ui.table :headers="['Pembuat', 'Tipe', 'Preview', 'Hits / Limit', 'Kadaluarsa', 'Status', 'Aksi']" :paginator="$credentials" :compact="true">
            @forelse($credentials as $cred)
                <tr>
                    <td class="px-5 py-3">{{ $cred->user?->email ?? 'Guest' }}</td>
                    <td class="px-5 py-3 font-semibold uppercase">{{ $cred->type }}</td>
                    <td class="px-5 py-3 font-mono">{{ $cred->token_preview }}</td>
                    <td class="px-5 py-3">{{ $cred->type === 'api_key' ? ($cred->rate_limit_hits . ' / ' . $cred->rate_limit_max) : '-' }}</td>
                    <td class="px-5 py-3 text-slate-500">{{ $cred->expires_at?->format('Y-m-d H:i') }}</td>
                    <td class="px-5 py-3">
                        <x-ui.badge :color="$cred->isValid() ? 'emerald' : 'rose'">
                            {{ $cred->isValid() ? 'Aktif' : 'Revoked / Expired' }}
                        </x-ui.badge>
                    </td>
                    <td class="px-5 py-3">
                        @if($cred->is_active && $cred->revoked_at === null)
                            <form method="POST" action="{{ route('admin.credentials.revoke', $cred->id) }}">
                                @csrf
                                @method('PATCH')
                                <x-ui.button type="submit" size="sm" variant="danger">Revoke</x-ui.button>
                            </form>
                        @else
                            <span class="text-slate-400">-</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-6 text-center text-slate-500">Belum ada kredensial tercatat.</td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>
</div>
