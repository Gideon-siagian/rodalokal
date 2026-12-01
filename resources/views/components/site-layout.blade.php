{{-- mobileBar: judul bar atas ringkas (tombol kembali + judul) yang menggantikan header situs di ponsel; footer ikut disembunyikan di ponsel. --}}
@props(['title' => null, 'mobileBar' => null, 'backUrl' => null, 'mobileSub' => null])
@php
    // Kota untuk tautan nav & footer: kota yang sedang dilihat, atau kota pertama.
    $navCity = request()->route('city') instanceof \App\Models\City ? request()->route('city') : $siteCities->first();
    $navType = request()->routeIs('search') ? request()->query('jenis') : null;
    $searchUrl = fn (?string $jenis = null) => $navCity
        ? route('search', array_filter(['city' => $navCity->slug, 'jenis' => $jenis]))
        : route('home');
    $navItems = [
        ['Sewa motor', $searchUrl('motor'), $navType === 'motor'],
        ['Sewa mobil', $searchUrl('mobil'), $navType === 'mobil'],
        ['Cara kerja', $searchUrl().'#cara', false],
        ['Jadi mitra rental', route('mitra.register'), request()->routeIs('mitra.register')],
    ];
    $firstName = auth()->check() ? Str::before(auth()->user()->name, ' ') : null;
