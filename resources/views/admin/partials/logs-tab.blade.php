<div data-tab-panel="logs" class="hidden">
    <x-ui.card title="Activity Logs" subtitle="10 aktivitas per halaman" :noPadding="true">
        <x-slot:actions>
            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex gap-2">
                <select name="log_role" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <option value="">Semua Role</option>
                    <option value="kasir" @selected(request('log_role') === 'kasir')>Kasir</option>
                    <option value="admin" @selected(request('log_role') === 'admin')>Admin</option>
                    <option value="guest" @selected(request('log_role') === 'guest')>Guest (Key Gen)</option>
                </select>
                <x-ui.button type="submit" variant="secondary" size="sm">Filter</x-ui.button>
            </form>
        </x-slot:actions>
        <x-ui.table :headers="['Waktu', 'User', 'Role', 'Aksi', 'Endpoint', 'IP']" :paginator="$logs" :compact="true">
            @forelse($logs as $log)
                <tr>
                    <td class="px-5 py-3 text-slate-500">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                    <td class="px-5 py-3">{{ $log->user?->email ?? 'Guest' }}</td>
                    <td class="px-5 py-3 uppercase font-semibold">{{ $log->role }}</td>
                    <td class="px-5 py-3 font-mono">{{ $log->action }}</td>
                    <td class="px-5 py-3 font-mono">{{ $log->method }} {{ $log->endpoint }}</td>
                    <td class="px-5 py-3">{{ $log->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-6 text-center text-slate-500">Belum ada activity log.</td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>
</div>
