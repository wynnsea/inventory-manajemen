<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div x-data="{ email: @js(old('email', '')), password: '' }">
        @if (config('app.demo_login'))
            @php
                $demoAccounts = [
                    'Admin' => 'admin@inventory.com',
                    'Manajemen' => 'manajemen@inventory.com',
                    'Staf' => 'staf@inventory.com',
                ];
            @endphp
            <div class="mb-5">
                <p class="mb-2 text-xs font-medium text-slate-500">Masuk sebagai</p>
                <div class="grid grid-cols-3 gap-2">
                    @foreach ($demoAccounts as $demoLabel => $demoEmail)
                        <button
                            type="button"
                            @click="email = @js($demoEmail); password = 'password'"
                            :class="email === @js($demoEmail) ? 'border-slate-900 bg-slate-50 text-slate-900' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                            class="px-3 py-2 rounded-lg border text-xs font-medium transition cursor-pointer"
                            title="{{ $demoEmail }}"
                        >
                            {{ $demoLabel }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <!-- Email Address -->
            <div>
                <x-input-label for="email" :value="__('Alamat Email')" />
                <x-text-input
                    id="email"
                    class="block mt-1.5 w-full"
                    type="email"
                    name="email"
                    x-model="email"
                    :value="old('email')"
                    placeholder="nama@inventory.com"
                    required
                    autofocus
                    autocomplete="username"
                />
                <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
            </div>

            <!-- Password -->
            <div>
                <x-input-label for="password" :value="__('Kata Sandi')" />
                <x-text-input
                    id="password"
                    class="block mt-1.5 w-full"
                    type="password"
                    name="password"
                    x-model="password"
                    placeholder="••••••••"
                    required
                    autocomplete="current-password"
                />
                <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
            </div>

            <!-- Remember Me -->
            <div class="flex items-center justify-between pt-1">
                <label for="remember_me" class="inline-flex items-center cursor-pointer select-none">
                    <input
                        id="remember_me"
                        type="checkbox"
                        class="rounded border-slate-300 text-slate-900 shadow-xs focus:ring-slate-900"
                        name="remember"
                    >
                    <span class="ms-2 text-xs font-medium text-slate-600">{{ __('Ingat saya di perangkat ini') }}</span>
                </label>
            </div>

            <div class="pt-1">
                <x-primary-button class="w-full py-2.5 text-sm">
                    {{ __('Masuk ke Dashboard') }}
                </x-primary-button>
            </div>
        </form>
    </div>
</x-guest-layout>

