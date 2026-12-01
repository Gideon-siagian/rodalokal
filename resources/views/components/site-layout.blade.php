@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}Rodalokal</title>
    @include('partials.head-icons')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="z-[1100] bg-brand-tint sm:sticky sm:top-0">
        <div class="wrap flex min-h-[72px] flex-wrap items-center gap-x-6 gap-y-1 py-2">
            <a href="{{ route('home') }}"><x-logo /></a>
            <nav class="order-last -mx-4 flex w-full items-center gap-3 overflow-x-auto whitespace-nowrap px-4 pb-1 sm:order-none sm:mx-0 sm:ml-auto sm:w-auto sm:px-0 sm:pb-0" aria-label="Menu utama">
                <x-nav-pill :href="route('home')" :active="request()->routeIs('search', 'vehicles.show', 'checkout.*')">Cari kendaraan</x-nav-pill>
                <x-nav-pill :href="route('compare.index')" :active="request()->routeIs('compare.*')">
                    Bandingkan @if ($compareVehicles->isNotEmpty())<span class="count">{{ $compareVehicles->count() }}</span>@endif
                </x-nav-pill>
                @auth
                    <x-nav-pill :href="route('bookings.index')" :active="request()->routeIs('bookings.*')">Pesanan saya</x-nav-pill>
                    @if (auth()->user()->is_admin)
                        <x-nav-pill :href="route('admin.dashboard')" :active="request()->routeIs('admin.*')">Admin</x-nav-pill>
                    @endif
                @endauth
                <a href="{{ route('mitra.register') }}" class="whitespace-nowrap rounded-full border border-brand/40 bg-white/60 px-3.5 py-1.5 text-sm font-semibold text-brand-deep transition hover:border-brand hover:bg-white">Daftarkan rental</a>
            </nav>
            <div class="ml-auto flex items-center gap-3 sm:ml-0">
                @auth
                    <x-notification-bell :href="route('notifications.index')" :count="$unreadCount" />
                    <a href="{{ route('profile.edit') }}" class="text-sm font-semibold text-brand-deep hover:text-brand">{{ Str::before(auth()->user()->name, ' ') }}</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-ghost btn-sm">Keluar</button></form>
                @else
                    <a class="btn btn-sm" href="{{ route('login') }}">Masuk</a>
                @endauth
            </div>
        </div>
    </header>

    <x-flash />

    <main>{{ $slot }}</main>

    @if ($compareVehicles->isNotEmpty() && ! request()->routeIs('compare.index'))
        @include('partials.compare-tray', ['items' => $compareVehicles])
    @endif

    <footer data-site-footer class="mt-14 bg-brand-deep py-10 text-sm text-brand-soft">
        <div class="wrap grid gap-8 md:grid-cols-[1.2fr_2fr_1fr]">
            <div>
                <x-logo light />
                <p class="mt-3 leading-relaxed">Marketplace sewa motor &amp; mobil dari rental lokal di Yogyakarta, Lombok, Malang–Batu, Bali, dan Labuan Bajo.</p>
            </div>
            <div>
                <h4 class="mb-2 text-[15px] font-semibold text-white">Tentang</h4>
                <p class="leading-relaxed">Rodalokal menghubungkan penyewa dengan rental lokal terverifikasi. Pembayaran ditahan sampai sewa selesai. Pembayaran dan pelacakan di versi ini masih simulasi.</p>
                <a class="mt-2 inline-block font-semibold text-white hover:underline" href="{{ route('photo-credits') }}">Kredit foto</a>
                @if (config('rodalokal.mail_preview'))
                    <a class="ml-3 mt-2 inline-block font-semibold text-white hover:underline" href="{{ route('dev.mails.index') }}">Kotak surat demo</a>
                @endif
            </div>
            <div>
                <h4 class="mb-2 text-[15px] font-semibold text-white">Untuk rental</h4>
                <a class="block py-0.5 hover:text-white" href="{{ route('mitra.register') }}">Daftar mitra</a>
                <a class="block py-0.5 hover:text-white" href="{{ route('mitra.login') }}">Masuk panel mitra</a>
            </div>
        </div>
    </footer>
</body>
</html>
