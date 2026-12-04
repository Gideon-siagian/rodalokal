@use('App\Enums\PartnerStatus')
@php($openClaims = $claims->filter(fn ($c) => $c->status->isOpen()))
<x-mitra-layout title="Pesanan" :subtitle="$partner->name.' · '.$partner->area">
    <x-slot:actions>
        <a class="btn btn-sm hidden lg:inline-flex" href="{{ route('mitra.vehicles.create') }}">+ Tambah kendaraan</a>
    </x-slot:actions>

    @if ($partner->status === PartnerStatus::Pending)
        <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900" role="status">
            <b>Rentalmu sedang diverifikasi admin.</b> Kendaraan belum tampil di pencarian. Sambil menunggu, lengkapi profil, lokasi, dan armada.
        </div>
    @elseif ($partner->status === PartnerStatus::Rejected)
        <div class="mb-4 rounded-xl border border-red-300 bg-red-50 p-3 text-sm text-red-800" role="alert">
            <b>Pendaftaran rental ditolak:</b> {{ rtrim($partner->status_reason, '.') }}. Hubungi admin untuk informasi lebih lanjut.
        </div>
    @endif

    @unless ($partner->hasPreciseLocation())
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900" role="status">
            <span><b>Lokasi rentalmu belum diatur.</b> Pelanggan belum bisa melihat petunjuk arah ke tempatmu.</span>
            <a class="btn btn-sm" href="{{ route('mitra.profile.edit') }}">Atur lokasi</a>
        </div>
    @endunless

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
        <div class="grid min-w-0 content-start gap-3">
            @forelse ($pending as $booking)
                @include('mitra.partials.incoming-card', ['booking' => $booking])
            @empty
                <div class="card text-center text-sm text-muted">
                    Tidak ada pesanan yang menunggu. Pesanan baru muncul di sini dan harus dijawab dalam 60 menit.
                </div>
            @endforelse

            <div x-data="{ tab: '{{ $returning->isNotEmpty() ? 'kembali' : 'berjalan' }}' }" class="grid content-start gap-3">
                <div class="seg lg:max-w-[420px]" role="group" aria-label="Pesanan lainnya">
                    <button type="button" class="seg-btn" :aria-pressed="tab === 'berjalan'" @click="tab = 'berjalan'">Berjalan · {{ $running->count() }}</button>
                    <button type="button" class="seg-btn" :aria-pressed="tab === 'kembali'" @click="tab = 'kembali'">Kembali · {{ $returning->count() }}</button>
                    <button type="button" class="seg-btn" :aria-pressed="tab === 'klaim'" @click="tab = 'klaim'">Klaim · {{ $openClaims->count() }}</button>
                </div>

                <section x-show="tab === 'berjalan'" @if ($returning->isNotEmpty()) x-cloak @endif class="grid content-start gap-3">
                    <h2 class="sr-only">Sedang berjalan</h2>
                    @forelse ($running as $booking)
                        @include('mitra.partials.order-card', ['booking' => $booking])
                    @empty
                        <p class="card text-sm text-muted">Belum ada sewa yang berjalan.</p>
                    @endforelse
                </section>

                <section x-show="tab === 'kembali'" @if ($returning->isEmpty()) x-cloak @endif class="grid content-start gap-3">
                    <h2 class="text-base font-bold">Menunggu konfirmasi pengembalian <span class="font-medium text-muted">({{ $returning->count() }})</span></h2>
                    @forelse ($returning as $booking)
                        @include('mitra.partials.order-card', ['booking' => $booking])
                    @empty
                        <p class="card text-sm text-muted">Tidak ada kendaraan yang menunggu dicek.</p>
                    @endforelse
                </section>

                <section x-show="tab === 'klaim'" x-cloak class="grid content-start gap-3">
                    <h2 class="sr-only">Klaim kerusakan</h2>
                    @forelse ($openClaims as $claim)
                        <div class="card flex flex-wrap items-center justify-between gap-2 text-sm">
                            <span><b>{{ $claim->booking->vehicle->model }}</b> · {{ $claim->booking->user->name }} · {{ rupiah($claim->amount) }} <span class="text-muted">· {{ $claim->booking->code }}</span></span>
                            <span class="chip {{ $claim->status->chipClass() }}">{{ $claim->status->label() }}</span>
                        </div>
                    @empty
                        <p class="card text-sm text-muted">Tidak ada klaim yang sedang berjalan.</p>
                    @endforelse
                    <a class="btn-out" href="{{ route('mitra.claims.index') }}">Semua klaim</a>
                </section>
            </div>
        </div>

        <aside class="hidden flex-col gap-4 lg:flex">
            <a href="{{ route('mitra.earnings') }}" class="block rounded-2xl bg-brand p-4 text-white shadow-card">
                <span class="text-[13px] text-brand-soft">Pendapatan bersih {{ now()->translatedFormat('F') }}</span>
                <span class="mt-1 block text-[26px] font-semibold leading-[34px] tabular-nums">{{ rupiah($stats['net']) }}</span>
                <span class="mt-1 block text-xs text-brand-soft">{{ $stats['count'] }} pesanan · rating {{ $stats['rating'] }} · terima {{ $stats['acceptance'] }}</span>
            </a>
            <div class="card">
                <b class="text-[15px]">Perlu perhatian</b>
                <ul class="mt-2 grid gap-1 text-[13px]">
                    @if ($alertCount > 0)
                        <li><a href="{{ route('mitra.tracking.index') }}" class="font-medium text-red-700 hover:underline">● {{ $alertCount }} peringatan pelacakan</a></li>
                    @endif
                    @foreach ($openClaims as $claim)
                        <li><a href="{{ route('mitra.claims.index') }}" class="text-amber-800 hover:underline">● Klaim {{ $claim->booking->vehicle->model }}: {{ $claim->status->label() }}</a></li>
                    @endforeach
                    @if ($alertCount === 0 && $openClaims->isEmpty())
                        <li class="text-muted">Semua aman.</li>
                    @endif
                </ul>
            </div>
        </aside>
    </div>
</x-mitra-layout>
