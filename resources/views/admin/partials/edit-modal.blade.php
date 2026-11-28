<div id="editModal" onclick="if (event.target === this) closeEditModal()" class="fixed inset-0 z-50 hidden bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl border border-slate-200 max-w-md w-full p-6 shadow-xl">
        <h3 class="text-lg font-bold text-slate-900 mb-4">Edit Transaksi <span id="editSaleLabel"></span></h3>
        <form id="editSaleForm" method="POST" class="space-y-3">
            @csrf
            @method('PUT')
            <x-ui.input label="Deskripsi" name="description" id="editDesc" />
            <div class="grid grid-cols-2 gap-3">
                <x-ui.input label="Qty" name="quantity" id="editQty" type="number" required />
                <x-ui.input label="Harga" name="price" id="editPrice" type="number" step="0.01" required />
            </div>
            <x-ui.input label="Negara" name="country" id="editCountry" required />
            <div class="flex justify-end gap-2 pt-2">
                <x-ui.button type="button" variant="ghost" onclick="closeEditModal()">Batal</x-ui.button>
                <x-ui.button type="submit">Simpan Perubahan</x-ui.button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openEditModal(sale) {
        document.getElementById('editSaleLabel').textContent = '#' + sale.id;
        document.getElementById('editSaleForm').action = '/admin/sales/' + sale.id;
        document.getElementById('editDesc').value = sale.description ?? '';
        document.getElementById('editQty').value = sale.quantity ?? 0;
        document.getElementById('editPrice').value = sale.price ?? 0;
        document.getElementById('editCountry').value = sale.country ?? '';
        document.getElementById('editModal').classList.remove('hidden');
    }

    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
    }
</script>
@endpush
