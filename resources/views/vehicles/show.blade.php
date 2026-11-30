@php
    $partner = $vehicle->partner;
    $inCompare = in_array($vehicle->id, $compareIds ?? [], true);
    $checkoutQuery = array_filter(['mulai' => $filters->start->toDateString(), 'selesai' => $filters->end->toDateString(), 'antar' => $deliver ? 1 : null]);
@endphp
<x-site-layout :title="$vehicle->model.' · '.$partner->name">
    <div class="wrap py-5">
        <a href="{{ $filters->url($vehicle->city) }}" class="link text-sm">← Kembali ke {{ $vehicle->city->name }}</a>

        <div class="mt-4 grid gap-7 lg:grid-cols-[minmax(0,1fr)_370px] lg:items-start">
            <div class="grid min-w-0 gap-5">
                <div class="relative grid aspect-[16/9] place-items-center overflow-hidden rounded-[20px] bg-brand-soft/60 sm:aspect-[21/9] text-brand">
                    <x-vehicle-photo :vehicle="$vehicle" icon-class="w-1/3" />
                    <span class="plate absolute bottom-3 left-3">{{ $vehicle->maskedPlate() }}</span>
                    <span class="absolute right-3 top-3 flex flex-wrap justify-end gap-1.5">
                        @if ($booked)<span class="badge bg-red-600 text-white">Penuh di tanggal ini</span>@endif
                        <span class="badge"><x-icon name="gps" class="h-3.5 w-3.5" /> GPS aktif</span>
                    </span>
                </div>

                <div class="grid gap-1">
                    <h1 class="text-3xl sm:text-[34px]">{{ $vehicle->model }} <span class="font-medium text-muted">{{ $vehicle->year }}</span></h1>
                    <p class="flex flex-wrap items-center gap-1.5 text-sm text-muted">
                        <x-icon name="shield" class="text-emerald-600" /> {{ $partner->name }} ·
                        <span class="text-accent">★</span><b class="text-ink">{{ $partner->ratingLabel() }}</b> ({{ $partner->trips_count }} sewa) ·
                        membalas {{ $partner->response_label }}
                    </p>
                </div>

                <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ([
                        ['check', 'Jenis sewa', $vehicle->rentLabel()],
                        ['gear', 'Transmisi · kapasitas', $vehicle->transmission.' · '.$vehicle->capacity_label],
                        ['wallet', 'Deposit', $vehicle->deposit ? rupiah($vehicle->deposit) : 'Tanpa deposit'],
                        ['truck', 'Antar-jemput', $vehicle->deliveryLabel()],
                    ] as [$icon, $term, $value])
                        <div class="flex gap-3 rounded-2xl bg-mint px-3.5 py-3">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white text-brand"><x-icon :name="$icon" /></span>
                            <div><dt class="text-xs text-muted">{{ $term }}</dt><dd class="text-sm font-semibold">{{ $value }}</dd></div>
                        </div>
                    @endforeach
                </dl>

                @if ($vehicle->features)
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($vehicle->features as $feature)
                            <span class="rounded-md bg-mint px-2 py-0.5 text-xs text-muted">{{ $feature }}</span>
                        @endforeach
                    </div>
                @endif

                <section class="panel grid gap-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-xl">Lokasi rental</h2>
                        <span class="text-sm text-muted">{{ km($distance) }} dari {{ $vehicle->city->center_label }}</span>
                    </div>
                    <div x-data="areaMap(@js($areaMap))">
                        <div x-ref="map" class="h-72 rounded-xl" role="region" aria-label="Perkiraan lokasi {{ $partner->name }}"></div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                        <span><b>{{ $partner->area }}</b><br><span class="text-muted">Alamat persis dibagikan setelah pesanan dikonfirmasi.</span></span>
                        <a class="btn-ghost btn-sm" target="_blank" rel="noopener"
                            href="https://www.google.com/maps/search/?api=1&query={{ urlencode($partner->area.', '.$vehicle->city->name) }}">
                            <x-icon name="ext" /> Lihat area di Google Maps
                        </a>
                    </div>
                </section>

                <section class="panel grid gap-2">
                    <h2 class="text-xl">Ketentuan sewa</h2>
                    <ul class="list-disc space-y-1.5 pl-5 text-sm">
                        <li>Identitas diverifikasi online (foto KTP + selfie). Rental tidak boleh meminta KTP fisik.</li>
                        <li>{{ $vehicle->with_driver ? 'Sudah dengan sopir, tidak perlu SIM.' : 'Wajib punya SIM '.($vehicle->type === 'motor' ? 'C' : 'A').' yang masih berlaku.' }}</li>
                        <li>Kendaraan dilengkapi GPS tracker. Lokasinya terlihat oleh rental hanya selama masa sewa, untuk mencegah pencurian.</li>
                        <li>Kondisi kendaraan difoto bersama saat serah terima dan saat kembali.</li>
                        @if ($vehicle->deposit)
                            <li>Deposit {{ rupiah($vehicle->deposit) }} ditahan platform, kembali otomatis 1×24 jam setelah unit dikembalikan dalam kondisi baik.</li>
                        @endif
                        <li>Gratis batal sebelum rental mengonfirmasi. Setelah dikonfirmasi: batal lebih dari 48 jam sebelum ambil, uang kembali 100%; 24–48 jam, 50%; kurang dari 24 jam, tidak kembali.</li>
                    </ul>
                </section>

                <section id="chat" class="panel grid scroll-mt-24 gap-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-xl">Tanya rental</h2>
                        <span class="text-sm text-muted">Biasanya membalas {{ $partner->response_label }}</span>
                    </div>
                    <div class="flex gap-3 rounded-2xl bg-amber-50 px-4 py-3 text-sm">
                        <x-icon name="lock" class="mt-0.5 text-amber-700" />
                        <span>Nomor HP, alamat lengkap, dan ajakan transaksi di luar Rodalokal disensor otomatis sampai pesanan dikonfirmasi. Transaksi di luar platform tidak dilindungi.</span>
                    </div>
                    @auth
                        <div class="grid max-h-72 gap-2 overflow-y-auto p-1">
                            @forelse ($messages as $message)
                                <div @class([
                                    'max-w-[80%] rounded-2xl px-3 py-2 text-sm',
                                    'justify-self-end rounded-br-sm bg-brand text-white' => $message->sender === 'user',
                                    'justify-self-start rounded-bl-sm bg-mint' => $message->sender !== 'user',
                                ])>{{ $message->body }}</div>
                            @empty
                                <p class="text-sm text-muted">Belum ada percakapan. Tanyakan apa saja soal kendaraan ini.</p>
                            @endforelse
                        </div>
                        <form method="POST" action="{{ route('chat.store', $vehicle) }}" class="flex gap-2">
                            @csrf
                            <input name="body" class="input" placeholder="Contoh: boleh dibawa ke luar kota?" maxlength="500" required aria-label="Pesan untuk rental">
                            <button class="btn">Kirim</button>
                        </form>
                        <x-input-error :messages="$errors->get('body')" />
                    @else
                        <p class="text-sm"><a class="link" href="{{ route('login') }}">Masuk</a> untuk bertanya ke rental.</p>
                    @endauth
                </section>
            </div>

            <aside class="panel grid gap-4 lg:sticky lg:top-24">
                <p><span class="text-2xl font-bold tabular-nums">{{ rupiah($vehicle->price_per_day) }}</span> <span class="text-muted">/hari</span></p>
                <form method="GET" action="{{ route('vehicles.show', $vehicle) }}" class="grid gap-3">
                    <div class="grid grid-cols-2 gap-2">
                        <label><span class="field-label">Ambil</span>
                            <input type="date" name="mulai" value="{{ $filters->start->toDateString() }}" min="{{ today()->toDateString() }}" class="input" onchange="this.form.submit()"></label>
                        <label><span class="field-label">Kembali</span>
                            <input type="date" name="selesai" value="{{ $filters->end->toDateString() }}" min="{{ $filters->start->copy()->addDay()->toDateString() }}" class="input" onchange="this.form.submit()"></label>
                    </div>
                    @if ($vehicle->delivery_fee !== null)
                        <label class="flex items-start gap-2 text-sm">
                            <input type="checkbox" name="antar" value="1" @checked($deliver) onchange="this.form.submit()" class="mt-0.5 rounded border-slate-300 text-brand focus:ring-brand">
                            Antar ke hotel/rumah ({{ $vehicle->delivery_fee === 0 ? 'gratis' : '+'.rupiah($vehicle->delivery_fee) }})
                        </label>
                    @else
                        <p class="text-sm text-muted">Ambil dan kembalikan di lokasi rental, area {{ $partner->area }}.</p>
                    @endif
                    <noscript><button class="btn-ghost btn-sm">Hitung ulang</button></noscript>
                </form>

                <x-price-summary :q="$quote" />

                @if ($booked)
                    <button class="btn h-12 w-full text-base" disabled>Penuh di tanggal ini</button>
                @else
                    <a class="btn h-12 w-full text-base" href="{{ route('checkout.create', ['vehicle' => $vehicle, ...$checkoutQuery]) }}">Lanjut pesan</a>
                @endif

                <form method="POST" action="{{ route($inCompare ? 'compare.remove' : 'compare.add', $vehicle) }}">
                    @csrf
                    @if ($inCompare) @method('DELETE') @endif
                    <button class="btn-out w-full"><x-icon name="cols" /> {{ $inCompare ? 'Hapus dari perbandingan' : 'Tambah ke perbandingan' }}</button>
                </form>
                <p class="text-xs text-muted">Kamu belum ditagih. Kontak dan alamat lengkap rental dibuka setelah pesanan dikonfirmasi.</p>
            </aside>
        </div>
    </div>
</x-site-layout>
