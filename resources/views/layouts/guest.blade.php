<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Inventory Monitor') }} — Masuk</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('logo.svg') }}">
        <link rel="apple-touch-icon" href="{{ asset('logo.png') }}">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-ink antialiased bg-canvas">
        <div class="min-h-screen p-3 sm:p-5 flex">
            <div class="w-full grid lg:grid-cols-2 gap-5">
                <!-- Brand panel -->
                <div class="relative hidden lg:flex flex-col justify-between overflow-hidden rounded-[32px] bg-brand-600 p-10 text-white">
                    <div class="pointer-events-none absolute -top-32 -right-24 w-[28rem] h-[28rem] rounded-full bg-brand-400/50 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-40 -left-20 w-[30rem] h-[30rem] rounded-full bg-[#2f7bff]/60 blur-3xl"></div>
                    <svg class="pointer-events-none absolute right-0 bottom-0 w-[85%] text-white/10" viewBox="0 0 400 300" fill="none" stroke="currentColor" stroke-width="1" aria-hidden="true">
                        @for ($line = 0; $line < 14; $line++)
                            <path d="M0 {{ 300 - $line * 6 }} C 120 {{ 200 - $line * 9 }}, 220 {{ 320 - $line * 12 }}, 400 {{ 120 - $line * 6 }}" />
                        @endfor
                    </svg>

                    <a href="{{ route('home') }}" class="relative flex items-center gap-3">
                        <span class="p-1 rounded-2xl bg-white/15 backdrop-blur">
                            <x-application-logo class="w-10 h-10" />
                        </span>
                        <span>
                            <span class="block text-base font-bold">{{ config('app.name', 'Inventory Monitor') }}</span>
                            <span class="block text-xs text-white/70">Hotel Inventory</span>
                        </span>
                    </a>

                    <div class="relative max-w-md">
                        <h2 class="text-4xl font-bold leading-tight tracking-tight">Stok hotel terpantau, order tidak pernah telat.</h2>
                        <ul class="mt-8 space-y-3 text-sm text-white/85">
                            @foreach (['Pantau stok ready, menipis, dan habis secara real-time.', 'Catat stok masuk & keluar dalam hitungan detik.', 'Order barang dan konfirmasi kedatangan dengan foto bukti.'] as $feature)
                                <li class="flex items-start gap-3">
                                    <span class="mt-0.5 w-5 h-5 rounded-full bg-white/20 flex items-center justify-center shrink-0">
                                        <x-icon name="check" class="w-3 h-3" />
                                    </span>
                                    {{ $feature }}
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <p class="relative text-xs text-white/60">&copy; {{ date('Y') }} {{ config('app.name', 'Inventory Monitor') }}. Single Editor & Read-Only Monitoring.</p>
                </div>

                <!-- Form panel -->
                <div class="flex flex-col justify-center items-center px-2 py-10">
                    <div class="w-full max-w-sm">
                        <div class="mb-8">
                            <a href="{{ route('home') }}" class="lg:hidden inline-flex items-center gap-2.5 mb-8">
                                <x-application-logo class="w-10 h-10" />
                                <span class="text-base font-bold">{{ config('app.name', 'Inventory Monitor') }}</span>
                            </a>
                            <h1 class="text-3xl font-bold tracking-tight text-ink">Selamat datang! 👋</h1>
                            <p class="mt-2 text-sm text-slate-500">Masuk untuk memantau stok dan pengadaan barang hotel.</p>
                        </div>

                        <div class="p-6 sm:p-7 rounded-3xl bg-white shadow-card">
                            {{ $slot }}
                        </div>

                        <p class="lg:hidden text-center text-xs text-slate-400 mt-6">
                            &copy; {{ date('Y') }} {{ config('app.name', 'Inventory Monitor') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
