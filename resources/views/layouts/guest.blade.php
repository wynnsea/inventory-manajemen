<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Inventory Monitor') }} — Masuk</title>
        <link rel="icon" type="image/png" href="{{ asset('inventory.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('inventory.png') }}">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased bg-slate-50">
        <div class="min-h-screen flex flex-col justify-center items-center px-4 py-10">
            <div class="w-full max-w-md">
                <div class="flex flex-col items-center text-center mb-6">
                    <a href="{{ route('home') }}" class="inline-flex items-center justify-center mb-3">
                        <x-application-logo class="w-14 h-14" />
                    </a>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900">
                        {{ config('app.name', 'Inventory Monitor') }}
                    </h1>
                    <p class="text-sm text-slate-500 mt-1">
                        Sistem Pemantauan Stok & Pengadaan Barang Real-Time
                    </p>
                </div>

                <div class="w-full px-6 py-6 bg-white border border-slate-200 shadow-sm rounded-xl">
                    {{ $slot }}
                </div>

                <p class="text-center text-xs text-slate-400 mt-6">
                    &copy; {{ date('Y') }} {{ config('app.name', 'Inventory Monitor') }}. Single Editor & Read-Only Monitoring.
                </p>
            </div>
        </div>
    </body>
</html>

