<div data-tab-panel="monitoring" class="hidden space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <select name="telemetry_minutes" class="rounded-lg border border-slate-300 px-3 py-1.5">
                @foreach([5 => '5 Menit Terakhir', 15 => '15 Menit Terakhir', 60 => '60 Menit Terakhir'] as $min => $label)
                    <option value="{{ $min }}" @selected(($telemetrySummary['window_minutes'] ?? 60) == $min)>{{ $label }}</option>
                @endforeach
            </select>
            <label class="inline-flex items-center gap-1.5 text-slate-600">
                <input type="checkbox" name="only_errors" value="1" @checked(request()->boolean('only_errors'))>
                Hanya Error
            </label>
            <x-ui.button type="submit" variant="secondary" size="sm">Refresh</x-ui.button>
        </form>

        <form method="POST" action="{{ route('admin.telemetry.clear') }}">
            @csrf
            @method('DELETE')
            <x-ui.button type="submit" variant="danger" size="sm">Reset Telemetri</x-ui.button>
        </form>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.stat-card
            label="1. Latency (Avg / P95)"
            :value="$telemetrySummary['latency']['avg_ms'] . ' ms'"
            :hint="'P95: ' . $telemetrySummary['latency']['p95_ms'] . ' ms | Max: ' . $telemetrySummary['latency']['max_ms'] . ' ms'"
        />
        <x-ui.stat-card
            label="2. Traffic (Total / RPS)"
            :value="number_format($telemetrySummary['traffic']['total_requests'])"
            :hint="'RPS: ' . $telemetrySummary['traffic']['rps'] . ' req/s'"
        />
        <x-ui.stat-card
            label="3. Errors (Rate)"
            :value="$telemetrySummary['errors']['error_rate_percent'] . '%'"
            :hint="'4xx: ' . $telemetrySummary['errors']['status_4xx'] . ' | 5xx: ' . $telemetrySummary['errors']['status_5xx']"
        />
        <x-ui.stat-card
            label="4. Saturation (Peak Mem / Conc)"
            :value="$telemetrySummary['saturation']['peak_memory_mb'] . ' MB'"
            :hint="'Max Conc: ' . $telemetrySummary['saturation']['max_concurrency'] . ' | Avg DB: ' . $telemetrySummary['saturation']['avg_db_queries'] . ' q'"
        />
    </div>

    <x-ui.card title="OpenTelemetry Traces Terbaru" subtitle="Setiap request API menghasilkan X-Trace-Id" :noPadding="true">
        <x-ui.table :headers="['Trace ID', 'Endpoint', 'Status', 'Latency', 'Memory', 'DB', 'Conc', 'Waktu']" :paginator="$traces" :compact="true">
            @forelse($traces as $trace)
                <tr class="hover:bg-slate-50">
                    <td class="px-5 py-3 font-mono text-slate-500">{{ substr($trace->trace_id, 0, 12) }}...</td>
                    <td class="px-5 py-3 font-mono">{{ $trace->method }} {{ $trace->endpoint }}</td>
                    <td class="px-5 py-3">
                        <x-ui.badge :color="$trace->is_error ? 'rose' : 'emerald'">{{ $trace->status_code }}</x-ui.badge>
                        @if($trace->is_error && ($trace->error_type || $trace->error_message))
                            <div class="text-[11px] text-rose-600 mt-0.5 max-w-[220px] truncate" title="{{ $trace->error_message }}">
                                {{ $trace->error_type }}@if($trace->error_message): {{ $trace->error_message }}@endif
                            </div>
                        @endif
                    </td>
                    <td class="px-5 py-3 font-medium">{{ $trace->latency_ms }} ms</td>
                    <td class="px-5 py-3">{{ $trace->memory_mb }} MB</td>
                    <td class="px-5 py-3">{{ $trace->db_queries }} q ({{ $trace->db_time_ms }} ms)</td>
                    <td class="px-5 py-3">{{ $trace->concurrent_requests }}</td>
                    <td class="px-5 py-3 text-slate-500">{{ $trace->created_at?->format('H:i:s') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-5 py-6 text-center text-slate-500">Belum ada data telemetri. Jalankan request API atau VolTest terlebih dahulu.</td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>
</div>
