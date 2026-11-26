@props(['q', 'totalLabel' => 'Total bayar'])
<div class="grid gap-2 text-sm tabular-nums">
    <div class="flex justify-between gap-3"><span>{{ rupiah($q->pricePerDay) }} × {{ $q->days }} hari</span><span>{{ rupiah($q->subtotal) }}</span></div>
    @if ($q->deliveryFee)
        <div class="flex justify-between gap-3"><span>Antar-jemput</span><span>{{ rupiah($q->deliveryFee) }}</span></div>
    @endif
    <div class="flex justify-between gap-3"><span>Biaya layanan</span><span>{{ rupiah($q->serviceFee) }}</span></div>
    <div class="flex justify-between gap-3 border-t border-line pt-2 text-base font-bold"><span>{{ $totalLabel }}</span><span>{{ rupiah($q->total) }}</span></div>
    @if ($q->deposit)
        <div class="flex justify-between gap-3 text-xs text-muted"><span>Deposit ditahan (kembali)</span><span>{{ rupiah($q->deposit) }}</span></div>
    @endif
</div>
