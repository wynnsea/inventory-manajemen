<x-app-layout title="Stok Opname">
    <form
        method="POST"
        action="{{ route('stock-opname.store') }}"
        x-data="{
            categoryFilter: @js((string) request('category', 'all')),
            locationFilter: 'all',
            counts: {},
            matchesItem(name, categoryId, location = '') {
                const matchesCat = this.categoryFilter === 'all' || String(categoryId) === String(this.categoryFilter);
                if (!matchesCat) return false;
                const matchesLoc = this.locationFilter === 'all' || String(location) === String(this.locationFilter);
                if (!matchesLoc) return false;
                return this.matchesSearch(name);
            },
            difference(id, systemStock) {
                const value = this.counts[id];
                if (value === undefined || value === null || value === '') return null;
                return Number(value) - systemStock;
            },
            changedCount() {
                return Object.entries(this.counts).filter(([id, value]) => value !== '' && value !== null && Number(value) !== Number(document.getElementById('system-' + id)?.dataset.stock)).length;
            }
        }"
    >
        @csrf
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <x-category-filter :categories="$categories" />
                    @if (isset($storageLocations) && $storageLocations->isNotEmpty())
                        <select
                            x-model="locationFilter"
                            aria-label="Filter lokasi penyimpanan"
                            class="px-3 py-1.5 text-xs font-medium bg-white border border-slate-200 rounded-full text-slate-700 focus:border-blue-500 focus:outline-none"
                        >
                            <option value="all">Semua Lokasi Simpan</option>
                            @foreach ($storageLocations as $location)
                                <option value="{{ $location }}">{{ $location }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="sm:ms-auto flex flex-wrap items-center gap-3">
                    <p class="text-xs text-slate-500">Isi kolom <span class="font-medium text-slate-700">Fisik</span> hanya untuk barang yang dihitung. Kosongkan sisanya.</p>
                    <button
                        type="button"
                        @click="window.print()"
                        class="print:hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition cursor-pointer"
                    >
                        <x-icon name="clipboard" class="w-3.5 h-3.5" />
                        <span>Cetak Lembar Opname</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left">
                    <thead class="hidden md:table-header-group bg-slate-50 text-xs font-medium text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-2.5 font-medium">Barang</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Sistem</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Fisik</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Selisih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($items as $item)
                            @php
                                $categoryName = $item->category?->name ?? 'Tanpa Kategori';
                            @endphp
                            <tr
                                x-show="matchesItem(@js($item->name . ' ' . $categoryName . ' ' . $item->sku . ' ' . ($item->storage_location ?? '')), @js($item->category_id ?? ''), @js($item->storage_location ?? ''))"
                                class="block md:table-row p-4 md:p-0 space-y-2 md:space-y-0"
                            >
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle">
                                    <div class="font-medium text-slate-900">{{ $item->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $categoryName }}{{ $item->storage_location ? ' · ' . $item->storage_location : '' }}</div>
                                </td>
                                <td id="system-{{ $item->id }}" data-stock="{{ $item->ready_stock }}" class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap text-slate-700">
                                    <span class="md:hidden text-xs text-slate-500">Sistem</span>
                                    {{ $item->ready_stock }} {{ $item->unit }}
                                </td>
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    <div class="relative w-32">
                                        <x-text-input
                                            type="number"
                                            min="0"
                                            step="1"
                                            name="counts[{{ $item->id }}]"
                                            aria-label="Jumlah fisik {{ $item->name }}"
                                            placeholder="{{ $item->ready_stock }}"
                                            x-model="counts[{{ $item->id }}]"
                                            class="block w-full pr-12"
                                            :value="old('counts.' . $item->id)"
                                        />
                                        <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-400">{{ $item->unit }}</span>
                                    </div>
                                </td>
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    <template x-if="difference({{ $item->id }}, {{ $item->ready_stock }}) === null">
                                        <span class="text-slate-400">-</span>
                                    </template>
                                    <template x-if="difference({{ $item->id }}, {{ $item->ready_stock }}) === 0">
                                        <span class="text-emerald-700 text-xs font-medium">Sesuai</span>
                                    </template>
                                    <template x-if="(difference({{ $item->id }}, {{ $item->ready_stock }}) ?? 0) > 0">
                                        <span class="font-medium text-emerald-700" x-text="'+' + difference({{ $item->id }}, {{ $item->ready_stock }}) + ' {{ $item->unit }}'"></span>
                                    </template>
                                    <template x-if="(difference({{ $item->id }}, {{ $item->ready_stock }}) ?? 0) < 0">
                                        <span class="font-medium text-rose-700" x-text="difference({{ $item->id }}, {{ $item->ready_stock }}) + ' {{ $item->unit }}'"></span>
                                    </template>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada barang.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-end gap-3">
                <div class="flex-1 max-w-md">
                    <x-input-label for="opname_note" value="Keterangan (Opsional)" />
                    <x-text-input id="opname_note" name="note" type="text" maxlength="100" class="mt-1 block w-full" placeholder="Contoh: opname mingguan gudang F&B" :value="old('note')" />
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs text-slate-500"><span class="font-medium text-slate-700" x-text="changedCount()"></span> barang berubah</span>
                    <x-primary-button>Simpan Hasil Opname</x-primary-button>
                </div>
            </div>
        </div>
    </form>
</x-app-layout>
