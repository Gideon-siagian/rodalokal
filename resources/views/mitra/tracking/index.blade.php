@use('App\Enums\AlertType')
@use('App\Enums\ImmobilizeStatus')
<x-mitra-layout title="Lacak armada">
    <div class="mb-4 grid gap-1">
        <h1 class="text-[26px] text-brand">Lacak armada</h1>
        <p class="text-sm text-muted">{{ $partner->name }} · posisi diperbarui otomatis tiap 5 detik</p>
    </div>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_380px] lg:items-start" x-data="trackMap(@js($mapConfig))">
        <div class="grid gap-3">
            <div class="rounded-2xl border border-line bg-white p-2 shadow-soft">
                <div x-ref="map" class="h-[480px] rounded-xl" role="region" aria-label="Peta posisi armada {{ $partner->name }}"></div>
                <div class="flex flex-wrap gap-4 px-2 pt-2 text-xs text-muted">
                    <span class="inline-flex items-center gap-1.5"><i class="inline-block h-2.5 w-2.5 rounded-full bg-brand"></i> Disewa</span>
                    <span class="inline-flex items-center gap-1.5"><i class="inline-block h-2.5 w-2.5 rounded-full bg-accent"></i> Siap diambil</span>
                    <span class="inline-flex items-center gap-1.5"><i class="inline-block h-2.5 w-2.5 rounded-full bg-slate-400"></i> Di garasi</span>
                    <span class="inline-flex items-center gap-1.5"><i class="inline-block h-2.5 w-2.5 rounded-full bg-red-600"></i> Perlu dicek</span>
                    <span>Garis putus-putus: batas zona sewa</span>
                </div>
            </div>
            <div class="flex gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm">
                <x-icon name="gps" class="mt-0.5 text-emerald-700" />
                <span>Posisi berasal dari <b>GPS tracker yang terpasang di kendaraan</b>, bukan dari HP penyewa. Penyewa menyetujui pelacakan saat memesan, dan posisi hanya tampil selama masa sewa.</span>
            </div>
        </div>

        <div class="grid content-start gap-3">
            @if ($board['alerts']->isNotEmpty())
                <h2 class="flex items-center gap-2 text-base font-bold">Peringatan <span class="count count-bad">{{ $board['alerts']->count() }}</span></h2>
                @foreach ($board['alerts'] as $alert)
                    @php
                        $customer = $alert->booking->user;
                        $plate = $alert->vehicle->maskedPlate();
                    @endphp
                    <div class="grid gap-2 rounded-xl border border-red-300 bg-red-50 p-4 text-sm" role="alert">
                        <div class="flex gap-2.5">
                            <x-icon name="alert" class="mt-0.5 h-5 w-5 text-red-700" />
                            <div>
                                @if ($alert->type === AlertType::KeluarZona)
                                    <b class="text-red-800">{{ $plate }} keluar zona sewa</b>
                                    <p>{{ $alert->vehicle->model }} · penyewa {{ $customer->name }} · {{ $alert->created_at->format('H.i') }} · {{ $alert->speed_kmh }} km/j menjauh dari zona.</p>
                                @else
                                    <b class="text-red-800">Sinyal GPS {{ $plate }} hilang</b>
                                    <p>{{ $alert->vehicle->model }} · penyewa {{ $customer->name }} · sejak {{ $alert->created_at->format('H.i') }}. Tracker mungkin dicabut atau kendaraan di area tanpa sinyal. Posisi terakhir ditandai di peta.</p>
                                @endif
                            </div>
                        </div>
                        @if ($alert->contact_revealed_at)
                            <p class="tabular-nums">Telepon penyewa: <b>{{ $customer->phone ?? '–' }}</b></p>
                        @endif
                        @if ($alert->immobilize_status === ImmobilizeStatus::Pending)
                            <p>Perintah kunci mesin terkirim. Mesin akan mati saat kendaraan berhenti.</p>
                        @elseif ($alert->immobilize_status === ImmobilizeStatus::Locked)
                            <p><b>Mesin terkunci.</b> Kendaraan berhenti di posisi terakhir.</p>
                        @endif
                        <div class="flex flex-wrap gap-2">
                            @unless ($alert->contact_revealed_at)
                                <form method="POST" action="{{ route('mitra.alerts.update', [$alert, 'hubungi']) }}">@csrf<button class="btn btn-sm">Hubungi penyewa</button></form>
                            @endunless
                            @if ($alert->type === AlertType::KeluarZona && $alert->immobilize_status === ImmobilizeStatus::None)
                                <form method="POST" action="{{ route('mitra.alerts.update', [$alert, 'kunci']) }}" onsubmit="return confirm('Kirim perintah kunci mesin? Demi keselamatan, mesin baru mati saat kendaraan berhenti.')">@csrf<button class="btn-danger btn-sm">Kunci mesin saat berhenti</button></form>
                            @endif
                            <form method="POST" action="{{ route('mitra.alerts.update', [$alert, 'aman']) }}">@csrf<button class="btn-out btn-sm">Tandai aman</button></form>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="flex gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm"><x-icon name="check" class="mt-0.5 text-emerald-700" /> Semua kendaraan aman di dalam zona sewa.</div>
            @endif

            <h2 class="mt-2 text-base font-bold">Armada ({{ count($board['vehicles']) }})</h2>
            @foreach ($board['vehicles'] as $v)
                <div class="grid gap-1 rounded-xl border border-line bg-white p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span><b>{{ $v['model'] }}</b> <span class="plate">{{ $v['plate'] }}</span></span>
                        @switch ($v['state'])
                            @case ('alert') <span class="chip chip-bad">Perlu dicek</span> @break
                            @case ('lost') <span class="chip chip-bad">Sinyal hilang</span> @break
                            @case ('active') <span class="chip chip-ok">Disewa · bergerak</span> @break
                            @case ('ready') <span class="chip chip-warn">Siap diambil</span> @break
                            @default <span class="chip">Di garasi</span>
                        @endswitch
                    </div>
                    @if ($v['customer'])
                        <p class="text-sm text-muted">Penyewa: {{ $v['customer'] }} · s/d {{ $v['until'] }}</p>
                    @endif
                    <p class="text-sm text-muted" x-text="info({{ $v['id'] }})">{{ $v['updated'] }}</p>
                </div>
            @endforeach

            <details class="rounded-xl border border-line bg-white p-3 text-sm">
                <summary class="cursor-pointer font-semibold">Mencoba tanpa alat GPS?</summary>
                <p class="mt-2 text-muted">Jalankan simulator di terminal proyek:</p>
                <code class="mt-1 block rounded bg-mint px-2 py-1 font-mono text-xs">php artisan gps:simulate</code>
                <p class="mt-2 text-muted">Tambahkan <code>--keluar-zona=KODE</code> untuk membuat kendaraan keluar zona, atau <code>--putus=KODE</code> untuk menghentikan sinyal satu pesanan.</p>
            </details>
        </div>
    </div>
</x-mitra-layout>
