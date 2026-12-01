@props(['q', 'totalLabel' => 'Total bayar', 'depositLabel' => 'kembali setelah selesai'])
<dl {{ $attributes->merge(['class' => 'grid gap-2 text-sm leading-5 tabular-nums']) }}>
    <div class="flex justify-between gap-3"><dt>Sewa {{ rupiah($q->pricePerDay) }} × {{ $q->days }} hari</dt><dd>{{ rupiah($q->subtotal) }}</dd></div>
    @if ($q->deliveryFee)
        <div class="flex justify-between gap-3"><dt>Biaya antar</dt><dd>{{ rupiah($q->deliveryFee) }}</dd></div>
    @endif
    <div class="flex justify-between gap-3"><dt>Biaya layanan</dt><dd>{{ rupiah($q->serviceFee) }}</dd></div>
    <div class="flex justify-between gap-3 border-t border-line pt-2.5 text-[17px] font-semibold leading-6"><dt>{{ $totalLabel }}</dt><dd class="text-brand">{{ rupiah($q->total) }}</dd></div>
    @if ($q->deposit)
        <div class="flex justify-between gap-3"><dt>+ Deposit <span class="text-muted">· {{ $depositLabel }}</span></dt><dd class="whitespace-nowrap">{{ rupiah($q->deposit) }}</dd></div>
    @endif
</dl>
