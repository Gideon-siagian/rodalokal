@use('App\Enums\BookingStatus')
@use('App\Enums\DamageClaimStatus')
@php
    $bookings->loadMissing(['vehicle.city', 'partner', 'claim']);

    $running = [BookingStatus::MenungguKonfirmasi, BookingStatus::Dikonfirmasi, BookingStatus::Berjalan, BookingStatus::MenungguKonfirmasiKembali];
    [$active, $history] = $bookings->partition(fn ($b) => in_array($b->status, $running, true));
    $active = $active->values();
    $history = $history->values();
    $defaultTab = $active->isEmpty() && $history->isNotEmpty() ? 'history' : 'active';

    // Kota baru ditampilkan di baris rental bila berbeda dari kota yang paling sering dipesan.
    $homeCity = $bookings->groupBy(fn ($b) => $b->vehicle->city_id)->sortByDesc(fn ($g) => $g->count())->keys()->first();

    $dates = function ($b) {
        $s = $b->start_date;
        $e = $b->end_date;
        if ($s->isSameDay($e)) {
            return $s->translatedFormat('j M');
        }
        if ($s->isSameMonth($e)) {
            return $s->format('j').'–'.$e->translatedFormat('j M');
        }

        return $s->translatedFormat('j M').'–'.$e->translatedFormat('j M');
    };

    // Baris "langkah berikutnya" di kartu pesanan.
    $next = function ($b) {
        return match ($b->status) {
            BookingStatus::MenungguKonfirmasi => $b->isAwaitingKyc() ? 'Menunggu verifikasi KTP' : 'Rental menjawab sebelum '.$b->confirm_deadline->format('H.i'),
            BookingStatus::Dikonfirmasi => ($b->deliver ? 'Diantar ' : 'Ambil ').$b->start_date->translatedFormat('D, j M').' · 09.00',
            BookingStatus::Berjalan => 'Kembalikan sebelum '.$b->end_date->translatedFormat('D, j M').' · 09.00',
            BookingStatus::MenungguKonfirmasiKembali => 'Rental sedang mengecek pengembalian',
            BookingStatus::Selesai => $b->depositHeld() ? 'Deposit ditahan sampai klaim selesai' : ($b->rating ? 'Selesai · nilaimu '.str_repeat('★', $b->rating) : 'Beri nilai untuk rental'),
            default => $b->refund_amount > 0 ? 'Uang kembali '.$b->refund_percent.'% · '.rupiah($b->refund_amount) : 'Tidak ada pengembalian dana',
        };
    };

    // Hal yang menunggu pelanggan: klaim kerusakan yang belum ditanggapi, serah terima yang sudah waktunya.
    $actions = collect();
    foreach ($bookings as $b) {
        if ($b->claim?->status === DamageClaimStatus::Diajukan) {
            $actions->push(['type' => 'claim', 'booking' => $b, 'claim' => $b->claim, 'until' => $b->claim->responseDeadline()]);
        } elseif ($b->status === BookingStatus::Dikonfirmasi && $b->start_date->lte(today())) {
            $actions->push(['type' => 'handover', 'booking' => $b, 'until' => null]);
        }
    }
    $actions = $actions->sortBy(fn ($a) => $a['until']?->timestamp ?? PHP_INT_MAX)->values();
