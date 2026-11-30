@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}Rodalokal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="sm:sticky sm:top-0 z-[1100] border-b border-line bg-white">
        <div class="wrap flex min-h-16 flex-wrap items-center gap-x-5 gap-y-2 py-2">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-bold tracking-tight">
                <x-logo class="text-brand" /> Rodalokal
            </a>
            <nav class="-mx-4 flex w-full gap-1 overflow-x-auto whitespace-nowrap px-4 text-sm sm:mx-0 sm:ml-auto sm:w-auto sm:flex-wrap sm:px-0" aria-label="Menu utama">
                <x-nav-pill :href="route('home')" :active="request()->routeIs('search', 'vehicles.show', 'checkout.*')">Cari kendaraan</x-nav-pill>
                <x-nav-pill :href="route('compare.index')" :active="request()->routeIs('compare.*')">
                    <x-icon name="cols" /> Bandingkan
                    @if ($compareVehicles->isNotEmpty())<span class="count">{{ $compareVehicles->count() }}</span>@endif
                </x-nav-pill>
                @auth
                    <x-nav-pill :href="route('bookings.index')" :active="request()->routeIs('bookings.*')">Pesanan saya</x-nav-pill>
                    <x-nav-pill :href="route('profile.edit')" :active="request()->routeIs('profile.*')">{{ Str::before(auth()->user()->name, ' ') }}</x-nav-pill>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="rounded-lg px-3 py-2 font-medium text-muted hover:bg-slate-100">Keluar</button></form>
                @else
                    <x-nav-pill :href="route('login')">Masuk</x-nav-pill>
                @endauth
                <x-nav-pill :href="route('mitra.dashboard')">Mitra rental</x-nav-pill>
            </nav>
        </div>
    </header>

    <x-flash />

    <main>{{ $slot }}</main>

    @if ($compareVehicles->isNotEmpty() && ! request()->routeIs('compare.index'))
        @include('partials.compare-tray', ['items' => $compareVehicles])
    @endif

    <footer class="mt-10 border-t border-line py-6 text-sm text-muted">
        <div class="wrap">Rodalokal · marketplace sewa motor &amp; mobil dari rental lokal. Pembayaran dan pelacakan di versi ini masih simulasi. · <a class="link" href="{{ route('photo-credits') }}">Kredit foto</a></div>
    </footer>
</body>
</html>
