<x-auth-layout title="Masuk" photo="honda-scoopy" background="toyota-rush" heading="Sewa kendaraan dari rental lokal dalam sekejap" note="Bandingkan harga, lihat lokasi di peta, bayar aman.">
    <p class="text-right text-sm">Belum punya akun? <a class="link" href="{{ route('register') }}">Daftar sekarang</a></p>
    <x-auth-roles active="pelanggan" class="mt-4" />
    <h1 class="mt-4 text-2xl">Masuk sebagai pelanggan ke <span class="text-brand">rodalokal</span></h1>
    <p class="mt-1 text-sm text-muted">Pakai email yang kamu daftarkan.</p>

    <x-auth-session-status class="mt-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-6 grid gap-4">
        @csrf
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <div class="flex items-baseline justify-between">
                <x-input-label for="password" value="Kata sandi" />
                @if (Route::has('password.request'))
                    <a class="link text-[13px]" href="{{ route('password.request') }}">Lupa kata sandi?</a>
                @endif
            </div>
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <label for="remember_me" class="inline-flex items-center gap-2 text-sm">
            <input id="remember_me" type="checkbox" name="remember" class="rounded border-slate-300 text-brand focus:ring-brand"> Ingat saya
        </label>
        <x-primary-button class="h-12 w-full">Masuk</x-primary-button>
    </form>
    <x-demo-accounts role="pelanggan" />
</x-auth-layout>
