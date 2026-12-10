@php
    /** @var \App\Models\User $user */
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
@endphp

<x-app-layout title="Kategori">
    <div
        x-data="{
            createCategoryModalOpen: false,
            editCategoryModalOpen: false,
            deleteCategoryModalOpen: false,
            editingCategory: {
                id: null,
                code: '',
                name: '',
                description: '',
                actionUrl: ''
            },
            deletingCategory: {
                id: null,
                code: '',
                name: '',
                items_count: 0,
                actionUrl: ''
            },
            openEditCategoryModal(cat) {
                this.editingCategory = { ...cat };
                this.editCategoryModalOpen = true;
            },
            openDeleteCategoryModal(cat) {
                this.deletingCategory = { ...cat };
                this.deleteCategoryModalOpen = true;
            }
        }"
        class="space-y-5"
    >
        <div class="bg-white rounded-3xl shadow-card overflow-hidden">
            @if ($isAdmin)
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <span class="px-3 py-1 rounded-full bg-canvas text-slate-700 text-xs font-bold">
                        {{ $categories->count() }} kategori
                    </span>
                    <button
                        type="button"
                        @click="createCategoryModalOpen = true"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold transition cursor-pointer"
                    >
                        <x-icon name="plus" class="w-4 h-4" />
                        <span>Tambah Kategori Baru</span>
                    </button>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left">
                    <thead class="hidden md:table-header-group bg-canvas/70 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th scope="col" class="px-4 py-2.5 font-medium">Kategori</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Barang</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Harus Diorder</th>
                            <th scope="col" class="px-4 py-2.5 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($categories as $cat)
                            <tr
                                x-show="matchesSearch(@js($cat->code . ' ' . $cat->name . ' ' . ($cat->description ?? '')))"
                                class="block md:table-row p-4 md:p-0 space-y-2 md:space-y-0"
                            >
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle">
                                    <div class="font-medium text-slate-900">{{ $cat->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $cat->code }}</div>
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap text-slate-700">
                                    {{ $cat->items_count }} barang
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    @if ($cat->items_needing_restock_count > 0)
                                        <a href="{{ route('orders.needs-order', ['category' => $cat->id]) }}">
                                            <x-status-badge variant="needs-order">{{ $cat->items_needing_restock_count }} barang</x-status-badge>
                                        </a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    <div class="flex items-center md:justify-end gap-1">
                                        <a
                                            href="{{ route('items.index', ['category' => $cat->id]) }}"
                                            class="me-1 px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-canvas text-slate-700 text-xs font-semibold transition"
                                        >
                                            Lihat Barang
                                        </a>

                                        @if ($isAdmin)
                                            <button
                                                type="button"
                                                @click="openEditCategoryModal({
                                                    id: {{ $cat->id }},
                                                    code: @js($cat->code),
                                                    name: @js($cat->name),
                                                    description: @js($cat->description ?? ''),
                                                    actionUrl: @js(route('categories.update', $cat))
                                                })"
                                                class="w-8 h-8 inline-flex items-center justify-center rounded-full text-slate-400 hover:text-ink hover:bg-canvas transition cursor-pointer"
                                                title="Edit Kategori"
                                                aria-label="Edit Kategori"
                                            >
                                                <x-icon name="edit" class="w-4 h-4" />
                                            </button>

                                            <button
                                                type="button"
                                                @click="openDeleteCategoryModal({
                                                    id: {{ $cat->id }},
                                                    code: @js($cat->code),
                                                    name: @js($cat->name),
                                                    items_count: {{ $cat->items_count }},
                                                    actionUrl: @js(route('categories.destroy', $cat))
                                                })"
                                                class="w-8 h-8 inline-flex items-center justify-center rounded-full text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                                title="Hapus Kategori"
                                                aria-label="Hapus Kategori"
                                            >
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Belum ada kategori.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($isAdmin)
            <!-- Modal Tambah Master Kategori -->
            <div
                x-show="createCategoryModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-ink/40 backdrop-blur-sm"
                @keydown.escape.window="createCategoryModalOpen = false"
            >
                <div
                    @click.outside="createCategoryModalOpen = false"
                    x-transition
                    class="w-full sm:max-w-md bg-white rounded-t-3xl sm:rounded-3xl shadow-float overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-ink">Tambah Master Kategori</h2>
                            <p class="text-xs text-slate-500">Buat kategori baru untuk pengelompokan inventaris hotel.</p>
                        </div>
                        <button type="button" @click="createCategoryModalOpen = false" class="text-slate-400 hover:text-ink hover:bg-canvas rounded-lg p-1.5 cursor-pointer transition">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <form method="POST" action="{{ route('categories.store') }}" class="p-6 space-y-4">
                        @csrf
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <x-input-label for="create_cat_code" value="Kode" />
                                <x-text-input id="create_cat_code" name="code" type="text" maxlength="20" class="mt-1 block w-full uppercase" placeholder="COF" required />
                            </div>
                            <div class="col-span-2">
                                <x-input-label for="create_cat_name" value="Nama Kategori" />
                                <x-text-input id="create_cat_name" name="name" type="text" class="mt-1 block w-full" placeholder="Coffee & Espresso Bar" required />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="create_cat_desc" value="Deskripsi (Opsional)" />
                            <x-text-input id="create_cat_desc" name="description" type="text" class="mt-1 block w-full" placeholder="Biji kopi, house blend, dan bahan utama bar..." />
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <x-secondary-button @click="createCategoryModalOpen = false">Batal</x-secondary-button>
                            <x-primary-button>Simpan Kategori</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Edit Master Kategori -->
            <div
                x-show="editCategoryModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-ink/40 backdrop-blur-sm"
                @keydown.escape.window="editCategoryModalOpen = false"
            >
                <div
                    @click.outside="editCategoryModalOpen = false"
                    x-transition
                    class="w-full sm:max-w-md bg-white rounded-t-3xl sm:rounded-3xl shadow-float overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-ink">Edit Master Kategori</h2>
                            <p class="text-xs text-slate-500" x-text="editingCategory.name"></p>
                        </div>
                        <button type="button" @click="editCategoryModalOpen = false" class="text-slate-400 hover:text-ink hover:bg-canvas rounded-lg p-1.5 cursor-pointer transition">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <form method="POST" :action="editingCategory.actionUrl" class="p-6 space-y-4">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <x-input-label for="edit_cat_code" value="Kode" />
                                <x-text-input id="edit_cat_code" name="code" type="text" maxlength="20" class="mt-1 block w-full uppercase" x-model="editingCategory.code" required />
                            </div>
                            <div class="col-span-2">
                                <x-input-label for="edit_cat_name" value="Nama Kategori" />
                                <x-text-input id="edit_cat_name" name="name" type="text" class="mt-1 block w-full" x-model="editingCategory.name" required />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="edit_cat_desc" value="Deskripsi (Opsional)" />
                            <x-text-input id="edit_cat_desc" name="description" type="text" class="mt-1 block w-full" x-model="editingCategory.description" />
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <x-secondary-button @click="editCategoryModalOpen = false">Batal</x-secondary-button>
                            <x-primary-button>Simpan Perubahan</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Konfirmasi Hapus Master Kategori -->
            <div
                x-show="deleteCategoryModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-ink/40 backdrop-blur-sm"
                @keydown.escape.window="deleteCategoryModalOpen = false"
            >
                <div
                    @click.outside="deleteCategoryModalOpen = false"
                    x-transition
                    class="w-full sm:max-w-sm bg-white rounded-t-3xl sm:rounded-3xl shadow-float overflow-hidden p-6"
                >
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-rose-50 flex items-center justify-center text-rose-600 shrink-0">
                            <x-icon name="warning" class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-ink">Hapus Kategori?</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Kategori <strong class="text-slate-800" x-text="deletingCategory.name"></strong> akan dihapus (barang di dalamnya tetap aman).
                            </p>
                        </div>
                    </div>

                    <form method="POST" :action="deletingCategory.actionUrl" class="mt-5 flex items-center justify-end gap-2">
                        @csrf
                        @method('DELETE')
                        <x-secondary-button @click="deleteCategoryModalOpen = false">Batal</x-secondary-button>
                        <x-danger-button>Ya, Hapus Kategori</x-danger-button>
                    </form>
                </div>
            </div>
        @endif

    </div>
</x-app-layout>

