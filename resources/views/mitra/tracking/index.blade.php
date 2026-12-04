@use('App\Enums\AlertType')
@use('App\Enums\ImmobilizeStatus')
<x-mitra-layout title="Lacak armada" subtitle="Diperbarui tiap 5 detik">
    <div class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_380px] lg:gap-x-5" x-data="trackMap(@js($mapConfig))">
        {{-- Peringatan: paling atas di ponsel, kolom kanan di desktop --}}
        <div class="grid content-start gap-3 lg:col-start-2 lg:row-start-1">
            @if ($board['alerts']->isNotEmpty())
                <h2 class="flex items-center gap-2 text-base font-bold">Peringatan <span class="count count-bad">{{ $board['alerts']->count() }}</span></h2>
                @foreach ($board['alerts'] as $alert)
                    @php
                        $customer = $alert->booking->user;
                        $plate = $alert->vehicle->maskedPlate();
                    @endphp
                    <div class="grid gap-2 rounded-2xl border-2 border-red-200 bg-red-50 p-4 text-sm" role="alert">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wide text-red-700">{{ $alert->type === AlertType::KeluarZona ? 'Keluar zona sewa' : 'Sinyal GPS hilang' }}</span>
                            <span class="text-xs text-red-700">{{ $alert->created_at->diffForHumans() }}</span>
                        </div>
                        <div>
                            <p class="text-[15px] font-bold">{{ $alert->vehicle->model }} <span class="plate">{{ $plate }}</span></p>
                            @if ($alert->type === AlertType::KeluarZona)
                                <b class="text-red-800">{{ $plate }} keluar zona sewa</b>
                                <p class="text-[13px] text-muted">{{ $alert->vehicle->model }} · penyewa {{ $customer->name }} · {{ $alert->created_at->format('H.i') }} · {{ $alert->speed_kmh }} km/j menjauh dari zona.</p>
                            @else
                                <b class="text-red-800">Sinyal GPS {{ $plate }} hilang</b>
                                <p class="text-[13px] text-muted">{{ $alert->vehicle->model }} · penyewa {{ $customer->name }} · sejak {{ $alert->created_at->format('H.i') }}. Tracker mungkin dicabut atau kendaraan di area tanpa sinyal. Posisi terakhir ditandai di peta.</p>
                            @endif
                        </div>
                        @if ($alert->contact_revealed_at)
                            <p class="tabular-nums">Telepon penyewa: <b>{{ $customer->phone ?? '–' }}</b></p>
                        @endif
                        @if ($alert->immobilize_status === ImmobilizeStatus::Pending)
                            <p>Perintah kunci mesin terkirim. Mesin akan mati saat kendaraan berhenti.</p>
                        @elseif ($alert->immobilize_status === ImmobilizeStatus::Locked)
                            <p><b>Mesin terkunci.</b> Kendaraan berhenti di posisi terakhir.</p>
                        @endif
                        <div class="flex gap-2">
                            @unless ($alert->contact_revealed_at)
                                <form method="POST" action="{{ route('mitra.alerts.update', [$alert, 'hubungi']) }}" class="flex-1">@csrf<button class="btn-out w-full min-h-[44px] text-sm" title="Hubungi penyewa" aria-label="Hubungi penyewa">Hubungi</button></form>
                            @endunless
                            @if ($alert->type === AlertType::KeluarZona && $alert->immobilize_status === ImmobilizeStatus::None)
                                <form method="POST" action="{{ route('mitra.alerts.update', [$alert, 'kunci']) }}" class="flex-1" onsubmit="return confirm('Kirim perintah kunci mesin? Demi keselamatan, mesin baru mati saat kendaraan berhenti.')">@csrf<button class="btn w-full min-h-[44px] whitespace-nowrap !px-2 text-sm" title="Kunci mesin saat berhenti" aria-label="Kunci mesin saat berhenti">Kunci mesin</button></form>
                            @endif
                            <form method="POST" action="{{ route('mitra.alerts.update', [$alert, 'aman']) }}">@csrf<button class="btn-ghost min-h-[44px] px-4 text-sm" title="Tandai aman" aria-label="Tandai aman">Aman</button></form>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="chip-ok flex items-center gap-3 rounded-2xl border px-4 py-3 text-sm">Semua kendaraan aman di dalam zona sewa.</div>
            @endif
        </div>

        {{-- Peta + legenda --}}
        <div class="grid content-start gap-3 lg:col-start-1 lg:row-span-2 lg:row-start-1 lg:self-start lg:sticky lg:top-[76px]">
            <div x-ref="map" class="h-[260px] rounded-2xl border border-line lg:h-[calc(100vh-190px)]" role="region" aria-label="Peta posisi armada {{ $partner->name }}"></div>
            <div class="flex flex-wrap gap-x-4 gap-y-1 px-1 text-xs text-muted">
                <span class="inline-flex items-center gap-1.5"><i class="inline-block h-2.5 w-2.5 rounded-full bg-brand"></i> Disewa</span>
                <span class="inline-flex items-center gap-1.5"><i class="inline-block h-2.5 w-2.5 rounded-full bg-accent"></i> Siap diambil</span>
                <span class="inline-flex items-center gap-1.5"><i class="inline-block h-2.5 w-2.5 rounded-full bg-slate-400"></i> Di garasi</span>
                <span class="inline-flex items-center gap-1.5"><i class="inline-block h-2.5 w-2.5 rounded-full bg-red-600"></i> Perlu dicek</span>
                <span>Garis putus-putus: batas zona sewa</span>
            </div>
        </div>

        {{-- Daftar kendaraan + bantuan --}}
        <div class="grid content-start gap-3 lg:col-start-2 lg:row-start-2">
            <h2 class="text-base font-bold">Armada ({{ count($board['vehicles']) }})</h2>
            @foreach ($board['vehicles'] as $v)
                <div class="card !py-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[15px] font-bold">{{ $v['model'] }} <span class="plate">{{ $v['plate'] }}</span></p>
                            @if ($v['customer'])
                                <p class="text-[13px] text-muted">{{ $v['customer'] }} · s/d {{ $v['until'] }}</p>
                            @endif
                            <p class="text-[13px] text-muted" x-text="info({{ $v['id'] }})">{{ $v['updated'] }}</p>
                        </div>
                        @switch ($v['state'])
                            @case ('alert') <span class="chip chip-bad shrink-0">Perlu dicek</span> @break
                            @case ('lost') <span class="chip chip-bad shrink-0">Sinyal hilang</span> @break
                            @case ('active') <span class="chip chip-ok shrink-0">Disewa · bergerak</span> @break
                            @case ('ready') <span class="chip chip-warn shrink-0">Siap diambil</span> @break
                            @default <span class="chip shrink-0">Di garasi</span>
                        @endswitch
                    </div>
                </div>
            @endforeach

            <details class="card text-sm">
                <summary class="min-h-[28px] cursor-pointer font-semibold">Dari mana posisi ini?</summary>
                <p class="mt-2 text-muted">Posisi berasal dari <b>GPS tracker yang terpasang di kendaraan</b>, bukan dari HP penyewa. Penyewa menyetujui pelacakan saat memesan, dan posisi hanya tampil selama masa sewa.</p>
            </details>

            <details class="card text-sm">
                <summary class="min-h-[28px] cursor-pointer font-semibold">Mencoba tanpa alat GPS?</summary>
                <p class="mt-2 text-muted">Jalankan simulator di terminal proyek:</p>
                <code class="mt-1 block rounded bg-mint px-2 py-1 font-mono text-xs">php artisan gps:simulate</code>
                <p class="mt-2 text-muted">Tambahkan <code>--keluar-zona=KODE</code> untuk membuat kendaraan keluar zona, atau <code>--putus=KODE</code> untuk menghentikan sinyal satu pesanan.</p>
            </details>
        </div>
    </div>
</x-mitra-layout>
