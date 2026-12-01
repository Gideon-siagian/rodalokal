@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}Admin Rodalokal</title>
    @include('partials.head-icons')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <aside data-admin-sidebar class="z-[1100] bg-brand-deep text-brand-soft lg:fixed lg:inset-y-0 lg:left-0 lg:w-64 lg:overflow-y-auto">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 lg:block lg:px-3.5 lg:py-5">
            <div class="flex items-center justify-between gap-3 max-lg:contents lg:mx-2">
                <a href="{{ route('admin.dashboard') }}"><x-logo light /></a>
                <x-notification-bell :href="route('notifications.index')" :count="$unreadCount" :light="true" />
            </div>
            <span class="text-xs font-semibold uppercase tracking-wider text-brand-tint/70 lg:mx-2 lg:mb-6 lg:mt-1 lg:block">Panel admin</span>
            <nav class="order-last -mx-4 flex w-full gap-1 overflow-x-auto px-4 lg:order-none lg:mx-0 lg:grid lg:w-auto lg:px-0" aria-label="Menu admin">
                <x-admin-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">Ringkasan</x-admin-nav-link>
                <x-admin-nav-link :href="route('admin.kyc.index')" :active="request()->routeIs('admin.kyc.*')">
                    <span>Verifikasi KTP</span>
                    @if ($pendingKycCount)<span class="count bg-accent text-amber-950">{{ $pendingKycCount }}</span>@endif
                </x-admin-nav-link>
                <x-admin-nav-link :href="route('admin.partners.index')" :active="request()->routeIs('admin.partners.*')">
                    <span>Mitra</span>
                    @if ($pendingPartnerCount)<span class="count bg-accent text-amber-950">{{ $pendingPartnerCount }}</span>@endif
                </x-admin-nav-link>
                <x-admin-nav-link :href="route('admin.claims.index')" :active="request()->routeIs('admin.claims.*')">
                    <span>Sengketa klaim</span>
                    @if ($disputedClaimCount)<span class="count bg-accent text-amber-950">{{ $disputedClaimCount }}</span>@endif
                </x-admin-nav-link>
                <x-admin-nav-link :href="route('home')">Ke situs</x-admin-nav-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="w-full whitespace-nowrap rounded-[10px] px-3 py-2.5 text-left text-sm font-semibold text-brand-tint/80 hover:bg-white/10">Keluar</button>
                </form>
            </nav>
        </div>
    </aside>

    <div class="lg:pl-64">
        <x-flash />
        <main class="px-4 py-7 sm:px-8 lg:px-10"><div class="mx-auto max-w-[1400px]">{{ $slot }}</div></main>
    </div>
</body>
</html>