@endphp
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
    @if ($mobileBar)
        <div class="sticky top-0 z-[1100] flex h-[60px] items-center gap-1 border-b border-line bg-white pl-1.5 pr-4 lg:hidden">
            <a href="{{ $backUrl ?? 'javascript:history.back()' }}" aria-label="Kembali" class="grid h-11 w-11 place-items-center rounded-full text-ink focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30">
                <svg class="h-[22px] w-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
            </a>
            @if ($mobileSub)
                <div class="min-w-0 flex-1"><h1 class="text-[17px] font-semibold leading-6">{{ $mobileBar }}</h1><p class="text-xs leading-4 tabular-nums text-muted">{{ $mobileSub }}</p></div>
            @else
                <h1 class="flex-1 text-lg font-semibold leading-[26px]">{{ $mobileBar }}</h1>
            @endif
        </div>
    @endif
    <header data-site-header x-data="{ menu: false }" @keydown.escape.window="menu = false" class="sticky top-0 z-[1100] border-b border-line bg-white {{ $mobileBar ? 'max-lg:hidden' : '' }}">
        <div class="mx-auto flex h-[60px] w-full max-w-[1232px] items-center gap-x-4 pl-4 xl:gap-x-8 pr-2 lg:h-auto lg:min-h-[68px] lg:px-6 lg:py-3">
            <a href="{{ route('home') }}" aria-label="Rodalokal, beranda" class="shrink-0"><x-logo pin="h-[30px] lg:h-[34px]" text="text-[19px] lg:text-[22px]" class="gap-1.5 lg:gap-2" /></a>

            <nav class="hidden flex-1 items-center gap-1 lg:flex" aria-label="Utama">
                @foreach ($navItems as [$label, $href, $active])
                    <a href="{{ $href }}" @if ($active) aria-current="page" @endif @class([
                        'flex min-h-[44px] items-center whitespace-nowrap rounded-[10px] px-3 text-[15px] transition focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30',
                        'bg-brand-soft font-semibold text-brand' => $active,
                        'font-medium text-ink hover:bg-mint' => ! $active,
                    ])>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="ml-auto flex items-center lg:ml-0 lg:gap-2">
                @auth
                    <x-notification-bell :href="route('notifications.index')" :count="$unreadCount" />
                    <a href="{{ route('bookings.index') }}" aria-label="Pesanan saya" class="grid h-11 w-11 place-items-center text-brand hover:text-brand-dark lg:hidden"><x-icon name="orders" class="h-[22px] w-[22px] [stroke-width:1.8]" /></a>
                    <a href="{{ route('bookings.index') }}" @if (request()->routeIs('bookings.*')) aria-current="page" @endif @class([
                        'hidden min-h-[44px] items-center whitespace-nowrap rounded-[10px] px-3 text-[15px] lg:flex',
                        'bg-brand-soft font-semibold text-brand' => request()->routeIs('bookings.*'),
                        'font-medium text-ink hover:bg-mint' => ! request()->routeIs('bookings.*'),
                    ])>Pesanan saya</a>
                    <div class="relative hidden lg:block" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                        <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="true" class="flex min-h-[44px] items-center gap-1.5 rounded-[10px] border-[1.5px] border-line-strong px-3 text-[15px] font-semibold text-brand hover:border-brand focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30">
                            <span class="max-w-[6rem] truncate xl:max-w-[9rem]" title="{{ $firstName }}">{{ $firstName }}</span>
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity class="absolute right-0 top-full z-10 mt-2 w-52 overflow-hidden rounded-xl border border-line bg-white py-1 shadow-float">
                            <a href="{{ route('profile.edit') }}" class="flex min-h-[44px] items-center px-4 text-[15px] font-medium text-ink hover:bg-mint">Profil</a>
                            @if (auth()->user()->is_admin)
                                <a href="{{ route('admin.dashboard') }}" class="flex min-h-[44px] items-center px-4 text-[15px] font-medium text-ink hover:bg-mint">Admin</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">@csrf<button class="flex min-h-[44px] w-full items-center px-4 text-left text-[15px] font-medium text-ink hover:bg-mint">Keluar</button></form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="hidden min-h-[44px] items-center px-4 text-[15px] font-semibold text-brand hover:underline lg:flex">Masuk</a>
                    <a href="{{ route('register') }}" class="btn hidden px-[18px] lg:inline-flex">Daftar</a>
                @endauth
                <button type="button" @click="menu = !menu" :aria-expanded="menu" aria-controls="menu-ponsel" :aria-label="menu ? 'Tutup menu' : 'Buka menu'" class="grid h-11 w-11 place-items-center text-brand focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30 lg:hidden">
                    <x-icon name="menu" class="h-[22px] w-[22px] [stroke-width:1.8]" x-show="!menu" />
                    <x-icon name="close" class="h-[22px] w-[22px] [stroke-width:1.8]" x-show="menu" x-cloak />
                </button>
            </div>
        </div>

        {{-- Menu ponsel/tablet --}}
        <div id="menu-ponsel" x-show="menu" x-cloak x-transition.opacity @click.outside="menu = false" class="absolute inset-x-0 top-full border-b border-line bg-white pb-3 shadow-float lg:hidden">
            <nav class="mx-auto flex max-w-[1232px] flex-col px-2" aria-label="Menu ponsel">
                @foreach ($navItems as [$label, $href, $active])
                    <a href="{{ $href }}" @if ($active) aria-current="page" @endif @class([
                        'flex min-h-[48px] items-center rounded-[10px] px-3 text-[15px]',
                        'bg-brand-soft font-semibold text-brand' => $active,
                        'font-medium text-ink' => ! $active,
                    ])>{{ $label }}</a>
                @endforeach
                <div class="mx-1 my-2 border-t border-line"></div>
                @auth
                    <a href="{{ route('bookings.index') }}" class="flex min-h-[48px] items-center rounded-[10px] px-3 text-[15px] font-medium text-ink">Pesanan saya</a>
                    <a href="{{ route('profile.edit') }}" class="flex min-h-[48px] items-center rounded-[10px] px-3 text-[15px] font-medium text-ink">Profil · {{ $firstName }}</a>
                    @if (auth()->user()->is_admin)
                        <a href="{{ route('admin.dashboard') }}" class="flex min-h-[48px] items-center rounded-[10px] px-3 text-[15px] font-medium text-ink">Admin</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="flex min-h-[48px] w-full items-center rounded-[10px] px-3 text-left text-[15px] font-medium text-ink">Keluar</button></form>
                @else
                    <div class="grid grid-cols-2 gap-2 px-2 pt-1">
                        <a href="{{ route('login') }}" class="btn-out">Masuk</a>
                        <a href="{{ route('register') }}" class="btn">Daftar</a>
                    </div>
                @endauth
            </nav>
        </div>
    </header>

    <x-flash />

    <main>{{ $slot }}</main>

    @if ($compareVehicles->isNotEmpty() && ! request()->routeIs('compare.index', 'checkout.create'))
        @include('partials.compare-tray', ['items' => $compareVehicles])
    @endif

    {{-- Halaman kendaraan punya bar "Pesan" tetap di ponsel: beri ruang di bawah footer agar tautan terakhir tidak tertutup. --}}
    <footer data-site-footer class="mt-12 bg-brand-deep text-[#C5D3E3] {{ $mobileBar ? 'max-lg:hidden' : '' }} {{ request()->routeIs('vehicles.show') ? 'max-lg:pb-28' : '' }}">
        <div class="mx-auto flex w-full max-w-[1232px] flex-wrap gap-x-12 gap-y-8 px-4 py-10 text-sm lg:px-6">
            <div class="flex flex-[1_1_240px] flex-col gap-3">
                <x-logo light pin="h-8" text="text-[22px]" />
                <p class="text-sm leading-5">Sewa motor &amp; mobil di sekitarmu.</p>
            </div>
            <nav class="flex flex-[1_1_160px] flex-col gap-1.5" aria-label="Kota">
                <b class="mb-1 font-semibold text-white">Kota</b>
                @foreach ($siteCities as $city)
                    <a class="hover:text-white hover:underline" href="{{ route('search', $city) }}">{{ $city->name }}</a>
                @endforeach
            </nav>
            <nav class="flex flex-[1_1_160px] flex-col gap-1.5" aria-label="Untuk rental">
                <b class="mb-1 font-semibold text-white">Untuk rental</b>
                <a class="hover:text-white hover:underline" href="{{ route('mitra.register') }}">Daftar jadi mitra</a>
                <a class="hover:text-white hover:underline" href="{{ route('mitra.login') }}">Masuk panel mitra</a>
            </nav>
            <nav class="flex flex-[1_1_160px] flex-col gap-1.5" aria-label="Bantuan">
                <b class="mb-1 font-semibold text-white">Bantuan</b>
                <a class="hover:text-white hover:underline" href="{{ $searchUrl().'#cara' }}">Cara kerja</a>
                <a class="hover:text-white hover:underline" href="{{ $searchUrl().'#cara' }}">Aturan batal &amp; deposit</a>
                <a class="hover:text-white hover:underline" href="{{ route('photo-credits') }}">Kredit foto</a>
                @if (config('rodalokal.mail_preview'))
                    <a class="hover:text-white hover:underline" href="{{ route('dev.mails.index') }}">Kotak surat demo</a>
                @endif
            </nav>
        </div>
    </footer>
</body>
</html>
