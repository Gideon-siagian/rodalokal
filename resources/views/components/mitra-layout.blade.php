@props(['title' => null, 'subtitle' => null, 'back' => null, 'actions' => null])
@php($me = auth('partner')->user())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}Mitra Rodalokal</title>
    @include('partials.head-icons')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-mint">
    {{-- Desktop sidebar --}}
    <aside data-mitra-sidebar class="hidden lg:fixed lg:inset-y-0 lg:left-0 lg:z-[1100] lg:flex lg:w-[248px] lg:flex-col lg:gap-1 lg:overflow-y-auto lg:border-r lg:border-line lg:bg-white lg:px-3.5 lg:py-5">
        <a href="{{ route('mitra.dashboard') }}" class="mb-4 px-2"><x-logo pin="h-8" text="text-[21px]" /><span class="mt-1 block text-xs text-muted">Panel mitra</span></a>
        <x-mitra-nav-link :href="route('mitra.dashboard')" :active="request()->routeIs('mitra.dashboard', 'mitra.claims.create')">Pesanan @if ($incomingCount)<span class="ml-auto grid h-5 min-w-5 place-items-center rounded-full bg-accent px-1.5 text-[11px] font-bold text-ink">{{ $incomingCount }}</span>@endif</x-mitra-nav-link>
        <x-mitra-nav-link :href="route('mitra.vehicles.index')" :active="request()->routeIs('mitra.vehicles.*')">Armada</x-mitra-nav-link>
        <x-mitra-nav-link :href="route('mitra.tracking.index')" :active="request()->routeIs('mitra.tracking.*')">Lacak armada @if ($openAlertCount)<span data-alert-dot class="ml-auto h-2.5 w-2.5 rounded-full bg-red-700"></span><span class="sr-only">{{ $openAlertCount }} peringatan</span>@endif</x-mitra-nav-link>
        <x-mitra-nav-link :href="route('mitra.chat.index')" :active="request()->routeIs('mitra.chat.*')">Chat</x-mitra-nav-link>
        <x-mitra-nav-link :href="route('mitra.earnings')" :active="request()->routeIs('mitra.earnings')">Pendapatan</x-mitra-nav-link>
        <x-mitra-nav-link :href="route('mitra.claims.index')" :active="request()->routeIs('mitra.claims.*') && ! request()->routeIs('mitra.claims.create')">Klaim kerusakan</x-mitra-nav-link>
        <x-mitra-nav-link :href="route('mitra.profile.edit')" :active="request()->routeIs('mitra.profile.*')">Profil rental</x-mitra-nav-link>
        <form method="POST" action="{{ route('mitra.logout') }}">@csrf<button class="flex min-h-11 w-full items-center rounded-[10px] px-3 text-left text-[15px] font-medium text-muted hover:bg-mint">Keluar</button></form>
        @if ($me)<div class="card mt-auto"><b class="block text-sm">{{ $me->name }}</b><span class="text-xs text-muted">{{ $me->area }}</span></div>@endif
    </aside>

    <div class="pb-[88px] lg:pb-0 lg:pl-[248px]">
        {{-- Top bar --}}
        <header class="sticky top-0 z-[1000] flex min-h-[60px] items-center gap-3 border-b border-line bg-white px-4 lg:px-8">
            @if ($back)<a href="{{ $back }}" class="-ml-2 grid h-11 w-11 place-items-center rounded-full lg:hidden" aria-label="Kembali"><x-icon name="chevron-left" class="h-6 w-6" /></a>@endif
            <div class="min-w-0 flex-1 py-2"><h1 class="truncate text-[17px] font-semibold leading-6 lg:text-xl">{{ $title }}</h1>@if ($subtitle)<p class="truncate text-xs text-muted">{{ $subtitle }}</p>@endif</div>
            {{ $actions ?? '' }}
            <x-notification-bell :href="route('mitra.notifications.index')" :count="$unreadCount" />
        </header>
        <x-flash />
        <main class="px-4 py-4 lg:px-8 lg:py-6"><div class="mx-auto max-w-[1200px]">{{ $slot }}</div></main>
    </div>

    {{-- Mobile bottom tab bar --}}
    <nav data-mitra-tabbar data-incoming-count="{{ $incomingCount }}" aria-label="Menu mitra" class="fixed inset-x-0 bottom-0 z-[1000] flex h-[72px] border-t border-line bg-white px-1 pb-2 pt-1 shadow-bar lg:hidden">
        <x-mitra-tab :href="route('mitra.dashboard')" :active="request()->routeIs('mitra.dashboard')" icon="orders" label="Pesanan">@if ($incomingCount)<span class="absolute left-1/2 top-1 ml-1.5 grid h-[17px] min-w-[17px] place-items-center rounded-full bg-accent px-1 text-[10px] font-bold text-ink">{{ $incomingCount }}</span>@endif</x-mitra-tab>
        <x-mitra-tab :href="route('mitra.vehicles.index')" :active="request()->routeIs('mitra.vehicles.*')" icon="fleet" label="Armada" />
        <x-mitra-tab :href="route('mitra.tracking.index')" :active="request()->routeIs('mitra.tracking.*')" icon="pin" label="Lacak">@if ($openAlertCount)<span data-alert-dot class="absolute left-1/2 top-1.5 ml-2 h-2.5 w-2.5 rounded-full border-2 border-white bg-red-700"></span><span class="sr-only">{{ $openAlertCount }} peringatan</span>@endif</x-mitra-tab>
        <x-mitra-tab :href="route('mitra.chat.index')" :active="request()->routeIs('mitra.chat.*')" icon="chat" label="Chat" />
        <x-mitra-tab :href="route('mitra.more')" :active="request()->routeIs('mitra.more', 'mitra.earnings', 'mitra.claims.index', 'mitra.profile.*', 'mitra.notifications.*')" icon="menu" label="Lainnya" />
    </nav>
</body>
</html>
