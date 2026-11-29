@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}Mitra Rodalokal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="sm:sticky sm:top-0 z-[1100] border-b border-line bg-white">
        <div class="wrap flex min-h-16 flex-wrap items-center gap-x-5 gap-y-2 py-2">
            <a href="{{ route('mitra.dashboard') }}" class="flex items-center gap-2 text-lg font-bold tracking-tight">
                <x-logo class="text-brand" /> Rodalokal <span class="chip chip-brand">Mitra</span>
            </a>
            <nav class="-mx-4 flex w-full items-center gap-1 overflow-x-auto whitespace-nowrap px-4 text-sm sm:mx-0 sm:ml-auto sm:w-auto sm:flex-wrap sm:px-0" aria-label="Menu mitra">
                <x-nav-pill :href="route('mitra.dashboard')" :active="request()->routeIs('mitra.dashboard')">Pesanan</x-nav-pill>
                <x-nav-pill :href="route('mitra.vehicles.index')" :active="request()->routeIs('mitra.vehicles.*')">Armada</x-nav-pill>
                <x-nav-pill :href="route('mitra.chat.index')" :active="request()->routeIs('mitra.chat.*')">Chat</x-nav-pill>
                <x-nav-pill :href="route('mitra.tracking.index')" :active="request()->routeIs('mitra.tracking.*')">
                    <x-icon name="gps" /> Lacak armada
                    @if ($openAlertCount)<span class="count count-bad">{{ $openAlertCount }}</span>@endif
                </x-nav-pill>
                <x-nav-pill :href="route('mitra.profile.edit')" :active="request()->routeIs('mitra.profile.*')">Profil</x-nav-pill>
                <form method="POST" action="{{ route('mitra.logout') }}">
                    @csrf
                    <button class="rounded-lg px-3 py-2 font-medium text-muted hover:bg-slate-100">Keluar</button>
                </form>
            </nav>
        </div>
    </header>

    <x-flash />

    <main class="wrap py-6">{{ $slot }}</main>
</body>
</html>
