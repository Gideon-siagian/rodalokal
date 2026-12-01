<x-auth-layout title="Masuk" heading="Masuk ke Rodalokal" note="Lanjutkan pesanan dan pantau status sewamu.">
    <x-auth-roles active="pelanggan" />

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-4 flex flex-col gap-4" x-data="{ show: false }">
        @csrf
        <div class="flex flex-col">
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>
        <div class="flex flex-col">
            <div class="mb-1.5 flex items-center justify-between">
                <x-input-label for="password" value="Kata sandi" class="!mb-0" />
                @if (Route::has('password.request'))
                    <a class="-my-3 inline-flex min-h-11 items-center text-[13px] font-semibold text-brand underline" href="{{ route('password.request') }}">Lupa sandi?</a>
                @endif
            </div>
            <div class="relative">
                <x-text-input id="password" type="password" x-bind:type="show ? 'text' : 'password'" name="password" required autocomplete="current-password" class="pr-[52px]" />
                <button type="button" @click="show = !show" :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" :aria-pressed="show" class="absolute right-0.5 top-0.5 grid h-11 w-11 place-items-center rounded-[10px] text-muted focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30">
                    <x-icon name="eye" class="h-5 w-5 [stroke-width:1.8]" x-show="!show" />
                    <x-icon name="eye-off" class="h-5 w-5 [stroke-width:1.8]" x-show="show" x-cloak />
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" />
        </div>
        <label for="remember_me" class="-my-1.5 inline-flex min-h-11 items-center gap-2 text-sm">
            <input id="remember_me" type="checkbox" name="remember" class="h-4 w-4 rounded border-line-strong text-brand focus:ring-brand"> Ingat saya
        </label>
        <x-primary-button class="!min-h-[52px] w-full !rounded-xl !text-base">Masuk</x-primary-button>
        <p class="text-center text-sm leading-5 text-muted">Belum punya akun? <a class="font-semibold text-brand underline" href="{{ route('register') }}">Daftar</a></p>
    </form>

    <x-slot:below><x-demo-accounts role="pelanggan" /></x-slot:below>
</x-auth-layout>
