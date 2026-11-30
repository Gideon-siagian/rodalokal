<x-auth-layout title="Kata sandi baru" photo="honda-vario-125" background="mitsubishi-xpander" heading="Satu langkah lagi" note="Buat kata sandi baru, lalu masuk seperti biasa.">
    <h1 class="text-2xl">Buat kata sandi baru</h1>

    <form method="POST" action="{{ route('password.store') }}" class="mt-6 grid gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Kata sandi baru" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" value="Ulangi kata sandi" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>
        <x-primary-button class="h-12 w-full">Simpan kata sandi</x-primary-button>
    </form>
</x-auth-layout>
