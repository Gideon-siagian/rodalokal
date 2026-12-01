<x-auth-layout title="Daftar" heading="Daftar ke Rodalokal" note="Gratis. Verifikasi KTP dilakukan saat pertama kali memesan.">
    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4">
        @csrf
        <div class="flex flex-col">
            <x-input-label for="name" value="Nama lengkap" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" />
        </div>
        <div class="flex flex-col">
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>
        <div class="flex flex-col">
            <x-input-label for="password" value="Kata sandi (min. 8 karakter)" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>
        <div class="flex flex-col">
            <x-input-label for="password_confirmation" value="Ulangi kata sandi" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>
        <x-primary-button class="!min-h-[52px] w-full !rounded-xl !text-base">Daftar</x-primary-button>
        <p class="text-center text-sm leading-5 text-muted">Sudah punya akun? <a class="font-semibold text-brand underline" href="{{ route('login') }}">Masuk</a></p>
    </form>
</x-auth-layout>
