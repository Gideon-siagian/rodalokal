@php
    $typeNoun = ['motor' => 'motor', 'mobil' => 'mobil'][$filters->type] ?? 'kendaraan';
    $available = $vehicles->filter(fn ($v) => $v->bookable)->count();
    $dayName = fn ($d) => $d->translatedFormat('D j');
    $range = $dayName($filters->start).' '.$filters->start->translatedFormat('M').' – '.$dayName($filters->end).' '.$filters->end->translatedFormat('M');
    $sorts = ['rekomendasi' => 'Rekomendasi', 'termurah' => 'Termurah', 'terdekat' => 'Terdekat', 'rating' => 'Rating'];
    $pills = [
        ['Bisa diantar', $filters->antar, ['antar' => $filters->antar ? null : 1]],
        ['Tanpa deposit', $filters->tanpaDeposit, ['tanpa_deposit' => $filters->tanpaDeposit ? null : 1]],
        ['Lepas kunci', $filters->sopir === 'lepas', ['sopir' => $filters->sopir === 'lepas' ? null : 'lepas']],
        ['Dengan sopir', $filters->sopir === 'sopir', ['sopir' => $filters->sopir === 'sopir' ? null : 'sopir']],
    ];
    $fieldBox = 'flex flex-col gap-0.5 rounded-[10px] bg-mint px-3 py-2 focus-within:ring-4 focus-within:ring-brand/30';
    $fieldInput = 'h-7 w-full border-0 bg-transparent p-0 text-base font-semibold text-ink focus:ring-0';
