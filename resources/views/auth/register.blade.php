<x-auth-layout title="Daftar" photo="yamaha-fazzio" background="toyota-avanza" heading="Satu akun untuk sewa di banyak kota" note="Uangmu ditahan sampai sewa selesai, kontak rental terbuka setelah pesanan dikonfirmasi.">
    <p class="text-right text-sm">Sudah punya akun? <a class="link" href="{{ route('login') }}">Masuk</a></p>
    <h1 class="mt-4 text-2xl">Daftar ke <span class="text-brand">rodalokal</span></h1>
    <p class="mt-1 text-sm text-muted">Gratis. Verifikasi KTP dilakukan saat pertama kali memesan.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 grid gap-4">
        @csrf
        <div>
            <x-input-label for="name" value="Nama lengkap" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Kata sandi (min. 8 karakter)" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" value="Ulangi kata sandi" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>
        <x-primary-button class="h-12 w-full">Daftar</x-primary-button>
    </form>
</x-auth-layout>
