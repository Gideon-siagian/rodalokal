@use('App\Enums\BookingStatus')
@php
    $vehicle = $booking->vehicle;
    $partner = $booking->partner;
    $status = $booking->status;
    $failed = in_array($status, [BookingStatus::Ditolak, BookingStatus::Kedaluwarsa, BookingStatus::Dibatalkan], true);
    $awaitingKyc = $booking->isAwaitingKyc();
    $noun = $vehicle->type === 'motor' ? 'Motor' : 'Mobil';

    $pickupAt = $booking->start_date->copy()->setTime(9, 0);
    $returnAt = $booking->end_date->copy()->setTime(9, 0);
    $day = fn ($d) => $d->translatedFormat('D, j M');
    $stamp = fn ($d) => $d->translatedFormat('D, j M').' · '.$d->format('H.i');
    $returnHours = (int) config('rodalokal.return_auto_confirm_hours');
    $autoReturnAt = $booking->return_requested_at?->copy()->addHours($returnHours);
    $handoverText = ($booking->deliver ? 'Diantar ' : 'Ambil ').$day($pickupAt).' · 09.00';

    // Rincian deposit setelah sewa selesai (teks sama dengan sebelum redesain).
    $depositNote = '';
    if ($status === BookingStatus::Selesai && $booking->deposit) {
        if ($booking->depositHeld()) {
            $depositNote = 'Deposit '.rupiah($booking->deposit).' ditahan sampai klaim selesai.';
        } elseif ($booking->deposit_deduction && $booking->depositRefund() <= 0) {
            $depositNote = 'Deposit '.rupiah($booking->deposit).' dipakai seluruhnya untuk klaim kerusakan.';
        } elseif ($booking->deposit_deduction) {
            $depositNote = 'Deposit '.rupiah($booking->depositRefund()).' dikembalikan (dipotong '.rupiah($booking->deposit_deduction).').';
        } else {
            $depositNote = 'Deposit '.rupiah($booking->deposit).' dikembalikan.';
        }
    }

    // Keterangan baris deposit di kartu harga, mengikuti keadaan deposit.
    $depositLabel = 'kembali setelah selesai';
    if ($status === BookingStatus::Selesai && $booking->deposit) {
        $depositLabel = match (true) {
            $booking->depositHeld() => 'ditahan sampai klaim selesai',
            (bool) $booking->deposit_deduction && $booking->depositRefund() <= 0 => 'dipakai untuk klaim',
            (bool) $booking->deposit_deduction => 'kembali '.rupiah($booking->depositRefund()).', dipotong '.rupiah($booking->deposit_deduction),
            default => 'sudah dikembalikan',
        };
    }

    // ---- Kartu status (navy) ----
    $failedReason = $booking->cancel_reason
        ? rtrim($booking->cancel_reason, '.').'.'
        : ($status === BookingStatus::Ditolak ? 'Rental tidak bisa melayani tanggal ini.' : ($status === BookingStatus::Kedaluwarsa ? 'Rental tidak menjawab dalam 60 menit.' : ''));
    $refundText = $booking->refund_amount > 0
        ? rupiah($booking->refund_amount).' ('.$booking->refund_percent.'%) dikembalikan ke metode pembayaranmu dalam 1×24 jam.'
        : 'Tidak ada pengembalian dana sesuai kebijakan pembatalan.';

    $countdown = match ($status) {
        BookingStatus::MenungguKonfirmasi => $booking->confirm_deadline ? (sisa_waktu($booking->confirm_deadline) ?: '0 menit') : null,
        BookingStatus::Dikonfirmasi => sisa_waktu($pickupAt),
        BookingStatus::Berjalan => sisa_waktu($returnAt),
        BookingStatus::MenungguKonfirmasiKembali => $autoReturnAt ? sisa_waktu($autoReturnAt) : null,
        default => null,
    };
    $countdown = $countdown ? $countdown.' lagi' : ($status === BookingStatus::Berjalan ? 'Lewat batas kembali' : null);

    $hero = match ($status) {
        BookingStatus::MenungguKonfirmasi => [
            $awaitingKyc ? 'Menunggu verifikasi KTP' : 'Menunggu rental menjawab',
            $awaitingKyc
                ? 'Menunggu verifikasi KTP oleh admin. Batas jawab rental mulai setelah KTP disetujui.'
                : "{$partner->name} menjawab sebelum ".$booking->confirm_deadline->format('H.i').'. Bila tidak menjawab, pesanan kedaluwarsa dan uangmu dikembalikan.',
        ],
        BookingStatus::Dikonfirmasi => [
            $handoverText,
            ($booking->deliver
                ? "{$partner->name} mengantar ke {$booking->delivery_address}."
                : "Ambil di {$partner->name}, {$partner->address}.")
                .' Cek kondisi '.strtolower($noun).' bersama rental, lalu tandai sudah diterima — masa sewa mulai dihitung dari sini.',
        ],
        BookingStatus::Berjalan => [
            'Kembalikan sebelum '.$day($returnAt).' · 09.00',
            'Pelacakan GPS aktif. Rental bisa melihat posisi kendaraan selama masa sewa untuk keamanan. Pelacakan berhenti otomatis saat kendaraan dikembalikan.',
        ],
        BookingStatus::MenungguKonfirmasiKembali => [
            'Menunggu rental mengonfirmasi pengembalian',
            'Dikonfirmasi otomatis paling lambat '.$autoReturnAt->translatedFormat('j M H.i').' bila rental tidak merespons. Dana sewa'.($booking->deposit ? ' dan deposit' : '').' diproses setelah dikonfirmasi.',
        ],
        BookingStatus::Selesai => [
            'Sewa selesai',
            'Terima kasih sudah menyewa di Rodalokal.'.($depositNote ? ' '.$depositNote : ''),
        ],
        default => [
            ['ditolak' => 'Pesanan ditolak rental', 'kedaluwarsa' => 'Pesanan kedaluwarsa', 'dibatalkan' => 'Pesanan dibatalkan'][$status->value],
            trim($failedReason.' '.$refundText),
        ],
    };
    $canHandOver = $booking->start_date->lte(today());

    // ---- Kontak rental ----
    $initials = \Illuminate\Support\Str::of($partner->name)->explode(' ')->filter()->take(2)->map(fn ($w) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($w, 0, 1)))->implode('');
    $showContact = $booking->contactUnlocked() || $status === BookingStatus::MenungguKonfirmasi;
    $precise = $partner->hasPreciseLocation();
    $mapUrl = $precise
        ? 'https://www.google.com/maps/dir/?api=1&destination='.$partner->lat.','.$partner->lng
        : 'https://www.google.com/maps/search/?api=1&query='.urlencode($partner->address.', '.$partner->city->name);
    $telUrl = 'tel:'.preg_replace('/[^0-9+]/', '', $partner->phone);

    // ---- Perjalanan pesanan ----
    $ktpDone = ! $awaitingKyc && $booking->paid_at && $booking->user->isKycVerified() && $booking->user->kyc_reviewed_at
        && $booking->user->kyc_reviewed_at->gte($booking->paid_at)
        && (! $booking->confirmed_at || $booking->user->kyc_reviewed_at->lte($booking->confirmed_at));
    $answerFrom = $ktpDone ? $booking->user->kyc_reviewed_at : $booking->paid_at;
    $answerMinutes = $booking->confirmed_at && $answerFrom ? max(1, (int) $answerFrom->diffInMinutes($booking->confirmed_at)) : null;
    $answerText = $answerMinutes === null ? '' : ' · dijawab '.($answerMinutes >= 60 ? intdiv($answerMinutes, 60).' jam' : $answerMinutes.' menit');

    $order = ['pay', 'ktp', 'confirm', 'handover', 'rent', 'return', 'finish'];
    $currentKey = match ($status) {
        BookingStatus::MenungguKonfirmasi => $awaitingKyc ? 'ktp' : 'confirm',
        BookingStatus::Dikonfirmasi => 'handover',
        BookingStatus::Berjalan => 'rent',
        BookingStatus::MenungguKonfirmasiKembali => 'return',
        default => null,
    };
    $currentIdx = $currentKey ? array_search($currentKey, $order, true) : 99;
    $stateOf = fn (string $key) => ($i = array_search($key, $order, true)) < $currentIdx ? 'done' : ($i === $currentIdx ? 'now' : 'todo');

    $steps = [['Dibayar', $stamp($booking->paid_at ?? $booking->created_at).' · '.$booking->paymentLabel(), 'done']];
    if ($awaitingKyc || $ktpDone) {
        $steps[] = $awaitingKyc
            ? ['Menunggu verifikasi KTP', 'Batas jawab rental mulai setelah KTP disetujui.', $failed ? 'done' : $stateOf('ktp')]
            : ['KTP disetujui admin', $stamp($booking->user->kyc_reviewed_at), 'done'];
    }
    if ($failed) {
        if ($booking->confirmed_at) {
            $steps[] = ['Dikonfirmasi rental', $stamp($booking->confirmed_at).$answerText, 'done'];
        }
        $steps[] = [$status->label(), $booking->cancelled_at ? $stamp($booking->cancelled_at) : '', 'fail'];
    } else {
        $steps[] = ['Dikonfirmasi rental', $booking->confirmed_at
            ? $stamp($booking->confirmed_at).$answerText
            : ($awaitingKyc ? 'Rental menjawab setelah KTP disetujui' : "Menunggu {$partner->name}. Batas jawab ".($booking->confirm_deadline ? (sisa_waktu($booking->confirm_deadline) ?: '0 menit') : '-').' lagi.'), $stateOf('confirm')];
        $steps[] = ['Serah terima', $booking->handed_over_at ? $stamp($booking->handed_over_at) : $handoverText, $stateOf('handover')];
        $steps[] = ['Sedang disewa', 'Kembalikan sebelum '.$day($returnAt).' · 09.00', $stateOf('rent')];
        $steps[] = ['Dikembalikan, dicek rental', $booking->returned_at ? $stamp($booking->returned_at) : "Otomatis beres bila rental diam {$returnHours} jam", $stateOf('return')];
        // Langkah terakhir mengikuti keadaan deposit: ditahan untuk klaim terbuka, dipotong, atau kembali penuh.
        $finishState = $stateOf('finish');
        if (! $booking->deposit) {
            $finishTitle = 'Selesai';
        } elseif ($status !== BookingStatus::Selesai) {
            $finishTitle = 'Selesai · deposit kembali';
        } elseif ($booking->depositHeld()) {
            $finishTitle = 'Deposit ditahan sampai klaim selesai';
            $finishState = 'now';
        } elseif ($booking->deposit_deduction && $booking->depositRefund() <= 0) {
            $finishTitle = 'Selesai · deposit dipakai untuk klaim';
        } elseif ($booking->deposit_deduction) {
            $finishTitle = 'Selesai · deposit kembali '.rupiah($booking->depositRefund()).' (dipotong '.rupiah($booking->deposit_deduction).')';
        } else {
            $finishTitle = 'Selesai · deposit kembali';
        }
        $steps[] = [$finishTitle, '', $finishState];
    }

    // ---- Batal ----
    $canCancel = in_array($status, [BookingStatus::MenungguKonfirmasi, BookingStatus::Dikonfirmasi], true);
    if ($canCancel) {
        $refundNow = (int) round($booking->total * $refundIfCancel / 100);
        $untilPickup = sisa_waktu($pickupAt);
        $cancelNote = null;
        if ($status === BookingStatus::Dikonfirmasi) {
            if ($refundIfCancel === 100) {
                $cancelNote = 'Mulai '.$day($pickupAt->copy()->subHours(48)).' · 09.00 (kurang dari 48 jam sebelum ambil), uang kembali turun jadi 50%.';
            } elseif ($refundIfCancel === 50) {
                $cancelNote = 'Mulai '.$day($pickupAt->copy()->subHours(24)).' · 09.00 (kurang dari 24 jam sebelum ambil), uang tidak kembali.';
            }
        } else {
            $cancelNote = 'Setelah rental menerima, uang kembali mengikuti jarak ke jam ambil: 100% bila lebih dari 48 jam, 50% antara 24–48 jam, 0% bila kurang dari 24 jam.';
        }
    }
    $card = 'rounded-2xl border border-line bg-white p-3.5 lg:p-4';
