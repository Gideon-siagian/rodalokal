{{-- photo & background tidak dipakai lagi (desain baru tanpa foto); tetap diterima agar view lama tidak error. --}}
@props(['title', 'photo' => null, 'background' => null, 'heading', 'note' => null, 'wide' => false, 'below' => null])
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
    <div data-auth-layout class="min-h-screen bg-mint pb-10">
        <div class="bg-brand px-6 pb-14 pt-7">
            <div @class(['mx-auto flex flex-col gap-[18px]', 'max-w-[440px]' => ! $wide, 'max-w-2xl' => $wide])>
                <a href="{{ route('home') }}" aria-label="Rodalokal, beranda" class="self-start"><x-logo light pin="h-[34px]" text="text-[21px]" class="gap-2" /></a>
                <div>
                    <h1 class="text-[26px] font-semibold leading-[34px] text-white">{{ $heading }}</h1>
                    @if ($note)<p class="mt-1 text-sm leading-5 text-brand-tint">{{ $note }}</p>@endif
                </div>
            </div>
        </div>

        <main @class([
            '-mt-9 mx-4 rounded-[20px] bg-white p-5 shadow-[0_6px_20px_rgba(20,27,38,.10)] sm:mx-auto sm:p-7',
            'sm:max-w-[440px]' => ! $wide,
            'sm:max-w-2xl' => $wide,
        ])>
            {{ $slot }}
        </main>

        @if ($below)
            <div @class(['mx-4 mt-4 sm:mx-auto', 'sm:max-w-[440px]' => ! $wide, 'sm:max-w-2xl' => $wide])>{{ $below }}</div>
        @endif
    </div>
</body>
</html>
