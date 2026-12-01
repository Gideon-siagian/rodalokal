<x-site-layout title="Notifikasi">
    <div class="wrap max-w-3xl py-8">
        @include('partials.notification-list', ['openRoute' => 'notifications.open', 'readAllRoute' => 'notifications.read-all'])
    </div>
</x-site-layout>
