@php
    $prev = parse_url(url()->previous());
    $prevPath = $prev['path'] ?? '';
    $backUrl = ($prev['host'] ?? null) === request()->getHost()
        && ($prevPath === '/mitra' || str_starts_with($prevPath, '/mitra/'))
        && $prevPath !== '/'.ltrim(request()->path(), '/')
        ? url()->previous()
        : route('mitra.more');
@endphp
<x-mitra-layout title="Notifikasi" subtitle="Kabar terbaru pesanan & akunmu" :back="$backUrl">
    <div class="max-w-3xl">
        @include('partials.notification-list', ['openRoute' => 'mitra.notifications.open', 'readAllRoute' => 'mitra.notifications.read-all', 'compact' => true])
    </div>
</x-mitra-layout>
