@php
    $partner = $vehicle->partner;
    $needsKyc = $user->needsKycUpload();
    $deliveryText = $vehicle->delivery_fee === 0 ? 'Gratis' : '+'.rupiah((int) $vehicle->delivery_fee);
    // Batas pengembalian dana mengikuti BookingService::refundPercent: patokannya jam 09.00 hari ambil.
    $pickup = $filters->start->copy()->setTime(9, 0);
    $fullRefundUntil = $pickup->copy()->subHours(48);
    $zeroRefundFrom = $pickup->copy()->subHours(24);
    $fullPast = now()->gte($fullRefundUntil);
    $halfPast = now()->gte($zeroRefundFrom);
    // Tingkat yang berlaku bila rental mengonfirmasi sekarang (patokan waktu yang sama).
    $tierNow = $halfPast ? '0%' : ($fullPast ? '50%' : '100%');
    $cancelTiers = [
        ['> 48 jam sebelum ambil · s.d. '.$fullRefundUntil->translatedFormat('D j M H.i'), '100%', 'text-emerald-700', $fullPast],
        ['24–48 jam sebelum ambil', '50%', 'text-[#92400E]', $halfPast],
        ['< 24 jam · mulai '.$zeroRefundFrom->translatedFormat('D j M H.i'), '0%', 'text-red-700', false],
    ];
    $methods = [
        'va' => ['Virtual account bank', 'Bayar dari m-banking atau ATM'],
        'qris' => ['QRIS', 'Pindai dengan aplikasi bank atau dompet digital'],
        'ewallet' => ['E-wallet', 'GoPay, OVO, DANA, ShopeePay'],
    ];
    $radioCard = 'flex min-h-[56px] cursor-pointer items-center gap-3 rounded-xl border-[1.5px] border-line bg-white px-3.5 py-2.5 has-[:checked]:border-2 has-[:checked]:border-brand has-[:checked]:bg-[#F3F6FA] has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-brand/30';
    $radioInput = 'h-5 w-5 shrink-0 border-line-strong text-brand focus:ring-0 focus:ring-offset-0';
    $payButton = 'btn h-[52px] w-full rounded-xl text-base disabled:bg-[#E4E1DA] disabled:text-muted disabled:opacity-100';
