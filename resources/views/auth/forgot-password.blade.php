<x-auth-layout title="Lupa kata sandi" photo="honda-vario-125" background="mitsubishi-xpander" heading="Tenang, akunmu aman" note="Tautan untuk membuat kata sandi baru hanya dikirim ke email yang terdaftar.">
    <p class="text-right text-sm"><a class="link" href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
    <h1 class="mt-4 text-2xl">Lupa kata sandi</h1>
    <p class="mt-1 text-sm text-muted">Masukkan email akunmu. Kami kirim tautan untuk membuat kata sandi baru.</p>

    <x-auth-session-status class="mt-5" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 grid gap-4">
        @csrf
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <x-primary-button class="h-12 w-full">Kirim tautan reset</x-primary-button>
    </form>
</x-auth-layout>
