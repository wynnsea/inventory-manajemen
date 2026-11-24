<x-app-layout title="Track Record">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <!-- Card Header & Admin/Action Filters -->
        <div class="px-5 py-4 border-b border-slate-100">
            <form method="GET" action="{{ route('activity-logs.index') }}" class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                <select
                    name="user"
                    aria-label="Filter berdasarkan Admin"
                    onchange="this.form.submit()"
                    class="w-full sm:w-52 px-3 py-1.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 focus:border-blue-600 focus:outline-none"
                >
                    <option value="">Semua Admin Bertugas</option>
                    @foreach ($actors as $actor)
                        <option value="{{ $actor->id }}" @selected($selectedUserId === $actor->id)>
                            {{ $actor->name }}
                        </option>
                    @endforeach
                </select>

                <select
                    name="action"
                    aria-label="Filter berdasarkan Jenis Aksi"
                    onchange="this.form.submit()"
                    class="w-full sm:w-56 px-3 py-1.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 focus:border-blue-600 focus:outline-none"
                >
                    <option value="">Semua Jenis Aksi</option>
                    @foreach (($availableActions ?? collect()) as $actionKey => $actionLabel)
                        <option value="{{ $actionKey }}" @selected(($selectedAction ?? null) === $actionKey)>
                            {{ $actionLabel }}
                        </option>
                    @endforeach
                </select>

                @if ($selectedUserId || ($selectedAction ?? null))
                    <a href="{{ route('activity-logs.index') }}" class="self-center text-xs font-medium text-blue-600 hover:text-blue-700">Hapus filter</a>
                @endif

                <a
                    href="{{ route('activity-logs.export', request()->only('user', 'action')) }}"
                    class="sm:ms-auto inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium transition"
                >
                    <x-icon name="download" class="w-4 h-4" />
                    Unduh CSV
                </a>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left">
                <thead class="hidden md:table-header-group bg-slate-50 text-xs font-medium text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-2.5">Waktu</th>
                        <th scope="col" class="px-4 py-3.5">Admin Bertugas</th>
                        <th scope="col" class="px-4 py-3.5">Jenis Aksi</th>
                        <th scope="col" class="px-4 py-3.5">Nama Barang</th>
                        <th scope="col" class="px-4 py-3.5">Perubahan Stok</th>
                        <th scope="col" class="px-4 py-2.5">Keterangan Aktivitas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white text-sm">
                    @forelse ($logs as $log)
                        @php
                            $actorName = $log->user?->name ?? 'Admin';
                            $badgeClasses = match ($log->action) {
                                \App\Models\ActivityLog::ACTION_CREATE_ITEM,
                                \App\Models\ActivityLog::ACTION_RESTORE_ITEM,
                                \App\Models\ActivityLog::ACTION_STOCK_IN,
                                \App\Models\ActivityLog::ACTION_RETURN_STOCK,
                                \App\Models\ActivityLog::ACTION_RECEIVE_ORDER,
                                \App\Models\ActivityLog::ACTION_CREATE_CATEGORY,
                                \App\Models\ActivityLog::ACTION_CREATE_SUPPLIER,
                                \App\Models\ActivityLog::ACTION_CREATE_USER => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                \App\Models\ActivityLog::ACTION_CREATE_ORDER,
                                \App\Models\ActivityLog::ACTION_RESCHEDULE_ORDER,
                                \App\Models\ActivityLog::ACTION_STOCK_OPNAME => 'bg-blue-50 text-blue-700 border-blue-200',
                                \App\Models\ActivityLog::ACTION_FLAG_ORDER,
                                \App\Models\ActivityLog::ACTION_TAKE_STOCK,
                                \App\Models\ActivityLog::ACTION_CLEAR_EXPIRY => 'bg-amber-50 text-amber-700 border-amber-200',
                                \App\Models\ActivityLog::ACTION_WASTE_STOCK,
                                \App\Models\ActivityLog::ACTION_DELETE_ITEM,
                                \App\Models\ActivityLog::ACTION_ARCHIVE_ITEM,
                                \App\Models\ActivityLog::ACTION_CANCEL_ORDER,
                                \App\Models\ActivityLog::ACTION_REMOVE_ORDER,
                                \App\Models\ActivityLog::ACTION_REVERT_RECEIPT,
                                \App\Models\ActivityLog::ACTION_VOID_MOVEMENT,
                                \App\Models\ActivityLog::ACTION_DELETE_CATEGORY,
                                \App\Models\ActivityLog::ACTION_DELETE_SUPPLIER,
                                \App\Models\ActivityLog::ACTION_DELETE_USER => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <tr
                            x-show="matchesSearch(@js($log->item_name . ' ' . $log->description . ' ' . $actorName))"
                            class="block md:table-row p-4 md:p-0 space-y-2 md:space-y-0"
                        >
                            <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                <div class="flex items-center justify-between md:block">
                                    <span class="text-xs font-medium text-slate-900">
                                        {{ $log->created_at?->diffForHumans() }}
                                    </span>
                                    <div class="text-[11px] text-slate-400">
                                        {{ $log->created_at?->translatedFormat('d M Y, H:i') }} WIB
                                    </div>
                                </div>
                            </td>

                            <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                <span class="text-sm text-slate-700">{{ $actorName }}</span>
                            </td>

                            <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-medium border {{ $badgeClasses }}">
                                    {{ $log->actionLabel() }}
                                </span>
                            </td>

                            <td class="block md:table-cell md:px-4 md:py-3 align-middle font-medium text-slate-900">
                                {{ $log->item_name }}
                            </td>

                            <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                @if ($log->stock_before !== null && $log->stock_after !== null && $log->stock_before !== $log->stock_after)
                                    <span class="inline-flex items-center gap-1 text-xs font-medium">
                                        <span class="text-slate-500">{{ $log->stock_before }}</span>
                                        <span class="text-slate-400">&rarr;</span>
                                        <span class="{{ $log->stock_after > $log->stock_before ? 'text-emerald-600' : 'text-rose-600' }}">
                                            {{ $log->stock_after }}
                                        </span>
                                    </span>
                                @elseif ($log->stock_after !== null)
                                    <span class="text-xs text-slate-500">Stok: {{ $log->stock_after }}</span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>

                            <td class="block md:table-cell md:px-4 md:py-3 align-middle text-xs text-slate-600">
                                {{ $log->description }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500">
                                Belum ada riwayat aktivitas admin yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="px-6 py-4 border-t border-slate-100">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</x-app-layout>