@endphp
<x-site-layout :title="'Pesan '.$vehicle->model" mobile-bar="Konfirmasi & bayar" :back-url="route('vehicles.show', $vehicle)">
    <form method="POST" action="{{ route('checkout.store', $vehicle) }}" enctype="multipart/form-data"
        class="mx-auto w-full max-w-[1232px] px-4 pb-[150px] pt-4 lg:px-6 lg:pb-12 lg:pt-6"
        x-data="{
            deliver: @js((string) old('deliver', $deliver ? 1 : 0)),
            fee: {{ (int) $vehicle->delivery_fee }},
            base: {{ $quote->total }},
            needKyc: @js($needsKyc),
            ktp: false,
            selfie: false,
            consent: @js((bool) old('gps_consent')),
            get isDeliver() { return this.deliver === '1' },
            get total() { return this.base + (this.isDeliver ? this.fee : 0) },
            get hint() {
                if (this.needKyc && !this.ktp) return 'Unggah foto KTP untuk melanjutkan';
                if (this.needKyc && !this.selfie) return 'Unggah selfie dengan KTP untuk melanjutkan';
                if (!this.consent) return 'Centang persetujuan untuk melanjutkan';
                return '';
            },
            get canPay() { return this.hint === '' },
            rupiah(n) { return 'Rp' + n.toLocaleString('id-ID') },
        }">
        @csrf
        <input type="hidden" name="start_date" value="{{ old('start_date', $filters->start->toDateString()) }}">
        <input type="hidden" name="end_date" value="{{ old('end_date', $filters->end->toDateString()) }}">

        <div class="mb-5 hidden lg:block">
            <a href="{{ route('vehicles.show', $vehicle) }}" class="link text-sm">← Kembali ke {{ $vehicle->model }}</a>
            <h1 class="mt-2 text-2xl font-semibold leading-8">Konfirmasi &amp; bayar</h1>
        </div>

        @error('booking')
            <div class="mb-3.5 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" role="alert">{{ $message }}</div>
        @enderror
        @if ($errors->hasAny(['start_date', 'end_date']))
            <div class="mb-3.5 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" role="alert">
                {{ $errors->first('start_date') ?: $errors->first('end_date') }}
                <a class="underline" href="{{ route('vehicles.show', $vehicle) }}">Ubah tanggal</a>
            </div>
        @endif

        <div class="grid gap-x-8 gap-y-3.5 lg:grid-cols-[minmax(0,1fr)_380px]">
            {{-- Ringkasan pesanan --}}
            <section aria-label="Ringkasan pesanan" class="card grid gap-3 !p-3.5 lg:col-start-1 lg:!p-4">
                <div class="flex items-center gap-3">
                    <div class="relative flex h-16 w-[76px] shrink-0 items-center justify-center overflow-hidden rounded-[10px] bg-[#DCE1E6] text-[#8C99A6]"><x-vehicle-photo :vehicle="$vehicle" icon-class="w-9" /></div>
                    <div class="min-w-0 flex-1">
                        <p class="text-base font-semibold leading-[22px]">{{ $vehicle->model }}</p>
                        <p class="text-[13px] leading-[18px] text-muted">{{ $partner->name }} · ★ {{ $partner->ratingLabel() }}</p>
                    </div>
                </div>
                <dl class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-3 gap-y-1.5 border-t border-[#EEECE6] pt-3 text-sm leading-5">
                    <dt class="text-muted">Ambil</dt><dd class="font-medium">{{ $filters->start->translatedFormat('D, j M Y') }} · 09.00</dd>
                    <dt class="text-muted">Kembali</dt><dd class="font-medium">{{ $filters->end->translatedFormat('D, j M Y') }} · 09.00</dd>
                    @if ($vehicle->delivery_fee === null)
                        <dt class="text-muted">Cara ambil</dt><dd class="font-medium">Ambil di rental · {{ $partner->area }}</dd>
                    @endif
                </dl>
                @if ($vehicle->delivery_fee !== null)
                    <fieldset class="grid gap-2">
                        <legend class="mb-2 p-0 text-sm font-medium">Cara ambil</legend>
                        <label class="{{ $radioCard }}">
                            <input type="radio" name="deliver" value="0" x-model="deliver" class="{{ $radioInput }}">
                            <span class="flex-1 text-sm leading-5"><b class="block font-semibold">Ambil di rental</b><span class="text-muted">{{ $partner->area }}</span></span>
                            <span class="text-sm font-semibold text-emerald-700">Gratis</span>
                        </label>
                        <label class="{{ $radioCard }}">
                            <input type="radio" name="deliver" value="1" x-model="deliver" class="{{ $radioInput }}">
                            <span class="flex-1 text-sm leading-5"><b class="block font-semibold">Diantar rental</b><span class="text-muted">Ke hotel atau alamatmu</span></span>
                            <span @class(['text-sm font-semibold tabular-nums', 'text-emerald-700' => $vehicle->delivery_fee === 0])>{{ $deliveryText }}</span>
                        </label>
                    </fieldset>
                    <label x-show="isDeliver" x-cloak>
                        <span class="field-label !mb-1.5">Alamat antar</span>
                        <input name="delivery_address" class="input" value="{{ old('delivery_address') }}" placeholder="Nama hotel atau alamat lengkap" autocomplete="street-address">
                        <x-input-error :messages="$errors->get('delivery_address')" class="mt-1" />
                    </label>
                @endif
            </section>

            {{-- Data penyewa --}}
            <section aria-labelledby="c-penyewa" class="card grid gap-3 !p-3.5 lg:col-start-1 lg:!p-4">
                <h2 id="c-penyewa" class="text-base leading-6">Data penyewa</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label>
                        <span class="field-label !mb-1.5">Nama lengkap (sesuai KTP)</span>
                        <input name="name" class="input" value="{{ old('name', $user->name) }}" required autocomplete="name">
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </label>
                    <label>
                        <span class="field-label !mb-1.5">Nomor HP</span>
                        <input name="phone" class="input" value="{{ old('phone', $user->phone) }}" inputmode="tel" placeholder="08xx xxxx xxxx" required autocomplete="tel">
                        <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                    </label>
                    <label class="sm:col-span-2">
                        <span class="field-label !mb-1.5">Catatan untuk rental (opsional)</span>
                        <input name="note" class="input" value="{{ old('note') }}" placeholder="Misalnya: ambil jam 09.00">
                    </label>
                </div>
            </section>

            {{-- Verifikasi KTP --}}
            <section aria-labelledby="c-ktp" class="card grid gap-3 !p-3.5 lg:col-start-1 lg:!p-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="c-ktp" class="text-base leading-6">Verifikasi KTP</h2>
                    @if ($user->isKycVerified())
                        <span class="chip chip-ok">Terverifikasi</span>
                    @elseif ($user->isKycPending())
                        <span class="chip chip-warn">Diperiksa</span>
                    @elseif ($user->isKycRejected())
                        <span class="chip chip-bad">Ditolak</span>
                    @else
                        <span class="chip bg-[#F1F0EC] !text-slate-600 before:h-1.5 before:w-1.5 before:shrink-0 before:rounded-full before:bg-current before:content-['']">Belum lengkap</span>
                    @endif
                </div>
                @if ($user->isKycVerified())
                    <div class="flex gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm"><x-icon name="check" class="mt-0.5 text-emerald-700" /> Identitasmu sudah terverifikasi.</div>
                @elseif ($user->isKycPending())
                    <div class="flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm"><x-icon name="id" class="mt-0.5 text-amber-700" /> <span><b>KTP-mu sedang diperiksa admin.</b> Kamu tetap bisa memesan; rental bisa menerima pesanan setelah KTP disetujui.</span></div>
                @else
                    @if ($user->isKycRejected())
                        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800"><b>Verifikasi KTP sebelumnya ditolak:</b> {{ rtrim($user->kyc_rejection_reason, '.') }}. Unggah ulang foto yang jelas.</div>
                    @endif
                    <p class="text-[13px] leading-[19px] text-muted">Cukup sekali untuk semua pesanan. Admin memeriksa maks. 24 jam; pesanan ini menunggu sampai KTP disetujui, dan uangmu kembali penuh bila ditolak.</p>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label x-data="{ url: null }" class="relative flex h-28 cursor-pointer flex-col items-center justify-center gap-1 overflow-hidden rounded-xl text-center has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-brand/30" :class="url ? 'bg-[#DCE1E6]' : 'border-[1.5px] border-dashed border-[#B9B4A8] bg-[#FAFAF7]'">
                            <input type="file" name="ktp" accept="image/*" required class="sr-only"
                                @change="if (url) URL.revokeObjectURL(url); const f = $event.target.files[0]; url = f ? URL.createObjectURL(f) : null; ktp = !!f">
                            <img x-show="url" x-cloak :src="url" alt="Pratinjau foto KTP" class="absolute inset-0 h-full w-full object-cover">
                            <span x-show="!url" class="flex flex-col items-center gap-1 text-[13px] font-semibold leading-[18px] text-brand"><x-icon name="upload" class="h-[22px] w-[22px] [stroke-width:1.8]" />Foto KTP<span class="text-[11px] font-normal leading-4 text-muted">Semua tulisan terbaca</span></span>
                            <span x-show="url" x-cloak class="absolute bottom-2 left-2 inline-flex items-center rounded-full bg-white px-2 py-0.5 text-[11px] font-semibold text-emerald-700">✓ Foto KTP</span>
                            <span x-show="url" x-cloak class="absolute right-1 top-1 flex h-9 items-center rounded-lg bg-white/90 px-2.5 text-xs font-semibold text-brand">Ganti</span>
                        </label>
                        <label x-data="{ url: null }" class="relative flex h-28 cursor-pointer flex-col items-center justify-center gap-1 overflow-hidden rounded-xl text-center has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-brand/30" :class="url ? 'bg-[#DCE1E6]' : 'border-[1.5px] border-dashed border-[#B9B4A8] bg-[#FAFAF7]'">
                            <input type="file" name="selfie" accept="image/*" required class="sr-only"
                                @change="if (url) URL.revokeObjectURL(url); const f = $event.target.files[0]; url = f ? URL.createObjectURL(f) : null; selfie = !!f">
                            <img x-show="url" x-cloak :src="url" alt="Pratinjau selfie dengan KTP" class="absolute inset-0 h-full w-full object-cover">
                            <span x-show="!url" class="flex flex-col items-center gap-1 text-[13px] font-semibold leading-[18px] text-brand"><x-icon name="upload" class="h-[22px] w-[22px] [stroke-width:1.8]" />Selfie dengan KTP<span class="text-[11px] font-normal leading-4 text-muted">Wajah &amp; KTP terlihat jelas</span></span>
                            <span x-show="url" x-cloak class="absolute bottom-2 left-2 inline-flex items-center rounded-full bg-white px-2 py-0.5 text-[11px] font-semibold text-emerald-700">✓ Selfie + KTP</span>
                            <span x-show="url" x-cloak class="absolute right-1 top-1 flex h-9 items-center rounded-lg bg-white/90 px-2.5 text-xs font-semibold text-brand">Ganti</span>
                        </label>
                    </div>
                    <x-input-error :messages="$errors->get('ktp')" />
                    <x-input-error :messages="$errors->get('selfie')" />
                    <p class="flex gap-2 text-xs leading-[17px] text-muted"><x-icon name="lock" class="mt-px h-[15px] w-[15px]" />Foto KTP hanya bisa dilihat kamu dan admin Rodalokal — tidak dibagikan ke rental.</p>
                @endif
            </section>

            {{-- Metode bayar --}}
            <section aria-labelledby="c-bayar" class="card grid gap-2.5 !p-3.5 lg:col-start-1 lg:!p-4">
                <h2 id="c-bayar" class="text-base leading-6">Metode bayar</h2>
                <p role="note" class="flex items-start gap-2 rounded-[10px] border border-[#FCD34D] bg-[#FFFBEB] px-3 py-2.5 text-[13px] leading-[18px] text-[#92400E]"><x-icon name="alert" class="h-4 w-4 [stroke-width:2.2]" />Mode simulasi — tidak ada uang yang ditarik.</p>
                @foreach ($methods as $value => [$label, $hint])
                    <label class="{{ $radioCard }}">
                        <input type="radio" name="payment_method" value="{{ $value }}" @checked(old('payment_method', 'va') === $value) required class="{{ $radioInput }}">
                        <span class="flex-1 text-sm leading-5"><b class="block font-semibold">{{ $label }}</b><span class="text-muted">{{ $hint }}</span></span>
                    </label>
                @endforeach
                <x-input-error :messages="$errors->get('payment_method')" />
            </section>

            {{-- Rincian harga (kolom kanan lengket di desktop) --}}
            <aside aria-labelledby="c-rincian" class="grid content-start gap-3.5 lg:col-start-2 lg:row-span-6 lg:row-start-1 lg:sticky lg:top-24 lg:self-start">
                <div class="card grid gap-3 !p-3.5 lg:!p-4">
                    <h2 id="c-rincian" class="text-base leading-6">Rincian harga</h2>
                    <dl class="grid gap-2 text-sm leading-5 tabular-nums">
                        <div class="flex justify-between gap-3"><dt>Sewa {{ rupiah($quote->pricePerDay) }} × {{ $quote->days }} hari</dt><dd>{{ rupiah($quote->subtotal) }}</dd></div>
                        <div class="flex justify-between gap-3" x-show="isDeliver && fee > 0" x-cloak><dt>Biaya antar</dt><dd>{{ rupiah((int) $vehicle->delivery_fee) }}</dd></div>
                        <div class="flex justify-between gap-3"><dt>Biaya layanan</dt><dd>{{ rupiah($quote->serviceFee) }}</dd></div>
                        <div class="flex justify-between gap-3 border-t border-line pt-2.5 text-[17px] font-semibold leading-6"><dt>Total dibayar</dt><dd class="text-brand" x-text="rupiah(total)">{{ rupiah($quote->total) }}</dd></div>
                        <div class="flex justify-between gap-3"><dt>+ Deposit <span class="text-muted">· kembali setelah selesai</span></dt><dd class="whitespace-nowrap">{{ $quote->deposit ? rupiah($quote->deposit) : 'Tanpa deposit' }}</dd></div>
                    </dl>
                    <p class="flex gap-2.5 rounded-[10px] bg-brand-soft p-3 text-[13px] leading-[19px] text-brand"><x-icon name="shield" class="h-[18px] w-[18px] [stroke-width:1.8]" />Uang ditahan Rodalokal. Rental baru menerima dana setelah kendaraan kembali.</p>
                </div>
                <div class="hidden gap-2 lg:grid">
                    <button class="{{ $payButton }}" :disabled="!canPay">Bayar <span x-text="rupiah(total)" class="ml-1">{{ rupiah($quote->total) }}</span></button>
                    <p x-show="hint" x-text="hint" class="text-center text-xs leading-4 text-muted"></p>
                </div>
            </aside>

            {{-- Aturan batal + persetujuan --}}
            <section aria-labelledby="c-batal" class="card grid gap-2.5 !p-3.5 lg:col-start-1 lg:!p-4">
                <h2 id="c-batal" class="text-base leading-6">Aturan batal</h2>
                <ul class="grid gap-1.5 text-sm leading-5">
                    <li class="flex justify-between gap-2"><span>Sebelum rental menerima</span><b class="font-semibold text-emerald-700">100%</b></li>
                    @foreach ($cancelTiers as [$label, $pct, $color, $past])
                        <li class="flex justify-between gap-2 {{ $past ? 'text-muted' : '' }}">
                            <span><span @class(['line-through' => $past])>{{ $label }}</span>@if ($past) · sudah lewat @endif</span>
                            <b @class(['font-semibold', $color => ! $past, 'line-through' => $past])>{{ $pct }}</b>
                        </li>
                    @endforeach
                </ul>
                <p class="rounded-[10px] bg-mint px-3 py-2 text-[13px] leading-[19px]">Begitu rental mengonfirmasi, batal dikenai <b class="font-semibold">pengembalian {{ $tierNow }}</b>{{ $fullPast ? ' — batas yang lebih longgar sudah lewat' : '' }}.</p>
                <label class="flex min-h-[44px] cursor-pointer items-start gap-2.5 border-t border-[#EEECE6] pt-2.5 text-sm leading-5">
                    <input type="checkbox" name="gps_consent" value="1" x-model="consent" @checked(old('gps_consent')) class="mt-px h-5 w-5 shrink-0 rounded border-line-strong text-brand focus:ring-brand">
                    <span>Saya paham aturan batal &amp; deposit, dan setuju kendaraan dilacak GPS <b class="font-semibold">selama masa sewa</b>.</span>
                </label>
                <x-input-error :messages="$errors->get('gps_consent')" />
            </section>
        </div>

        {{-- Bar bawah (ponsel) --}}
        <div class="fixed inset-x-0 bottom-0 z-40 grid gap-2 border-t border-line bg-white px-4 pb-4 pt-3 shadow-[0_-6px_20px_rgba(20,27,38,.06)] lg:hidden">
            <button class="{{ $payButton }}" :disabled="!canPay">Bayar <span x-text="rupiah(total)" class="ml-1">{{ rupiah($quote->total) }}</span></button>
            <p x-show="hint" x-text="hint" class="text-center text-xs leading-4 text-muted"></p>
        </div>
    </form>
</x-site-layout>
