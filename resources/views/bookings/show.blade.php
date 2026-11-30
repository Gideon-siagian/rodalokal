@use('App\Enums\BookingStatus')
@php
    $vehicle = $booking->vehicle;
    $partner = $booking->partner;
    $order = [BookingStatus::MenungguKonfirmasi, BookingStatus::Dikonfirmasi, BookingStatus::Berjalan, BookingStatus::Selesai];
    // Status menunggu konfirmasi pengembalian = langkah "sewa berjalan" sudah lewat, langkah "Selesai" sedang berjalan.
    $index = $booking->status === BookingStatus::MenungguKonfirmasiKembali ? 2 : array_search($booking->status, $order, true);
    $ended = $index === false;
    $steps = [
        ['Pembayaran diterima', rupiah($booking->total).' ditahan aman oleh payment gateway ('.$booking->paymentLabel().').'],
        ['Dikonfirmasi rental', $booking->status === BookingStatus::MenungguKonfirmasi
            ? ($booking->isAwaitingKyc()
                ? 'Menunggu verifikasi KTP oleh admin. Batas jawab rental mulai setelah KTP disetujui.'
                : "Menunggu {$partner->name}. Batas jawab {$booking->minutesLeftToConfirm()} menit lagi.")
            : 'Kontak dan alamat rental dibuka.'],
        ['Serah terima & sewa berjalan', 'Foto kondisi kendaraan bersama rental. GPS aktif selama sewa.'],
        ['Selesai', 'Dana diteruskan ke rental'.($booking->deposit ? ', deposit diproses sesuai kondisi kendaraan' : '').'. GPS berhenti melacak.'],
    ];
