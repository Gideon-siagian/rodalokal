@php
    $partner = $vehicle->partner;
    $inCompare = in_array($vehicle->id, $compareIds ?? [], true);
    $checkoutQuery = array_filter(['mulai' => $filters->start->toDateString(), 'selesai' => $filters->end->toDateString(), 'antar' => $deliver ? 1 : null]);
    $checkoutUrl = route('checkout.create', ['vehicle' => $vehicle, ...$checkoutQuery]);
    $meta = collect([ucfirst($vehicle->type), $vehicle->transmission, $vehicle->year])->filter()->join(' · ');
    $initials = Str::of($partner->name)->explode(' ')->filter()->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->join('');
    $deliveryText = $vehicle->delivery_fee === 0 ? 'Gratis' : '+'.rupiah((int) $vehicle->delivery_fee);
    $responseHours = (int) config('rodalokal.claim_response_hours');
    $returnHours = (int) config('rodalokal.return_auto_confirm_hours');
@endphp
<x-site-layout :title="$vehicle->model.' · '.$partner->name">
    <div class="mx-auto grid w-full max-w-[1232px] pb-[120px] lg:grid-cols-[minmax(0,1fr)_380px] lg:gap-x-8 lg:px-6 lg:pb-12 lg:pt-6">
        {{-- Foto + judul --}}
        <div class="min-w-0 lg:col-start-1 lg:row-start-1">
            <div @class([
                'relative flex h-[290px] items-center justify-center overflow-hidden bg-[#DCE1E6] text-[#8C99A6] lg:h-[420px] lg:rounded-2xl',
            ])>
                <x-vehicle-photo :vehicle="$vehicle" icon-class="w-[120px] !stroke-[2.5]" />
                <a href="{{ $filters->url($vehicle->city) }}" aria-label="Kembali ke hasil pencarian" class="absolute left-3 top-3 grid h-11 w-11 place-items-center rounded-full bg-white text-ink shadow-card focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                </a>
                <form method="POST" action="{{ route($inCompare ? 'compare.remove' : 'compare.add', $vehicle) }}" class="absolute right-3 top-3">
                    @csrf
                    @if ($inCompare) @method('DELETE') @endif
                    @if ($inCompare)
                        <button aria-pressed="true" aria-label="Hapus {{ $vehicle->model }} dari bandingkan" class="flex h-11 items-center gap-1.5 rounded-full bg-brand pl-3 pr-4 text-[13px] font-semibold text-white shadow-card focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30">
                            <x-icon name="check" class="h-[18px] w-[18px] [stroke-width:2.6]" />Dibandingkan
                        </button>
                    @else
                        <button aria-pressed="false" aria-label="Tambah {{ $vehicle->model }} ke bandingkan" class="grid h-11 w-11 place-items-center rounded-full bg-white text-brand shadow-card hover:bg-brand-soft focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30">
                            <x-icon name="cols" class="h-5 w-5 [stroke-width:1.8]" />
                        </button>
                    @endif
                </form>
                @if ($booked)
                    <span class="absolute bottom-3 left-3 inline-flex h-7 items-center rounded-full bg-red-600 px-3 text-xs font-semibold text-white">Penuh di tanggal ini</span>
                @endif
            </div>

            <div class="grid gap-1.5 px-4 pb-4 pt-[18px] lg:px-0 lg:pb-0">
                <p class="text-xs font-semibold uppercase leading-4 tracking-[0.06em] text-muted">{{ $meta }}</p>
                <h1 class="text-[26px] font-semibold leading-[34px]">{{ $vehicle->model }}</h1>
                <p class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-sm leading-5 text-muted">
                    <span class="font-medium text-ink">{{ $partner->name }}</span>
                    <span class="inline-flex items-center gap-0.5 text-ink"><svg class="h-[15px] w-[15px] text-accent" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8L3.5 9.7l5.9-.9z"/></svg>{{ $partner->ratingLabel() }}</span>
                    <span>· {{ $partner->trips_count }} sewa · ±{{ km($distance) }}</span>
                </p>
            </div>
        </div>

        {{-- Kartu pemesanan --}}
        <aside aria-label="Tanggal dan harga" class="px-4 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:self-start lg:px-0 lg:sticky lg:top-24" x-data="{ edit: false }">
            <div class="card grid gap-3.5 rounded-2xl !p-4">
                <form method="GET" action="{{ route('vehicles.show', $vehicle) }}" class="grid gap-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <svg class="h-5 w-5 shrink-0 text-brand" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                            <span class="text-sm leading-5">
                                <b class="font-semibold">{{ $filters->start->translatedFormat('D j M') }} → {{ $filters->end->translatedFormat('D j M') }}</b>
                                <span class="block text-muted">{{ $quote->days }} hari</span>
                            </span>
                        </div>
                        <button type="button" @click="edit = !edit" :aria-expanded="edit" class="h-11 px-3 text-sm font-semibold text-brand focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30">Ubah</button>
                    </div>
                    <div x-show="edit" x-cloak class="grid grid-cols-2 gap-2">
                        <label><span class="field-label">Ambil</span>
                            <input type="date" name="mulai" value="{{ $filters->start->toDateString() }}" min="{{ today()->toDateString() }}" class="input" onchange="this.form.submit()"></label>
                        <label><span class="field-label">Kembali</span>
                            <input type="date" name="selesai" value="{{ $filters->end->toDateString() }}" min="{{ $filters->start->copy()->addDay()->toDateString() }}" class="input" onchange="this.form.submit()"></label>
                    </div>

                    <fieldset class="grid gap-2">
                        <legend class="mb-2 p-0 text-sm font-semibold">Cara ambil</legend>
                        @if ($vehicle->delivery_fee !== null)
                            <label class="flex min-h-[56px] cursor-pointer items-center gap-3 rounded-xl border-[1.5px] border-line bg-white px-3.5 py-2.5 has-[:checked]:border-2 has-[:checked]:border-brand has-[:checked]:bg-[#F3F6FA] has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-brand/30">
                                <input type="radio" name="antar" value="0" @checked(! $deliver) onchange="this.form.submit()" class="h-5 w-5 shrink-0 border-line-strong text-brand focus:ring-0 focus:ring-offset-0">
                                <span class="flex-1 text-sm leading-5"><b class="block font-semibold">Ambil di rental</b><span class="text-muted">{{ $partner->area }}</span></span>
                                <span class="text-sm font-semibold text-emerald-700">Gratis</span>
                            </label>
                            <label class="flex min-h-[56px] cursor-pointer items-center gap-3 rounded-xl border-[1.5px] border-line bg-white px-3.5 py-2.5 has-[:checked]:border-2 has-[:checked]:border-brand has-[:checked]:bg-[#F3F6FA] has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-brand/30">
                                <input type="radio" name="antar" value="1" @checked($deliver) onchange="this.form.submit()" class="h-5 w-5 shrink-0 border-line-strong text-brand focus:ring-0 focus:ring-offset-0">
                                <span class="flex-1 text-sm leading-5"><b class="block font-semibold">Antar ke alamatmu</b><span class="text-muted">Ke hotel atau alamatmu</span></span>
                                <span @class(['text-sm font-semibold tabular-nums', 'text-emerald-700' => $vehicle->delivery_fee === 0])>{{ $deliveryText }}</span>
                            </label>
                        @else
                            <div class="flex min-h-[56px] items-center gap-3 rounded-xl border-2 border-brand bg-[#F3F6FA] px-3.5 py-2.5">
                                <span class="flex-1 text-sm leading-5"><b class="block font-semibold">Ambil di rental</b><span class="text-muted">{{ $partner->area }}</span></span>
                                <span class="text-sm font-semibold text-emerald-700">Gratis</span>
                            </div>
                        @endif
                    </fieldset>
                    <noscript><button class="btn-out">Hitung ulang</button></noscript>
                </form>

                <dl class="grid gap-2 border-t border-[#EEECE6] pt-3 text-sm leading-5 tabular-nums">
                    <div class="flex justify-between gap-3"><dt>Sewa {{ rupiah($quote->pricePerDay) }} × {{ $quote->days }} hari</dt><dd>{{ rupiah($quote->subtotal) }}</dd></div>
                    @if ($quote->deliveryFee)
                        <div class="flex justify-between gap-3"><dt>Biaya antar</dt><dd>{{ rupiah($quote->deliveryFee) }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-3"><dt>Biaya layanan</dt><dd>{{ rupiah($quote->serviceFee) }}</dd></div>
                    <div class="flex justify-between gap-3 border-t border-[#EEECE6] pt-2.5 text-base font-semibold"><dt>Total dibayar</dt><dd class="text-brand">{{ rupiah($quote->total) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt>+ Deposit <span class="text-muted">· kembali setelah selesai</span></dt><dd class="whitespace-nowrap">{{ $quote->deposit ? rupiah($quote->deposit) : 'Tanpa deposit' }}</dd></div>
                </dl>

                <div class="hidden lg:grid lg:gap-2">
                    @if ($booked)
                        <button class="btn h-[52px] w-full rounded-xl text-base" disabled>Penuh di tanggal ini</button>
                    @else
                        <a class="btn h-[52px] w-full rounded-xl text-base" href="{{ $checkoutUrl }}">Pesan</a>
                    @endif
                    <p class="text-center text-xs leading-4 text-muted">Kamu belum ditagih. Pembayaran dilakukan di langkah berikutnya.</p>
                </div>
            </div>
        </aside>

        {{-- Spesifikasi, rental, aturan batal --}}
        <div class="grid min-w-0 content-start gap-4 px-4 pt-4 lg:col-start-1 lg:row-start-2 lg:px-0 lg:pt-5">
            <section class="card grid gap-3 !p-4">
                <h2 class="text-base leading-6">Spesifikasi &amp; perlengkapan</h2>
                <dl class="grid grid-cols-2 gap-3 text-sm leading-5">
                    <div><dt class="text-xs text-muted">Transmisi</dt><dd class="font-medium">{{ $vehicle->transmission }}</dd></div>
                    <div><dt class="text-xs text-muted">Tahun</dt><dd class="font-medium">{{ $vehicle->year }}</dd></div>
                    <div><dt class="text-xs text-muted">Kapasitas</dt><dd class="font-medium">{{ $vehicle->capacity_label }}</dd></div>
                    <div><dt class="text-xs text-muted">Plat</dt><dd class="mt-0.5"><span class="plate !leading-6">{{ $vehicle->maskedPlate() }}</span></dd></div>
                </dl>
                @if ($vehicle->features)
                    <ul class="flex flex-wrap gap-2 border-t border-[#EEECE6] pt-3">
                        @foreach ($vehicle->features as $feature)
                            <li class="inline-flex items-center gap-1.5 rounded-full bg-[#F1F0EC] px-2.5 py-1.5 text-[13px] font-medium"><x-icon name="check" class="h-3.5 w-3.5 text-emerald-700 [stroke-width:2.6]" />{{ $feature }}</li>
                        @endforeach
                    </ul>
                @endif
                <p class="border-t border-[#EEECE6] pt-3 text-[13px] leading-[19px] text-muted">
                    {{ $vehicle->with_driver ? 'Sudah dengan sopir, tidak perlu SIM.' : 'Wajib punya SIM '.($vehicle->type === 'motor' ? 'C' : 'A').' yang masih berlaku.' }}
                    Identitas diverifikasi online. Kendaraan dilengkapi GPS tracker yang hanya terlihat oleh rental selama masa sewa.
                </p>
            </section>

            <section id="chat" x-data="{ chat: {{ $errors->has('body') ? 'true' : 'false' }} || location.hash === '#chat' }" class="card grid scroll-mt-24 gap-3.5 !p-4">
                <div class="flex items-center gap-3">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-brand text-base font-bold text-white">{{ $initials }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-base font-semibold leading-[22px]">{{ $partner->name }}</p>
                        <p class="chip chip-ok mt-0.5 !border-0 !px-2 !py-px before:hidden"><x-icon name="check" class="h-3 w-3 [stroke-width:2.6]" />Rental terverifikasi</p>
                    </div>
                </div>
                <dl class="grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-[10px] bg-mint px-1 py-2.5"><dt class="text-xs text-muted">Rating</dt><dd class="text-base font-semibold">{{ $partner->ratingLabel() }}</dd></div>
                    <div class="rounded-[10px] bg-mint px-1 py-2.5"><dt class="text-xs text-muted">Sewa selesai</dt><dd class="text-base font-semibold">{{ $partner->trips_count }}</dd></div>
                    <div class="rounded-[10px] bg-mint px-1 py-2.5"><dt class="text-xs text-muted">Waktu balas</dt><dd class="text-base font-semibold">{{ $partner->response_label }}</dd></div>
                </dl>
                <div class="relative isolate h-[150px] overflow-hidden rounded-xl bg-[#E9EEF1]" x-data="areaMap(@js($areaMap))">
                    <div x-ref="map" class="h-full w-full" role="region" aria-label="Perkiraan lokasi {{ $partner->name }}"></div>
                    <span class="pointer-events-none absolute bottom-2 left-2 z-[500] rounded-full bg-white px-2.5 py-1 text-xs font-semibold">Lokasi perkiraan ±400 m</span>
                </div>
                <p class="flex gap-2 text-[13px] leading-[19px] text-muted"><x-icon name="lock" class="mt-px h-4 w-4 [stroke-width:2]" />Alamat persis dan nomor HP rental terbuka setelah pesananmu dikonfirmasi.</p>
                <button type="button" @click="chat = !chat" :aria-expanded="chat" aria-controls="chat-panel" class="btn-out h-12 w-full rounded-[10px]">
                    <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/></svg>Chat dengan rental
                </button>
                <div id="chat-panel" x-show="chat" x-cloak class="grid gap-3 border-t border-[#EEECE6] pt-3.5">
                    <p class="flex gap-2 rounded-[10px] bg-[#FFFBEB] px-3 py-2.5 text-[13px] leading-[19px] text-[#92400E]">
                        <x-icon name="lock" class="mt-0.5 h-4 w-4" />
                        <span>Nomor HP, alamat lengkap, dan ajakan transaksi di luar Rodalokal disensor otomatis sampai pesanan dikonfirmasi. Transaksi di luar platform tidak dilindungi.</span>
                    </p>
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
                </div>
            </section>

            <section class="card grid gap-3 !p-4">
                <h2 class="text-base leading-6">Kalau batal atau ada kerusakan</h2>
                <table class="w-full border-collapse text-sm leading-5">
                    <caption class="pb-1.5 text-left text-xs text-muted">Batal setelah dikonfirmasi rental</caption>
                    <tbody>
                        <tr class="border-t border-[#EEECE6]"><th scope="row" class="py-2 text-left font-normal">Lebih dari 48 jam sebelum ambil</th><td class="text-right font-semibold text-emerald-700">100%</td></tr>
                        <tr class="border-t border-[#EEECE6]"><th scope="row" class="py-2 text-left font-normal">24–48 jam sebelum ambil</th><td class="text-right font-semibold text-[#92400E]">50%</td></tr>
                        <tr class="border-t border-[#EEECE6]"><th scope="row" class="py-2 text-left font-normal">Kurang dari 24 jam</th><td class="text-right font-semibold text-red-700">0%</td></tr>
                    </tbody>
                </table>
                <p class="rounded-[10px] bg-mint p-3 text-[13px] leading-[19px]">Sebelum rental menerima pesanan, batal selalu kembali 100%. <b class="font-semibold">Deposit</b> kembali setelah rental mengonfirmasi kendaraan kembali — otomatis bila rental diam {{ $returnHours }} jam. Bila ada kerusakan, rental bisa mengajukan klaim maks. sebesar deposit, dan kamu punya {{ $responseHours }} jam untuk menerima atau membantah.</p>
            </section>
        </div>
    </div>

    {{-- Bar bawah (ponsel) --}}
    <div class="fixed inset-x-0 bottom-0 z-40 flex items-center gap-3 border-t border-line bg-white px-4 pb-4 pt-3 shadow-[0_-6px_20px_rgba(20,27,38,.06)] lg:hidden">
        <div class="min-w-0 flex-1">
            <p class="text-xs leading-4 text-muted">Total {{ $quote->days }} hari{{ $quote->deliveryFee ? ' · termasuk antar' : '' }}</p>
            <p class="text-xl font-semibold leading-7 tabular-nums text-brand">{{ rupiah($quote->total) }}</p>
            <p class="text-xs leading-4 text-muted">{{ $quote->deposit ? '+ deposit '.rupiah($quote->deposit) : 'Tanpa deposit' }}</p>
        </div>
        @if ($booked)
            <button class="btn h-[52px] rounded-xl px-7 text-base" disabled>Penuh</button>
        @else
            <a href="{{ $checkoutUrl }}" class="btn h-[52px] rounded-xl px-7 text-base">Pesan</a>
        @endif
    </div>
</x-site-layout>
