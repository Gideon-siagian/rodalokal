<x-guest-layout>
    <h1 class="mb-1 text-xl font-bold">Masuk sebagai mitra rental</h1>
    <p class="mb-5 text-sm text-gray-600">Kelola pesanan, armada, dan pelacakan kendaraanmu.</p>

    <form method="POST" action="{{ route('mitra.login') }}" class="grid gap-4">
        @csrf
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="current-password" />
        </div>
        <label for="remember" class="inline-flex items-center gap-2 text-sm text-gray-600">
            <input id="remember" type="checkbox" name="remember" class="rounded border-gray-300 text-brand focus:ring-brand"> Ingat saya
        </label>
        <div class="flex items-center justify-between gap-3">
            <a class="text-sm text-gray-600 underline" href="{{ route('mitra.register') }}">Belum jadi mitra? Daftar</a>
            <x-primary-button>Masuk</x-primary-button>
        </div>
    </form>
</x-guest-layout>
