<x-auth-layout title="Konfirmasi kata sandi" photo="honda-vario-125" background="mitsubishi-xpander" heading="Area aman">
    <h1 class="text-2xl">Konfirmasi kata sandi</h1>
    <p class="mt-1 text-sm text-muted">Masukkan kata sandimu untuk melanjutkan.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-6 grid gap-4">
        @csrf
        <div>
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <x-primary-button class="h-12 w-full">Konfirmasi</x-primary-button>
    </form>
</x-auth-layout>
