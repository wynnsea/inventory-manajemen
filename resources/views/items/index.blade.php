@php
    /** @var \App\Models\User $user */
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $todayDate = now()->toDateString();
    $selectClass = 'mt-1 block w-full border border-slate-200 bg-white text-slate-900 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none rounded-xl shadow-2xs px-3.5 py-2.5 text-sm';
@endphp

<x-app-layout title="Data Barang">
    <div
        x-data="{
            categoryFilter: @js((string) request('category', 'all')),
            createModalOpen: false,
            editModalOpen: false,
            deleteModalOpen: false,
            orderModalOpen: false,
            editingItem: { category_id: '', name: '', unit: 'pcs', ready_stock: 0, min_stock: 5, needs_manual_order: false, actionUrl: '' },
            deletingItem: { name: '', actionUrl: '' },
            orderingItem: { id: null, name: '', unit: '', ready_stock: 0, min_stock: 5, qty_ordered: 10, unit_price: '', order_date: @js($todayDate), actionUrl: '' },
            openEditModal(item) {
                this.editingItem = { ...item, category_id: item.category_id ? String(item.category_id) : '' };
                this.editModalOpen = true;
            },
            openDeleteModal(item) {
                this.deletingItem = item;
                this.deleteModalOpen = true;
            },
            openOrderModal(item) {
                this.orderingItem = { ...item, qty_ordered: item.suggested_qty, unit_price: '', order_date: @js($todayDate) };
                this.orderModalOpen = true;
            },
            matchesItem(name, categoryId) {
                const matchesCat = this.categoryFilter === 'all' || String(categoryId) === String(this.categoryFilter);
                return matchesCat && this.matchesSearch(name);
            }
        }"
        class="space-y-5"
    >
        <div class="bg-white rounded-3xl shadow-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="px-3 py-1 rounded-full bg-canvas text-slate-700 text-xs font-bold">{{ $items->count() }} barang</span>
                    <x-category-filter :categories="$categories" />
                </div>

                @if ($isAdmin)
                    <button
                        type="button"
                        @click="createModalOpen = true"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold shadow-2xs transition cursor-pointer"
                    >
                        <x-icon name="plus" class="w-4 h-4" />
                        <span>Tambah Barang Baru</span>
                    </button>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left">
                    <thead class="hidden md:table-header-group bg-canvas/70 text-[11px] font-bold uppercase tracking-wider text-slate-400">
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
                            @endphp
                            <tr
                                x-show="matchesItem(@js($item->name . ' ' . $categoryName), @js($item->category_id ?? ''))"
                                class="block md:table-row p-4 md:p-0 hover:bg-canvas/50 transition space-y-2 md:space-y-0"
                            >
                                <td class="block md:table-cell md:px-5 md:py-3.5 align-middle">
                                    <div class="font-semibold text-slate-900">{{ $item->name }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5">{{ $categoryName }} · min. {{ $item->min_stock }} {{ $item->unit }}</div>
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3.5 align-middle whitespace-nowrap">
                                    <span class="font-semibold {{ $item->isOutOfStock() ? 'text-rose-700' : 'text-slate-900' }}">{{ $item->ready_stock }}</span>
                                    <span class="text-xs text-slate-500">{{ $item->unit }}</span>
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3.5 align-middle whitespace-nowrap">
                                    @if ($item->hasActiveOrder())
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

                                @if ($isAdmin)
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
                                                        suggested_qty: {{ $item->suggestedOrderQty() }},
                                                        actionUrl: @js(route('items.restock-orders.store', $item))
                                                    })"
                                                    class="me-1 px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-canvas text-slate-700 text-xs font-semibold transition cursor-pointer"
                                                >
                                                    Order
                                                </button>
                                            @endunless

                                            <form method="POST" action="{{ route('items.toggle-manual-order', $item) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="w-8 h-8 inline-flex items-center justify-center rounded-full transition cursor-pointer {{ $item->needs_manual_order ? 'text-amber-600 bg-amber-50 hover:bg-amber-100' : 'text-slate-400 hover:text-ink hover:bg-canvas' }}"
                                                    title="{{ $item->needs_manual_order ? 'Cabut tanda Harus Diorder' : 'Tandai Harus Diorder' }}"
                                                    aria-label="{{ $item->needs_manual_order ? 'Cabut tanda Harus Diorder' : 'Tandai Harus Diorder' }}"
                                                >
                                                    <x-icon name="flag" class="w-4 h-4" />
                                                </button>
                                            </form>

                                            <button
                                                type="button"
                                                @click="openEditModal({
                                                    category_id: @js($item->category_id ?? ''),
                                                    name: @js($item->name),
                                                    unit: @js($item->unit),
                                                    ready_stock: {{ $item->ready_stock }},
                                                    min_stock: {{ $item->min_stock }},
                                                    needs_manual_order: @js($item->needs_manual_order),
                                                    actionUrl: @js(route('items.update', $item))
                                                })"
                                                class="w-8 h-8 inline-flex items-center justify-center rounded-full text-slate-400 hover:text-ink hover:bg-canvas transition cursor-pointer"
                                                title="Edit Barang"
                                                aria-label="Edit Barang"
                                            >
                                                <x-icon name="edit" class="w-4 h-4" />
                                            </button>

                                            <button
                                                type="button"
                                                @click="openDeleteModal({ name: @js($item->name), actionUrl: @js(route('items.destroy', $item)) })"
                                                class="w-8 h-8 inline-flex items-center justify-center rounded-full text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                                title="Hapus Barang"
                                                aria-label="Hapus Barang"
                                            >
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isAdmin ? 5 : 4 }}" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada barang.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($isAdmin)
            <!-- Modal Tambah Barang -->
            <div
                x-show="createModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-ink/40 backdrop-blur-sm"
                @keydown.escape.window="createModalOpen = false"
            >
                <div
                    @click.outside="createModalOpen = false"
                    x-transition
                    class="w-full sm:max-w-md bg-white rounded-t-3xl sm:rounded-3xl shadow-float max-h-[92vh] overflow-y-auto"
                >
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="text-base font-bold text-ink">Tambah Barang Baru</h2>
                        <button type="button" @click="createModalOpen = false" class="text-slate-400 hover:text-ink hover:bg-canvas rounded-lg p-1.5 cursor-pointer transition" aria-label="Tutup">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <form method="POST" action="{{ route('items.store') }}" class="p-6 space-y-4">
                        @csrf
                        <div>
                            <x-input-label for="create_name" value="Nama Barang" />
                            <x-text-input id="create_name" name="name" type="text" class="mt-1 block w-full" placeholder="Contoh: House Blend Arabika (1 Kg)" required />
                        </div>

                        <div>
                            <x-input-label for="create_category_id" value="Kategori" />
                            <select id="create_category_id" name="category_id" class="{{ $selectClass }}">
                                <option value="">-- Tanpa Kategori --</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <x-input-label for="create_unit" value="Satuan" />
                                <x-text-input id="create_unit" name="unit" type="text" class="mt-1 block w-full" value="pack" required />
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

                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="needs_manual_order" value="1" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            <span class="text-xs font-medium text-slate-700">Tandai langsung sebagai "Harus Diorder"</span>
                        </label>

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
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-ink/40 backdrop-blur-sm"
                @keydown.escape.window="editModalOpen = false"
            >
                <div
                    @click.outside="editModalOpen = false"
                    x-transition
                    class="w-full sm:max-w-md bg-white rounded-t-3xl sm:rounded-3xl shadow-float max-h-[92vh] overflow-y-auto"
                >
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-ink">Edit Detail Barang</h2>
                            <p class="text-xs text-slate-500" x-text="editingItem.name"></p>
                        </div>
                        <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-ink hover:bg-canvas rounded-lg p-1.5 cursor-pointer transition" aria-label="Tutup">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <form method="POST" :action="editingItem.actionUrl" class="p-6 space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <x-input-label for="edit_name" value="Nama Barang" />
                            <x-text-input id="edit_name" name="name" type="text" class="mt-1 block w-full" x-model="editingItem.name" required />
                        </div>

                        <div>
                            <x-input-label for="edit_category_id" value="Kategori" />
                            <select id="edit_category_id" name="category_id" x-model="editingItem.category_id" class="{{ $selectClass }}">
                                <option value="">-- Tanpa Kategori --</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <x-input-label for="edit_unit" value="Satuan" />
                                <x-text-input id="edit_unit" name="unit" type="text" class="mt-1 block w-full" x-model="editingItem.unit" required />
                            </div>
                            <div>
                                <x-input-label for="edit_ready_stock" value="Stok" />
                                <x-text-input id="edit_ready_stock" name="ready_stock" type="number" min="0" class="mt-1 block w-full" x-model="editingItem.ready_stock" required />
                            </div>
                            <div>
                                <x-input-label for="edit_min_stock" value="Min. Stok" />
                                <x-text-input id="edit_min_stock" name="min_stock" type="number" min="0" class="mt-1 block w-full" x-model="editingItem.min_stock" required />
                            </div>
                        </div>

                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="needs_manual_order" value="1" :checked="editingItem.needs_manual_order" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            <span class="text-xs font-medium text-slate-700">Tandai sebagai "Harus Diorder"</span>
                        </label>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <x-secondary-button @click="editModalOpen = false">Batal</x-secondary-button>
                            <x-primary-button>Simpan Perubahan</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Hapus Barang -->
            <div
                x-show="deleteModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-ink/40 backdrop-blur-sm"
                @keydown.escape.window="deleteModalOpen = false"
            >
                <div
                    @click.outside="deleteModalOpen = false"
                    x-transition
                    class="w-full sm:max-w-sm bg-white rounded-t-3xl sm:rounded-3xl shadow-float p-6"
                >
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-rose-50 flex items-center justify-center text-rose-600 shrink-0">
                            <x-icon name="warning" class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-ink">Hapus Barang?</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                <strong class="text-slate-800" x-text="deletingItem.name"></strong> beserta riwayat ordernya akan dihapus permanen.
                            </p>
                        </div>
                    </div>

                    <form method="POST" :action="deletingItem.actionUrl" class="mt-5 flex items-center justify-end gap-2">
                        @csrf
                        @method('DELETE')
                        <x-secondary-button @click="deleteModalOpen = false">Batal</x-secondary-button>
                        <x-danger-button>Ya, Hapus</x-danger-button>
                    </form>
                </div>
            </div>
        @endif

        <x-order-modal />
    </div>
</x-app-layout>
