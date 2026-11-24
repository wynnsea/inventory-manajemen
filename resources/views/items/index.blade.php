@php
    /** @var \App\Models\User $user */
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $todayDate = now()->toDateString();
@endphp

<x-app-layout title="Data Barang">
    <div
        x-data="{
            categoryFilter: @js((string) request('category', 'all')),
            locationFilter: 'all',
            passiveOnly: false,
            createModalOpen: false,
            editModalOpen: false,
            deleteModalOpen: false,
            orderModalOpen: false,
            editingItem: {
                id: null,
                category_id: '',
                name: '',
                unit: 'pcs',
                ready_stock: 0,
                min_stock: 5,
                needs_manual_order: false,
                sku: '',
                supplier_id: '',
                default_unit_price: '',
                storage_location: '',
                notes: '',
                actionUrl: ''
            },
            deletingItem: {
                id: null,
                name: '',
                ready_stock: 0,
                unit: '',
                hasActiveOrder: false,
                actionUrl: ''
            },
            orderingItem: {
                id: null,
                name: '',
                unit: '',
                ready_stock: 0,
                min_stock: 5,
                qty_ordered: 10,
                order_date: @js($todayDate),
                actionUrl: ''
            },
            openEditModal(item) {
                this.editingItem = {
                    ...item,
                    category_id: item.category_id ? String(item.category_id) : '',
                    supplier_id: item.supplier_id ? String(item.supplier_id) : ''
                };
                this.editModalOpen = true;
            },
            openDeleteModal(item) {
                this.deletingItem = { ...item };
                this.deleteModalOpen = true;
            },
            openOrderModal(item) {
                const suggestedQty = item.suggested_qty ?? Math.max(1, (item.min_stock * 2) - item.ready_stock);
                this.orderingItem = {
                    ...item,
                    qty_ordered: suggestedQty,
                    order_date: @js($todayDate),
                    expected_date: @js(now()->addDays(3)->toDateString())
                };
                this.orderModalOpen = true;
            },
            matchesItem(name, categoryId, location = '', isPassive = false) {
                const matchesCat = this.categoryFilter === 'all' || String(categoryId) === String(this.categoryFilter);
                if (!matchesCat) return false;
                const matchesLoc = this.locationFilter === 'all' || String(location) === String(this.locationFilter);
                if (!matchesLoc) return false;
                if (this.passiveOnly && !isPassive) return false;
                return this.matchesSearch(name);
            }
        }"
        class="space-y-5"
    >
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">
                        {{ $items->count() }} barang
                    </span>
                    @if (($totalAssetValue ?? 0) > 0)
                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/70 text-xs font-semibold">
                            Aset: {{ \App\Models\RestockOrder::formatRupiah($totalAssetValue) }}
                        </span>
                    @endif
                    @if (! $showArchived && ($passiveCount ?? 0) > 0)
                        <button
                            type="button"
                            @click="passiveOnly = !passiveOnly"
                            :class="passiveOnly ? 'bg-amber-600 text-white ring-amber-600' : 'bg-amber-50 text-amber-800 ring-amber-200/80 hover:bg-amber-100'"
                            class="px-2.5 py-1 rounded-full ring-1 text-xs font-semibold transition cursor-pointer"
                            title="Filter barang dengan stok tersedia tetapi 0 pemakaian selama 30 hari terakhir"
                        >
                            {{ $passiveCount }} pasif (30 hr)@if (($passiveAssetValue ?? 0) > 0) · {{ \App\Models\RestockOrder::formatRupiah($passiveAssetValue) }}@endif
                        </button>
                    @endif
                    <x-category-filter :categories="$categories" />
                    @if (isset($storageLocations) && $storageLocations->isNotEmpty())
                        <select
                            x-model="locationFilter"
                            aria-label="Filter lokasi penyimpanan"
                            class="px-3 py-1.5 text-xs font-medium bg-white border border-slate-200 rounded-full text-slate-700 focus:border-blue-500 focus:outline-none"
                        >
                            <option value="all">Semua Lokasi</option>
                            @foreach ($storageLocations as $location)
                                <option value="{{ $location }}">{{ $location }}</option>
                            @endforeach
                        </select>
                    @endif
                    <select
                        aria-label="Urutkan barang"
                        onchange="const url = new URL(window.location.href); if (this.value === 'name') { url.searchParams.delete('sort'); } else { url.searchParams.set('sort', this.value); } window.location.href = url.toString();"
                        class="px-3 py-1.5 text-xs font-medium bg-white border border-slate-200 rounded-full text-slate-700 focus:border-blue-500 focus:outline-none"
                    >
                        <option value="name" @selected(($selectedSort ?? 'name') === 'name')>Urutkan: Nama (A-Z)</option>
                        <option value="stock_asc" @selected(($selectedSort ?? 'name') === 'stock_asc')>Urutkan: Stok Terendah</option>
                        <option value="stock_desc" @selected(($selectedSort ?? 'name') === 'stock_desc')>Urutkan: Stok Tertinggi</option>
                        <option value="forecast_asc" @selected(($selectedSort ?? 'name') === 'forecast_asc')>Urutkan: Tercepat Habis</option>
                        <option value="value_desc" @selected(($selectedSort ?? 'name') === 'value_desc')>Urutkan: Nilai Aset Tertinggi</option>
                    </select>
                    @if ($isAdmin && ($archivedCount > 0 || $showArchived))
                        <a
                            href="{{ $showArchived ? route('items.index') : route('items.index', ['archived' => 1]) }}"
                            class="px-3 py-1.5 rounded-full text-xs font-semibold transition {{ $showArchived ? 'bg-blue-50 text-blue-600 hover:bg-blue-100' : 'bg-slate-100 text-slate-600 hover:text-slate-900' }}"
                        >
                            {{ $showArchived ? '← Kembali ke barang aktif' : "Barang nonaktif ({$archivedCount})" }}
                        </a>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('items.export', request()->only('archived')) }}"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition"
                    >
                        <x-icon name="download" class="w-4 h-4" />
                        <span>Unduh CSV</span>
                    </a>
                    @if ($isAdmin && ! $showArchived)
                        <button
                            type="button"
                            @click="createModalOpen = true"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-2xs transition cursor-pointer"
                        >
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>Tambah Barang Baru</span>
                        </button>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left">
                    <thead class="hidden md:table-header-group bg-slate-50/60 text-xs font-medium text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Barang</th>
                            <th scope="col" class="px-4 py-3 font-medium">Stok</th>
                            <th scope="col" class="px-4 py-3 font-medium">Status</th>
                            <th scope="col" class="px-4 py-3 font-medium">Diperbarui</th>
                            @if ($isAdmin)
                                <th scope="col" class="px-5 py-3 font-medium text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($items as $item)
                            @php
                                $categoryName = $item->category?->name ?? 'Tanpa Kategori';
                                $stockTarget = max(1, $item->min_stock * 2);
                                $stockRatio = min(100, (int) round(($item->ready_stock / $stockTarget) * 100));
                                $ringColor = $item->isOutOfStock() ? '#e11d48' : ($item->isLowStock() ? '#d97706' : '#10b981');
                            @endphp
                            <tr
                                x-show="matchesItem(@js($item->name . ' ' . $categoryName . ' ' . $item->sku . ' ' . $item->supplier?->name . ' ' . ($item->storage_location ?? '')), @js($item->category_id ?? ''), @js($item->storage_location ?? ''), @js($item->isPassive()))"
                                class="block md:table-row p-4 md:p-0 hover:bg-slate-50/60 transition space-y-2 md:space-y-0"
                            >
                                <td class="block md:table-cell md:px-5 md:py-3.5 align-middle">
                                    <a href="{{ route('items.show', $item) }}" class="font-semibold text-slate-900 hover:text-blue-600 transition">
                                        {{ $item->name }}
                                    </a>
                                    <div class="text-xs text-slate-500 mt-0.5">
                                        @if ($item->sku)
                                            <span class="font-mono text-slate-600">{{ $item->sku }}</span> ·
                                        @endif
                                        {{ $categoryName }} · min. {{ $item->min_stock }} {{ $item->unit }}
                                    </div>
                                    @if ($item->supplier || $item->storage_location)
                                        <div class="text-xs text-slate-400">{{ collect([$item->supplier?->name, $item->storage_location])->filter()->implode(' · ') }}</div>
                                    @endif
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3.5 align-middle whitespace-nowrap">
                                    <div class="flex items-center gap-2.5">
                                        <svg class="w-7 h-7 -rotate-90 shrink-0" viewBox="0 0 36 36" aria-hidden="true">
                                            <circle cx="18" cy="18" r="14" fill="none" stroke="#f1f5f9" stroke-width="3.5" />
                                            <circle
                                                cx="18"
                                                cy="18"
                                                r="14"
                                                fill="none"
                                                stroke="{{ $ringColor }}"
                                                stroke-width="3.5"
                                                stroke-linecap="round"
                                                stroke-dasharray="88"
                                                stroke-dashoffset="{{ round(88 - (88 * ($item->ready_stock > 0 ? max(12, $stockRatio) : 0) / 100), 1) }}"
                                            />
                                        </svg>
                                        <div>
                                            <div>
                                                <span class="font-semibold {{ $item->isOutOfStock() ? 'text-rose-700' : 'text-slate-900' }}">{{ $item->ready_stock }}</span>
                                                <span class="text-xs text-slate-500">{{ $item->unit }}</span>
                                            </div>
                                            @unless ($item->isArchived())
                                                @php $daysLeft = $item->daysUntilEmpty(); @endphp
                                                <div class="text-xs {{ $daysLeft !== null && $daysLeft <= 7 ? 'text-amber-700' : 'text-slate-400' }}">
                                                    {{ $item->forecastLabel() }}@if ($daysLeft !== null) · {{ $item->usageLabel() }}@endif
                                                </div>
                                            @endunless
                                        </div>
                                    </div>
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3.5 align-middle whitespace-nowrap">
                                    @if ($item->isArchived())
                                        <x-status-badge variant="cancelled">Nonaktif</x-status-badge>
                                    @elseif ($item->hasActiveOrder())
                                        <x-status-badge variant="on-order">Sedang Diorder (+{{ $item->activeOrderQty() }})</x-status-badge>
                                    @elseif ($item->isOutOfStock())
                                        <x-status-badge variant="out-of-stock">Stok Habis</x-status-badge>
                                    @elseif ($isAdmin && $item->needsOrder())
                                        <x-status-badge variant="needs-order">Harus Diorder</x-status-badge>
                                    @else
                                        <x-status-badge variant="ready">Ready Stock</x-status-badge>
                                    @endif
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3.5 align-middle whitespace-nowrap text-xs text-slate-500">
                                    {{ $item->updated_at?->diffForHumans() }}
                                </td>

                                @if ($isAdmin && $showArchived)
                                    <td class="block md:table-cell md:px-5 md:py-3.5 align-middle whitespace-nowrap md:text-right">
                                        <form method="POST" action="{{ route('items.restore', $item) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-3.5 py-1.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition cursor-pointer">Aktifkan</button>
                                        </form>
                                    </td>
                                @elseif ($isAdmin)
                                    <td class="block md:table-cell md:px-5 md:py-3.5 align-middle whitespace-nowrap">
                                        <div class="flex items-center md:justify-end gap-1">
                                            @unless ($item->hasActiveOrder())
                                                <button
                                                    type="button"
                                                    @click="openOrderModal({
                                                        id: {{ $item->id }},
                                                        name: @js($item->name),
                                                        unit: @js($item->unit),
                                                        ready_stock: {{ $item->ready_stock }},
                                                        min_stock: {{ $item->min_stock }},
                                                        suggested_qty: {{ $item->recommendedOrderQty() }},
                                                        unit_price: @js($item->default_unit_price),
                                                        supplier: @js($item->supplier?->name),
                                                        actionUrl: @js(route('items.restock-orders.store', $item))
                                                    })"
                                                    class="me-1 px-3 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer"
                                                >
                                                    Order
                                                </button>
                                            @endunless

                                            <form method="POST" action="{{ route('items.toggle-manual-order', $item) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="block p-1.5 rounded-full transition cursor-pointer {{ $item->needs_manual_order ? 'text-amber-600 bg-amber-50 hover:bg-amber-100' : 'text-slate-400 hover:text-slate-700 hover:bg-slate-100' }}"
                                                    title="{{ $item->needs_manual_order ? 'Cabut tanda Harus Diorder' : 'Tandai Harus Diorder' }}"
                                                    aria-label="{{ $item->needs_manual_order ? 'Cabut tanda Harus Diorder' : 'Tandai Harus Diorder' }}"
                                                >
                                                    <x-icon name="flag" class="w-4 h-4" />
                                                </button>
                                            </form>

                                            <button
                                                type="button"
                                                @click="openEditModal({
                                                    id: {{ $item->id }},
                                                    category_id: @js($item->category_id ?? ''),
                                                    name: @js($item->name),
                                                    unit: @js($item->unit),
                                                    ready_stock: {{ $item->ready_stock }},
                                                    min_stock: {{ $item->min_stock }},
                                                    needs_manual_order: @js($item->needs_manual_order),
                                                    sku: @js($item->sku ?? ''),
                                                    supplier_id: @js($item->supplier_id ?? ''),
                                                    default_unit_price: @js($item->default_unit_price ?? ''),
                                                    storage_location: @js($item->storage_location ?? ''),
                                                    notes: @js($item->notes ?? ''),
                                                    actionUrl: @js(route('items.update', $item))
                                                })"
                                                class="p-1.5 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                                                title="Edit Barang"
                                                aria-label="Edit Barang"
                                            >
                                                <x-icon name="edit" class="w-4 h-4" />
                                            </button>

                                            <button
                                                type="button"
                                                @click="openDeleteModal({
                                                    id: {{ $item->id }},
                                                    name: @js($item->name),
                                                    actionUrl: @js(route('items.archive', $item)),
                                                    ready_stock: {{ $item->ready_stock }},
                                                    unit: @js($item->unit),
                                                    hasActiveOrder: @js($item->hasActiveOrder())
                                                })"
                                                class="p-1.5 rounded-full text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                                title="Nonaktifkan Barang"
                                                aria-label="Nonaktifkan Barang"
                                            >
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isAdmin ? 5 : 4 }}" class="px-5 py-10 text-center text-sm text-slate-500">
                                    Belum ada barang.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($isAdmin)
            <!-- Modal Tambah Barang Baru -->
            <div
                x-show="createModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50"
                @keydown.escape.window="createModalOpen = false"
            >
                <div
                    @click.outside="createModalOpen = false"
                    x-transition
                    class="w-full sm:max-w-md bg-white rounded-t-xl sm:rounded-xl border border-slate-200 shadow-xl max-h-[92vh] overflow-y-auto"
                >
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Tambah Barang Baru</h2>
                            <p class="text-xs text-slate-500">Dicatat atas nama: <strong class="text-slate-700">{{ $user->name }}</strong></p>
                        </div>
                        <button type="button" @click="createModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <form method="POST" action="{{ route('items.store') }}" class="p-6 space-y-4">
                        @csrf
                        <div>
                            <x-input-label for="create_category_id" value="Kategori Barang (Master Data)" />
                            <select
                                id="create_category_id"
                                name="category_id"
                                class="mt-1 block w-full border border-slate-200 bg-white text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/10 focus:outline-none rounded-lg shadow-2xs px-3 py-2 text-sm"
                            >
                                <option value="">-- Pilih Kategori Hotel --</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->code }} — {{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="create_name" value="Nama Barang" />
                            <x-text-input id="create_name" name="name" type="text" class="mt-1 block w-full" placeholder="Contoh: House Blend Arabika Gayo (1 Kg)" required />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="create_sku" value="Kode Barang" />
                                <x-text-input id="create_sku" name="sku" type="text" maxlength="30" class="mt-1 block w-full" placeholder="Contoh: COF-004" />
                            </div>
                            <div>
                                <x-input-label for="create_supplier_id" value="Supplier" />
                                <select
                                    id="create_supplier_id"
                                    name="supplier_id"
                                    class="mt-1 block w-full border border-slate-200 bg-white text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/10 focus:outline-none rounded-lg shadow-2xs px-3 py-2 text-sm"
                                >
                                    <option value="">-- Tanpa supplier --</option>
                                    @foreach ($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <x-input-label for="create_unit" value="Satuan" />
                                <x-text-input id="create_unit" name="unit" type="text" class="mt-1 block w-full" value="pack" placeholder="pack / karton / botol" required />
                            </div>
                            <div>
                                <x-input-label for="create_ready_stock" value="Stok Awal" />
                                <x-text-input id="create_ready_stock" name="ready_stock" type="number" min="0" class="mt-1 block w-full" value="0" required />
                            </div>
                            <div>
                                <x-input-label for="create_min_stock" value="Min. Stok" />
                                <x-text-input id="create_min_stock" name="min_stock" type="number" min="0" class="mt-1 block w-full" value="5" required />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="create_default_unit_price" value="Harga Beli (Rp)" />
                                <x-text-input id="create_default_unit_price" name="default_unit_price" type="number" min="0" step="1" class="mt-1 block w-full" placeholder="Contoh: 285000" />
                            </div>
                            <div>
                                <x-input-label for="create_storage_location" value="Lokasi Simpan" />
                                <x-text-input id="create_storage_location" name="storage_location" type="text" maxlength="100" class="mt-1 block w-full" placeholder="Contoh: Gudang F&B · Rak A" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="create_notes" value="Catatan (Opsional)" />
                            <x-text-input id="create_notes" name="notes" type="text" maxlength="255" class="mt-1 block w-full" placeholder="Contoh: simpan di chiller, cek tanggal kedaluwarsa" />
                        </div>

                        <div class="pt-1">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="needs_manual_order" value="1" class="rounded border-slate-300 text-blue-600 focus:ring-blue-600">
                                <span class="text-xs font-medium text-slate-700">Tandai langsung sebagai "Harus Diorder"</span>
                            </label>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <x-secondary-button @click="createModalOpen = false">Batal</x-secondary-button>
                            <x-primary-button>Simpan Barang</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Edit Barang -->
            <div
                x-show="editModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50"
                @keydown.escape.window="editModalOpen = false"
            >
                <div
                    @click.outside="editModalOpen = false"
                    x-transition
                    class="w-full sm:max-w-md bg-white rounded-t-xl sm:rounded-xl border border-slate-200 shadow-xl max-h-[92vh] overflow-y-auto"
                >
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Edit Detail Barang</h2>
                            <p class="text-xs text-slate-500" x-text="editingItem.name"></p>
                        </div>
                        <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <form method="POST" :action="editingItem.actionUrl" class="p-6 space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <x-input-label for="edit_category_id" value="Kategori Barang (Master Data)" />
                            <select
                                id="edit_category_id"
                                name="category_id"
                                x-model="editingItem.category_id"
                                class="mt-1 block w-full border border-slate-200 bg-white text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/10 focus:outline-none rounded-lg shadow-2xs px-3 py-2 text-sm"
                            >
                                <option value="">-- Tanpa Kategori --</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->code }} — {{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="edit_name" value="Nama Barang" />
                            <x-text-input id="edit_name" name="name" type="text" class="mt-1 block w-full" x-model="editingItem.name" required />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="edit_sku" value="Kode Barang" />
                                <x-text-input id="edit_sku" name="sku" type="text" maxlength="30" class="mt-1 block w-full" placeholder="Contoh: COF-004" x-model="editingItem.sku" />
                            </div>
                            <div>
                                <x-input-label for="edit_supplier_id" value="Supplier" />
                                <select
                                    id="edit_supplier_id"
                                    name="supplier_id" x-model="editingItem.supplier_id"
                                    class="mt-1 block w-full border border-slate-200 bg-white text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/10 focus:outline-none rounded-lg shadow-2xs px-3 py-2 text-sm"
                                >
                                    <option value="">-- Tanpa supplier --</option>
                                    @foreach ($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="edit_unit" value="Satuan" />
                                <x-text-input id="edit_unit" name="unit" type="text" class="mt-1 block w-full" x-model="editingItem.unit" required />
                            </div>
                            <div>
                                <x-input-label for="edit_min_stock" value="Min. Stok" />
                                <x-text-input id="edit_min_stock" name="min_stock" type="number" min="0" class="mt-1 block w-full" x-model="editingItem.min_stock" required />
                            </div>
                        </div>

                        <p class="text-xs text-slate-500 px-3 py-2 rounded-lg bg-slate-50 border border-slate-200">
                            Stok saat ini <span class="font-medium text-slate-700" x-text="editingItem.ready_stock + ' ' + editingItem.unit"></span>.
                            Stok hanya berubah lewat Stok Masuk, Stok Keluar, order, atau <a href="{{ route('stock-opname.index') }}" class="font-medium text-blue-600 hover:text-blue-700">Stok Opname</a>.
                        </p>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="edit_default_unit_price" value="Harga Beli (Rp)" />
                                <x-text-input id="edit_default_unit_price" name="default_unit_price" type="number" min="0" step="1" class="mt-1 block w-full" placeholder="Contoh: 285000" x-model="editingItem.default_unit_price" />
                            </div>
                            <div>
                                <x-input-label for="edit_storage_location" value="Lokasi Simpan" />
                                <x-text-input id="edit_storage_location" name="storage_location" type="text" maxlength="100" class="mt-1 block w-full" placeholder="Contoh: Gudang F&B · Rak A" x-model="editingItem.storage_location" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="edit_notes" value="Catatan (Opsional)" />
                            <x-text-input id="edit_notes" name="notes" type="text" maxlength="255" class="mt-1 block w-full" placeholder="Contoh: simpan di chiller, cek tanggal kedaluwarsa" x-model="editingItem.notes" />
                        </div>

                        <div class="pt-1">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="needs_manual_order" value="1" :checked="editingItem.needs_manual_order" class="rounded border-slate-300 text-blue-600 focus:ring-blue-600">
                                <span class="text-xs font-medium text-slate-700">Tandai sebagai "Harus Diorder" secara manual</span>
                            </label>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <x-secondary-button @click="editModalOpen = false">Batal</x-secondary-button>
                            <x-primary-button>Simpan Perubahan</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Konfirmasi Hapus Barang -->
            <div
                x-show="deleteModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50"
                @keydown.escape.window="deleteModalOpen = false"
            >
                <div
                    @click.outside="deleteModalOpen = false"
                    x-transition
                    class="w-full sm:max-w-sm bg-white rounded-t-xl sm:rounded-xl border border-slate-200 shadow-xl overflow-hidden p-6"
                >
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-rose-50 border border-rose-200 flex items-center justify-center text-rose-600 shrink-0">
                            <x-icon name="warning" class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-semibold text-slate-900">Nonaktifkan Barang?</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                <strong class="text-slate-800" x-text="deletingItem.name"></strong> akan hilang dari daftar dan hitungan stok, tapi riwayat order dan stoknya tetap tersimpan. Bisa diaktifkan lagi kapan saja.
                            </p>
                            <p x-show="deletingItem.ready_stock > 0" class="mt-1.5 text-xs text-amber-700">Stok tersisa <span x-text="deletingItem.ready_stock + ' ' + deletingItem.unit"></span> tidak akan dihitung lagi.</p>
                            <p x-show="deletingItem.hasActiveOrder" class="mt-1.5 text-xs text-rose-700">Barang ini masih punya order aktif. Selesaikan atau batalkan order itu dulu.</p>
                        </div>
                    </div>

                    <form method="POST" :action="deletingItem.actionUrl" class="mt-5 flex items-center justify-end gap-2">
                        @csrf
                        @method('PATCH')
                        <x-secondary-button @click="deleteModalOpen = false">Batal</x-secondary-button>
                        <x-danger-button x-bind:disabled="deletingItem.hasActiveOrder" class="disabled:opacity-50 disabled:cursor-not-allowed">Ya, Nonaktifkan</x-danger-button>
                    </form>
                </div>
            </div>
        @endif

        <x-order-modal />
    </div>
</x-app-layout>

