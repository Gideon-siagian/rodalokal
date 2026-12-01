@php
    $heroVehicle = $vehicles->first(fn ($v) => $v->photo_path);
    $rentals = $vehicles->pluck('partner')->unique('id')->values();
@endphp
<x-site-layout :title="'Sewa motor & mobil di '.$city->name">
    <section class="px-4 lg:px-14">
        <div data-hero-banner class="relative rounded-b-[28px] bg-brand-deep bg-cover bg-[center_60%] pb-5 sm:h-[430px] sm:pb-0"
            @if ($heroVehicle) style="background-image: url('{{ $heroVehicle->photoUrl() }}')" @endif>
            <div class="absolute inset-0 rounded-b-[28px] bg-brand-deep/60 sm:bg-transparent sm:bg-gradient-to-r sm:from-brand-deep/75 sm:via-brand-deep/30 sm:to-transparent"></div>
            <h1 class="relative max-w-xl px-6 pt-10 text-[30px] font-extrabold leading-[1.12] text-white drop-shadow-lg sm:absolute sm:left-14 sm:top-16 sm:p-0 sm:text-[46px]">Sewa motor &amp; mobil dari rental lokal, dalam sekejap.</h1>
            <form method="GET" action="{{ route('search.go') }}" class="relative mx-3 mt-6 max-w-[980px] rounded-2xl bg-brand-deep p-4 text-white shadow-[0_18px_40px_rgba(13,31,51,.25)] sm:absolute sm:inset-x-8 sm:-bottom-16 sm:mx-auto sm:mt-0 sm:px-5 sm:pb-5">
                <p class="mb-3 text-center text-sm font-semibold sm:text-[17px]">Bandingkan harga rental di sekitarmu, bayar aman lewat Rodalokal</p>
                <div class="grid gap-1 rounded-[10px] bg-white p-1.5 text-ink sm:grid-cols-2 lg:grid-cols-[1.3fr_1fr_1fr_auto] lg:gap-0">
                    <label class="px-3.5 py-1.5 lg:border-r lg:border-line">
                        <span class="block text-[11px] font-medium text-muted">Kota</span>
                        <select name="kota" class="w-full border-0 bg-transparent p-0 pr-7 text-sm font-semibold focus:ring-0">
                            @foreach ($cities as $c)
                                <option value="{{ $c->slug }}" @selected($c->is($city))>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="px-3.5 py-1.5 lg:border-r lg:border-line">
                        <span class="block text-[11px] font-medium text-muted">Tanggal ambil</span>
                        <input type="date" name="mulai" value="{{ $filters->start->toDateString() }}" min="{{ today()->toDateString() }}" class="w-full border-0 bg-transparent p-0 text-sm font-semibold focus:ring-0">
                    </label>
                    <label class="px-3.5 py-1.5">
                        <span class="block text-[11px] font-medium text-muted">Tanggal kembali</span>
                        <input type="date" name="selesai" value="{{ $filters->end->toDateString() }}" min="{{ $filters->start->copy()->addDay()->toDateString() }}" class="w-full border-0 bg-transparent p-0 text-sm font-semibold focus:ring-0">
                    </label>
                    @foreach ($filters->persistentExceptDates() as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <button class="btn rounded-lg sm:col-span-2 lg:col-span-1 lg:px-7">Cari kendaraan</button>
                </div>
            </form>
        </div>
    </section>

    <ul class="wrap mt-8 flex flex-wrap justify-center gap-x-8 gap-y-2 text-[13px] text-muted sm:mt-24">
        <li><b class="text-brand">✓</b> Rental dicek legalitasnya</li>
        <li><b class="text-brand">✓</b> Uang ditahan sampai sewa selesai</li>
        <li><b class="text-brand">✓</b> 100% kembali jika rental batal</li>
    </ul>

    <div class="wrap pt-10" x-data="{ selected: null, view: 'list' }" @rental-selected.window="selected = $event.detail.id">
        <div class="section-head">
            <div>
                <h2>Rekomendasi di {{ $city->name }}</h2>
                <p>{{ $vehicles->count() }} kendaraan di {{ $city->name }} · {{ $filters->start->translatedFormat('D, j M') }} – {{ $filters->end->translatedFormat('D, j M') }} · {{ $filters->days() }} hari</p>
            </div>
            <div class="flex items-center gap-2">
                <form method="GET" action="{{ route('search', $city) }}">
                    @foreach (Arr::except($filters->query(), ['urut']) as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <select name="urut" class="input w-auto py-2 font-semibold" onchange="this.form.submit()" aria-label="Urutkan">
                        @foreach (['rekomendasi' => 'Urutkan: Rekomendasi', 'termurah' => 'Harga termurah', 'terdekat' => 'Terdekat dari '.$city->center_label, 'rating' => 'Rating tertinggi'] as $value => $label)
                            <option value="{{ $value }}" @selected($filters->urut === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <noscript><button class="btn-ghost btn-sm">Urutkan</button></noscript>
                </form>
                <button type="button" class="btn-out lg:hidden" :aria-pressed="view === 'map'" @click="view = view === 'list' ? 'map' : 'list'; view === 'map' && $dispatch('map-shown')" x-text="view === 'list' ? 'Lihat di peta' : 'Lihat daftar'">Lihat di peta</button>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            @foreach (['semua' => 'Semua', 'motor' => 'Motor', 'mobil' => 'Mobil'] as $value => $label)
                <a href="{{ $filters->url($city, ['jenis' => $value]) }}" @if ($filters->type === $value) aria-current="true" @endif @class(['tog', 'tog-on' => $filters->type === $value])>{{ $label }}</a>
            @endforeach
            <a href="{{ $filters->url($city, ['antar' => $filters->antar ? null : 1]) }}" @if ($filters->antar) aria-current="true" @endif @class(['tog', 'tog-on' => $filters->antar])>Bisa diantar</a>
            <a href="{{ $filters->url($city, ['tanpa_deposit' => $filters->tanpaDeposit ? null : 1]) }}" @if ($filters->tanpaDeposit) aria-current="true" @endif @class(['tog', 'tog-on' => $filters->tanpaDeposit])>Tanpa deposit</a>
            <a href="{{ $filters->url($city, ['sopir' => $filters->sopir === 'lepas' ? null : 'lepas']) }}" @if ($filters->sopir === 'lepas') aria-current="true" @endif @class(['tog', 'tog-on' => $filters->sopir === 'lepas'])>Lepas kunci</a>
            <a href="{{ $filters->url($city, ['sopir' => $filters->sopir === 'sopir' ? null : 'sopir']) }}" @if ($filters->sopir === 'sopir') aria-current="true" @endif @class(['tog', 'tog-on' => $filters->sopir === 'sopir'])>Dengan sopir</a>
        </div>

        <div class="grid gap-6 pb-12 pt-5 lg:grid-cols-[minmax(0,1fr)_400px] lg:items-start">
            <section class="min-w-0" :class="view === 'map' && 'hidden lg:block'">
                @if ($vehicles->isEmpty())
                    <div class="grid justify-items-center gap-2 rounded-2xl bg-mint p-10 text-center">
                        <h3 class="text-lg">Belum ada yang cocok</h3>
                        <p class="text-muted">Coba hapus filter, atau pilih kota lain.</p>
                        <a class="btn-out" href="{{ $filters->url($city, ['jenis' => 'semua', 'antar' => null, 'tanpa_deposit' => null, 'sopir' => null]) }}">Hapus filter</a>
                    </div>
                @else
                    <div class="grid gap-x-4 gap-y-6 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($vehicles as $vehicle)
                            <x-vehicle-card :vehicle="$vehicle" :days="$filters->days()" />
                        @endforeach
                    </div>
                @endif
            </section>

            <aside class="grid gap-2 lg:sticky lg:top-24" :class="view === 'list' && 'hidden lg:grid'"
                x-data="searchMap(@js($mapConfig))" @map-shown.window="resize()">
                <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-soft">
                    <div x-ref="map" class="h-[440px]" role="region" aria-label="Peta lokasi rental di {{ $city->name }}"></div>
                    <p class="px-4 py-3 text-sm text-muted" x-show="!selected">Klik label harga di peta untuk menyorot rental itu di daftar.</p>
                    <div class="flex items-center justify-between gap-2 px-4 py-3 text-sm" x-show="selected" x-cloak>
                        <span x-text="selectedText()"></span>
                        <button type="button" class="btn-ghost btn-sm" @click="select(selected)">Tampilkan semua</button>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    @if ($rentals->isNotEmpty())
    <section class="band">
        <div class="wrap py-10">
            <div class="section-head">
                <div>
                    <h2>Rental di {{ $city->name }}</h2>
                    <p>Rental lokal yang armadanya muncul di pencarian ini</p>
                </div>
                <a class="btn-out" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ urlencode('rental motor '.$city->name) }}">Buka area {{ $city->name }} di Google Maps</a>
            </div>
            <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($rentals as $rental)
                    <div class="flex justify-between gap-3 rounded-2xl border border-line bg-white px-4 py-3.5">
                        <div>
                            <b class="block text-[15px]">{{ $rental->name }}</b>
                            <span class="text-[13px] text-muted">{{ $rental->area }} · membalas {{ $rental->response_label }}</span>
                        </div>
                        <span class="whitespace-nowrap font-bold text-brand"><span class="text-accent">★</span> {{ $rental->ratingLabel() }}</span>
                    </div>
                @endforeach
                <div class="flex items-center justify-between gap-3 rounded-2xl border border-brand/30 bg-brand-soft px-4 py-3.5">
                    <div>
                        <b class="block text-[15px]">Punya rental motor/mobil?</b>
                        <span class="text-[13px] text-muted">Daftar gratis, komisi {{ (int) round(config('rodalokal.commission_rate') * 100) }}% hanya saat ada pesanan.</span>
                    </div>
                    <a class="btn btn-sm" href="{{ route('mitra.register') }}">Daftar</a>
                </div>
            </div>
        </div>
    </section>
    @endif

    <section id="cara" class="wrap scroll-mt-20 py-12" aria-label="Cara kerja">
        <div class="section-head">
            <div>
                <h2>Cara sewa di Rodalokal</h2>
                <p>Tiga langkah, tanpa titip KTP fisik</p>
            </div>
        </div>
        <div class="mt-5 grid gap-5 md:grid-cols-3">
            @foreach ([
                ['Cari & bandingkan', 'Lihat harga dan lokasi di peta. Centang "Bandingkan" untuk menjajarkan 2–3 rental.'],
                ['Bayar aman', 'Uang ditahan platform. Kontak dan alamat rental terbuka setelah pesanan dikonfirmasi.'],
                ['Ambil & jalan', 'Serah terima dengan foto kondisi. Deposit kembali otomatis setelah kendaraan dikembalikan.'],
            ] as $i => [$title, $text])
                <div class="rounded-2xl bg-slate-100 p-6">
                    <span class="mb-3 grid h-10 w-10 place-items-center rounded-xl bg-brand font-bold text-white">{{ $i + 1 }}</span>
                    <h3 class="text-base">{{ $title }}</h3>
                    <p class="mt-1 text-sm leading-relaxed text-muted">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </section>
</x-site-layout>
