<x-site-layout :title="'Pesan '.$vehicle->model">
    <div class="wrap py-5">
        <a href="{{ route('vehicles.show', $vehicle) }}" class="link text-sm">← Kembali ke {{ $vehicle->model }}</a>

        <form method="POST" action="{{ route('checkout.store', $vehicle) }}" enctype="multipart/form-data"
            class="mt-4 grid gap-7 lg:grid-cols-[minmax(0,1fr)_370px] lg:items-start"
            x-data="{
                deliver: @js((bool) old('deliver', $deliver)),
                fee: {{ (int) $vehicle->delivery_fee }},
                base: {{ $quote->total }},
                get total() { return this.base + (this.deliver ? this.fee : 0) },
                rupiah(n) { return 'Rp' + n.toLocaleString('id-ID') },
            }">
            @csrf
            <input type="hidden" name="start_date" value="{{ old('start_date', $filters->start->toDateString()) }}">
            <input type="hidden" name="end_date" value="{{ old('end_date', $filters->end->toDateString()) }}">

            <div class="panel grid gap-7">
                @error('booking')
                    <div class="rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" role="alert">{{ $message }}</div>
                @enderror
                @if ($errors->hasAny(['start_date', 'end_date']))
                    <div class="rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" role="alert">
                        {{ $errors->first('start_date') ?: $errors->first('end_date') }}
                        <a class="underline" href="{{ route('vehicles.show', $vehicle) }}">Ubah tanggal</a>
                    </div>
                @endif

                <section class="grid gap-3">
                    <h2 class="flex items-center gap-2.5 text-lg font-bold"><span class="step-n">1</span> Data penyewa</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label>
                            <span class="field-label">Nama lengkap (sesuai KTP)</span>
                            <input name="name" class="input" value="{{ old('name', $user->name) }}" required autocomplete="name">
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                        </label>
                        <label>
                            <span class="field-label">Nomor HP</span>
                            <input name="phone" class="input" value="{{ old('phone', $user->phone) }}" inputmode="tel" placeholder="08xx xxxx xxxx" required autocomplete="tel">
                            <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                        </label>
                        @if ($vehicle->delivery_fee !== null)
                            <label class="flex items-start gap-2 text-sm sm:col-span-2">
                                <input type="hidden" name="deliver" value="0">
                                <input type="checkbox" name="deliver" value="1" x-model="deliver" class="mt-0.5 rounded border-slate-300 text-brand focus:ring-brand">
                                Antar ke hotel/rumah ({{ $vehicle->delivery_fee === 0 ? 'gratis' : '+'.rupiah($vehicle->delivery_fee) }})
                            </label>
                            <label class="sm:col-span-2" x-show="deliver" x-cloak>
                                <span class="field-label">Alamat antar</span>
                                <input name="delivery_address" class="input" value="{{ old('delivery_address') }}" placeholder="Nama hotel atau alamat, nomor kamar">
                                <x-input-error :messages="$errors->get('delivery_address')" class="mt-1" />
                            </label>
                        @endif
                        <label class="sm:col-span-2">
                            <span class="field-label">Catatan untuk rental (opsional)</span>
                            <input name="note" class="input" value="{{ old('note') }}" placeholder="Misalnya: ambil jam 09.00">
                        </label>
                    </div>
                </section>

                <section class="grid gap-3">
                    <h2 class="flex items-center gap-2.5 text-lg font-bold"><span @class(['step-n', 'is-done' => ! $user->needsKycUpload()])>2</span> Verifikasi identitas</h2>
                    @if ($user->isKycVerified())
                        <div class="flex gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm"><x-icon name="check" class="mt-0.5 text-emerald-700" /> Identitasmu sudah terverifikasi.</div>
                    @elseif ($user->isKycPending())
                        <div class="flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm"><x-icon name="id" class="mt-0.5 text-amber-700" /> <span><b>KTP-mu sedang diperiksa admin.</b> Kamu tetap bisa memesan; rental bisa menerima pesanan setelah KTP disetujui.</span></div>
                    @else
                        @if ($user->isKycRejected())
                            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800"><b>Verifikasi KTP sebelumnya ditolak:</b> {{ rtrim($user->kyc_rejection_reason, '.') }}. Unggah ulang foto yang jelas.</div>
                        @endif
                        <p class="text-sm text-muted">Cukup sekali untuk semua sewa berikutnya. Rental hanya melihat nama dan status terverifikasi, bukan foto KTP-mu.</p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="grid gap-1 rounded-xl border-2 border-dashed border-line p-3 text-sm">
                                <b>Foto KTP</b>
                                <input type="file" name="ktp" accept="image/*" required class="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                                <x-input-error :messages="$errors->get('ktp')" />
                            </label>
                            <label class="grid gap-1 rounded-xl border-2 border-dashed border-line p-3 text-sm">
                                <b>Selfie dengan KTP</b>
                                <input type="file" name="selfie" accept="image/*" required class="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                                <x-input-error :messages="$errors->get('selfie')" />
                            </label>
                        </div>
                    @endif
                </section>

                <section class="grid gap-3">
                    <h2 class="flex items-center gap-2.5 text-lg font-bold"><span class="step-n">3</span> Pembayaran</h2>
                    <div class="grid gap-2">
                        @foreach (['qris' => ['QRIS', 'Semua e-wallet & m-banking'], 'va' => ['Virtual Account', 'BCA, BNI, BRI, Mandiri'], 'ewallet' => ['E-wallet', 'GoPay, OVO, DANA, ShopeePay']] as $value => [$label, $hint])
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-line px-4 py-3 has-[:checked]:border-brand has-[:checked]:bg-brand-soft">
                                <input type="radio" name="payment_method" value="{{ $value }}" @checked(old('payment_method') === $value) class="text-brand focus:ring-brand" required>
                                <span><b>{{ $label }}</b><br><span class="text-sm text-muted">{{ $hint }}</span></span>
                            </label>
                        @endforeach
                        <x-input-error :messages="$errors->get('payment_method')" />
                    </div>
                    <label class="flex items-start gap-2.5 text-sm">
                        <input type="checkbox" name="gps_consent" value="1" @checked(old('gps_consent')) class="mt-0.5 rounded border-slate-300 text-brand focus:ring-brand">
                        <span>Saya setuju kendaraan dilacak GPS <b>selama masa sewa</b>. Lokasinya hanya terlihat oleh rental dan saya, dan pelacakan berhenti otomatis setelah kendaraan dikembalikan.</span>
                    </label>
                    <x-input-error :messages="$errors->get('gps_consent')" />
                    <div class="flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm">
                        <x-icon name="lock" class="mt-0.5 text-amber-700" />
                        <span>Dana ditahan payment gateway dan baru diteruskan ke rental 1×24 jam setelah sewa selesai. Jika rental menolak atau tidak merespons dalam 60 menit, uang kembali 100%.</span>
                    </div>
                </section>

                <button class="btn h-12 w-full text-base">Bayar <span x-text="rupiah(total)">{{ rupiah($quote->total) }}</span> (simulasi)</button>
            </div>

            <aside class="panel grid gap-4 lg:sticky lg:top-24">
                <div class="flex items-center gap-3">
                    <div class="relative grid aspect-[4/3] w-24 shrink-0 place-items-center overflow-hidden rounded-xl bg-brand-soft/60 text-brand"><x-vehicle-photo :vehicle="$vehicle" icon-class="w-3/4" /></div>
                    <div><b>{{ $vehicle->model }}</b><div class="text-sm text-muted">{{ $vehicle->partner->name }}</div><span class="plate">{{ $vehicle->maskedPlate() }}</span></div>
                </div>
                <dl class="grid gap-1.5 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Ambil</dt><dd>{{ $filters->start->translatedFormat('D, j M Y') }}, 09.00</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Kembali</dt><dd>{{ $filters->end->translatedFormat('D, j M Y') }}, 09.00</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Serah terima</dt><dd x-text="deliver ? 'Diantar' : 'Di lokasi rental'"></dd></div>
                </dl>
                <div class="grid gap-2 text-sm tabular-nums">
                    <div class="flex justify-between gap-3"><span>{{ rupiah($quote->pricePerDay) }} × {{ $quote->days }} hari</span><span>{{ rupiah($quote->subtotal) }}</span></div>
                    <div class="flex justify-between gap-3" x-show="deliver && fee > 0" x-cloak><span>Antar-jemput</span><span>{{ rupiah((int) $vehicle->delivery_fee) }}</span></div>
                    <div class="flex justify-between gap-3"><span>Biaya layanan</span><span>{{ rupiah($quote->serviceFee) }}</span></div>
                    <div class="flex justify-between gap-3 border-t border-line pt-2 text-base font-bold"><span>Total</span><span x-text="rupiah(total)">{{ rupiah($quote->total) }}</span></div>
                    @if ($quote->deposit)
                        <div class="flex justify-between gap-3 text-xs text-muted"><span>+ Deposit ditahan (kembali)</span><span>{{ rupiah($quote->deposit) }}</span></div>
                    @endif
                </div>
            </aside>
        </form>
    </div>
</x-site-layout>
