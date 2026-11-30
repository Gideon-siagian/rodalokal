<x-auth-layout title="Masuk mitra" photo="toyota-innova-reborn" background="honda-adv-160" heading="Kelola rentalmu dari satu panel" note="Terima pesanan, atur armada, dan pantau posisi kendaraan yang sedang disewa.">
    <p class="text-right text-sm">Belum jadi mitra? <a class="link" href="{{ route('mitra.register') }}">Daftar</a></p>
    <x-auth-roles active="mitra" class="mt-4" />
    <h1 class="mt-4 text-2xl">Masuk sebagai mitra rental</h1>
    <p class="mt-1 text-sm text-muted">Kelola pesanan, armada, dan pelacakan kendaraanmu.</p>

    <form method="POST" action="{{ route('mitra.login') }}" class="mt-6 grid gap-4">
        @csrf
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <label for="remember" class="inline-flex items-center gap-2 text-sm">
            <input id="remember" type="checkbox" name="remember" class="rounded border-slate-300 text-brand focus:ring-brand"> Ingat saya
        </label>
        <x-primary-button class="h-12 w-full">Masuk</x-primary-button>
    </form>
    <x-demo-accounts role="mitra" />
</x-auth-layout>
