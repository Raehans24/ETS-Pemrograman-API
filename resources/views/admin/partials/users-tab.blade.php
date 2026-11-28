<div data-tab-panel="users" class="hidden">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-ui.card title="Buat Akun Kasir Baru" subtitle="Akun admin hanya dapat dibuat dari backend">
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3">
                @csrf
                <x-ui.input label="Nama Kasir" name="name" required />
                <x-ui.input label="Email Kasir" name="email" type="email" required />
                <x-ui.input label="Password (min 8 karakter)" name="password" type="password" required />
                <x-ui.button type="submit" class="w-full">Tambah Kasir</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card title="Daftar Akun Terdaftar" class="lg:col-span-2" :noPadding="true">
            <x-ui.table :headers="['Nama', 'Email', 'Role', 'Status', 'Aksi']">
                @foreach($users as $u)
                    <tr>
                        <td class="px-5 py-3">{{ $u->name }}</td>
                        <td class="px-5 py-3">{{ $u->email }}</td>
                        <td class="px-5 py-3 uppercase text-xs font-semibold">{{ $u->roleName() }}</td>
                        <td class="px-5 py-3">
                            <x-ui.badge :color="$u->is_active ? 'emerald' : 'rose'">
                                {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                            </x-ui.badge>
                        </td>
                        <td class="px-5 py-3">
                            @if($u->roleName() !== 'admin')
                                <form method="POST" action="{{ route('admin.users.toggle', $u->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-ui.button type="submit" size="sm" variant="ghost">
                                        {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </x-ui.button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">Backend only</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    </div>
</div>