@endphp
<x-site-layout title="Pesanan saya">
    <div class="mx-auto w-full max-w-[760px] px-4 pb-6 pt-5 lg:pt-8" x-data="{ tab: @js($defaultTab) }">
        <h1 class="text-2xl font-semibold leading-8">Pesanan saya</h1>

        @if ($actions->isNotEmpty())
            <div class="mt-4 grid gap-3">
                @foreach ($actions as $a)
                    @php
                        $b = $a['booking'];
                    @endphp
                    <section aria-labelledby="aksi-{{ $b->id }}" class="grid gap-2.5 rounded-2xl border-[1.5px] border-[#FCD34D] bg-[#FFFBEB] p-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <h2 id="aksi-{{ $b->id }}" class="text-xs font-bold uppercase leading-4 tracking-[.08em] text-[#92400E]">Perlu tindakanmu</h2>
                            @if ($a['until'])
                                <span class="inline-flex items-center gap-1 text-xs font-bold tabular-nums text-[#92400E]"><x-icon name="clock" class="h-[13px] w-[13px] [stroke-width:2.4]" />{{ ($left = sisa_waktu($a['until'], false)) ? $left.' lagi' : 'Batas lewat' }}</span>
                            @endif
                        </div>
                        @if ($a['type'] === 'claim')
                            @php
                                $claim = $a['claim'];
                            @endphp
                            <p class="text-[15px] leading-[22px]"><b class="font-semibold">Klaim kerusakan · {{ $b->vehicle->model }}</b><br>{{ $b->partner->name }} mengajukan potongan <b class="font-semibold">{{ rupiah($claim->amount) }}</b> dari deposit {{ rupiah($b->deposit) }} ({{ $claim->description }}).</p>
                            <p class="text-xs leading-[17px] text-[#92400E]">Tanggapi sebelum {{ $a['until']->translatedFormat('D, j M') }} · {{ $a['until']->format('H.i') }}. Bila tidak, klaim diterima otomatis.</p>
                            <div class="grid grid-cols-2 gap-2">
                                <a href="{{ route('bookings.show', $b) }}#klaim" class="btn-out text-sm">Lihat {{ count($claim->photos ?? []) }} foto bukti</a>
                                <a href="{{ route('bookings.show', $b) }}#klaim" class="btn text-sm">Tanggapi</a>
                            </div>
                        @else
                            <p class="text-[15px] leading-[22px]"><b class="font-semibold">Serah terima hari ini · {{ $b->vehicle->model }}</b><br>Cek kondisi kendaraan bersama {{ $b->partner->name }}, lalu tandai sudah diterima.</p>
                            <a href="{{ route('bookings.show', $b) }}" class="btn text-sm">Buka detail pesanan</a>
                        @endif
                    </section>
                @endforeach
            </div>
        @endif

        <div role="tablist" aria-label="Pesanan" class="seg mt-4">
            <button type="button" role="tab" class="seg-btn" :aria-selected="tab === 'active'" :class="tab === 'active' && 'seg-btn-on'" @click="tab = 'active'">Berjalan · {{ $active->count() }}</button>
            <button type="button" role="tab" class="seg-btn" :aria-selected="tab === 'history'" :class="tab === 'history' && 'seg-btn-on'" @click="tab = 'history'">Riwayat · {{ $history->count() }}</button>
        </div>

        @foreach (['active' => $active, 'history' => $history] as $key => $list)
            <div role="tabpanel" x-show="tab === '{{ $key }}'" @if ($key !== $defaultTab) x-cloak @endif class="mt-4 grid grid-cols-1 gap-3">
                @forelse ($list as $booking)
                    @php
                        $claimStatus = $booking->claim?->status;
                        $chipClass = $booking->status->chipClass();
                        $chipLabel = $booking->status->label();
                        if ($booking->status === BookingStatus::Selesai && $claimStatus?->isOpen()) {
                            $chipClass = 'chip-warn';
                            $chipLabel = $claimStatus === DamageClaimStatus::Diajukan ? 'Klaim: tunggu tanggapanmu' : 'Klaim dibantah, menunggu admin';
                        }
                        $cityName = $booking->vehicle->city_id !== $homeCity ? $booking->vehicle->city?->name : null;
                    @endphp
                    <a href="{{ route('bookings.show', $booking) }}" class="card grid grid-cols-1 gap-2.5 !p-3.5 text-ink transition hover:border-brand focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30">
                        <div class="flex gap-3">
                            <div class="relative flex h-16 w-[72px] shrink-0 items-center justify-center overflow-hidden rounded-[10px] bg-[#DCE1E6] text-[#8C99A6]"><x-vehicle-photo :vehicle="$booking->vehicle" icon-class="w-8" /></div>
                            <div class="grid min-w-0 flex-1 grid-cols-1 content-start gap-1">
                                <span class="chip {{ $chipClass }} justify-self-start !whitespace-normal !px-[9px] !py-0.5 leading-[18px]">{{ $chipLabel }}</span>
                                <p class="text-[15px] font-semibold leading-[22px]">{{ $booking->vehicle->model }}</p>
                                <p class="text-xs leading-4 text-muted">{{ $booking->partner->name }}{{ $cityName ? ' · '.$cityName : '' }} · {{ $dates($booking) }}</p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-2 border-t border-[#EEECE6] pt-2.5">
                            <span class="text-[13px] leading-[18px]">{{ $next($booking) }}</span>
                            <span class="whitespace-nowrap text-[15px] font-semibold tabular-nums text-brand">{{ rupiah($booking->total) }}</span>
                        </div>
                    </a>
                @empty
                    <div class="grid justify-items-center gap-2 rounded-2xl border border-dashed border-line-strong bg-white px-4 py-10 text-center">
                        @if ($key === 'active')
                            <h2 class="text-lg leading-[26px]">{{ $history->isEmpty() ? 'Belum ada pesanan' : 'Tidak ada pesanan berjalan' }}</h2>
                            <p class="text-sm leading-5 text-muted">Cari kendaraan, bandingkan, lalu pesan. Pesananmu akan muncul di sini.</p>
                            <a class="btn mt-1" href="{{ route('home') }}">Cari kendaraan</a>
                        @else
                            <h2 class="text-lg leading-[26px]">Belum ada riwayat</h2>
                            <p class="text-sm leading-5 text-muted">Pesanan yang selesai, ditolak, atau dibatalkan akan muncul di sini.</p>
                        @endif
                    </div>
                @endforelse
            </div>
        @endforeach
    </div>
</x-site-layout>
