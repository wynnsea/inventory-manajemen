<x-app-layout title="Ganti Kata Sandi">
    <div class="max-w-md bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-6">
        <p class="text-sm text-slate-600">Masuk sebagai <span class="font-medium text-slate-900">{{ auth()->user()->name }}</span> ({{ auth()->user()->email }}).</p>

        <form method="POST" action="{{ route('account.password.update') }}" class="mt-5 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <x-input-label for="current_password" value="Kata Sandi Saat Ini" />
                <x-text-input id="current_password" name="current_password" type="password" class="mt-1 block w-full" autocomplete="current-password" required />
            </div>

            <div>
                <x-input-label for="password" value="Kata Sandi Baru" />
                <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" minlength="6" required />
                <p class="mt-1 text-xs text-slate-500">Minimal 6 karakter.</p>
            </div>

            <div>
                <x-input-label for="password_confirmation" value="Ulangi Kata Sandi Baru" />
                <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" required />
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <x-primary-button>Simpan Kata Sandi</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
