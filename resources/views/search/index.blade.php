<x-site-layout :title="'Sewa motor & mobil di '.$city->name">
    <section class="bg-brand-soft">
        <div class="wrap grid gap-5 py-8">
            <div class="grid gap-2">
                <h1 class="text-3xl sm:text-4xl">Sewa motor &amp; mobil dari rental lokal terpercaya</h1>
                <p class="max-w-2xl text-muted">Lihat lokasi rental di peta, bandingkan harga dan layanannya, lalu bayar aman lewat platform.</p>
            </div>
            <form method="GET" action="{{ route('search.go') }}" class="grid gap-3 rounded-2xl bg-white p-4 shadow-soft sm:grid-cols-2 lg:grid-cols-[1.3fr_1fr_1fr_auto] lg:items-end">
                <label class="sm:col-span-2 lg:col-span-1">
                    <span class="field-label">Mau sewa di kota mana?</span>
                    <select name="kota" class="input">
                        @foreach ($cities as $c)
                            <option value="{{ $c->slug }}" @selected($c->is($city))>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span class="field-label">Tanggal ambil</span>
                    <input type="date" name="mulai" value="{{ $filters->start->toDateString() }}" min="{{ today()->toDateString() }}" class="input">
                </label>
                <label>
                    <span class="field-label">Tanggal kembali</span>
                    <input type="date" name="selesai" value="{{ $filters->end->toDateString() }}" min="{{ $filters->start->copy()->addDay()->toDateString() }}" class="input">
                </label>
                @foreach ($filters->persistentExceptDates() as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <button class="btn sm:col-span-2 lg:col-span-1">Cari kendaraan</button>
            </form>
            <ul class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
                <li class="flex items-center gap-2"><x-icon name="shield" class="text-brand" /> Rental dicek legalitas &amp; armadanya</li>
                <li class="flex items-center gap-2"><x-icon name="lock" class="text-brand" /> Uang ditahan sampai sewa selesai</li>
                <li class="flex items-center gap-2"><x-icon name="refund" class="text-brand" /> Uang kembali 100% jika rental batal</li>
                <li class="flex items-center gap-2"><x-icon name="id" class="text-brand" /> Tanpa titip KTP fisik</li>
            </ul>
        </div>
    </section>

    <div class="wrap" x-data="{ selected: null, view: 'list' }" @rental-selected.window="selected = $event.detail.id">
        <div class="flex flex-wrap items-center gap-2 pb-2 pt-5">
            <div class="inline-flex rounded-xl bg-slate-100 p-1">
                @foreach (['semua' => 'Semua', 'motor' => 'Motor', 'mobil' => 'Mobil'] as $value => $label)
                    <a href="{{ $filters->url($city, ['jenis' => $value]) }}" @if ($filters->type === $value) aria-current="true" @endif @class([
                        'rounded-lg px-3.5 py-1.5 text-sm',
                        'bg-white font-semibold shadow-soft' => $filters->type === $value,
                        'text-muted' => $filters->type !== $value,
                    ])>{{ $label }}</a>
                @endforeach
            </div>
            <a href="{{ $filters->url($city, ['antar' => $filters->antar ? null : 1]) }}" @if ($filters->antar) aria-current="true" @endif @class(['tog', 'tog-on' => $filters->antar])>Bisa diantar</a>
            <a href="{{ $filters->url($city, ['tanpa_deposit' => $filters->tanpaDeposit ? null : 1]) }}" @if ($filters->tanpaDeposit) aria-current="true" @endif @class(['tog', 'tog-on' => $filters->tanpaDeposit])>Tanpa deposit</a>
            <a href="{{ $filters->url($city, ['sopir' => $filters->sopir === 'lepas' ? null : 'lepas']) }}" @if ($filters->sopir === 'lepas') aria-current="true" @endif @class(['tog', 'tog-on' => $filters->sopir === 'lepas'])>Lepas kunci</a>
            <a href="{{ $filters->url($city, ['sopir' => $filters->sopir === 'sopir' ? null : 'sopir']) }}" @if ($filters->sopir === 'sopir') aria-current="true" @endif @class(['tog', 'tog-on' => $filters->sopir === 'sopir'])>Dengan sopir</a>
            <form method="GET" action="{{ route('search', $city) }}" class="ml-auto">
                @foreach (Arr::except($filters->query(), ['urut']) as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <select name="urut" class="input w-auto" onchange="this.form.submit()" aria-label="Urutkan">
                    @foreach (['rekomendasi' => 'Urutkan: Rekomendasi', 'termurah' => 'Harga termurah', 'terdekat' => 'Terdekat dari '.$city->center_label, 'rating' => 'Rating tertinggi'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters->urut === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn-ghost btn-sm">Urutkan</button></noscript>
            </form>
            <div class="inline-flex rounded-xl bg-slate-100 p-1 lg:hidden" role="group" aria-label="Tampilan">
                <button type="button" class="rounded-lg px-3 py-1.5 text-sm" :class="view === 'list' ? 'bg-white font-semibold shadow-soft' : 'text-muted'" @click="view = 'list'">Daftar</button>
                <button type="button" class="rounded-lg px-3 py-1.5 text-sm" :class="view === 'map' ? 'bg-white font-semibold shadow-soft' : 'text-muted'" @click="view = 'map'; $dispatch('map-shown')">Peta</button>
            </div>
        </div>

        <div class="grid gap-6 pb-10 pt-3 lg:grid-cols-[minmax(0,1fr)_420px] lg:items-start">
            <section class="min-w-0" :class="view === 'map' && 'hidden lg:block'">
                <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-xl">{{ $vehicles->count() }} kendaraan di {{ $city->name }}</h2>
                    <span class="text-sm text-muted">{{ $filters->start->translatedFormat('D, j M') }} – {{ $filters->end->translatedFormat('D, j M') }} · {{ $filters->days() }} hari</span>
                </div>
                @if ($vehicles->isEmpty())
                    <div class="grid justify-items-center gap-2 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                        <h3 class="text-lg">Belum ada yang cocok</h3>
                        <p class="text-muted">Coba hapus filter, atau pilih kota lain.</p>
                        <a class="btn-ghost" href="{{ $filters->url($city, ['jenis' => 'semua', 'antar' => null, 'tanpa_deposit' => null, 'sopir' => null]) }}">Hapus filter</a>
                    </div>
                @else
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($vehicles as $vehicle)
                            <x-vehicle-card :vehicle="$vehicle" :days="$filters->days()" />
                        @endforeach
                    </div>
                @endif
            </section>

            <aside class="grid gap-2 lg:sticky lg:top-24" :class="view === 'list' && 'hidden lg:grid'"
                x-data="searchMap(@js($mapConfig))" @map-shown.window="resize()">
                <div class="rounded-2xl border border-line bg-white p-2 shadow-soft">
                    <div x-ref="map" class="h-[420px] rounded-xl" role="region" aria-label="Peta lokasi rental di {{ $city->name }}"></div>
                    <p class="px-2 pt-2 text-sm text-muted" x-show="!selected">Klik label harga di peta untuk menyorot rental itu di daftar.</p>
                    <div class="flex items-center justify-between gap-2 px-2 pt-2 text-sm" x-show="selected" x-cloak>
                        <span x-text="selectedText()"></span>
                        <button type="button" class="btn-ghost btn-sm" @click="select(selected)">Tampilkan semua</button>
                    </div>
                </div>
                <a class="link inline-flex items-center gap-1.5 text-sm" target="_blank" rel="noopener"
                    href="https://www.google.com/maps/search/?api=1&query={{ urlencode('rental motor '.$city->name) }}">
                    <x-icon name="ext" /> Buka area {{ $city->name }} di Google Maps
                </a>
            </aside>
        </div>

        <section class="grid gap-4 pb-6 md:grid-cols-3" aria-label="Cara kerja">
            @foreach ([
                ['Cari & bandingkan', 'Lihat harga dan lokasi di peta. Centang "Bandingkan" untuk menjajarkan 2–3 rental.'],
                ['Bayar aman', 'Uang ditahan platform. Kontak dan alamat rental terbuka setelah pesanan dikonfirmasi.'],
                ['Ambil & jalan', 'Serah terima dengan foto kondisi. Deposit kembali otomatis setelah kendaraan dikembalikan.'],
            ] as $i => [$title, $text])
                <div class="panel grid gap-1.5">
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-brand-soft font-bold text-brand">{{ $i + 1 }}</span>
                    <h3>{{ $title }}</h3>
                    <p class="text-sm text-muted">{{ $text }}</p>
                </div>
            @endforeach
        </section>
    </div>
</x-site-layout>
