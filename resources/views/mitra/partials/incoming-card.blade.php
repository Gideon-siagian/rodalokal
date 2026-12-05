@php($kycOk = $booking->user->isKycVerified())
@php($sisa = $booking->confirm_deadline ? sisa_waktu($booking->confirm_deadline, false) : null)
<div data-incoming-card class="card border-2 border-accent">
    <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1.5">
        <span class="whitespace-nowrap text-xs font-semibold uppercase tracking-[.06em] text-accent-dark">Pesanan baru</span>
        @if ($booking->isAwaitingKyc())
            <span class="chip chip-warn">Menunggu verifikasi KTP penyewa</span>
        @else
            <span class="inline-flex h-7 items-center gap-1 rounded-full bg-accent px-2.5 text-[13px] font-bold text-ink">
                <x-icon name="clock" class="h-4 w-4" />
                <span aria-hidden="true">{{ $sisa ?? '0 menit' }} lagi</span>
                <span class="sr-only">Jawab dalam {{ $booking->minutesLeftToConfirm() }} menit</span>
            </span>
        @endif
    </div>

    <div class="mt-3 flex gap-3">
        <div class="relative h-16 w-16 shrink-0 overflow-hidden rounded-[10px] bg-brand-soft/60 text-brand sm:h-[88px] sm:w-[88px]">
            <x-vehicle-photo :vehicle="$booking->vehicle" icon-class="w-3/4" />
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <b class="text-[17px] leading-6">{{ $booking->vehicle->model }}</b>
                <span class="plate">{{ $booking->vehicle->maskedPlate() }}</span>
            </div>
            <p class="text-[13px] text-muted">
                <span class="text-ink">{{ $booking->user->name }}</span> ·
                @if ($kycOk)<span class="font-semibold text-emerald-700">KTP terverifikasi</span>@else<span class="font-semibold text-amber-700">KTP sedang diperiksa</span>@endif
            </p>
            <p class="text-[13px] text-muted">
                {{ $booking->start_date->translatedFormat('D, j M') }} – {{ $booking->end_date->translatedFormat('D, j M') }} · {{ $booking->days }} hari ·
                {{ $booking->deliver ? 'Diantar ke '.$booking->delivery_address : 'Ambil di lokasi' }}
            </p>
            <p class="text-xs text-muted">{{ $booking->code }}</p>
        </div>
    </div>

    @if ($booking->note)
        <p class="mt-2 text-[13px]">Catatan: {{ $booking->note }}</p>
    @endif

    <div class="mt-3 flex items-end justify-between gap-3 border-t border-line pt-3">
        <span class="text-[13px] text-muted">Kamu terima<span class="block text-xs">setelah komisi {{ (int) round(config('rodalokal.commission_rate') * 100) }}%</span></span>
        <span class="text-right">
            <b class="text-[22px] font-bold leading-7 tabular-nums text-ink" aria-hidden="true">{{ rupiah($booking->partner_payout) }}</b>
            <span class="sr-only">Kamu terima {{ rupiah($booking->partner_payout) }}</span>
            <span class="block text-xs tabular-nums text-muted">Nilai sewa {{ rupiah($booking->subtotal + $booking->delivery_fee) }} · komisi −{{ rupiah($booking->commission_amount) }}</span>
        </span>
    </div>

    <div class="mt-3 flex gap-2">
        <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'tolak']) }}" onsubmit="return confirm('Tolak pesanan ini? Penyewa mendapat uang kembali 100%.')" class="w-24 shrink-0 sm:w-[120px]">@csrf<button class="btn-danger w-full">Tolak</button></form>
        <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'terima']) }}" class="flex-1">@csrf<button class="btn w-full disabled:cursor-not-allowed disabled:opacity-50" @disabled(! $kycOk)>Terima pesanan</button></form>
    </div>
    @unless ($kycOk)<p class="mt-2 text-xs text-amber-800">Bisa diterima setelah admin menyetujui KTP penyewa.</p>@endunless
</div>
