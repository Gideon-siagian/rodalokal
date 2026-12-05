<x-mitra-layout title="Pendapatan" :subtitle="now()->translatedFormat('F Y')" :back="route('mitra.more')">
    <div class="mx-auto flex max-w-3xl flex-col gap-3 lg:max-w-none">
        <div class="rounded-2xl bg-brand p-4 text-white lg:max-w-xl">
            <p class="text-[13px] text-[#D6DEE8]">Pendapatan bersih bulan ini</p>
            <div class="text-[26px] font-semibold leading-[34px]">{{ rupiah($stats['net']) }}</div>
            <div class="mt-2.5 grid grid-cols-3 gap-2">
                <div class="rounded-[10px] bg-white/10 p-2"><p class="text-xs text-[#D6DEE8]">Pesanan</p><b class="text-[15px]">{{ $stats['count'] }}</b></div>
                <div class="rounded-[10px] bg-white/10 p-2"><p class="text-xs text-[#D6DEE8]">Nilai sewa</p><b class="text-[15px]">{{ rupiah($stats['gmv']) }}</b></div>
                <div class="rounded-[10px] bg-white/10 p-2"><p class="text-xs text-[#D6DEE8]">Rating · terima</p><b class="text-[15px]">{{ $stats['rating'] }} · {{ $stats['acceptance'] }}</b></div>
            </div>
        </div>

        <div class="rounded-[10px] bg-brand-soft p-3 text-xs text-brand">Biaya layanan pelanggan (Rp5.000 motor / Rp15.000 mobil) masuk ke platform dan tidak mengurangi pendapatanmu. Dana dicairkan 1×24 jam setelah sewa selesai. Komisi {{ (int) round(config('rodalokal.commission_rate') * 100) }}% dari nilai sewa.</div>

        <h2 class="text-[15px] font-semibold">Riwayat</h2>

        {{-- Ponsel: daftar kartu --}}
        <div class="flex flex-col gap-2 lg:hidden">
            @forelse ($history as $booking)
                <div class="card !px-3.5 !py-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="truncate text-sm font-semibold">{{ $booking->vehicle->model }} · {{ $booking->code }}</div>
                            <div class="text-xs text-muted">{{ $booking->start_date->translatedFormat('j M') }}–{{ $booking->end_date->translatedFormat('j M') }} · komisi −{{ rupiah($booking->commission_amount) }}</div>
                        </div>
                        <div class="flex-shrink-0 text-right">
                            <div class="text-[15px] font-semibold text-brand">{{ rupiah($booking->partner_payout + $booking->deposit_deduction) }}</div>
                            @if ($booking->payout_status === 'released')<span class="chip chip-ok">Dicairkan</span>@else<span class="chip chip-warn">Ditahan</span>@endif
                        </div>
                    </div>
                    @if ($booking->deposit_deduction)<p class="mt-1 text-xs text-muted">termasuk potongan deposit {{ rupiah($booking->deposit_deduction) }}</p>@endif
                    @if ($booking->depositHeld())<p class="mt-1 text-xs text-muted">deposit ditahan (klaim berjalan)</p>@endif
                </div>
            @empty
                <p class="text-sm text-muted">Belum ada transaksi.</p>
            @endforelse
        </div>

        {{-- Desktop: tabel --}}
        <div class="card hidden overflow-x-auto !p-0 lg:block">
            <table class="w-full text-sm tabular-nums">
                <thead class="bg-mint text-left text-xs text-muted">
                    <tr class="[&_th]:px-3 [&_th]:py-2.5">
                        <th>Kode</th><th>Unit</th><th class="text-right">Nilai sewa</th><th class="text-right">Komisi</th><th class="text-right">Diterima</th><th>Status</th>
                    </tr>
                </thead>
                <tbody class="[&_td]:whitespace-nowrap [&_td]:border-t [&_td]:border-line [&_td]:px-3 [&_td]:py-2.5">
                    @forelse ($history as $booking)
                        <tr>
                            <td>{{ $booking->code }}</td>
                            <td>{{ $booking->vehicle->model }}</td>
                            <td class="text-right">{{ rupiah($booking->subtotal + $booking->delivery_fee) }}</td>
                            <td class="text-right">−{{ rupiah($booking->commission_amount) }}</td>
                            <td class="text-right font-semibold">{{ rupiah($booking->partner_payout + $booking->deposit_deduction) }}@if ($booking->deposit_deduction)<span class="block text-xs font-normal text-muted">termasuk potongan deposit {{ rupiah($booking->deposit_deduction) }}</span>@endif @if ($booking->depositHeld())<span class="block text-xs font-normal text-muted">deposit ditahan (klaim berjalan)</span>@endif</td>
                            <td>@if ($booking->payout_status === 'released')<span class="chip chip-ok">Dicairkan</span>@else<span class="chip chip-warn">Ditahan</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-mitra-layout>