@endphp
<x-site-layout :title="'Sewa motor & mobil di '.$city->name">
    <div x-data="{ selected: null, view: 'list', edit: false, sheet: false }" @rental-selected.window="selected = $event.detail.id" @keydown.escape.window="sheet = false">
        {{-- Hero + formulir cari (ponsel: pita ringkas, "Ubah" membuka formulir) --}}
        <section data-hero-banner class="bg-brand text-white">
            <div class="mx-auto flex max-w-[1232px] flex-col gap-2.5 px-4 pb-4 pt-3.5 lg:gap-7 lg:px-6 lg:pb-10 lg:pt-12">
                <div class="hidden max-w-[760px] flex-col gap-2.5 lg:flex">
                    <p class="text-[13px] font-semibold uppercase leading-[18px] tracking-[0.08em] text-accent-light">{{ $cities->pluck('name')->join(' · ') }}</p>
                    <h1 class="text-[40px] font-semibold leading-[48px] tracking-[-0.01em] [text-wrap:wrap]">Sewa motor &amp; mobil langsung dari rental lokal</h1>
                    <p class="text-[17px] leading-[26px] text-brand-tint">Bandingkan harga total dan jarak, bayar lewat Rodalokal, lalu ambil kendaraannya.</p>
                </div>

                <button type="button" @click="edit = !edit" :aria-expanded="edit" class="flex min-h-[60px] w-full items-center gap-3 rounded-xl bg-white px-3.5 py-2 text-left text-ink focus:outline-none focus-visible:ring-4 focus-visible:ring-white/40 lg:hidden">
                    <x-icon name="search" class="h-5 w-5 text-brand [stroke-width:2]" />
                    <span class="min-w-0 flex-1">
                        <span class="block text-[15px] font-semibold leading-[22px]">{{ $city->name }} · {{ ['motor' => 'Motor', 'mobil' => 'Mobil'][$filters->type] ?? 'Motor & mobil' }}</span>
                        <span class="block text-[13px] leading-[18px] text-muted">{{ $range }} · {{ $filters->days() }} hari</span>
                    </span>
                    <span class="text-[13px] font-semibold text-brand" x-text="edit ? 'Tutup' : 'Ubah'">Ubah</span>
                </button>

                <form method="GET" action="{{ route('search.go') }}" :class="edit && 'max-lg:!grid'" class="grid gap-2 rounded-2xl bg-white p-3 text-ink shadow-hero max-lg:hidden sm:grid-cols-2 lg:grid-cols-4">
                    <div class="{{ $fieldBox }}">
                        <label for="f-kota" class="text-xs font-semibold leading-4 text-muted">Kota</label>
                        <select id="f-kota" name="kota" class="{{ $fieldInput }} pr-7">
                            @foreach ($cities as $c)
                                <option value="{{ $c->slug }}" @selected($c->is($city))>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="{{ $fieldBox }}">
                        <label for="f-ambil" class="text-xs font-semibold leading-4 text-muted">Ambil</label>
                        <div class="flex items-center gap-2"><input id="f-ambil" type="date" name="mulai" value="{{ $filters->start->toDateString() }}" min="{{ today()->toDateString() }}" class="{{ $fieldInput }} min-w-0"><span class="shrink-0 text-sm font-medium text-muted">· 09.00</span></div>
                    </div>
                    <div class="{{ $fieldBox }}">
                        <label for="f-kembali" class="text-xs font-semibold leading-4 text-muted">Kembali</label>
                        <div class="flex items-center gap-2"><input id="f-kembali" type="date" name="selesai" value="{{ $filters->end->toDateString() }}" min="{{ $filters->start->copy()->addDay()->toDateString() }}" class="{{ $fieldInput }} min-w-0"><span class="shrink-0 text-sm font-medium text-muted">· 09.00</span></div>
                    </div>
                    @foreach ($filters->persistentExceptDates() as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <button class="btn-accent min-h-[56px] gap-2 text-base font-bold sm:col-span-2 lg:col-span-1"><x-icon name="search" class="h-5 w-5 [stroke-width:2.2]" />Cari kendaraan</button>
                </form>

                <p class="flex items-center gap-2 text-[13px] leading-[18px] text-brand-tint lg:hidden">
                    <x-icon name="lock" class="h-4 w-4 text-white" />
                    <span>Uang ditahan sampai sewa selesai. <a href="#cara" class="font-semibold text-white underline">Cara kerja</a></span>
                </p>

                <ul class="hidden gap-x-6 gap-y-3 lg:grid lg:grid-cols-4">
                    @foreach ([
                        ['shield', 'Rental diverifikasi', 'Data dan lokasi tiap rental diperiksa admin sebelum tampil.'],
                        ['lock', 'Uang ditahan sampai selesai', 'Rental baru menerima dana setelah kendaraan kembali.'],
                        ['refund', 'Batal > 48 jam, kembali 100%', 'Ditolak rental? Uangmu juga kembali penuh.'],
                        ['id', 'Tanpa titip KTP fisik', 'Unggah KTP sekali, diperiksa Rodalokal.'],
                    ] as [$icon, $title, $text])
                        <li class="flex items-start gap-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-[10px] bg-white/10"><x-icon :name="$icon" class="h-5 w-5 text-white [stroke-width:1.8]" /></span>
                            <span class="text-sm leading-5"><b class="block font-semibold">{{ $title }}</b><span class="text-brand-tint">{{ $text }}</span></span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- Ponsel: baris filter bergulir --}}
        <div class="flex gap-2 overflow-x-auto border-b border-line bg-white px-4 py-3 [scrollbar-width:none] lg:hidden [&::-webkit-scrollbar]:hidden">
            <button type="button" @click="sheet = true" class="pill !min-h-11 shrink-0 !px-3.5"><x-icon name="sliders" class="h-4 w-4 [stroke-width:2]" />Filter · {{ $sorts[$filters->urut] }}</button>
            @foreach ($pills as [$label, $on, $override])
                <a href="{{ $filters->url($city, $override) }}" @if ($on) aria-current="true" @endif @class(['pill !min-h-11 shrink-0 !px-3.5', 'pill-on' => $on])>{{ $label }}</a>
            @endforeach
        </div>

        <div class="mx-auto flex max-w-[1232px] flex-col gap-5 px-4 pb-12 pt-4 lg:px-6 lg:pt-8">
            {{-- Judul hasil --}}
            <div class="flex items-center justify-between gap-3 lg:items-end lg:gap-4">
                <div>
                    {{-- h1 di ponsel (h1 hero hanya tampil di desktop), jadi tiap lebar layar punya tepat satu h1. --}}
                    <h1 class="text-lg font-semibold leading-[26px] lg:hidden">{{ $available }} {{ $typeNoun }} {{ $filters->antar ? 'bisa diantar' : 'tersedia' }}</h1>
                    <p class="text-xs leading-4 text-muted lg:hidden">Harga sudah total {{ $filters->days() }} hari</p>
                    <h2 class="hidden text-2xl font-semibold leading-8 lg:block">{{ $filters->type === 'semua' ? 'Kendaraan' : ucfirst($typeNoun) }} di {{ $city->name }}</h2>
                    <p class="mt-0.5 hidden text-sm leading-5 text-muted lg:block">{{ $available }} kendaraan tersedia · {{ $range }} ({{ $filters->days() }} hari) · harga sudah total</p>
                </div>
                <form method="GET" action="{{ route('search', $city) }}" class="hidden items-center gap-2 lg:flex">
                    @foreach (Arr::except($filters->query(), ['urut']) as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <label for="f-urut" class="text-sm text-muted">Urutkan</label>
                    <select id="f-urut" name="urut" class="h-11 rounded-[10px] border-[1.5px] border-line-strong bg-white px-3 py-0 pr-9 text-sm font-semibold text-ink focus:border-brand focus:ring-2 focus:ring-brand/20" onchange="this.form.submit()">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected($filters->urut === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <noscript><button class="btn-ghost btn-sm">Urutkan</button></noscript>
                </form>
                <div role="group" aria-label="Tampilan" class="seg shrink-0 !rounded-[10px] !p-[3px] lg:hidden">
                    <button type="button" class="seg-btn !min-h-11 flex-none !rounded-lg !px-3 !text-[13px]" :aria-pressed="view === 'list'" @click="view = 'list'"><x-icon name="list" class="h-4 w-4" />Daftar</button>
                    <button type="button" class="seg-btn !min-h-11 flex-none !rounded-lg !px-3 !text-[13px]" :aria-pressed="view === 'map'" @click="view = 'map'; $dispatch('map-shown')"><x-icon name="map" class="h-4 w-4" />Peta</button>
                </div>
            </div>

            {{-- Desktop: jenis + filter --}}
            <div class="hidden flex-wrap items-center gap-2 lg:flex">
                <div class="seg">
                    @foreach (['motor' => 'Motor', 'mobil' => 'Mobil'] as $value => $label)
                        <a href="{{ $filters->url($city, ['jenis' => $filters->type === $value ? 'semua' : $value]) }}" @if ($filters->type === $value) aria-current="true" @endif class="seg-btn !min-h-9 flex-none !px-4 {{ $filters->type === $value ? 'seg-btn-on' : '' }}">{{ $label }}</a>
                    @endforeach
                </div>
                <span class="mx-1 h-7 w-px bg-line-strong" aria-hidden="true"></span>
                @foreach ($pills as [$label, $on, $override])
                    <a href="{{ $filters->url($city, $override) }}" @if ($on) aria-current="true" @endif @class(['pill', 'pill-on' => $on])>@if ($on)<x-icon name="check" class="h-3.5 w-3.5 [stroke-width:3]" />@endif{{ $label }}</a>
                @endforeach
            </div>

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start">
                <section class="min-w-0" :class="view === 'map' && 'max-lg:hidden'">
                    @if ($vehicles->isEmpty())
                        <div class="grid justify-items-center gap-2 rounded-2xl border border-line bg-white p-10 text-center">
                            <h3 class="text-lg">Belum ada yang cocok</h3>
                            <p class="text-muted">Coba hapus filter, atau pilih kota lain.</p>
                            <a class="btn-out" href="{{ $filters->url($city, ['jenis' => 'semua', 'antar' => null, 'tanpa_deposit' => null, 'sopir' => null]) }}">Hapus filter</a>
                        </div>
                    @else
                        <div class="grid gap-3.5 sm:grid-cols-2 lg:gap-4">
                            @foreach ($vehicles as $vehicle)
                                <x-vehicle-card :vehicle="$vehicle" :days="$filters->days()" />
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- Ponsel: peta tersembunyi dari server (tanpa kedip sebelum Alpine jalan); tombol "Peta" menampilkannya. --}}
                <aside aria-label="Peta lokasi rental perkiraan" :class="view === 'map' && 'max-lg:!block'"
                    class="relative max-lg:hidden h-[calc(100svh-14rem)] min-h-[520px] overflow-hidden rounded-2xl border border-line bg-[#E9EEF1] lg:sticky lg:top-24 lg:h-[min(760px,calc(100svh-7rem))]"
                    x-data="searchMap(@js($mapConfig))" @map-shown.window="resize()">
                    <div x-ref="map" class="absolute inset-0" role="region" aria-label="Peta lokasi rental di {{ $city->name }}"></div>
                    <div class="pointer-events-none absolute inset-x-3 bottom-3 z-[1000] flex flex-col gap-2">
                        <div class="pointer-events-auto flex items-center justify-between gap-3 rounded-xl bg-white px-3.5 py-3 text-[13px] leading-[19px] shadow-[0_6px_20px_rgba(20,27,38,.12)]" x-show="selected" x-cloak>
                            <span class="font-semibold" x-text="selectedText()"></span>
                            <button type="button" class="shrink-0 font-semibold text-brand hover:underline" @click="select(selected)">Tampilkan semua</button>
                        </div>
                        <div class="pointer-events-auto flex items-start gap-2.5 rounded-xl bg-white px-3.5 py-3 shadow-[0_6px_20px_rgba(20,27,38,.12)]">
                            <span class="mt-px h-[18px] w-[18px] shrink-0 rounded-full border-[1.5px] border-dashed border-accent-dark bg-accent/[.14]" aria-hidden="true"></span>
                            <p class="text-[13px] leading-[19px]"><b class="font-semibold">Lokasi perkiraan ±400 m.</b> <span class="text-muted">Alamat persis dan kontak rental terbuka setelah pesananmu dikonfirmasi. Ketuk label harga untuk menyorot rental di daftar.</span></p>
                        </div>
                    </div>
                </aside>
            </div>
        </div>

        {{-- Ponsel: lembar Filter · Urutkan --}}
        <div x-show="sheet" x-cloak class="fixed inset-0 z-[1200] lg:hidden" role="dialog" aria-modal="true" aria-label="Filter dan urutan">
            <div class="absolute inset-0 bg-ink/50" @click="sheet = false" x-transition.opacity></div>
            <div class="absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-2xl bg-white px-4 pb-[max(1.25rem,env(safe-area-inset-bottom))] pt-4 shadow-float" x-transition>
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold">Filter · Urutkan</h2>
                    <button type="button" @click="sheet = false" aria-label="Tutup" class="grid h-11 w-11 place-items-center text-ink"><x-icon name="close" class="h-5 w-5" /></button>
                </div>
                <p class="mt-2 text-xs font-semibold uppercase tracking-[0.06em] text-muted">Jenis</p>
                <div class="seg mt-2">
                    @foreach (['semua' => 'Semua', 'motor' => 'Motor', 'mobil' => 'Mobil'] as $value => $label)
                        <a href="{{ $filters->url($city, ['jenis' => $value]) }}" @if ($filters->type === $value) aria-current="true" @endif class="seg-btn {{ $filters->type === $value ? 'seg-btn-on' : '' }}">{{ $label }}</a>
                    @endforeach
                </div>
                <p class="mt-4 text-xs font-semibold uppercase tracking-[0.06em] text-muted">Urutkan</p>
                <div class="mt-2 grid grid-cols-2 gap-2">
                    @foreach ($sorts as $value => $label)
                        <a href="{{ $filters->url($city, ['urut' => $value]) }}" @if ($filters->urut === $value) aria-current="true" @endif @class(['pill', 'pill-on' => $filters->urut === $value])>{{ $label }}</a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Cara sewa --}}
        <section id="cara" class="-mb-12 scroll-mt-20 border-t border-line bg-white" aria-label="Cara kerja">
            <div class="mx-auto flex max-w-[1232px] flex-col gap-6 px-4 py-12 lg:px-6">
                <h2 class="text-2xl font-semibold leading-8">Cara sewa di Rodalokal</h2>
                <ol class="grid gap-4 md:grid-cols-3">
                    @foreach ([
                        ['Pilih & bayar', 'Bandingkan harga total, lalu bayar lewat Rodalokal. KTP cukup diunggah sekali.'],
                        ['Rental konfirmasi, kamu ambil', 'Rental menjawab dalam '.config('rodalokal.confirm_minutes').' menit. Setelah itu alamat dan kontaknya terbuka.'],
                        ['Kembalikan, deposit cair', 'Tandai sudah dikembalikan. Dana diteruskan ke rental, depositmu kembali.'],
                    ] as $i => [$title, $text])
                        <li class="flex flex-col gap-2 rounded-2xl bg-mint p-5">
                            <span class="grid h-9 w-9 place-items-center rounded-full bg-brand font-bold text-white">{{ $i + 1 }}</span>
                            <h3 class="mt-1 text-lg font-semibold leading-[26px]">{{ $title }}</h3>
                            <p class="text-[15px] leading-[22px] text-muted">{{ $text }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    </div>
</x-site-layout>
