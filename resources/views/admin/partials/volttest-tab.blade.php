<div data-tab-panel="volttest" class="hidden space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 bg-white border border-slate-200 rounded-xl px-5 py-4">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-base font-bold text-slate-900">VoltTest Load Testing (Admin Only)</h2>
                <x-ui.badge :color="$voltTestNativeSupported ? 'emerald' : 'indigo'">
                    {{ $voltTestNativeSupported ? 'Native Go Engine (pcntl)' : 'Windows Fallback Engine (curl_multi)' }}
                </x-ui.badge>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Uji beban endpoint API langsung dari Dashboard Admin. Hasil otomatis tersimpan ke <code>storage/volttest/reports/*.json</code> dan terekam di Monitoring OpenTelemetry.
            </p>
        </div>
        <div class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 max-w-md">
            <strong>Catatan Server:</strong> Jika membuka Dashboard ini lewat <code>php artisan serve</code> (single-thread), gunakan Laragon VirtualHost untuk UI atau arahkan Target URL ke instance server terpisah agar tidak deadlock.
        </div>
    </div>

    @if(session('volttest_output'))
        <x-ui.card title="Output Eksekusi VoltTest Terakhir">
            <pre class="bg-slate-900 text-emerald-300 text-xs p-4 rounded-lg overflow-x-auto font-mono leading-relaxed">{{ session('volttest_output') }}</pre>
        </x-ui.card>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="space-y-6">
            <x-ui.card title="1. Scenario Runner (app/VoltTests)" subtitle="Jalankan skenario multi-step dengan ekstraksi token otomatis">
                <form method="POST" action="{{ route('admin.volttest.run') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Pilih Skenario VoltTest</label>
                        <select name="scenario" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:border-indigo-500 focus:outline-none">
                            @forelse($voltTestScenarios as $sc)
                                <option value="{{ $sc['name'] }}">{{ $sc['name'] }} ({{ $sc['file'] }})</option>
                            @empty
                                <option value="">Belum ada skenario di app/VoltTests</option>
                            @endforelse
                        </select>
                    </div>
                    <x-ui.input label="Target Base URL" name="base_url" value="{{ url('/') }}" required />
                    <div class="grid grid-cols-2 gap-3">
                        <x-ui.input label="Virtual Users (1-100)" name="users" type="number" min="1" max="100" value="5" required />
                        <x-ui.input label="Durasi (detik, 1-60)" name="duration_seconds" type="number" min="1" max="60" value="5" required />
                    </div>
                    <div class="flex items-center justify-between pt-1">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                            <input type="checkbox" name="debug" value="1" class="rounded border-slate-300 text-indigo-600">
                            HTTP Debug Mode (CLI)
                        </label>
                        <x-ui.button type="submit" variant="primary">Jalankan Skenario</x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            <x-ui.card title="Generate Skenario dari Routes (volttest:make --routes)" subtitle="Buat kerangka skenario baru otomatis dari daftar route Laravel">
                <form method="POST" action="{{ route('admin.volttest.generate') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    @csrf
                    <x-ui.input label="Nama Class" name="name" placeholder="SalesApiTest" required />
                    <x-ui.input label="Filter Route" name="filter" value="api/*" />
                    <x-ui.button type="submit" variant="secondary">Generate Class</x-ui.button>
                </form>
            </x-ui.card>
        </div>

        <x-ui.card title="2. Quick URL Load Test (--url)" subtitle="Uji endpoint tunggal secara ad-hoc lengkap dengan headers & body">
            <div class="flex flex-wrap gap-1.5 mb-3">
                <x-ui.button type="button" size="sm" variant="ghost" onclick="applyVoltPreset('guest')">Preset: Guest Key</x-ui.button>
                <x-ui.button type="button" size="sm" variant="ghost" onclick="applyVoltPreset('sales')">Preset: GET Sales</x-ui.button>
                <x-ui.button type="button" size="sm" variant="ghost" onclick="applyVoltPreset('search')">Preset: POST Search</x-ui.button>
            </div>
            <form method="POST" action="{{ route('admin.volttest.run_url') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <x-ui.input label="Target URL" name="url" id="vtUrl" value="{{ url('/api/sales/auth/guest-key') }}" required />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Method</label>
                        <select name="method" id="vtMethod" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="POST">POST</option>
                            <option value="GET">GET</option>
                            <option value="PUT">PUT</option>
                            <option value="PATCH">PATCH</option>
                            <option value="DELETE">DELETE</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <x-ui.input label="VUs" name="users" type="number" min="1" max="100" value="5" required />
                    <x-ui.input label="Durasi (s)" name="duration_seconds" type="number" min="1" max="60" value="5" required />
                    <x-ui.input label="Expect HTTP" name="expected_status" id="vtStatus" type="number" value="200" required />
                    <x-ui.input label="Nama Skenario" name="scenario_name" id="vtName" value="Guest Key Load" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Headers (JSON)</label>
                    <textarea name="headers_json" id="vtHeaders" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">{"Accept":"application/json"}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Body JSON (Opsional)</label>
                    <textarea name="body" id="vtBody" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono" placeholder='{"country":"United Kingdom"}'></textarea>
                </div>
                <div class="flex justify-end">
                    <x-ui.button type="submit" variant="success">Jalankan Quick URL Test</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

    <x-ui.card title="3. Riwayat Laporan VoltTest" subtitle="Disimpan di storage/volttest/reports/*.json" :noPadding="true">
        <x-ui.table :headers="['Waktu', 'Skenario', 'Requests', 'Success Rate', 'RPS', 'Avg / P95 / P99', 'Aksi']" :compact="true">
            @forelse($voltTestReports as $rep)
                @php
                    $sum = $rep['summary'] ?? [];
                    $rt = $rep['response_times'] ?? [];
                @endphp
                <tr class="hover:bg-slate-50">
                    <td class="px-5 py-3 text-slate-500 whitespace-nowrap">{{ $rep['timestamp'] }}</td>
                    <td class="px-5 py-3 font-medium text-slate-900">
                        {{ $rep['scenario_name'] }}
                        <div class="text-[11px] text-slate-400">{{ $rep['filename'] }}</div>
                    </td>
                    <td class="px-5 py-3">{{ number_format((int) ($sum['total_requests'] ?? 0)) }}</td>
                    <td class="px-5 py-3">
                        <x-ui.badge :color="(float) ($sum['success_rate'] ?? 0) >= 95 ? 'emerald' : 'rose'">
                            {{ $sum['success_rate'] ?? 0 }}%
                        </x-ui.badge>
                    </td>
                    <td class="px-5 py-3 font-semibold">{{ $sum['requests_per_second'] ?? 0 }}</td>
                    <td class="px-5 py-3 font-mono text-xs">
                        {{ $rt['avg'] ?? '-' }} / {{ $rt['p95'] ?? '-' }} / {{ $rt['p99'] ?? '-' }}
                    </td>
                    <td class="px-5 py-3 flex gap-1.5">
                        <x-ui.button
                            size="sm"
                            variant="secondary"
                            data-report="{{ json_encode($rep) }}"
                            onclick="openVoltReportModal(JSON.parse(this.dataset.report))"
                        >Detail</x-ui.button>
                        <a href="{{ route('admin.volttest.download', $rep['filename']) }}" class="inline-flex items-center px-2.5 py-1.5 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700">JSON</a>
                        <form method="POST" action="{{ route('admin.volttest.destroy', $rep['filename']) }}">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" size="sm" variant="danger">Hapus</x-ui.button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-6 text-center text-slate-500">Belum ada laporan VoltTest.</td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>
</div>

@include('admin.partials.volttest-report-modal')

@push('scripts')
<script>
    function applyVoltPreset(type) {
        const url = document.getElementById('vtUrl');
        const method = document.getElementById('vtMethod');
        const status = document.getElementById('vtStatus');
        const name = document.getElementById('vtName');
        const headers = document.getElementById('vtHeaders');
        const body = document.getElementById('vtBody');

        const baseUrl = @json(url('/'));

        if (type === 'guest') {
            url.value = baseUrl + '/api/sales/auth/guest-key';
            method.value = 'POST';
            status.value = 200;
            name.value = 'Guest Key Load';
            headers.value = '{"Accept":"application/json"}';
            body.value = '';
        } else if (type === 'sales') {
            url.value = baseUrl + '/api/sales';
            method.value = 'GET';
            status.value = 200;
            name.value = 'GET Sales List';
            headers.value = '{"Accept":"application/json","X-API-KEY":"PASTE_GUEST_API_KEY"}';
            body.value = '';
        } else if (type === 'search') {
            url.value = baseUrl + '/api/sales/search';
            method.value = 'POST';
            status.value = 200;
            name.value = 'POST Sales Search';
            headers.value = '{"Accept":"application/json","Content-Type":"application/json","Authorization":"Bearer PASTE_JWT_TOKEN"}';
            body.value = '{"country":"United Kingdom"}';
        }
    }
</script>
@endpush
