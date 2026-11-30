<x-site-layout title="Bandingkan rental">
    <div class="wrap grid gap-5 py-6">
        @if ($items->count() < 2)
            <div class="grid justify-items-center gap-2 rounded-2xl border border-dashed border-line bg-white p-10 text-center">
                <h1 class="text-xl">Pilih minimal 2 kendaraan</h1>
                <p class="text-muted">Centang "Bandingkan" di kartu kendaraan. Bisa dari rental yang berbeda, asalkan di kota yang sama.</p>
                <a class="btn" href="{{ route('home') }}">Pilih kendaraan</a>
            </div>
        @else
            @php
                $city = $items->first()['vehicle']->city;
                $cheap = $items[$best['cheap']];
                $top = $best['rating'] !== null ? $items[$best['rating']] : null;
                $near = $items[$best['near']];
                $cell = fn (int $i, string $key) => $best[$key] === $i ? 'bg-brand-soft text-brand' : '';
            @endphp
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="grid gap-1">
                    <h1 class="text-3xl">Bandingkan rental</h1>
                    <p class="text-muted">{{ $city->name }} · {{ $filters->start->translatedFormat('D, j M') }} – {{ $filters->end->translatedFormat('D, j M') }} ({{ $filters->days() }} hari). Harga total sudah termasuk biaya layanan.</p>
                </div>
                <a class="btn-out" href="{{ $filters->url($city) }}">+ Tambah kendaraan</a>
            </div>

            <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_380px]">
                <div class="grid content-start gap-2 rounded-2xl bg-brand-soft p-5">
                    <h2 class="text-xl">Ringkasan</h2>
                    <ul class="list-disc space-y-1 pl-5">
                        <li><b>{{ $cheap['letter'] }}. {{ $cheap['vehicle']->model }}</b> ({{ $cheap['vehicle']->partner->name }}) paling hemat: {{ rupiah($cheap['quote']->total) }} untuk {{ $filters->days() }} hari.</li>
                        @if ($top)
                        <li><b>{{ $top['letter'] }}. {{ $top['vehicle']->partner->name }}</b> punya rating tertinggi: {{ $top['vehicle']->partner->ratingLabel() }} dari {{ $top['vehicle']->partner->trips_count }} sewa.</li>
                        @endif
                        <li><b>{{ $near['letter'] }}. {{ $near['vehicle']->partner->name }}</b> paling dekat ke {{ $city->center_label }}: {{ km($near['km']) }}.</li>
                    </ul>
                    <p class="text-sm text-muted">Kolom berwarna hijau adalah nilai terbaik di baris itu.</p>
                </div>
                <div class="rounded-2xl border border-line bg-white p-2 shadow-soft" x-data="compareMap(@js($mapConfig))">
                    <div x-ref="map" class="h-64 rounded-xl" role="region" aria-label="Lokasi rental yang dibandingkan"></div>
                </div>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-line bg-white shadow-soft">
                <table class="w-full min-w-[640px] border-separate border-spacing-0 text-sm">
                    <caption class="sr-only">Perbandingan {{ $items->count() }} kendaraan</caption>
                    <thead>
                        <tr>
                            <th scope="col" class="w-44"><span class="sr-only">Kriteria</span></th>
                            @foreach ($items as $item)
                                <th scope="col" class="border-b border-line p-4 text-left align-bottom">
                                    <div class="grid gap-2">
                                        <div class="relative grid aspect-[16/8] place-items-center overflow-hidden rounded-xl bg-brand-soft/60 text-brand">
                                            <x-vehicle-photo :vehicle="$item['vehicle']" icon-class="w-2/5" />
                                            <span class="plate absolute bottom-2 left-2">{{ $item['vehicle']->maskedPlate() }}</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand text-xs font-bold text-white">{{ $item['letter'] }}</span>
                                            <span><b class="font-bold">{{ $item['vehicle']->model }}</b><br><span class="font-normal text-muted">{{ $item['vehicle']->partner->name }}</span></span>
                                        </div>
                                        <form method="POST" action="{{ route('compare.remove', $item['vehicle']) }}">
                                            @csrf @method('DELETE')
                                            <button class="btn-out btn-sm" aria-label="Hapus {{ $item['vehicle']->model }} dari perbandingan">Hapus</button>
                                        </form>
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="[&_td]:border-b [&_td]:border-line [&_td]:p-4 [&_td]:align-top [&_th]:sticky [&_th]:left-0 [&_th]:border-b [&_th]:border-line [&_th]:bg-mint [&_th]:p-4 [&_th]:text-left [&_th]:text-xs [&_th]:font-semibold [&_th]:text-muted">
                        <tr>
                            <th scope="row">Total {{ $filters->days() }} hari</th>
                            @foreach ($items as $i => $item)
                                <td class="{{ $cell($i, 'cheap') }}"><b class="text-xl font-extrabold tabular-nums">{{ rupiah($item['quote']->total) }}</b> @if ($best['cheap'] === $i)<span class="chip chip-ok">Termurah</span>@endif</td>
                            @endforeach
                        </tr>
                        <tr>
                            <th scope="row">Harga per hari</th>
                            @foreach ($items as $item)<td class="tabular-nums">{{ rupiah($item['vehicle']->price_per_day) }}</td>@endforeach
                        </tr>
                        <tr>
                            <th scope="row">Deposit</th>
                            @foreach ($items as $item)
                                <td class="{{ $item['vehicle']->deposit === 0 ? 'bg-brand-soft text-brand' : '' }}">{{ $item['vehicle']->deposit ? rupiah($item['vehicle']->deposit).' (kembali)' : 'Tanpa deposit' }}</td>
                            @endforeach
                        </tr>
                        <tr>
                            <th scope="row">Rating rental</th>
                            @foreach ($items as $i => $item)
                                <td class="{{ $cell($i, 'rating') }}"><span class="text-accent">★</span> <b>{{ $item['vehicle']->partner->ratingLabel() }}</b> <span class="text-muted">({{ $item['vehicle']->partner->trips_count }} sewa)</span> @if ($best['rating'] === $i)<span class="chip chip-ok">Rating tertinggi</span>@endif</td>
                            @endforeach
                        </tr>
                        <tr>
                            <th scope="row">Waktu membalas</th>
                            @foreach ($items as $item)<td>{{ $item['vehicle']->partner->response_label }}</td>@endforeach
                        </tr>
                        <tr>
                            <th scope="row">Jarak ke {{ $city->center_label }}</th>
                            @foreach ($items as $i => $item)
                                <td class="{{ $cell($i, 'near') }}">{{ km($item['km']) }} @if ($best['near'] === $i)<span class="chip chip-ok">Terdekat</span>@endif<br><span class="text-muted">{{ $item['vehicle']->partner->area }}</span></td>
                            @endforeach
                        </tr>
                        <tr>
                            <th scope="row">Antar-jemput</th>
                            @foreach ($items as $item)<td class="{{ $item['vehicle']->delivery_fee === 0 ? 'bg-brand-soft text-brand' : '' }}">{{ $item['vehicle']->deliveryLabel() }}</td>@endforeach
                        </tr>
                        <tr>
                            <th scope="row">Jenis sewa</th>
                            @foreach ($items as $item)<td>{{ $item['vehicle']->rentLabel() }}</td>@endforeach
                        </tr>
                        <tr>
                            <th scope="row">Transmisi · kapasitas</th>
                            @foreach ($items as $item)<td>{{ $item['vehicle']->transmission }} · {{ $item['vehicle']->capacity_label }}</td>@endforeach
                        </tr>
                        <tr>
                            <th scope="row">Tahun kendaraan</th>
                            @foreach ($items as $item)<td>{{ $item['vehicle']->year }}</td>@endforeach
                        </tr>
                        <tr>
                            <th scope="row">Perlengkapan</th>
                            @foreach ($items as $item)<td>{{ implode(', ', $item['vehicle']->features ?? []) ?: '–' }}</td>@endforeach
                        </tr>
                        <tr>
                            <th scope="row">Pelacakan GPS</th>
                            @foreach ($items as $item)<td><span class="inline-flex items-center gap-1.5"><x-icon name="gps" class="text-emerald-600" /> Aktif selama sewa</span></td>@endforeach
                        </tr>
                        <tr>
                            <th scope="row">Mitra sejak</th>
                            @foreach ($items as $item)<td>{{ $item['vehicle']->partner->since_year }}</td>@endforeach
                        </tr>
                        <tr>
                            <th scope="row"><span class="sr-only">Aksi</span></th>
                            @foreach ($items as $item)
                                <td>
                                    <div class="grid gap-2">
                                        @if ($item['booked'])
                                            <button class="btn btn-sm" disabled>Penuh di tanggal ini</button>
                                        @else
                                            <a class="btn btn-sm" href="{{ route('checkout.create', ['vehicle' => $item['vehicle'], 'mulai' => $filters->start->toDateString(), 'selesai' => $filters->end->toDateString()]) }}">Pilih &amp; pesan</a>
                                        @endif
                                        <a class="link text-sm" href="{{ route('vehicles.show', $item['vehicle']) }}">Lihat detail</a>
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-site-layout>
