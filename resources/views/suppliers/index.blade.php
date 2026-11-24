<x-app-layout title="Supplier">
    <div
        x-data="{
            formOpen: false,
            form: { title: '', name: '', contact_person: '', phone: '', address: '', actionUrl: '', isEdit: false },
            openCreate() {
                this.form = { title: 'Tambah Supplier', name: '', contact_person: '', phone: '', address: '', actionUrl: @js(route('suppliers.store')), isEdit: false };
                this.formOpen = true;
            },
            openEdit(supplier) {
                this.form = { ...supplier, title: 'Edit Supplier', isEdit: true };
                this.formOpen = true;
            }
        }"
    >
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">
                    {{ $suppliers->count() }} supplier
                </span>
                <button
                    type="button"
                    @click="openCreate()"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition cursor-pointer"
                >
                    <x-icon name="plus" class="w-4 h-4" />
                    <span>Tambah Supplier</span>
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left">
                    <thead class="hidden md:table-header-group bg-slate-50 text-xs font-medium text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-2.5 font-medium">Supplier</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Kontak</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Alamat</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Barang</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Riwayat & Nilai Order</th>
                            <th scope="col" class="px-4 py-2.5 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($suppliers as $supplier)
                            @php
                                $stat = $supplierStats[$supplier->id] ?? [
                                    'active_orders_count' => 0,
                                    'received_orders_count' => 0,
                                    'late_orders_count' => 0,
                                    'total_spend' => 0,
                                ];
                            @endphp
                            <tr
                                x-show="matchesSearch(@js($supplier->name . ' ' . $supplier->contact_person . ' ' . $supplier->phone))"
                                class="block md:table-row p-4 md:p-0 space-y-1.5 md:space-y-0"
                            >
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle font-medium text-slate-900">
                                    {{ $supplier->name }}
                                </td>
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle">
                                    <div class="text-slate-700">{{ $supplier->contact_person ?: '-' }}</div>
                                    @if ($supplier->phone)
                                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $supplier->phone) }}" class="text-xs text-blue-600 hover:text-blue-700">{{ $supplier->phone }}</a>
                                    @endif
                                </td>
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle text-slate-600">
                                    {{ $supplier->address ?: '-' }}
                                </td>
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap text-slate-700">
                                    {{ $supplier->items_count }} barang
                                </td>
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    <div class="font-medium text-slate-900">
                                        {{ \App\Models\RestockOrder::formatRupiah($stat['total_spend']) }}
                                    </div>
                                    <div class="text-xs text-slate-500 flex flex-wrap items-center gap-1.5 mt-0.5">
                                        <span>{{ $stat['received_orders_count'] }} selesai</span>
                                        @if ($stat['active_orders_count'] > 0)
                                            <span>· <strong class="text-indigo-700">{{ $stat['active_orders_count'] }} aktif</strong></span>
                                        @endif
                                        @if ($stat['late_orders_count'] > 0)
                                            <span class="px-1.5 py-0.5 rounded-full bg-rose-50 text-rose-700 font-semibold text-[11px]">
                                                {{ $stat['late_orders_count'] }} terlambat
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    <div class="flex items-center md:justify-end gap-1">
                                        <button
                                            type="button"
                                            @click="openEdit({
                                                name: @js($supplier->name),
                                                contact_person: @js($supplier->contact_person ?? ''),
                                                phone: @js($supplier->phone ?? ''),
                                                address: @js($supplier->address ?? ''),
                                                actionUrl: @js(route('suppliers.update', $supplier))
                                            })"
                                            class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                                            title="Edit Supplier"
                                            aria-label="Edit Supplier"
                                        >
                                            <x-icon name="edit" class="w-4 h-4" />
                                        </button>
                                        <form
                                            method="POST"
                                            action="{{ route('suppliers.destroy', $supplier) }}"
                                            onsubmit="return confirm(@js('Hapus supplier ' . $supplier->name . '? Barangnya tetap ada, hanya tanpa supplier.'))"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                                title="Hapus Supplier"
                                                aria-label="Hapus Supplier"
                                            >
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Belum ada supplier.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div
            x-show="formOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50"
            @keydown.escape.window="formOpen = false"
        >
            <div
                @click.outside="formOpen = false"
                x-transition
                class="w-full sm:max-w-md bg-white rounded-t-xl sm:rounded-xl border border-slate-200 shadow-xl max-h-[92vh] overflow-y-auto"
            >
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900" x-text="form.title"></h2>
                    <button type="button" @click="formOpen = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer" aria-label="Tutup">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <form method="POST" :action="form.actionUrl" class="p-6 space-y-4">
                    @csrf
                    <template x-if="form.isEdit">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div>
                        <x-input-label for="supplier_name" value="Nama Perusahaan" />
                        <x-text-input id="supplier_name" name="name" type="text" maxlength="150" class="mt-1 block w-full" placeholder="Contoh: PT Roastery Kopi Nusantara" x-model="form.name" required />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="supplier_contact_person" value="Nama Kontak" />
                            <x-text-input id="supplier_contact_person" name="contact_person" type="text" maxlength="100" class="mt-1 block w-full" placeholder="Contoh: Bu Rina" x-model="form.contact_person" />
                        </div>
                        <div>
                            <x-input-label for="supplier_phone" value="Telepon" />
                            <x-text-input id="supplier_phone" name="phone" type="tel" maxlength="30" class="mt-1 block w-full" placeholder="0812-3456-7890" x-model="form.phone" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="supplier_address" value="Alamat" />
                        <x-text-input id="supplier_address" name="address" type="text" maxlength="255" class="mt-1 block w-full" placeholder="Contoh: Jl. Bypass Ngurah Rai No. 88, Denpasar" x-model="form.address" />
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <x-secondary-button @click="formOpen = false">Batal</x-secondary-button>
                        <x-primary-button>Simpan Supplier</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