@endphp
<x-site-layout :title="'Pesanan '.$booking->code" mobile-bar="Detail pesanan" :mobile-sub="$booking->code" :back-url="route('bookings.index')">
    <div class="mx-auto w-full max-w-[1232px] px-4 pb-8 pt-4 lg:px-6 lg:pt-6">
        <div class="mb-5 hidden lg:block">
            <a href="{{ route('bookings.index') }}" class="link text-sm">← Semua pesanan</a>
            <h1 class="mt-2 text-2xl font-semibold leading-8">Detail pesanan <span class="ml-1 text-base font-medium tabular-nums text-muted">{{ $booking->code }}</span></h1>
        </div>

        <div class="grid grid-cols-1 gap-x-8 gap-y-3.5 lg:grid-cols-[minmax(0,1fr)_380px] lg:items-start">
            <div class="grid grid-cols-1 content-start gap-3.5">
                {{-- Status sekarang --}}
                <section aria-label="Status sekarang" class="grid gap-3 rounded-2xl bg-brand p-[18px] text-white">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-[3px] text-[13px] font-semibold text-brand">
                            <x-icon :name="$failed ? 'close' : (in_array($status, [BookingStatus::MenungguKonfirmasi, BookingStatus::MenungguKonfirmasiKembali], true) ? 'clock' : 'check')" class="h-3.5 w-3.5 [stroke-width:2.6]" />{{ $status->label() }}
                        </span>
                        @if ($countdown)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-accent px-2.5 py-[3px] text-[13px] font-bold tabular-nums text-ink"><x-icon name="clock" class="h-3.5 w-3.5 [stroke-width:2.4]" />{{ $countdown }}</span>
                        @endif
                    </div>
                    <h2 class="text-xl font-semibold leading-7">{{ $hero[0] }}</h2>
                    <p class="text-sm leading-5 text-brand-tint">{{ $hero[1] }}</p>

                    @switch ($status)
                        @case (BookingStatus::Dikonfirmasi)
                            <form method="POST" action="{{ route('bookings.action', [$booking, 'serah-terima']) }}" class="grid gap-1.5">
                                @csrf
                                <button class="btn-accent h-[52px] w-full rounded-xl text-base font-bold disabled:bg-white/20 disabled:text-white/70 disabled:opacity-100" @disabled(! $canHandOver)>{{ $noun }} sudah saya terima</button>
                                @unless ($canHandOver)
                                    <span class="text-center text-xs leading-4 text-brand-tint">Bisa ditandai mulai {{ $booking->start_date->translatedFormat('j M Y') }}.</span>
                                @endunless
                            </form>
                            @break
                        @case (BookingStatus::Berjalan)
                            <form method="POST" action="{{ route('bookings.action', [$booking, 'kembali']) }}">
                                @csrf
                                <button class="btn-accent h-[52px] w-full rounded-xl text-base font-bold">Kendaraan sudah saya kembalikan</button>
                            </form>
                            @break
                        @case (BookingStatus::Ditolak)
                        @case (BookingStatus::Kedaluwarsa)
                        @case (BookingStatus::Dibatalkan)
                            <a class="btn-accent h-[52px] w-full rounded-xl text-base font-bold" href="{{ route('home') }}">Cari kendaraan lain</a>
                            @break
                    @endswitch
                </section>

                @if ($status === BookingStatus::MenungguKonfirmasi && $booking->user->isKycPending())
                    <div class="flex gap-3 rounded-2xl border border-[#FCD34D] bg-[#FFFBEB] px-4 py-3 text-sm leading-5 text-[#92400E]"><x-icon name="id" class="mt-0.5 h-[18px] w-[18px]" /> <span><b class="font-semibold">KTP-mu sedang diperiksa admin.</b> Rental bisa menerima pesanan ini setelah KTP disetujui.</span></div>
                @endif

                {{-- Klaim kerusakan --}}
                @if ($booking->claim)
                    @include('bookings.partials.claim', ['claim' => $booking->claim])
                @endif

                {{-- Beri nilai --}}
                @if ($status === BookingStatus::Selesai)
                    @if ($booking->rating)
                        <section aria-labelledby="nilai-judul" class="{{ $card }} grid gap-1.5">
                            <h2 id="nilai-judul" class="text-base leading-6">Nilaimu</h2>
                            <p class="text-sm leading-5"><span class="text-lg text-accent">{{ str_repeat('★', $booking->rating) }}</span><span class="text-line-strong">{{ str_repeat('★', 5 - $booking->rating) }}</span> {{ $booking->review }}</p>
                        </section>
                    @else
                        <form method="POST" action="{{ route('bookings.action', [$booking, 'nilai']) }}" class="{{ $card }} grid gap-3" x-data="{ rating: 0 }" aria-labelledby="nilai-judul">
                            @csrf
                            <h2 id="nilai-judul" class="text-base leading-6">Beri nilai untuk {{ $partner->name }}</h2>
                            <div class="flex gap-1" role="radiogroup" aria-label="Nilai">
                                @for ($n = 1; $n <= 5; $n++)
                                    <label class="grid h-11 w-11 cursor-pointer place-items-center text-[32px] leading-none has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-brand/30" :class="rating >= {{ $n }} ? 'text-accent' : 'text-line-strong'">
                                        <input type="radio" name="rating" value="{{ $n }}" class="sr-only" x-model.number="rating" required> ★
                                    </label>
                                @endfor
                            </div>
                            <textarea name="review" rows="2" class="input" placeholder="Ceritakan pengalamanmu (opsional)" maxlength="500"></textarea>
                            <button class="btn h-12 w-full sm:w-fit">Kirim ulasan</button>
                        </form>
                    @endif
                @endif

                {{-- Kontak rental --}}
                @if ($showContact)
                    <section aria-labelledby="pd-kontak" class="{{ $card }} grid gap-3" x-data="{ copied: false }">
                        <div class="flex items-center justify-between">
                            <h2 id="pd-kontak" class="text-base leading-6">Kontak rental</h2>
                            @if ($booking->contactUnlocked())
                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700"><x-icon name="unlock" class="h-[13px] w-[13px] [stroke-width:2.2]" />Terbuka</span>
                            @else
                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-muted"><x-icon name="lock" class="h-[13px] w-[13px] [stroke-width:2.2]" />Terkunci</span>
                            @endif
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand font-bold text-white">{{ $initials }}</span>
                            <div class="min-w-0 text-sm leading-5">
                                <p class="font-semibold">{{ $partner->name }}</p>
                                @if ($booking->contactUnlocked())
                                    <p class="text-muted">{{ $partner->address }}</p>
                                    <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 tabular-nums">
                                        <span>WhatsApp/telepon: <b class="font-semibold">{{ $partner->phone }}</b></span>
                                        <button type="button" class="btn-out btn-sm !min-h-11 !px-3 !py-0.5" @click="navigator.clipboard?.writeText(@js($partner->phone))?.then(() => copied = true)" x-text="copied ? 'Tersalin' : 'Salin'">Salin</button>
                                    </p>
                                @else
                                    <p class="text-muted">{{ $partner->area }}</p>
                                @endif
                            </div>
                        </div>
                        @if ($booking->contactUnlocked())
                            <div class="grid grid-cols-3 gap-2">
                                @php
                                    $tile = 'flex min-h-[60px] flex-col items-center justify-center gap-1 rounded-xl border-[1.5px] border-line-strong text-[13px] font-semibold text-brand hover:border-brand focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30';
                                @endphp
                                <a href="{{ $telUrl }}" class="{{ $tile }}"><x-icon name="phone" class="h-5 w-5 [stroke-width:1.8]" />Telepon</a>
                                <a href="{{ route('vehicles.show', $vehicle) }}#chat" class="{{ $tile }}"><x-icon name="chat" class="h-5 w-5 [stroke-width:1.8]" />Chat</a>
                                <a href="{{ $mapUrl }}" target="_blank" rel="noopener" class="{{ $tile }}"><x-icon name="pin" class="h-5 w-5 [stroke-width:1.8]" />Peta</a>
                            </div>
                            @if ($status === BookingStatus::Dikonfirmasi && $precise)
                                <div x-data="areaMap(@js(['lat' => $partner->lat, 'lng' => $partner->lng, 'exact' => true, 'label' => $partner->name]))">
                                    <div x-ref="map" class="h-52 rounded-xl" role="region" aria-label="Lokasi {{ $partner->name }}"></div>
                                </div>
                            @endif
                        @else
                            <p class="flex items-start gap-2 rounded-[10px] bg-mint p-3 text-[13px] leading-[19px] text-muted"><x-icon name="lock" class="mt-0.5 h-4 w-4" />Kontak dan alamat lengkap rental dibuka setelah rental menerima pesanan.</p>
                        @endif
                    </section>
                @endif

                {{-- Perjalanan pesanan --}}
                <section aria-labelledby="pd-langkah" class="{{ $card }} grid gap-3 !px-4">
                    <h2 id="pd-langkah" class="text-base leading-6">Perjalanan pesanan</h2>
                    <ol class="grid">
                        @foreach ($steps as $i => [$title, $sub, $state])
                            @php
                                $nextState = $steps[$i + 1][2] ?? null;
                            @endphp
                            <li class="flex gap-3.5" @if ($state === 'now') aria-current="step" @endif>
                                <div class="flex flex-col items-center">
                                    @switch ($state)
                                        @case ('done')
                                            <span class="grid h-[26px] w-[26px] place-items-center rounded-full bg-emerald-700 text-white"><x-icon name="check" class="h-[13px] w-[13px] [stroke-width:3]" /></span>
                                            @break
                                        @case ('fail')
                                            <span class="grid h-[26px] w-[26px] place-items-center rounded-full bg-red-700 text-white"><x-icon name="close" class="h-[13px] w-[13px] [stroke-width:3]" /></span>
                                            @break
                                        @case ('now')
                                            <span class="grid h-[26px] w-[26px] place-items-center rounded-full border-2 border-brand bg-white shadow-[0_0_0_4px_#D7E1EC]"><span class="h-2.5 w-2.5 rounded-full bg-accent"></span></span>
                                            @break
                                        @default
                                            <span class="h-[26px] w-[26px] rounded-full border-2 border-line-strong"></span>
                                    @endswitch
                                    @unless ($loop->last)
                                        <span @class(['min-h-[12px] w-0.5 flex-1', 'bg-emerald-700' => $state === 'done' && $nextState === 'done', 'bg-brand' => $state === 'done' && $nextState !== 'done', 'bg-line' => $state !== 'done'])></span>
                                    @endunless
                                </div>
                                <div @class(['min-w-0', 'pb-3' => ! $loop->last])>
                                    <p @class(['text-sm leading-5', 'font-semibold' => in_array($state, ['done', 'now', 'fail']), 'font-medium text-muted' => $state === 'todo', 'text-brand' => $state === 'now', 'text-red-700' => $state === 'fail'])>
                                        {{ $title }}
                                        @if ($state === 'now')<span class="ml-1 rounded-full bg-brand-soft px-2 py-px text-[10px] font-bold uppercase tracking-[.06em]">Sekarang</span>@endif
                                    </p>
                                    @if ($sub)<p class="text-xs leading-4 text-muted">{{ $sub }}</p>@endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            </div>

            <aside class="grid grid-cols-1 content-start gap-3.5 lg:sticky lg:top-24">
                {{-- Kendaraan & rincian harga --}}
                <section aria-labelledby="pd-bayar" class="{{ $card }} grid gap-3">
                    <div class="flex items-center gap-3">
                        <div class="relative flex h-[54px] w-16 shrink-0 items-center justify-center overflow-hidden rounded-[10px] bg-[#DCE1E6] text-[#8C99A6]"><x-vehicle-photo :vehicle="$vehicle" icon-class="w-8" /></div>
                        <div class="min-w-0 flex-1">
                            <h2 id="pd-bayar" class="text-[15px] leading-[22px]"><a href="{{ route('vehicles.show', $vehicle) }}" class="hover:underline">{{ $vehicle->model }}</a></h2>
                            <span class="plate mt-0.5">{{ $vehicle->maskedPlate() }}</span>
                        </div>
                    </div>
                    <dl class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-3 gap-y-1.5 border-t border-[#EEECE6] pt-3 text-sm leading-5">
                        <dt class="text-muted">Penyewa</dt><dd class="text-right font-medium">{{ $booking->user->name }}</dd>
                        <dt class="text-muted">Ambil</dt><dd class="text-right font-medium">{{ $booking->start_date->translatedFormat('D, j M Y') }}, 09.00</dd>
                        <dt class="text-muted">Kembali</dt><dd class="text-right font-medium">{{ $booking->end_date->translatedFormat('D, j M Y') }}, 09.00</dd>
                        <dt class="text-muted">Serah terima</dt><dd class="text-right font-medium">{{ $booking->deliver ? 'Diantar' : 'Di lokasi rental' }}</dd>
                        @if ($booking->deliver && $booking->delivery_address)
                            <dt class="text-muted">Alamat antar</dt><dd class="text-right font-medium">{{ $booking->delivery_address }}</dd>
                        @endif
                    </dl>
                    <x-price-summary :q="$booking->asQuote()" total-label="Sudah dibayar" :deposit-label="$depositLabel" class="border-t border-[#EEECE6] pt-3" />
                    @if ($booking->deposit && ! $failed && $status !== BookingStatus::Selesai)
                        <p class="flex gap-2.5 rounded-[10px] bg-brand-soft p-3 text-[13px] leading-[19px] text-brand"><x-icon name="refund" class="mt-0.5 h-[18px] w-[18px] [stroke-width:1.8]" /><span><b class="font-semibold">Deposit {{ rupiah($booking->deposit) }} kembali</b> paling lambat {{ $returnHours }} jam setelah kendaraan kembali, bila rental tidak mengajukan klaim.</span></p>
                    @endif
                </section>

                {{-- Perlu batal? --}}
                @if ($canCancel)
                    <section aria-labelledby="pd-batal" class="{{ $card }} grid gap-2.5">
                        <h2 id="pd-batal" class="text-base leading-6">Perlu batal?</h2>
                        <p class="text-sm leading-5">
                            @if ($status === BookingStatus::Dikonfirmasi)
                                @if ($untilPickup)Pengambilan tinggal {{ $untilPickup }} lagi. @endif
                                @if ($refundIfCancel > 0)Bila batal sekarang, uang kembali <b class="font-semibold">{{ $refundIfCancel }}%</b>.@else Bila batal sekarang, uang tidak kembali.@endif
                            @else
                                Rental belum menerima pesanan, jadi bila batal sekarang uang kembali <b class="font-semibold">100%</b>.
                            @endif
                        </p>
                        <div class="flex items-baseline justify-between gap-3 rounded-[10px] bg-mint p-3 tabular-nums">
                            <span class="text-[13px] text-muted">Uang kembali bila batal sekarang</span>
                            <span class="text-[17px] font-semibold">{{ rupiah($refundNow) }}</span>
                        </div>
                        @if ($cancelNote)
                            <p class="text-xs leading-[17px] text-muted">{{ $cancelNote }}</p>
                        @endif
                        <form method="POST" action="{{ route('bookings.action', [$booking, 'batal']) }}" onsubmit="return confirm('Batalkan pesanan ini? Uang kembali {{ $refundIfCancel }}%.')">
                            @csrf
                            <button class="btn-danger h-12 w-full">Batalkan pesanan</button>
                        </form>
                    </section>
                @endif
            </aside>
        </div>
    </div>
</x-site-layout>
