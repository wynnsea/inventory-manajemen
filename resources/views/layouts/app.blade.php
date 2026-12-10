@php
    /** @var \App\Models\User|null $user */
    $user = auth()->user();
    $isAdmin = $user?->isAdmin() ?? false;
    $isManagement = $user?->isManagement() ?? false;
    $userInitials = $user
        ? collect(explode(' ', $user->name))
            ->filter()
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('')
        : 'U';
    $alertUrl = $isAdmin ? route('orders.needs-order') : route('orders.out-of-stock');
    $alertLabel = $isAdmin ? 'Barang harus diorder' : 'Barang stok habis';
    $hasAlert = $isAdmin ? $needsOrderCount > 0 : false;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-sidebar="collapsed">
    <head>
        <script>
            if (localStorage.getItem('sidebarExpanded') === '1') {
                document.documentElement.dataset.sidebar = 'expanded';
            }
        </script>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }} — {{ config('app.name', 'Inventory Monitor') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('logo.svg') }}">
        <link rel="apple-touch-icon" href="{{ asset('logo.png') }}">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-ink antialiased bg-canvas min-h-screen">
        <div
            x-data="{
                sidebarOpen: false,
                sidebarExpanded: localStorage.getItem('sidebarExpanded') === '1',
                profileOpen: false,
                search: '',
                liveRefresh: @js($isManagement),
                lastUpdatedKey: @js($lastUpdatedAt?->toIso8601String()),
                reloadPending: false,
                init() {
                    this.$watch('sidebarExpanded', (value) => {
                        localStorage.setItem('sidebarExpanded', value ? '1' : '0');
                        document.documentElement.dataset.sidebar = value ? 'expanded' : 'collapsed';
                    });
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
            @keydown.escape.window="sidebarOpen = false; profileOpen = false"
            class="min-h-screen"
        >
            <!-- Mobile Sidebar Backdrop -->
            <div
                x-show="sidebarOpen"
                x-cloak
                x-transition.opacity
                @click="sidebarOpen = false"
                class="fixed inset-0 z-40 bg-ink/40 backdrop-blur-sm lg:hidden"
                aria-hidden="true"
            ></div>

            <!-- Sidebar: icon rail on desktop (expandable), drawer on mobile -->
            <aside
                :class="{ '-translate-x-full': !sidebarOpen, 'translate-x-0 shadow-2xl': sidebarOpen }"
                class="print:hidden fixed inset-y-0 left-0 z-50 w-64 lg:sidebar-collapsed:w-[84px] -translate-x-full lg:translate-x-0 bg-white flex flex-col transition-[width,translate] duration-200 ease-in-out"
                aria-label="Sidebar Navigasi"
            >
                <!-- Brand -->
                <div class="h-20 px-5 lg:sidebar-collapsed:px-0 flex items-center justify-between lg:sidebar-collapsed:justify-center gap-2 shrink-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                        <x-application-logo class="w-10 h-10" />
                        <span class="min-w-0 lg:sidebar-collapsed:hidden">
                            <span class="block text-sm font-bold tracking-tight text-ink truncate">{{ config('app.name', 'Inventory Monitor') }}</span>
                            <span class="block text-[11px] font-medium text-slate-400 truncate">Hotel Inventory</span>
                        </span>
                    </a>

                    <button
                        type="button"
                        @click="sidebarExpanded = !sidebarExpanded"
                        class="hidden lg:flex items-center justify-center w-6 h-6 rounded-md text-slate-400 hover:text-ink hover:bg-canvas cursor-pointer transition lg:sidebar-collapsed:absolute lg:sidebar-collapsed:top-7 lg:sidebar-collapsed:-right-3 lg:sidebar-collapsed:bg-white lg:sidebar-collapsed:shadow-card lg:sidebar-collapsed:rounded-full"
                        :aria-label="sidebarExpanded ? 'Ciutkan Sidebar' : 'Lebarkan Sidebar'"
                        :title="sidebarExpanded ? 'Ciutkan Sidebar' : 'Lebarkan Sidebar'"
                    >
                        <x-icon name="chevrons-left" class="w-3.5 h-3.5 lg:sidebar-collapsed:hidden" />
                        <x-icon name="chevrons-right" class="w-3.5 h-3.5 hidden lg:sidebar-collapsed:block" />
                    </button>

                    <button
                        type="button"
                        @click="sidebarOpen = false"
                        class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-ink cursor-pointer"
                        aria-label="Tutup Sidebar"
                    >
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <!-- Navigation -->
                <nav class="flex-1 overflow-y-auto px-4 lg:sidebar-collapsed:px-0 py-3 space-y-5">
                    <div class="space-y-1.5">
                        <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="grid">Dashboard</x-sidebar-link>
                        <x-sidebar-link :href="route('items.index')" :active="request()->routeIs('items.index')" icon="box">Data Barang</x-sidebar-link>
                        @if ($isAdmin)
                            <x-sidebar-link :href="route('categories.index')" :active="request()->routeIs('categories.*')" icon="tag">Kategori</x-sidebar-link>
                        @endif
                    </div>

                    @if ($isAdmin)
                        <div class="space-y-1.5">
                            <p class="px-3.5 pb-0.5 text-[10px] font-bold uppercase tracking-widest text-slate-300 lg:sidebar-collapsed:hidden">Stok</p>
                            <div class="hidden lg:sidebar-collapsed:block mx-auto w-6 border-t border-slate-200"></div>
                            <x-sidebar-link :href="route('items.stock-in')" :active="request()->routeIs('items.stock-in')" icon="stock-in">Stok Masuk</x-sidebar-link>
                            <x-sidebar-link :href="route('items.stock-out')" :active="request()->routeIs('items.stock-out')" icon="stock-out">Stok Keluar</x-sidebar-link>
                        </div>
                    @endif

                    <div class="space-y-1.5">
                        <p class="px-3.5 pb-0.5 text-[10px] font-bold uppercase tracking-widest text-slate-300 lg:sidebar-collapsed:hidden">Order</p>
                        <div class="hidden lg:sidebar-collapsed:block mx-auto w-6 border-t border-slate-200"></div>
                        @if ($isAdmin)
                            <x-sidebar-link :href="route('orders.needs-order')" :active="request()->routeIs('orders.needs-order')" icon="cart" :count="$needsOrderCount">Harus Diorder</x-sidebar-link>
                        @endif
                        <x-sidebar-link :href="route('orders.active')" :active="request()->routeIs('orders.active')" icon="truck" :count="$activeOrdersCount">Sedang Diorder</x-sidebar-link>
                        <x-sidebar-link :href="route('orders.out-of-stock')" :active="request()->routeIs('orders.out-of-stock')" icon="warning">Stok Habis</x-sidebar-link>
                        <x-sidebar-link :href="route('orders.history')" :active="request()->routeIs('orders.history')" icon="bag">Riwayat Order</x-sidebar-link>
                    </div>

                    @if ($isAdmin)
                        <div class="space-y-1.5">
                            <p class="px-3.5 pb-0.5 text-[10px] font-bold uppercase tracking-widest text-slate-300 lg:sidebar-collapsed:hidden">Pengaturan</p>
                            <div class="hidden lg:sidebar-collapsed:block mx-auto w-6 border-t border-slate-200"></div>
                            <x-sidebar-link :href="route('users.index')" :active="request()->routeIs('users.*')" icon="users">Kelola Akun</x-sidebar-link>
                        </div>
                    @endif
                </nav>

                <!-- Bottom: guide + logout -->
                <div class="p-4 lg:sidebar-collapsed:px-0 shrink-0 space-y-2">
                    <a
                        href="{{ route('guide.download') }}"
                        class="block p-4 rounded-2xl bg-gradient-to-br from-brand-50 to-canvas hover:from-brand-100 transition lg:sidebar-collapsed:hidden"
                    >
                        <span class="w-9 h-9 rounded-xl bg-white text-brand-600 shadow-2xs flex items-center justify-center">
                            <x-icon name="book" class="w-[18px] h-[18px]" />
                        </span>
                        <span class="mt-3 block text-sm font-bold text-ink">Panduan Pengguna</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Cara pakai aplikasi, langkah demi langkah.</span>
                        <span class="mt-3 inline-flex items-center gap-1 text-xs font-bold text-brand-600">
                            Unduh PDF <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </span>
                    </a>
                    <a
                        href="{{ route('guide.download') }}"
                        title="Unduh Panduan (PDF)"
                        aria-label="Unduh Panduan (PDF)"
                        class="hidden lg:sidebar-collapsed:flex items-center justify-center w-11 h-11 mx-auto rounded-xl text-slate-400 hover:text-ink hover:bg-canvas transition"
                    >
                        <x-icon name="book" class="w-5 h-5" />
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            title="Keluar"
                            class="w-full lg:sidebar-collapsed:w-11 lg:sidebar-collapsed:mx-auto h-11 px-3.5 lg:sidebar-collapsed:px-0 flex items-center lg:sidebar-collapsed:justify-center gap-3 rounded-xl text-[13px] font-medium text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                        >
                            <x-icon name="logout" class="w-5 h-5" />
                            <span class="lg:sidebar-collapsed:hidden">Keluar</span>
                        </button>
                    </form>
                </div>
            </aside>

            <!-- Main Workspace -->
            <div class="lg:pl-64 lg:sidebar-collapsed:pl-[84px] print:pl-0 flex flex-col min-h-screen transition-[padding] duration-200">
                <!-- Top Bar -->
                <header class="print:hidden sticky top-0 z-30 bg-canvas/85 backdrop-blur-md px-4 sm:px-6 lg:px-8 py-4">
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            class="lg:hidden w-10 h-10 flex items-center justify-center rounded-full bg-white text-slate-600 hover:text-ink shadow-card cursor-pointer shrink-0"
                            aria-label="Buka Menu"
                        >
                            <x-icon name="menu" class="w-5 h-5" />
                        </button>

                        <div class="relative flex-1 max-w-xs">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                                <x-icon name="search" class="w-4 h-4" />
                            </div>
                            <input
                                type="text"
                                x-model="search"
                                placeholder="Cari di halaman ini..."
                                aria-label="Cari di halaman ini"
                                class="w-full h-10 pl-10 pr-9 text-sm bg-white border border-transparent rounded-full text-ink placeholder:text-slate-400 shadow-card focus:border-brand-300 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition"
                            >
                            <button
                                type="button"
                                x-show="search.length > 0"
                                x-cloak
                                @click="search = ''"
                                class="absolute inset-y-0 right-2 flex items-center px-1.5 text-slate-400 hover:text-slate-600 cursor-pointer"
                                aria-label="Hapus pencarian"
                            >
                                <x-icon name="x" class="w-4 h-4" />
                            </button>
                        </div>

                        <span class="hidden md:inline text-sm font-semibold text-brand-600 whitespace-nowrap">
                            Hari ini, {{ now()->translatedFormat('D, d M') }}
                        </span>

                        <div class="ms-auto flex items-center gap-2 sm:gap-2.5">
                            @if ($isAdmin)
                                <a
                                    href="{{ route('users.index') }}"
                                    class="hidden sm:flex w-10 h-10 items-center justify-center rounded-full bg-white text-slate-500 hover:text-ink shadow-card transition"
                                    title="Kelola Akun"
                                    aria-label="Kelola Akun"
                                >
                                    <x-icon name="cog" class="w-[18px] h-[18px]" />
                                </a>
                            @endif

                            <a
                                href="{{ $alertUrl }}"
                                class="relative w-10 h-10 flex items-center justify-center rounded-full bg-white text-slate-500 hover:text-ink shadow-card transition"
                                title="{{ $alertLabel }}"
                                aria-label="{{ $alertLabel }}"
                            >
                                <x-icon name="bell" class="w-[18px] h-[18px]" />
                                @if ($hasAlert)
                                    <span class="absolute top-2.5 right-2.5 w-2 h-2 rounded-full bg-rose-500 ring-2 ring-white"></span>
                                @endif
                            </a>

                            @if ($user)
                                <div class="relative" @click.outside="profileOpen = false">
                                    <button
                                        type="button"
                                        @click="profileOpen = !profileOpen"
                                        class="flex items-center gap-2.5 ps-1 pe-1 sm:pe-3 h-10 rounded-full bg-white shadow-card hover:shadow-md transition cursor-pointer"
                                        :aria-expanded="profileOpen"
                                        aria-haspopup="true"
                                    >
                                        <span class="w-8 h-8 rounded-full bg-gradient-to-br from-brand-400 to-brand-700 text-white flex items-center justify-center text-xs font-bold">
                                            {{ $userInitials }}
                                        </span>
                                        <span class="hidden sm:block text-left leading-tight">
                                            <span class="block text-xs font-bold text-ink max-w-32 truncate">{{ $user->name }}</span>
                                            <span class="block text-[10px] font-medium text-slate-400">{{ $isAdmin ? 'Admin' : 'Mode Pantau' }}</span>
                                        </span>
                                        <x-icon name="chevron-down" class="hidden sm:block w-3.5 h-3.5 text-slate-400" />
                                    </button>

                                    <div
                                        x-show="profileOpen"
                                        x-cloak
                                        x-transition.origin.top.right
                                        class="absolute right-0 mt-2 w-60 p-2 rounded-2xl bg-white shadow-float ring-1 ring-slate-100"
                                    >
                                        <div class="px-3 py-2.5">
                                            <p class="text-sm font-bold text-ink truncate">{{ $user->name }}</p>
                                            <p class="text-xs text-slate-400 truncate">{{ $user->email }}</p>
                                            <p class="mt-1.5 inline-flex px-2 py-0.5 rounded-full bg-brand-50 text-brand-700 text-[10px] font-bold">
                                                {{ $isAdmin ? 'Admin' : 'Mode Pantau (Read-Only)' }}
                                            </p>
                                        </div>
                                        <div class="my-1 border-t border-slate-100"></div>
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                            >
                                                <x-icon name="logout" class="w-4 h-4" />
                                                Keluar
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </header>

                <main class="flex-1 w-full px-4 sm:px-6 lg:px-8 pt-2 pb-10 space-y-6">
                    <!-- Page Heading -->
                    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                        <div class="min-w-0">
                            <h1 class="text-2xl sm:text-[32px] sm:leading-10 font-bold tracking-tight text-ink">
                                {{ $heading ?? $title }}
                            </h1>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-slate-500">
                                @if ($subheading)
                                    <span>{{ $subheading }}</span>
                                    <span class="text-slate-300" aria-hidden="true">·</span>
                                @endif
                                @if ($isManagement)
                                    <span data-live-refresh class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-50 text-[11px] font-bold text-emerald-700" title="Halaman memuat ulang otomatis saat ada data baru">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        Live
                                    </span>
                                @endif
                                <span class="text-xs">
                                    Data terakhir diperbarui:
                                    @if ($lastUpdatedAt)
                                        <span class="font-semibold text-slate-700">{{ $lastUpdatedAt->translatedFormat('d M Y, H:i') }}</span>
                                        <span class="text-slate-400">({{ $lastUpdatedAt->diffForHumans() }})</span>
                                    @else
                                        <span class="font-semibold text-slate-700">belum ada pembaruan</span>
                                    @endif
                                </span>
                            </div>
                        </div>

                        @isset($actions)
                            <div class="print:hidden flex flex-wrap items-center gap-2 shrink-0">
                                {{ $actions }}
                            </div>
                        @endisset
                    </div>

                    @if (session('status'))
                        <div
                            x-data="{ show: true }"
                            x-show="show"
                            class="flex items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-emerald-50 text-emerald-800 text-sm font-medium"
                        >
                            <span class="inline-flex items-center gap-2">
                                <x-icon name="check-circle" class="w-5 h-5 text-emerald-600" />
                                {{ session('status') }}
                            </span>
                            <button type="button" @click="show = false" class="text-emerald-600 hover:text-emerald-900 cursor-pointer" aria-label="Tutup">
                                <x-icon name="x" class="w-4 h-4" />
                            </button>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="px-4 py-3 rounded-2xl bg-rose-50 text-rose-800 text-sm">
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
