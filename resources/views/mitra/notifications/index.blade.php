<x-mitra-layout title="Notifikasi">
    <div class="max-w-3xl">
        @include('partials.notification-list', ['openRoute' => 'mitra.notifications.open', 'readAllRoute' => 'mitra.notifications.read-all'])
    </div>
</x-mitra-layout>