@endphp
<x-site-layout :title="'Pesanan '.$booking->code">
    <div class="wrap py-6">
        <a href="{{ route('bookings.index') }}" class="link text-sm">← Semua pesanan</a>
        <div class="mt-4 grid gap-7 lg:grid-cols-[minmax(0,1fr)_370px] lg:items-start">
            <div class="panel grid gap-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h1 class="text-2xl">Pesanan {{ $booking->code }}</h1>
                    <x-status-chip :status="$booking->status" />
                </div>

                <ol class="grid">
                    @foreach ($steps as $i => [$title, $text])
                        @php
                            $state = $ended ? ($i === 0 ? 'done' : '') : ($i <= $index ? 'done' : ($i === $index + 1 ? 'now' : ''));
                        @endphp
                        <li class="relative grid grid-cols-[28px_1fr] gap-3 pb-5 last:pb-0">
                            @unless ($loop->last)
                                <span @class(['absolute bottom-0 left-[13px] top-7 w-0.5', 'bg-emerald-500' => $state === 'done', 'bg-line' => $state !== 'done'])></span>
                            @endunless
                            <span @class([
                                'z-10 grid h-7 w-7 place-items-center rounded-full text-xs font-bold',
                                'bg-emerald-600 text-white' => $state === 'done',
                                'bg-accent text-amber-950' => $state === 'now',
                                'bg-slate-100 text-muted' => $state === '',
                            ])>{{ $state === 'done' ? '✓' : $i + 1 }}</span>
                            <div><b class="block">{{ $title }}</b><span class="text-sm text-muted">{{ $text }}</span></div>
                        </li>
                    @endforeach
                </ol>

                @switch ($booking->status)
                    @case (BookingStatus::MenungguKonfirmasi)
                        <div class="flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm"><x-icon name="lock" class="mt-0.5 text-amber-700" /> Kontak dan alamat lengkap rental dibuka setelah rental menerima pesanan.</div>
                        @if ($booking->user->isKycPending())
                            <div class="flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm"><x-icon name="id" class="mt-0.5 text-amber-700" /> <span><b>KTP-mu sedang diperiksa admin.</b> Rental bisa menerima pesanan ini setelah KTP disetujui.</span></div>
                        @endif
                        <form method="POST" action="{{ route('bookings.action', [$booking, 'batal']) }}" onsubmit="return confirm('Batalkan pesanan ini? Uang kembali 100%.')">
                            @csrf
                            <button class="btn-danger">Batalkan (uang kembali 100%)</button>
                        </form>
                        @break

                    @case (BookingStatus::Dikonfirmasi)
                        <div class="grid gap-1 rounded-xl bg-emerald-50 px-4 py-3 text-sm" x-data="{ copied: false }">
                            <b>Kontak rental sudah dibuka</b>
                            <span>{{ $partner->name }} · {{ $partner->address }}</span>
                            <span class="tabular-nums">WhatsApp/telepon: <b>{{ $partner->phone }}</b>
                                <button type="button" class="btn-out btn-sm ml-1" @click="navigator.clipboard?.writeText(@js($partner->phone))?.then(() => copied = true)" x-text="copied ? 'Tersalin' : 'Salin'">Salin</button>
                            </span>
                        </div>
                        @if ($partner->hasPreciseLocation())
                        <div x-data="areaMap(@js(['lat' => $partner->lat, 'lng' => $partner->lng, 'exact' => true, 'label' => $partner->name]))">
                            <div x-ref="map" class="h-64 rounded-xl" role="region" aria-label="Lokasi {{ $partner->name }}"></div>
                        </div>
                        <a class="link inline-flex items-center gap-1.5 text-sm" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination={{ $partner->lat }},{{ $partner->lng }}"><x-icon name="ext" /> Petunjuk arah di Google Maps</a>
                        @endif
                        <div class="flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('bookings.action', [$booking, 'serah-terima']) }}">@csrf<button class="btn">Kendaraan sudah saya terima</button></form>
                            <form method="POST" action="{{ route('bookings.action', [$booking, 'batal']) }}" onsubmit="return confirm('Batalkan pesanan ini? Uang kembali {{ $refundIfCancel }}%.')">@csrf<button class="btn-danger">Batalkan (kembali {{ $refundIfCancel }}%)</button></form>
                        </div>
                        @break

                    @case (BookingStatus::Berjalan)
                        <div class="flex gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm"><x-icon name="gps" class="mt-0.5 text-emerald-700" /> <span><b>Pelacakan GPS aktif.</b> Rental bisa melihat posisi kendaraan selama masa sewa untuk keamanan. Pelacakan berhenti otomatis saat kendaraan dikembalikan.</span></div>
                        <p class="text-sm">Kontak rental: <b class="tabular-nums">{{ $partner->phone }}</b> · {{ $partner->address }}</p>
                        <form method="POST" action="{{ route('bookings.action', [$booking, 'kembali']) }}">@csrf<button class="btn">Kendaraan sudah saya kembalikan</button></form>
                        @break

                    @case (BookingStatus::MenungguKonfirmasiKembali)
                        <div class="flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm"><x-icon name="refund" class="mt-0.5 text-amber-700" />
                            <span><b>Menunggu rental mengonfirmasi pengembalian.</b> Dikonfirmasi otomatis paling lambat {{ $booking->return_requested_at->copy()->addHours((int) config('rodalokal.return_auto_confirm_hours'))->translatedFormat('j M H.i') }} bila rental tidak merespons. Dana sewa{{ $booking->deposit ? ' dan deposit' : '' }} diproses setelah dikonfirmasi.</span>
                        </div>
                        <p class="text-sm">Kontak rental: <b class="tabular-nums">{{ $partner->phone }}</b> · {{ $partner->address }}</p>
                        @break

                    @case (BookingStatus::Selesai)
                        <div class="flex gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm"><x-icon name="check" class="mt-0.5 text-emerald-700" />
                            <span>Sewa selesai.
                                @if ($booking->deposit)
                                    @if ($booking->depositHeld())
                                        Deposit {{ rupiah($booking->deposit) }} ditahan sampai klaim selesai.
                                    @elseif ($booking->deposit_deduction && $booking->depositRefund() <= 0)
                                        Deposit {{ rupiah($booking->deposit) }} dipakai seluruhnya untuk klaim kerusakan.
                                    @elseif ($booking->deposit_deduction)
                                        Deposit {{ rupiah($booking->depositRefund()) }} dikembalikan (dipotong {{ rupiah($booking->deposit_deduction) }}).
                                    @else
                                        Deposit {{ rupiah($booking->deposit) }} dikembalikan.
                                    @endif
                                @endif
                            </span>
                        </div>
                        @if ($booking->claim)
                            @include('bookings.partials.claim', ['claim' => $booking->claim])
                        @endif
                        @if ($booking->rating)
                            <p>Nilaimu: <span class="text-accent">{{ str_repeat('★', $booking->rating) }}</span> {{ $booking->review }}</p>
                        @else
                            <form method="POST" action="{{ route('bookings.action', [$booking, 'nilai']) }}" class="grid gap-3" x-data="{ rating: 0 }">
                                @csrf
                                <span class="text-sm font-semibold">Beri nilai untuk {{ $partner->name }}</span>
                                <div class="flex gap-1" role="radiogroup" aria-label="Nilai">
                                    @for ($n = 1; $n <= 5; $n++)
                                        <label class="cursor-pointer text-3xl leading-none" :class="rating >= {{ $n }} ? 'text-accent' : 'text-slate-300'">
                                            <input type="radio" name="rating" value="{{ $n }}" class="sr-only" x-model.number="rating" required> ★
                                        </label>
                                    @endfor
                                </div>
                                <textarea name="review" rows="2" class="input" placeholder="Ceritakan pengalamanmu (opsional)" maxlength="500"></textarea>
                                <button class="btn w-fit">Kirim ulasan</button>
                            </form>
                        @endif
                        @break

                    @default
                        <div class="flex gap-3 rounded-xl bg-brand-soft px-4 py-3 text-sm"><x-icon name="refund" class="mt-0.5 text-brand" />
                            <span>{{ $booking->cancel_reason ? rtrim($booking->cancel_reason, '.').'.' : ($booking->status === BookingStatus::Ditolak ? 'Rental tidak bisa melayani tanggal ini.' : ($booking->status === BookingStatus::Kedaluwarsa ? 'Rental tidak menjawab dalam 60 menit.' : 'Pesanan dibatalkan.')) }}
                                @if ($booking->refund_amount > 0)
                                    {{ rupiah($booking->refund_amount) }} ({{ $booking->refund_percent }}%) dikembalikan ke metode pembayaranmu dalam 1×24 jam.
                                @else
                                    Tidak ada pengembalian dana sesuai kebijakan pembatalan.
                                @endif
                            </span>
                        </div>
                        <a class="btn w-fit" href="{{ route('home') }}">Cari kendaraan lain</a>
                @endswitch
            </div>

            <aside class="panel grid gap-4 lg:sticky lg:top-24">
                <div class="flex items-center gap-3">
                    <div class="relative grid aspect-[4/3] w-24 shrink-0 place-items-center overflow-hidden rounded-xl bg-brand-soft/60 text-brand"><x-vehicle-photo :vehicle="$vehicle" icon-class="w-3/4" /></div>
                    <div><b>{{ $vehicle->model }}</b><div class="text-sm text-muted">{{ $partner->name }}</div><span class="plate">{{ $vehicle->maskedPlate() }}</span></div>
                </div>
                <dl class="grid gap-1.5 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Penyewa</dt><dd>{{ $booking->user->name }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Ambil</dt><dd>{{ $booking->start_date->translatedFormat('D, j M Y') }}, 09.00</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Kembali</dt><dd>{{ $booking->end_date->translatedFormat('D, j M Y') }}, 09.00</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Serah terima</dt><dd>{{ $booking->deliver ? 'Diantar' : 'Di lokasi rental' }}</dd></div>
                </dl>
                <x-price-summary :q="$booking->asQuote()" total-label="Total dibayar" />
            </aside>
        </div>
    </div>
</x-site-layout>
