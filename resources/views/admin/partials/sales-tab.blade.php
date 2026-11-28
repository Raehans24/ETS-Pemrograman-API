<div data-tab-panel="sales">
    <x-ui.card title="Manajemen Data Transaksi" :noPadding="true">
        <x-slot:actions>
            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari produk/negara..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                <x-ui.button type="submit" variant="secondary" size="sm">Cari</x-ui.button>
            </form>
        </x-slot:actions>
        <x-ui.table :headers="['ID', 'Invoice', 'Deskripsi', 'Qty', 'Harga', 'Negara', 'Aksi']" :paginator="$sales">
            @forelse($sales as $sale)
                <tr class="hover:bg-slate-50">
                    <td class="px-5 py-3 text-slate-500">#{{ $sale->id }}</td>
                    <td class="px-5 py-3 font-mono text-xs">{{ $sale->invoice }}</td>
                    <td class="px-5 py-3">{{ $sale->description ?? '-' }}</td>
                    <td class="px-5 py-3">{{ $sale->quantity }}</td>
                    <td class="px-5 py-3">${{ number_format((float) $sale->price, 2) }}</td>
                    <td class="px-5 py-3">{{ $sale->country }}</td>
                    <td class="px-5 py-3 flex gap-1.5">
                        <x-ui.button
                            size="sm"
                            variant="primary"
                            data-sale="{{ json_encode(['id' => $sale->id, 'description' => $sale->description, 'quantity' => $sale->quantity, 'price' => $sale->price, 'country' => $sale->country]) }}"
                            onclick="openEditModal(JSON.parse(this.dataset.sale))"
                        >Edit</x-ui.button>
                        <form method="POST" action="{{ route('admin.sales.destroy', $sale->id) }}">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" size="sm" variant="danger">Hapus</x-ui.button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-6 text-center text-slate-500">Tidak ada data.</td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>
</div>
