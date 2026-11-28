<div id="voltReportModal" onclick="if (event.target === this) closeVoltReportModal()" class="fixed inset-0 z-50 hidden bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl border border-slate-200 max-w-2xl w-full p-6 shadow-xl max-h-[90vh] overflow-y-auto space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-slate-900" id="vrTitle">Detail Laporan VoltTest</h3>
                <p class="text-xs text-slate-500" id="vrMeta">-</p>
            </div>
            <button type="button" onclick="closeVoltReportModal()" class="text-slate-400 hover:text-slate-600 text-sm font-semibold">✕</button>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
            <div class="bg-slate-50 rounded-lg p-3 border border-slate-200">
                <div class="text-[11px] text-slate-500">Total Requests</div>
                <div class="text-lg font-bold text-slate-900" id="vrTotal">0</div>
            </div>
            <div class="bg-slate-50 rounded-lg p-3 border border-slate-200">
                <div class="text-[11px] text-slate-500">Success Rate</div>
                <div class="text-lg font-bold text-emerald-600" id="vrSuccess">0%</div>
            </div>
            <div class="bg-slate-50 rounded-lg p-3 border border-slate-200">
                <div class="text-[11px] text-slate-500">RPS</div>
                <div class="text-lg font-bold text-indigo-600" id="vrRps">0</div>
            </div>
            <div class="bg-slate-50 rounded-lg p-3 border border-slate-200">
                <div class="text-[11px] text-slate-500">Durasi</div>
                <div class="text-lg font-bold text-slate-900" id="vrDuration">-</div>
            </div>
        </div>

        <div class="bg-slate-50 rounded-lg p-4 border border-slate-200">
            <div class="text-xs font-semibold text-slate-700 mb-2">Response Time Percentiles</div>
            <div class="grid grid-cols-3 sm:grid-cols-6 gap-2 text-xs font-mono">
                <div><span class="text-slate-400 block">Min</span><span id="vrMin">-</span></div>
                <div><span class="text-slate-400 block">Avg</span><span id="vrAvg">-</span></div>
                <div><span class="text-slate-400 block">Median</span><span id="vrMedian">-</span></div>
                <div><span class="text-slate-400 block">P95</span><span id="vrP95">-</span></div>
                <div><span class="text-slate-400 block">P99</span><span id="vrP99">-</span></div>
                <div><span class="text-slate-400 block">Max</span><span id="vrMax">-</span></div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
            <div class="bg-white rounded-lg p-3 border border-slate-200">
                <div class="font-semibold text-slate-700 mb-1.5">Distribusi Status Code</div>
                <pre id="vrStatuses" class="font-mono text-slate-600 whitespace-pre-wrap">-</pre>
            </div>
            <div class="bg-white rounded-lg p-3 border border-slate-200">
                <div class="font-semibold text-slate-700 mb-1.5">Errors</div>
                <pre id="vrErrors" class="font-mono text-rose-600 whitespace-pre-wrap">Tidak ada error.</pre>
            </div>
        </div>

        <div class="flex justify-end pt-2">
            <x-ui.button type="button" variant="secondary" onclick="closeVoltReportModal()">Tutup</x-ui.button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function openVoltReportModal(rep) {
        const s = rep.summary || {};
        const rt = rep.response_times || {};
        const m = rep.metrics || {};

        document.getElementById('vrTitle').textContent = rep.scenario_name || rep.filename;
        document.getElementById('vrMeta').textContent = `${rep.timestamp} • ${rep.generator} • ${rep.filename}`;
        document.getElementById('vrTotal').textContent = s.total_requests ?? 0;
        document.getElementById('vrSuccess').textContent = (s.success_rate ?? 0) + '%';
        document.getElementById('vrRps').textContent = s.requests_per_second ?? 0;
        document.getElementById('vrDuration').textContent = s.duration ?? '-';

        document.getElementById('vrMin').textContent = rt.min ?? '-';
        document.getElementById('vrAvg').textContent = rt.avg ?? '-';
        document.getElementById('vrMedian').textContent = rt.median ?? '-';
        document.getElementById('vrP95').textContent = rt.p95 ?? '-';
        document.getElementById('vrP99').textContent = rt.p99 ?? '-';
        document.getElementById('vrMax').textContent = rt.max ?? '-';

        document.getElementById('vrStatuses').textContent = JSON.stringify(m.status_codes || {}, null, 2);
        const errs = m.errors && Object.keys(m.errors).length > 0 ? JSON.stringify(m.errors, null, 2) : 'Tidak ada error.';
        document.getElementById('vrErrors').textContent = errs;

        document.getElementById('voltReportModal').classList.remove('hidden');
    }

    function closeVoltReportModal() {
        document.getElementById('voltReportModal').classList.add('hidden');
    }
</script>
@endpush
