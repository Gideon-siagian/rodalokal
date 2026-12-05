@use('App\Enums\BookingStatus')
@php($returning = $booking->status === BookingStatus::MenungguKonfirmasiKembali)
@php($inRental = in_array($booking->status, BookingStatus::inRental(), true))
<div class="card">
    <div class="flex gap-3">
        <div class="relative h-[52px] w-[52px] shrink-0 overflow-hidden rounded-[10px] bg-brand-soft/60 text-brand">
            <x-vehicle-photo :vehicle="$booking->vehicle" icon-class="w-3/4" />
        </div>
        <div class="min-w-0 flex-1">
            @if ($booking->status === BookingStatus::Dikonfirmasi)
                <span class="chip chip-brand">Siap diambil</span>
            @elseif ($returning)
                <span class="chip chip-warn">Sudah dikembalikan</span>
            @else
                <x-status-chip :status="$booking->status" />
            @endif
            <div class="mt-1 flex flex-wrap items-center gap-2">
                <b class="text-[15px]">{{ $booking->vehicle->model }}</b>
                <span class="plate">{{ $booking->vehicle->maskedPlate() }}</span>
            </div>
            <p class="text-[13px] text-muted">
                <span class="text-ink">{{ $booking->user->name }}</span> ·
                @if ($returning)
                    s.d. {{ $booking->end_date->translatedFormat('D, j M') }}
                @elseif ($booking->status === BookingStatus::Dikonfirmasi)
                    mulai {{ $booking->start_date->translatedFormat('D, j M') }}
                @else
                    kembali {{ $booking->end_date->translatedFormat('D, j M') }}
                @endif
                · {{ $booking->code }}
            </p>
            <p class="text-[13px] text-muted">
                {{ $booking->deliver ? 'Diantar ke '.$booking->delivery_address : 'Ambil di lokasi' }}
                · <b class="tabular-nums text-ink">Kamu terima {{ rupiah($booking->partner_payout) }}</b>
            </p>
            @if ($booking->note)
                <p class="text-[13px]">Catatan: {{ $booking->note }}</p>
            @endif
        </div>
    </div>

    @if ($returning)
        <p class="mt-3 rounded-xl border border-amber-300 bg-amber-50 p-3 text-[13px] text-amber-900">Penyewa menandai sudah dikembalikan {{ $booking->return_requested_at->diffForHumans() }}. Bila tidak kamu konfirmasi, sistem mengonfirmasi otomatis {{ $booking->return_requested_at->copy()->addHours((int) config('rodalokal.return_auto_confirm_hours'))->translatedFormat('j M H.i') }}.</p>
    @endif

    @if ($inRental)
        <div class="mt-3 flex flex-wrap gap-2">
            @if ($booking->deposit > 0)
                <a class="btn-out max-lg:min-h-11 {{ $returning ? '' : 'btn-sm' }}" href="{{ route('mitra.claims.create', $booking) }}">Ada kerusakan</a>
            @endif
            <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'kembali']) }}" onsubmit="return confirm('Konfirmasi kendaraan sudah kembali dalam kondisi baik? Dana sewa akan dicairkan dan deposit dikembalikan.')" class="{{ $returning ? 'order-first basis-full' : '' }}">@csrf<button class="{{ $returning ? 'btn w-full' : 'btn-out btn-sm max-lg:min-h-11' }}">Konfirmasi kendaraan kembali</button></form>
            <a class="btn-out btn-sm max-lg:min-h-11" href="{{ route('mitra.tracking.index') }}"><x-icon name="gps" /> Lacak di peta</a>
        </div>
    @endif
</div>
