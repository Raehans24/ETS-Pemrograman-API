<div id="viewModal" onclick="if (event.target === this) closeViewModal()" class="fixed inset-0 z-50 hidden bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl border border-slate-200 max-w-lg w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-slate-900">Detail Transaksi <span id="viewSaleLabel" class="text-indigo-600"></span></h3>
            <button type="button" onclick="closeViewModal()" class="text-slate-400 hover:text-slate-600 text-sm font-semibold">✕</button>
        </div>
        <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
            <div>
                <dt class="text-xs font-medium text-slate-500">Invoice</dt>
                <dd id="viewInvoice" class="font-mono text-slate-900 mt-0.5">-</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Stock Code</dt>
                <dd id="viewStockCode" class="font-mono text-slate-900 mt-0.5">-</dd>
            </div>
            <div class="col-span-2">
                <dt class="text-xs font-medium text-slate-500">Deskripsi Produk</dt>
                <dd id="viewDesc" class="text-slate-900 mt-0.5">-</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Quantity</dt>
                <dd id="viewQty" class="font-semibold text-slate-900 mt-0.5">0</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Harga Satuan</dt>
                <dd id="viewPrice" class="font-semibold text-slate-900 mt-0.5">$0.00</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Total</dt>
                <dd id="viewTotal" class="font-bold text-emerald-700 mt-0.5">$0.00</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Negara</dt>
                <dd id="viewCountry" class="text-slate-900 mt-0.5">-</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Tanggal Invoice</dt>
                <dd id="viewDate" class="text-slate-700 mt-0.5">-</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Customer ID</dt>
                <dd id="viewCustomer" class="font-mono text-slate-700 mt-0.5">-</dd>
            </div>
        </dl>
        <div class="flex justify-end pt-5">
            <x-ui.button type="button" variant="secondary" onclick="closeViewModal()">Tutup</x-ui.button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function openViewModal(sale) {
        const qty = Number(sale.quantity ?? 0);
        const price = Number(sale.price ?? 0);
        document.getElementById('viewSaleLabel').textContent = '#' + sale.id;
        document.getElementById('viewInvoice').textContent = sale.invoice ?? '-';
        document.getElementById('viewStockCode').textContent = sale.stock_code ?? '-';
        document.getElementById('viewDesc').textContent = sale.description ?? '-';
        document.getElementById('viewQty').textContent = qty;
        document.getElementById('viewPrice').textContent = '$' + price.toFixed(2);
        document.getElementById('viewTotal').textContent = '$' + (qty * price).toFixed(2);
        document.getElementById('viewCountry').textContent = sale.country ?? '-';
        document.getElementById('viewDate').textContent = sale.invoice_date ?? '-';
        document.getElementById('viewCustomer').textContent = sale.customer_id ?? '-';
        document.getElementById('viewModal').classList.remove('hidden');
    }

    function closeViewModal() {
        document.getElementById('viewModal').classList.add('hidden');
    }
</script>
@endpush
