<x-auth-layout title="Konfirmasi kata sandi" heading="Area aman">
    <h2 class="text-xl">Konfirmasi kata sandi</h2>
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
