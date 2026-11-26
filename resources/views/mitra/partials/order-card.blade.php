@use('App\Enums\BookingStatus')
<div @class([
    'grid gap-2 rounded-2xl border border-line bg-white p-4 shadow-soft',
    'border-l-4 border-l-accent' => $booking->status === BookingStatus::MenungguKonfirmasi,
])>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <b>{{ $booking->vehicle->model }} <span class="plate">{{ $booking->vehicle->maskedPlate() }}</span></b>
        @if ($booking->status === BookingStatus::MenungguKonfirmasi)
            <span class="chip chip-warn">Jawab dalam {{ $booking->minutesLeftToConfirm() }} menit</span>
        @elseif ($booking->status === BookingStatus::Dikonfirmasi)
            <span class="chip chip-brand">Siap diambil</span>
        @else
            <x-status-chip :status="$booking->status" />
        @endif
    </div>
    <p class="text-sm">{{ $booking->user->name }} <span class="chip chip-ok">KTP terverifikasi</span> <span class="text-muted">· {{ $booking->code }}</span></p>
    <p class="text-sm text-muted">
        {{ $booking->start_date->translatedFormat('D, j M') }} – {{ $booking->end_date->translatedFormat('D, j M') }} · {{ $booking->days }} hari ·
        {{ $booking->deliver ? 'Diantar ke '.$booking->delivery_address : 'Ambil di lokasi' }}
    </p>
    @if ($booking->note)
        <p class="text-sm">Catatan: {{ $booking->note }}</p>
    @endif
    <p class="text-sm tabular-nums">
        Nilai sewa {{ rupiah($booking->subtotal + $booking->delivery_fee) }} · Komisi {{ (int) round(config('rodalokal.commission_rate') * 100) }}% −{{ rupiah($booking->commission_amount) }} ·
        <b>Kamu terima {{ rupiah($booking->partner_payout) }}</b>
    </p>
    @if ($booking->status === BookingStatus::MenungguKonfirmasi)
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'terima']) }}">@csrf<button class="btn btn-sm">Terima pesanan</button></form>
            <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'tolak']) }}" onsubmit="return confirm('Tolak pesanan ini? Penyewa mendapat uang kembali 100%.')">@csrf<button class="btn-danger btn-sm">Tolak</button></form>
        </div>
    @elseif ($booking->status === BookingStatus::Berjalan)
        <a class="btn-ghost btn-sm w-fit" href="{{ route('mitra.tracking.index') }}"><x-icon name="gps" /> Lacak di peta</a>
    @endif
</div>
