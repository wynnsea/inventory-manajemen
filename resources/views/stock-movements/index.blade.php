@php
    /** @var \App\Models\User $viewer */
    $viewer = auth()->user();
    $canCorrect = ! $viewer->isManagement();
@endphp

<x-app-layout title="Riwayat Stok">
    <div
        x-data="{
            resolveModalOpen: false,
            resolving: { name: '', quantity: '', canReturn: false, returnable: 0, unit: '', actionUrl: '' },
            resolution: 'mistake',
            openResolveModal(movement) {
                this.resolving = movement;
                this.resolution = 'mistake';
                this.resolveModalOpen = true;
            }
        }"
    >
    <div class="space-y-4">
    @if (isset($wasteSummary) && $wasteSummary['count'] > 0)
        <div class="bg-amber-50/70 rounded-2xl border border-amber-200/80 px-5 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <x-icon name="warning" class="w-4 h-4" />
                </div>
                <div>
                    <p class="text-xs font-bold text-amber-900">Ringkasan Barang Rusak / Kedaluwarsa (Waste)</p>
                    <p class="text-xs text-amber-800/90">
                        Tercatat <strong>{{ $wasteSummary['count'] }} transaksi</strong> dengan total <strong>{{ $wasteSummary['quantity'] }} unit</strong> terbuang (tidak dihitung sebagai pemakaian harian).
                    </p>
                </div>
            </div>
            <div class="sm:text-right shrink-0">
                <span class="text-[11px] uppercase tracking-wider text-amber-700/80 font-semibold block">Estimasi Nilai Kerugian</span>
                <span class="text-sm font-bold text-amber-900">{{ \App\Models\RestockOrder::formatRupiah($wasteSummary['value']) }}</span>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <form method="GET" action="{{ route('stock-movements.index') }}" class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center gap-2.5">
            <select
                name="type"
                aria-label="Filter jenis"
                onchange="this.form.submit()"
                class="w-full sm:w-40 px-3 py-1.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 focus:border-blue-500 focus:outline-none"
            >
                <option value="">Semua Jenis</option>
                <option value="{{ \App\Models\StockMovement::TYPE_IN }}" @selected($selectedType === \App\Models\StockMovement::TYPE_IN)>Stok Masuk</option>
                <option value="{{ \App\Models\StockMovement::TYPE_OUT }}" @selected($selectedType === \App\Models\StockMovement::TYPE_OUT)>Stok Keluar</option>
            </select>

            <select
                name="source"
                aria-label="Filter sumber"
                onchange="this.form.submit()"
                class="w-full sm:w-52 px-3 py-1.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 focus:border-blue-500 focus:outline-none"
            >
                <option value="">Semua Sumber</option>
                <option value="{{ \App\Models\StockMovement::SOURCE_MANUAL }}" @selected(($selectedSource ?? '') === \App\Models\StockMovement::SOURCE_MANUAL)>Pemakaian / Manual</option>
                <option value="{{ \App\Models\StockMovement::SOURCE_ORDER }}" @selected(($selectedSource ?? '') === \App\Models\StockMovement::SOURCE_ORDER)>Masuk dari Order</option>
                <option value="{{ \App\Models\StockMovement::SOURCE_WASTE }}" @selected(($selectedSource ?? '') === \App\Models\StockMovement::SOURCE_WASTE)>Rusak / Kedaluwarsa (Waste)</option>
                <option value="{{ \App\Models\StockMovement::SOURCE_OPNAME }}" @selected(($selectedSource ?? '') === \App\Models\StockMovement::SOURCE_OPNAME)>Penyesuaian Opname</option>
                <option value="{{ \App\Models\StockMovement::SOURCE_RETURN }}" @selected(($selectedSource ?? '') === \App\Models\StockMovement::SOURCE_RETURN)>Pengembalian</option>
                <option value="{{ \App\Models\StockMovement::SOURCE_INITIAL }}" @selected(($selectedSource ?? '') === \App\Models\StockMovement::SOURCE_INITIAL)>Stok Awal</option>
            </select>

            @if ($showsPerson)
                <select
                    name="user"
                    aria-label="Filter orang"
                    onchange="this.form.submit()"
                    class="w-full sm:w-52 px-3 py-1.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 focus:border-blue-500 focus:outline-none"
                >
                    <option value="">Semua Orang</option>
                    @foreach ($people as $person)
                        <option value="{{ $person->id }}" @selected($selectedUserId === $person->id)>{{ $person->name }}</option>
                    @endforeach
                </select>
            @endif
            <a
                href="{{ route('stock-movements.export', request()->only('type', 'source', 'user')) }}"
                class="sm:ms-auto inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium transition"
            >
                <x-icon name="download" class="w-4 h-4" />
                Unduh CSV
            </a>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left">
                <thead class="hidden md:table-header-group bg-slate-50 text-xs font-medium text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-2.5 font-medium">Waktu</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">Barang</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">Jumlah</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">Stok</th>
                        @if ($showsPerson)
                            <th scope="col" class="px-4 py-2.5 font-medium">Oleh</th>
                        @endif
                        <th scope="col" class="px-4 py-2.5 font-medium">Keterangan</th>
                        @if ($canCorrect)
                            <th scope="col" class="px-4 py-2.5 font-medium text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($movements as $movement)
                        @php
                            $isCorrectable = $canCorrect && ! $movement->isVoided() && $movement->restock_order_id === null && $movement->isCorrectableBy($viewer);
                            $returnable = $movement->isIn() ? 0 : $movement->quantity - (int) $movement->returned_total;
                        @endphp
                        <tr
                            x-show="matchesSearch(@js($movement->item_name . ' ' . $movement->user_name . ' ' . ($movement->note ?? '')))"
                            @class(['block md:table-row p-4 md:p-0 space-y-1.5 md:space-y-0', 'opacity-60' => $movement->isVoided()])
                        >
                            <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                <div class="text-slate-900">{{ $movement->created_at?->translatedFormat('d M Y, H:i') }}</div>
                                <div class="text-xs text-slate-500">{{ $movement->created_at?->diffForHumans() }}</div>
                            </td>

                            <td class="block md:table-cell md:px-4 md:py-3 align-middle">
                                <div @class(['font-medium text-slate-900', 'line-through' => $movement->isVoided()])>{{ $movement->item_name }}</div>
                                @if ($movement->isVoided())
                                    <div class="mt-1">
                                        <x-status-badge variant="cancelled">Dibatalkan</x-status-badge>
                                    </div>
                                    <div class="mt-0.5 text-xs text-slate-500">
                                        {{ $movement->void_reason }}{{ $movement->voidedBy ? ' · oleh ' . $movement->voidedBy->name : '' }}
                                    </div>
                                @endif
                            </td>

                            <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                <div class="font-medium {{ $movement->isIn() ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $movement->isIn() ? '+' : '-' }}{{ $movement->quantity }} {{ $movement->unit }}
                                </div>
                                <div class="text-xs text-slate-500">
                                    {{ $movement->sourceLabel() }}
                                </div>
                            </td>

                            <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap text-slate-600">
                                <span class="md:hidden text-xs text-slate-500">Stok</span>
                                {{ $movement->stock_before }} &rarr; {{ $movement->stock_after }}
                            </td>

                            @if ($showsPerson)
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap text-slate-700">
                                    <span class="md:hidden text-xs text-slate-500">Oleh</span>
                                    {{ $movement->user_name }}
                                </td>
                            @endif

                            <td class="block md:table-cell md:px-4 md:py-3 align-middle text-slate-600">
                                <span class="md:hidden text-xs text-slate-500">Keterangan</span>
                                {{ $movement->note ?? '-' }}
                                @if ($movement->expires_at)
                                    @php $expiryDays = $movement->daysUntilExpiry(); @endphp
                                    <div class="text-xs {{ $expiryDays <= 7 ? 'text-amber-700' : 'text-slate-400' }}">Kedaluwarsa {{ $movement->expires_at->translatedFormat('d M Y') }}</div>
                                @endif
                                @if ($movement->unit_price !== null)
                                    <div class="text-xs text-slate-400">@ <x-rupiah :amount="$movement->unit_price" /></div>
                                @endif
                            </td>

                            @if ($canCorrect)
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle md:text-right whitespace-nowrap">
                                    @if ($isCorrectable)
                                        <button
                                            type="button"
                                            @click="openResolveModal({
                                                name: @js($movement->item_name),
                                                quantity: @js(($movement->isIn() ? '+' : '-') . $movement->quantity . ' ' . $movement->unit),
                                                canReturn: @js(! $movement->isIn() && $returnable > 0),
                                                returnable: {{ max(0, $returnable) }},
                                                unit: @js($movement->unit),
                                                actionUrl: @js(route('stock-movements.resolve', $movement))
                                            })"
                                            class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-rose-50 hover:text-rose-700 text-slate-600 text-xs font-medium transition cursor-pointer"
                                        >
                                            Batalkan
                                        </button>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($showsPerson ? 6 : 5) + ($canCorrect ? 1 : 0) }}" class="px-4 py-10 text-center text-sm text-slate-500">
                                Belum ada riwayat stok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($movements->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">
                {{ $movements->links() }}
            </div>
        @endif
    </div>
    </div>

    @if ($canCorrect)
        <div
            x-show="resolveModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50"
            @keydown.escape.window="resolveModalOpen = false"
        >
            <div
                @click.outside="resolveModalOpen = false"
                x-transition
                class="w-full sm:max-w-md bg-white rounded-t-xl sm:rounded-xl border border-slate-200 shadow-xl max-h-[92vh] overflow-y-auto"
            >
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-slate-900">Batalkan Catatan Stok</h2>
                        <p class="text-xs text-slate-500"><span x-text="resolving.name"></span> · <span x-text="resolving.quantity"></span></p>
                    </div>
                    <button type="button" @click="resolveModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer" aria-label="Tutup">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <form method="POST" :action="resolving.actionUrl" class="p-6 space-y-4">
                    @csrf
                    @method('PATCH')

                    <fieldset class="space-y-2">
                        <legend class="mb-2 text-sm font-medium text-slate-700">Apa yang terjadi?</legend>
                        <label class="flex gap-3 p-3 rounded-lg border cursor-pointer transition" :class="resolution === 'mistake' ? 'border-blue-500 bg-blue-50/60' : 'border-slate-200 hover:bg-slate-50'">
                            <input type="radio" value="mistake" x-model="resolution" class="mt-0.5 text-blue-600 focus:ring-blue-600">
                            <span>
                                <span class="block text-sm font-medium text-slate-900">Salah input / tidak sengaja</span>
                                <span class="block text-xs text-slate-500">Stok dikembalikan seperti sebelum dicatat. Catatannya dicoret dan tidak dihitung.</span>
                            </span>
                        </label>
                        <label class="flex gap-3 p-3 rounded-lg border cursor-pointer transition" :class="resolution === 'returned' ? 'border-blue-500 bg-blue-50/60' : 'border-slate-200 hover:bg-slate-50'" x-show="resolving.canReturn">
                            <input type="radio" value="returned" x-model="resolution" class="mt-0.5 text-blue-600 focus:ring-blue-600">
                            <span>
                                <span class="block text-sm font-medium text-slate-900">Barang dikembalikan</span>
                                <span class="block text-xs text-slate-500">Barangnya memang sempat diambil lalu dikembalikan. Dicatat sebagai stok masuk (pengembalian), bisa sebagian.</span>
                            </span>
                        </label>
                    </fieldset>

                    <div x-show="resolution === 'returned'">
                        <x-input-label for="returned_quantity" value="Jumlah dikembalikan" />
                        <div class="relative mt-1">
                            <x-text-input
                                id="returned_quantity"
                                name="returned_quantity"
                                type="number"
                                min="1"
                                x-bind:max="resolving.returnable"
                                x-bind:disabled="resolution !== 'returned'"
                                x-bind:value="resolving.returnable"
                                class="block w-full pr-16"
                            />
                            <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-400" x-text="resolving.unit"></span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Maksimal <span x-text="resolving.returnable"></span> <span x-text="resolving.unit"></span>.</p>
                    </div>

                    <div>
                        <x-input-label for="resolve_note" value="Keterangan (Opsional)" />
                        <x-text-input id="resolve_note" name="note" type="text" maxlength="100" class="mt-1 block w-full" placeholder="Contoh: salah pilih barang" />
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <x-secondary-button @click="resolveModalOpen = false">Kembali</x-secondary-button>
                        <x-primary-button>Simpan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    @endif
    </div>
</x-app-layout>
