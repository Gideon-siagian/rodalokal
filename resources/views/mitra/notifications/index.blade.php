<x-mitra-layout title="Notifikasi" subtitle="Kabar terbaru pesanan & akunmu" :back="route('mitra.more')">
    <div class="max-w-3xl">
        @include('partials.notification-list', ['openRoute' => 'mitra.notifications.open', 'readAllRoute' => 'mitra.notifications.read-all', 'compact' => true])
    </div>
</x-mitra-layout>
