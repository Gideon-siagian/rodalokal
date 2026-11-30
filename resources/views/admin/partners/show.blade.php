<x-admin-layout :title="$partner->name">
    <a href="{{ route('admin.partners.index', ['status' => $partner->status->value]) }}" class="link text-sm">← Mitra rental</a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-[26px] text-brand-deep">{{ $partner->name }}</h1>
            <p class="text-sm text-muted">{{ $partner->email }} · {{ $partner->phone }} · daftar {{ $partner->created_at->translatedFormat('j M Y') }}</p>
        </div>
        <span class="chip {{ $partner->status->chipClass() }}">{{ $partner->status->label() }}</span>
    </div>

    @if ($partner->status_reason)
        <div class="mt-4 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-800"><b>Alasan:</b> {{ $partner->status_reason }}@if ($partner->reviewed_at) <span class="text-red-700/80">· {{ $partner->reviewed_at->translatedFormat('j M Y H.i') }}</span>@endif</div>
    @endif

    <div class="mt-6 grid gap-5 lg:grid-cols-2">
        <section class="panel grid content-start gap-2 text-sm">
            <h2 class="text-base font-bold">Profil rental</h2>
            <p><span class="text-muted">Alamat:</span> {{ $partner->address }}</p>
            <p><span class="text-muted">Area:</span> {{ $partner->area }}, {{ $partner->city->name }}</p>
            <p><span class="text-muted">Waktu balas:</span> {{ $partner->response_label }}</p>
            <p><span class="text-muted">Mitra sejak:</span> {{ $partner->since_year }}</p>
            @unless ($partner->hasPreciseLocation())
                <p class="rounded-xl bg-amber-50 px-3 py-2 text-amber-800">Titik lokasi masih titik pusat kota (belum diatur mitra).</p>
            @endunless
        </section>
        @if ($partner->hasPreciseLocation())
            <section class="panel p-2" x-data="areaMap(@js(['lat' => $partner->lat, 'lng' => $partner->lng, 'exact' => true, 'label' => $partner->name]))">
                <div x-ref="map" class="h-64 rounded-xl" role="region" aria-label="Lokasi {{ $partner->name }}"></div>
            </section>
        @else
            <section class="panel p-2">
                <div class="grid h-64 place-items-center rounded-2xl bg-mint">
                    <p class="text-sm text-muted">Titik lokasi belum diatur mitra.</p>
                </div>
            </section>
        @endif
    </div>

    <section class="mt-6">
        <h2 class="text-base font-bold">Armada ({{ $partner->vehicles->count() }})</h2>
        <div class="mt-3 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @forelse ($partner->vehicles as $vehicle)
                <div class="overflow-hidden rounded-2xl border border-line bg-white">
                    <div class="relative grid aspect-[16/10] place-items-center overflow-hidden bg-brand-soft/60 text-brand">
                        <x-vehicle-photo :vehicle="$vehicle" icon-class="w-1/2" />
                    </div>
                    <div class="p-3 text-sm"><b>{{ $vehicle->model }}</b> <span class="text-muted">{{ $vehicle->year }}</span><div class="text-muted">{{ $vehicle->plate }} · {{ rupiah($vehicle->price_per_day) }}/hari</div></div>
                </div>
            @empty
                <p class="rounded-2xl bg-mint px-4 py-6 text-center text-sm text-muted sm:col-span-2 xl:col-span-4">Belum ada kendaraan.</p>
            @endforelse
        </div>
    </section>

    <div class="mt-6 grid gap-4 md:grid-cols-2">
        @foreach ($actions as $aksi)
            <form method="POST" action="{{ route('admin.partners.update', [$partner, $aksi]) }}" class="panel grid content-start gap-3">
                @csrf
                @if (in_array($aksi, ['tolak', 'tangguhkan'], true))
                    <label for="reason-{{ $aksi }}" class="field-label">{{ $aksi === 'tolak' ? 'Alasan penolakan' : 'Alasan penangguhan' }}</label>
                    <textarea id="reason-{{ $aksi }}" name="reason" rows="3" maxlength="300" required class="input">{{ old('reason') }}</textarea>
                    <x-input-error :messages="$errors->get('reason')" />
                    <button class="btn-danger w-fit" onclick="return confirm(@js($aksi === 'tolak' ? 'Tolak pendaftaran rental ini?' : 'Tangguhkan rental ini? Mitra langsung dikeluarkan dari panel dan kendaraannya hilang dari pencarian.'))">{{ $aksi === 'tolak' ? 'Tolak pendaftaran' : 'Tangguhkan mitra' }}</button>
                @else
                    <p class="text-sm text-muted">{{ $aksi === 'setujui' ? 'Data dan lokasi sudah diperiksa. Kendaraan rental ini akan tampil di pencarian.' : 'Rental bisa masuk panel lagi dan kendaraannya kembali tampil di pencarian.' }}</p>
                    <button class="btn w-fit">{{ $aksi === 'setujui' ? 'Setujui mitra' : 'Aktifkan lagi' }}</button>
                @endif
            </form>
        @endforeach
    </div>
</x-admin-layout>
