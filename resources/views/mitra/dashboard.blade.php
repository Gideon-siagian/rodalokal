@use('App\Enums\PartnerStatus')
<x-mitra-layout title="Pesanan">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-[26px] text-brand">Pesanan</h1>
            <p class="text-sm text-muted">{{ $partner->name }} · {{ $partner->area }} · mitra sejak {{ $partner->since_year }} · komisi platform {{ (int) round(config('rodalokal.commission_rate') * 100) }}% dari nilai sewa</p>
        </div>
        <a class="btn" href="{{ route('mitra.vehicles.create') }}">+ Tambah kendaraan</a>
    </div>

    @if ($partner->status === PartnerStatus::Pending)
        <div class="mb-6 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm" role="status">
            <b>Rentalmu sedang diverifikasi admin.</b> Kendaraan belum tampil di pencarian. Sambil menunggu, lengkapi profil, lokasi, dan armada.
        </div>
    @elseif ($partner->status === PartnerStatus::Rejected)
        <div class="mb-6 rounded-2xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <b>Pendaftaran rental ditolak:</b> {{ rtrim($partner->status_reason, '.') }}. Hubungi admin untuk informasi lebih lanjut.
        </div>
    @endif

    @unless ($partner->hasPreciseLocation())
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm" role="status">
            <span><b>Lokasi rentalmu belum diatur.</b> Pelanggan belum bisa melihat petunjuk arah ke tempatmu.</span>
            <a class="btn btn-sm" href="{{ route('mitra.profile.edit') }}">Atur lokasi</a>
        </div>
    @endunless

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            'Pesanan bulan ini' => $stats['count'],
            'Nilai sewa (GMV)' => rupiah($stats['gmv']),
            'Pendapatan bersih' => rupiah($stats['net']),
            'Rating · tingkat terima' => $stats['rating'].' · '.$stats['acceptance'],
        ] as $label => $value)
            <div class="rounded-2xl bg-mint px-5 py-4">
                <span class="text-[13px] font-medium text-muted">{{ $label }}</span>
                <span class="mt-0.5 block text-[22px] font-bold tabular-nums text-ink">{{ $value }}</span>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 2xl:grid-cols-[1.2fr_1fr]">
        <section class="grid content-start gap-3">
            <h2 class="text-base font-bold">Pesanan masuk <span class="font-medium text-muted">({{ $pending->count() }})</span></h2>
            @forelse ($pending as $booking)
                @include('mitra.partials.order-card', ['booking' => $booking])
            @empty
                <div class="rounded-2xl bg-mint p-6 text-center text-sm text-muted">
                    Tidak ada pesanan yang menunggu. Pesanan baru muncul di sini dan harus dijawab dalam 60 menit.
                </div>
            @endforelse

            @if ($returning->isNotEmpty())
                <h2 class="mt-3 text-base font-bold">Menunggu konfirmasi pengembalian <span class="font-medium text-muted">({{ $returning->count() }})</span></h2>
                @foreach ($returning as $booking)
                    @include('mitra.partials.order-card', ['booking' => $booking])
                @endforeach
            @endif

            <h2 class="mt-3 text-base font-bold">Sedang berjalan</h2>
            @forelse ($running as $booking)
                @include('mitra.partials.order-card', ['booking' => $booking])
            @empty
                <p class="text-sm text-muted">Belum ada sewa yang berjalan.</p>
            @endforelse

            @if ($claims->isNotEmpty())
                <h2 class="mt-4 text-base font-bold">Klaim kerusakan</h2>
                @foreach ($claims as $claim)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-line bg-white px-4 py-3 text-sm">
                        <span><b>{{ $claim->booking->vehicle->model }}</b> · {{ $claim->booking->user->name }} · {{ rupiah($claim->amount) }} <span class="text-muted">· {{ $claim->booking->code }}</span></span>
                        <span class="chip {{ $claim->status->chipClass() }}">{{ $claim->status->label() }}</span>
                        @if (! $claim->status->isOpen())
                            <p class="w-full text-xs text-muted">potongan {{ rupiah($claim->approved_amount) }}@if ($claim->admin_note) · {{ $claim->admin_note }}@endif</p>
                        @endif
                    </div>
                @endforeach
            @endif
        </section>

        <section class="grid content-start gap-3">
            <h2 class="text-base font-bold">Riwayat &amp; pencairan</h2>
            <div class="overflow-x-auto rounded-2xl border border-line bg-white shadow-soft">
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
                                <td>
                                    @if ($booking->payout_status === 'released')
                                        <span class="chip chip-ok">Dicairkan</span>
                                    @else
                                        <span class="chip chip-warn">Ditahan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">Belum ada transaksi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-muted">Biaya layanan pelanggan (Rp5.000 motor / Rp15.000 mobil) masuk ke platform dan tidak mengurangi pendapatanmu. Dana dicairkan 1×24 jam setelah sewa selesai.</p>
        </section>
    </div>
</x-mitra-layout>
