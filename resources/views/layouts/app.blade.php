@php
    /** @var \App\Models\User|null $user */
    $user = auth()->user();
    $isAdmin = $user?->isAdmin() ?? false;
    $isStaff = $user?->isStaff() ?? false;
    $isManagement = $user?->isManagement() ?? false;
    $userInitials = $user
        ? collect(explode(' ', $user->name))
            ->filter()
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('')
        : 'U';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }} — {{ config('app.name', 'Inventory Monitor') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('inventory.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('inventory.png') }}">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-800 antialiased bg-[#F4F5F8] min-h-screen">
        <div
            x-data="{
                sidebarOpen: false,
                stockMenuOpen: true,
                orderMenuOpen: true,
                search: '',
                liveRefresh: @js($isManagement),
                lastUpdatedKey: @js($lastUpdatedAt?->toIso8601String()),
                reloadPending: false,
                init() {
                    if (!this.liveRefresh) return;
                    setInterval(() => this.checkForUpdates(), 10000);
                    this.$watch('search', (value) => {
                        if (!value && this.reloadPending) window.location.reload();
                    });
                },
                async checkForUpdates() {
                    try {
                        const response = await fetch(@js(route('live.last-updated')), { headers: { Accept: 'application/json' } });
                        if (!response.ok) return;
                        const { last_updated_at } = await response.json();
                        if (last_updated_at === this.lastUpdatedKey) return;
                        if (this.search) {
                            this.reloadPending = true;
                        } else {
                            window.location.reload();
                        }
                    } catch (error) {}
                },
                matchesSearch(text) {
                    if (!this.search.trim()) return true;
                    return String(text).toLowerCase().includes(this.search.trim().toLowerCase());
                }
            }"
            @keydown.escape.window="sidebarOpen = false"
            class="min-h-screen"
        >
            <!-- Mobile Sidebar Backdrop -->
            <div
                x-show="sidebarOpen"
                x-cloak
                x-transition.opacity
                @click="sidebarOpen = false"
                class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-2xs lg:hidden"
                aria-hidden="true"
            ></div>

            <!-- Sidebar ("healthy" Soft Off-White Aesthetic) -->
            <aside
                :class="sidebarOpen ? 'translate-x-0 shadow-2xl' : '-translate-x-full lg:translate-x-0'"
                class="print:hidden fixed inset-y-0 left-0 z-50 w-64 bg-[#F4F5F8] border-r border-slate-200/80 flex flex-col transition-transform duration-200 ease-in-out"
                aria-label="Sidebar Navigasi"
            >
                <!-- Brand Header -->
                <div class="h-16 px-5 flex items-center justify-between gap-3 shrink-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                        <x-application-logo class="w-8 h-8 shrink-0" />
                        <span class="text-base font-bold tracking-tight text-slate-900 truncate">{{ config('app.name', 'Inventory Monitor') }}</span>
                    </a>

                    <span class="hidden lg:inline-flex items-center justify-center w-7 h-7 rounded-lg border border-slate-200/90 bg-white/60 text-slate-400">
                        <x-icon name="grid" class="w-3.5 h-3.5" />
                    </span>

                    <button
                        type="button"
                        @click="sidebarOpen = false"
                        class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700 cursor-pointer"
                        aria-label="Tutup Sidebar"
                    >
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <!-- Navigation Links -->
                <nav class="flex-1 overflow-y-auto px-3.5 py-2 space-y-4">
                    @unless ($isStaff)
                        <div class="space-y-1">
                            <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="grid">Dashboard</x-sidebar-link>
                            <x-sidebar-link :href="route('items.index')" :active="request()->routeIs('items.index')" icon="box">Data Barang</x-sidebar-link>
                            @if ($isAdmin)
                                <x-sidebar-link :href="route('categories.index')" :active="request()->routeIs('categories.*')" icon="tag">Kategori</x-sidebar-link>
                                <x-sidebar-link :href="route('suppliers.index')" :active="request()->routeIs('suppliers.*')" icon="building">Supplier</x-sidebar-link>
                            @endif
                        </div>
                    @endunless

                    <!-- Collapsible Stok Group ("Prescriptions" Tree Style) -->
                    <div class="pt-2 border-t border-slate-200/70">
                        <button
                            type="button"
                            @click="stockMenuOpen = !stockMenuOpen"
                            class="w-full flex items-center justify-between px-3.5 py-2 rounded-full text-[13px] font-semibold text-slate-700 hover:text-slate-900 transition cursor-pointer"
                        >
                            <span class="flex items-center gap-3">
                                <x-icon name="cube" class="w-4 h-4 text-slate-400" />
                                <span>Stok</span>
                            </span>
                            <x-icon name="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150" ::class="stockMenuOpen ? 'rotate-180' : ''" />
                        </button>

                        <div x-show="stockMenuOpen" class="mt-1 ml-5 pl-3 border-l border-slate-200/90 space-y-1">
                            @if ($isAdmin)
                                <x-sidebar-link :href="route('items.stock-in')" :active="request()->routeIs('items.stock-in')" icon="stock-in">Stok Masuk</x-sidebar-link>
                            @endif
                            @if ($isAdmin || $isStaff)
                                <x-sidebar-link :href="route('items.stock-out')" :active="request()->routeIs('items.stock-out')" icon="stock-out">Stok Keluar</x-sidebar-link>
                            @endif
                            @if ($isAdmin)
                                <x-sidebar-link :href="route('stock-opname.index')" :active="request()->routeIs('stock-opname.*')" icon="check-circle">Stok Opname</x-sidebar-link>
                            @endif
                            <x-sidebar-link :href="route('stock-movements.index')" :active="request()->routeIs('stock-movements.*')" icon="clock">Riwayat Stok</x-sidebar-link>
                        </div>
                    </div>

                    <!-- Collapsible Order Group ("Prescriptions" Tree Style) -->
                    <div class="pt-2 border-t border-slate-200/70">
                        <button
                            type="button"
                            @click="orderMenuOpen = !orderMenuOpen"
                            class="w-full flex items-center justify-between px-3.5 py-2 rounded-full text-[13px] font-semibold text-slate-700 hover:text-slate-900 transition cursor-pointer"
                        >
                            <span class="flex items-center gap-3">
                                <x-icon name="bag" class="w-4 h-4 text-slate-400" />
                                <span>Order</span>
                            </span>
                            <x-icon name="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150" ::class="orderMenuOpen ? 'rotate-180' : ''" />
                        </button>

                        <div x-show="orderMenuOpen" class="mt-1 ml-5 pl-3 border-l border-slate-200/90 space-y-1">
                            @if ($isAdmin)
                                <x-sidebar-link :href="route('orders.needs-order')" :active="request()->routeIs('orders.needs-order')" icon="cart" :count="$needsOrderCount">Harus Diorder</x-sidebar-link>
                            @endif
                            <x-sidebar-link :href="route('orders.active')" :active="request()->routeIs('orders.active')" icon="truck" :count="$activeOrdersCount">Sedang Diorder</x-sidebar-link>
                            @unless ($isStaff)
                                <x-sidebar-link :href="route('orders.out-of-stock')" :active="request()->routeIs('orders.out-of-stock')" icon="warning">Stok Habis</x-sidebar-link>
                                <x-sidebar-link :href="route('orders.history')" :active="request()->routeIs('orders.history')" icon="bag">Riwayat Order</x-sidebar-link>
                            @endunless
                        </div>
                    </div>

                    <!-- Admin & Guide Links -->
                    <div class="pt-2 border-t border-slate-200/70 space-y-1">
                        @if ($isAdmin)
                            <x-sidebar-link :href="route('activity-logs.index')" :active="request()->routeIs('activity-logs.*')" icon="chart">Track Record</x-sidebar-link>
                            <x-sidebar-link :href="route('users.index')" :active="request()->routeIs('users.*')" icon="users">Kelola Akun</x-sidebar-link>
                        @endif

                        <a
                            href="{{ route('guide.download') }}"
                            class="group flex items-center gap-3 px-3.5 py-2.5 rounded-full text-[13px] font-medium text-slate-600 hover:text-slate-900 hover:bg-white/60 transition"
                        >
                            <x-icon name="download" class="w-4 h-4 shrink-0 text-slate-400 group-hover:text-slate-600" />
                            <span class="truncate">Unduh Panduan</span>
                            <span class="ms-auto shrink-0 px-1.5 py-0.5 rounded-full bg-white text-[10px] font-semibold text-slate-500 ring-1 ring-slate-200/70">PDF</span>
                        </a>
                    </div>
                </nav>

                <!-- Bottom User Profile Card ("Diana Kemmer" Reference Style) -->
                @if ($user)
                    <div class="p-3.5 shrink-0 border-t border-slate-200/80">
                        <div class="flex items-center justify-between gap-2 px-1.5 py-1">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="relative shrink-0">
                                    <div class="w-9 h-9 rounded-full bg-gradient-to-tr from-slate-800 to-blue-600 text-white flex items-center justify-center text-xs font-bold shadow-xs">
                                        {{ $userInitials }}
                                    </div>
                                    <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-[#F4F5F8]"></span>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-slate-900 truncate">{{ $user->name }}</p>
                                    <p class="text-[11px] text-slate-500 truncate">{{ $isAdmin ? 'Admin' : ($isStaff ? 'Staf' : 'Mode Pantau (Read-Only)') }}</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-0.5 shrink-0">
                                <a
                                    href="{{ route('account.password.edit') }}"
                                    class="p-1.5 rounded-full text-slate-400 hover:text-slate-800 hover:bg-white transition {{ request()->routeIs('account.password.*') ? 'bg-white text-slate-800 shadow-2xs' : '' }}"
                                    title="Ganti kata sandi"
                                    aria-label="Ganti kata sandi"
                                >
                                    <x-icon name="key" class="w-4 h-4" />
                                </a>

                                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="p-1.5 rounded-full text-slate-400 hover:text-rose-600 hover:bg-white transition cursor-pointer"
                                        title="Keluar"
                                        aria-label="Keluar"
                                    >
                                        <x-icon name="logout" class="w-4 h-4" />
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            </aside>

            <!-- Main Content Workspace -->
            <div class="lg:pl-64 print:pl-0 flex flex-col min-h-screen">
                <!-- Seamless Top Header ("Welcome, Diana! | Search | Meta | Pill CTA") -->
                <header class="sticky top-0 z-30 bg-[#F4F5F8]/90 backdrop-blur-md px-4 sm:px-6 lg:px-8 pt-4 pb-3">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                        <!-- Left: Mobile Hamburger + Page Title + Inline Search -->
                        <div class="flex flex-wrap items-center gap-3 sm:gap-5 flex-1">
                            <button
                                type="button"
                                @click="sidebarOpen = true"
                                class="lg:hidden p-2 rounded-full bg-white text-slate-600 hover:text-slate-900 shadow-2xs ring-1 ring-slate-200/70 cursor-pointer shrink-0"
                                aria-label="Buka Menu"
                            >
                                <x-icon name="menu" class="w-5 h-5" />
                            </button>

                            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 shrink-0">
                                {{ $title }}
                            </h1>

                            <div class="print:hidden relative flex-1 min-w-[200px] max-w-xs">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <x-icon name="search" class="w-4 h-4" />
                                </div>
                                <input
                                    type="text"
                                    x-model="search"
                                    placeholder="Cari di halaman ini..."
                                    aria-label="Cari di halaman ini"
                                    class="w-full pl-9 pr-8 py-1.5 text-xs sm:text-sm bg-white/80 hover:bg-white border border-slate-200/80 rounded-full text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15 focus:outline-none shadow-2xs transition"
                                >
                                <button
                                    type="button"
                                    x-show="search.length > 0"
                                    x-cloak
                                    @click="search = ''"
                                    class="absolute inset-y-0 right-1.5 flex items-center px-1.5 text-slate-400 hover:text-slate-600 cursor-pointer"
                                    aria-label="Hapus pencarian"
                                >
                                    <x-icon name="x" class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <!-- Right: Live Last-Updated Indicator + Header Action Pills -->
                        <div class="flex flex-wrap items-center gap-2.5">
                            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/80 border border-slate-200/80 text-xs text-slate-500 shadow-2xs">
                                @if ($isManagement)
                                    <span data-live-refresh class="inline-flex items-center gap-1 me-1 font-semibold text-emerald-700" title="Halaman memuat ulang otomatis saat ada data baru">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        Live
                                    </span>
                                @else
                                    <x-icon name="clock" class="w-3.5 h-3.5 text-slate-400" />
                                @endif
                                <span>Data terakhir diperbarui:</span>
                                @if ($lastUpdatedAt)
                                    <span class="font-semibold text-slate-800">{{ $lastUpdatedAt->translatedFormat('d M Y, H:i') }}</span>
                                    <span class="text-slate-400">({{ $lastUpdatedAt->diffForHumans() }})</span>
                                @else
                                    <span class="font-medium text-slate-700">belum ada pembaruan</span>
                                @endif
                            </div>

                            @isset($actions)
                                <div class="flex flex-wrap items-center gap-2">
                                    {{ $actions }}
                                </div>
                            @endisset
                        </div>
                    </div>
                </header>

                <main class="flex-1 w-full px-4 sm:px-6 lg:px-8 pt-2 pb-8 space-y-5">
                    @if (session('status'))
                        <div
                            x-data="{ show: true }"
                            x-show="show"
                            class="flex items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm shadow-2xs"
                        >
                            <span>{{ session('status') }}</span>
                            <button type="button" @click="show = false" class="text-emerald-600 hover:text-emerald-900 cursor-pointer" aria-label="Tutup">
                                <x-icon name="x" class="w-4 h-4" />
                            </button>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="px-4 py-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm shadow-2xs">
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
