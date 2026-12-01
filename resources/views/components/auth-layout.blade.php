@props(['title', 'photo' => 'honda-scoopy', 'background' => 'toyota-rush', 'heading', 'note' => null, 'wide' => false])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Rodalokal</title>
    @include('partials.head-icons')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="bg-brand-tint">
        <div class="wrap flex h-[72px] items-center justify-between gap-4">
            <a href="{{ route('home') }}"><x-logo /></a>
            <nav class="flex items-center gap-5 text-sm font-semibold text-brand-deep">
                <a href="{{ route('home') }}" class="hidden hover:text-brand sm:inline">Cari kendaraan</a>
                <a href="{{ route('mitra.register') }}" class="rounded-full border border-brand/40 bg-white/60 px-3.5 py-1.5 hover:border-brand hover:bg-white">Daftarkan rental</a>
            </nav>
        </div>
    </header>

    <div data-auth-layout class="lg:grid lg:min-h-[calc(100vh-72px)] lg:grid-cols-[3fr_9fr]">
        <aside class="relative hidden overflow-hidden bg-brand px-9 pb-72 pt-14 lg:block">
            <p class="text-[38px] font-extrabold leading-[1.15] text-white drop-shadow">{{ $heading }}</p>
            @if ($note)<p class="mt-3.5 text-sm leading-relaxed text-brand-soft">{{ $note }}</p>@endif
            <div class="absolute inset-x-7 bottom-7 h-56 overflow-hidden rounded-[18px] border-4 border-white/35">
                <img src="{{ asset('images/kendaraan/'.$photo.'.jpg') }}" alt="" class="h-full w-full object-cover">
            </div>
        </aside>
        <main class="relative bg-cover bg-center px-4 py-8 sm:px-8 lg:flex lg:items-center lg:py-14" style="background-image: url('{{ asset('images/kendaraan/'.$background.'.jpg') }}')">
            <div class="absolute inset-0 bg-white/75"></div>
            <div @class([
                'relative mx-auto w-full rounded-[22px] border border-line bg-white/85 px-6 py-9 shadow-[0_18px_50px_rgba(20,27,38,.12)] backdrop-blur sm:px-12 sm:py-11',
                'max-w-xl' => ! $wide,
                'max-w-2xl' => $wide,
            ])>
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
