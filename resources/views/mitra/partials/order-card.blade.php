@use('App\Enums\BookingStatus')
@php($pending = $booking->status === BookingStatus::MenungguKonfirmasi)
@php($kycOk = $booking->user->isKycVerified())
<div @class([
    'grid gap-4 rounded-2xl border border-line bg-white p-3 sm:grid-cols-[96px_minmax(0,1fr)]',
    'border-l-4 border-l-accent' => $pending,
])>
    <div class="relative hidden h-[72px] w-24 place-items-center overflow-hidden rounded-[10px] bg-brand-soft/60 text-brand sm:grid">
        <x-vehicle-photo :vehicle="$booking->vehicle" icon-class="w-3/4" />
    </div>
    <div class="grid min-w-0 gap-1">
        <div class="flex flex-wrap items-center gap-2">
            <b class="text-[15px]">{{ $booking->vehicle->model }}</b> <span class="plate">{{ $booking->vehicle->maskedPlate() }}</span>
            @if ($pending)
                @if ($booking->isAwaitingKyc())
                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">Menunggu verifikasi KTP penyewa</span>
                @else
                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">Jawab dalam {{ $booking->minutesLeftToConfirm() }} menit</span>
                @endif
            @elseif ($booking->status === BookingStatus::Dikonfirmasi)
                <span class="chip chip-brand">Siap diambil</span>
            @else
                <x-status-chip :status="$booking->status" />
            @endif
        </div>
        <p class="text-[13px] text-muted">
            <span class="text-ink">{{ $booking->user->name }}</span> · @if ($kycOk)<span class="font-semibold text-emerald-700">KTP terverifikasi</span>@else<span class="font-semibold text-amber-700">KTP sedang diperiksa</span>@endif · {{ $booking->code }} ·
            {{ $booking->start_date->translatedFormat('D, j M') }} – {{ $booking->end_date->translatedFormat('D, j M') }} · {{ $booking->days }} hari ·
            {{ $booking->deliver ? 'Diantar ke '.$booking->delivery_address : 'Ambil di lokasi' }}
        </p>
        @if ($booking->note)
            <p class="text-[13px]">Catatan: {{ $booking->note }}</p>
        @endif
        <p class="text-[13px] tabular-nums text-muted">
            Nilai sewa {{ rupiah($booking->subtotal + $booking->delivery_fee) }} · Komisi {{ (int) round(config('rodalokal.commission_rate') * 100) }}% −{{ rupiah($booking->commission_amount) }} ·
            <b class="text-ink">Kamu terima {{ rupiah($booking->partner_payout) }}</b>
        </p>
        @if ($booking->status === BookingStatus::MenungguKonfirmasiKembali)
            <p class="text-[13px]">Penyewa menandai sudah dikembalikan {{ $booking->return_requested_at->diffForHumans() }}. Bila tidak kamu konfirmasi, sistem mengonfirmasi otomatis {{ $booking->return_requested_at->copy()->addHours((int) config('rodalokal.return_auto_confirm_hours'))->translatedFormat('j M H.i') }}.</p>
        @endif
    </div>
    @if ($pending)
        <div class="flex flex-wrap gap-2 sm:col-start-2">
            <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'terima']) }}">@csrf<button class="btn btn-sm disabled:cursor-not-allowed disabled:opacity-50" @disabled(! $kycOk)>Terima pesanan</button></form>
            <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'tolak']) }}" onsubmit="return confirm('Tolak pesanan ini? Penyewa mendapat uang kembali 100%.')">@csrf<button class="btn-danger btn-sm">Tolak</button></form>
            @unless ($kycOk)<p class="w-full text-xs text-amber-800">Bisa diterima setelah admin menyetujui KTP penyewa.</p>@endunless
        </div>
    @elseif (in_array($booking->status, BookingStatus::inRental(), true))
        <div class="flex flex-wrap gap-2 sm:col-start-2">
            <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'kembali']) }}" onsubmit="return confirm('Konfirmasi kendaraan sudah kembali dalam kondisi baik? Dana sewa akan dicairkan dan deposit dikembalikan.')">@csrf<button class="btn btn-sm">Konfirmasi kendaraan kembali</button></form>
            @if ($booking->deposit > 0)
                <a class="btn-out btn-sm" href="{{ route('mitra.claims.create', $booking) }}">Ada kerusakan</a>
            @endif
            <a class="btn-out btn-sm" href="{{ route('mitra.tracking.index') }}"><x-icon name="gps" /> Lacak di peta</a>
        </div>
    @endif
</div>
