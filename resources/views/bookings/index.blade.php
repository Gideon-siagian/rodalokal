<x-site-layout title="Pesanan saya">
    <div class="wrap grid gap-4 py-6">
        <h1 class="text-3xl">Pesanan saya</h1>
        @forelse ($bookings as $booking)
            <a href="{{ route('bookings.show', $booking) }}" class="panel flex flex-wrap items-center gap-4 p-4 transition hover:border-brand">
                <div class="relative grid aspect-[4/3] w-20 shrink-0 place-items-center overflow-hidden rounded-xl bg-brand-soft/60 text-brand"><x-vehicle-photo :vehicle="$booking->vehicle" icon-class="w-3/4" /></div>
                <div class="min-w-0 flex-1">
                    <b>{{ $booking->vehicle->model }}</b> <span class="text-sm text-muted">· {{ $booking->partner->name }}</span>
                    <div class="text-sm text-muted">{{ $booking->code }} · {{ $booking->start_date->translatedFormat('j M') }} – {{ $booking->end_date->translatedFormat('j M Y') }} · {{ rupiah($booking->total) }}</div>
                </div>
                <x-status-chip :status="$booking->status" />
            </a>
        @empty
            <div class="grid justify-items-center gap-2 rounded-2xl border border-dashed border-line bg-white p-10 text-center">
                <h2 class="text-xl">Belum ada pesanan</h2>
                <p class="text-muted">Cari kendaraan, bandingkan, lalu pesan. Pesananmu akan muncul di sini.</p>
                <a class="btn" href="{{ route('home') }}">Cari kendaraan</a>
            </div>
        @endforelse
    </div>
</x-site-layout>
