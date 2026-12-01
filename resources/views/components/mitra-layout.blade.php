@props(['title' => null])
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
<body>
    <aside data-mitra-sidebar class="z-[1100] bg-brand-tint lg:fixed lg:inset-y-0 lg:left-0 lg:w-64 lg:overflow-y-auto">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 lg:block lg:px-3.5 lg:py-5">
            <div class="flex items-center justify-between gap-3 max-lg:contents lg:mx-2 lg:mb-6">
                <a href="{{ route('mitra.dashboard') }}"><x-logo /></a>
                <x-notification-bell :href="route('mitra.notifications.index')" :count="$unreadCount" />
            </div>
            <nav class="order-last -mx-4 flex w-full gap-1 overflow-x-auto px-4 lg:order-none lg:mx-0 lg:grid lg:w-auto lg:px-0" aria-label="Menu mitra">
                <x-mitra-nav-link :href="route('mitra.dashboard')" :active="request()->routeIs('mitra.dashboard')">Pesanan</x-mitra-nav-link>
                <x-mitra-nav-link :href="route('mitra.vehicles.index')" :active="request()->routeIs('mitra.vehicles.*')">Armada</x-mitra-nav-link>
                <x-mitra-nav-link :href="route('mitra.chat.index')" :active="request()->routeIs('mitra.chat.*')">Chat</x-mitra-nav-link>
                <x-mitra-nav-link :href="route('mitra.tracking.index')" :active="request()->routeIs('mitra.tracking.*')">
                    <span>Lacak armada</span>
                    @if ($openAlertCount)<span class="count count-bad">{{ $openAlertCount }}</span>@endif
                </x-mitra-nav-link>
                <x-mitra-nav-link :href="route('mitra.profile.edit')" :active="request()->routeIs('mitra.profile.*')">Profil rental</x-mitra-nav-link>
                <form method="POST" action="{{ route('mitra.logout') }}">
                    @csrf
                    <button class="w-full whitespace-nowrap rounded-[10px] px-3 py-2.5 text-left text-sm font-semibold text-muted hover:bg-white/60">Keluar</button>
                </form>
            </nav>
            @if ($me)
                <div class="ml-auto rounded-xl bg-white px-3.5 py-3 text-xs leading-relaxed text-slate-600 lg:ml-0 lg:mt-6">
                    <b class="block text-[13px] text-brand-deep">{{ $me->name }}</b>
                    <span class="hidden lg:inline">{{ $me->area }} · mitra sejak {{ $me->since_year }} · komisi {{ (int) round(config('rodalokal.commission_rate') * 100) }}% dari nilai sewa</span>
                </div>
            @endif
        </div>
    </aside>

    <div class="lg:pl-64">
        <x-flash />
        <main class="px-4 py-7 sm:px-8 lg:px-10"><div class="mx-auto max-w-[1400px]">{{ $slot }}</div></main>
    </div>
</body>
</html>
