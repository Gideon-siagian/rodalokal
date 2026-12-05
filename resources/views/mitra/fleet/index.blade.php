<x-mitra-layout title="Armada" :subtitle="$vehicles->count().' kendaraan · '.$vehicles->where('is_available', true)->count().' tampil di pencarian'">
    <x-slot:actions>
        <a class="btn btn-sm max-lg:min-h-11" href="{{ route('mitra.vehicles.create') }}">+ Tambah</a>
    </x-slot:actions>

    @if (session('gps_token'))
        <div class="mb-4 grid gap-2 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm" x-data="{ copied: false }">
            <b>Token perangkat untuk {{ session('gps_token')['vehicle'] }}</b>
            <code class="break-all rounded-lg bg-white px-3 py-2 font-mono">{{ session('gps_token')['token'] }}</code>
            <span>Masukkan token ini di pengaturan alat GPS atau server Traccar sebagai header <code>X-Device-Token</code> untuk <code>POST {{ url('/api/gps/posisi') }}</code>. Token tidak akan ditampilkan lagi.</span>
            <button type="button" class="btn-ghost btn-sm w-fit" @click="navigator.clipboard.writeText(@js(session('gps_token')['token'])).then(() => copied = true)" x-text="copied ? 'Tersalin' : 'Salin token'">Salin token</button>
        </div>
    @endif

    <x-input-error :messages="$errors->get('gps_device_id')" class="mb-3" />

    @if ($vehicles->isEmpty())
        <div class="rounded-2xl bg-mint p-8 text-center text-muted">Belum ada kendaraan. Tambahkan kendaraan pertamamu.</div>
    @else
        <div class="grid gap-3 lg:grid-cols-2 xl:grid-cols-3">
            @foreach ($vehicles as $vehicle)
                @php($currentRental = $vehicle->bookings->first())
                <div class="card">
                    <div class="flex gap-3">
                        <div class="relative grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-xl bg-brand-soft/60 text-center text-[11px] leading-tight text-muted">
                            @if ($vehicle->photoUrl())
                                <x-vehicle-photo :vehicle="$vehicle" icon-class="w-3/4" />
                            @else
                                Belum<br>ada foto
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <b class="block truncate text-[15px]">{{ $vehicle->model }}</b>
                            <p class="text-[13px] text-muted">{{ $vehicle->transmission }} · {{ $vehicle->year }} · <span class="plate">{{ $vehicle->plate }}</span></p>
                            <p class="mt-0.5 text-[13px] font-semibold text-brand">{{ rupiah($vehicle->price_per_day) }}/hari · {{ $vehicle->deposit > 0 ? 'deposit '.rupiah($vehicle->deposit) : 'tanpa deposit' }}</p>
                            <p class="text-xs text-muted">{{ $vehicle->rentLabel() }} · antar: {{ $vehicle->deliveryLabel() }}</p>
                        </div>
                    </div>

                    <div class="my-3 border-t border-line"></div>

                    <div class="flex items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($currentRental?->status === \App\Enums\BookingStatus::MenungguKonfirmasiKembali)
                                <span class="chip chip-warn">Menunggu dicek</span>
                            @elseif ($currentRental)
                                <span class="chip chip-brand">Disewa s.d. {{ $currentRental->end_date->translatedFormat('j M') }}</span>
                            @endif
                            @if ($vehicle->gps_device_id)
                                <span class="chip chip-ok"><x-icon name="gps" class="h-3.5 w-3.5" /> GPS aktif</span>
                            @else
                                <span class="chip chip-warn">Belum ada GPS</span>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('mitra.vehicles.toggle', $vehicle) }}">
                            @csrf @method('PATCH')
                            <button type="submit" role="switch" aria-checked="{{ $vehicle->is_available ? 'true' : 'false' }}" title="Ubah ketersediaan {{ $vehicle->model }}" class="flex min-h-[44px] items-center gap-2 text-[13px] font-semibold">
                                <span>{{ $vehicle->is_available ? 'Tampil' : 'Disembunyikan' }}</span>
                                <span aria-hidden="true" class="relative inline-block h-[26px] w-11 rounded-full transition {{ $vehicle->is_available ? 'bg-brand' : 'bg-line-strong' }}">
                                    <span class="absolute top-[3px] h-5 w-5 rounded-full bg-white shadow transition-all {{ $vehicle->is_available ? 'left-[21px]' : 'left-[3px]' }}"></span>
                                </span>
                            </button>
                        </form>
                    </div>

                    <div class="mt-2 flex flex-wrap items-center gap-2 border-t border-line pt-3 sm:flex-nowrap">
                        <a class="btn-ghost btn-sm max-lg:min-h-11" aria-label="Ubah {{ $vehicle->model }}" href="{{ route('mitra.vehicles.edit', $vehicle) }}">Ubah</a>
                        <form method="POST" action="{{ route('mitra.vehicles.gps', $vehicle) }}" class="flex min-w-0 flex-[1_1_100%] flex-wrap items-center gap-2 sm:flex-1 sm:flex-nowrap">
                            @csrf
                            <input name="gps_device_id" class="input min-w-0 flex-[1_1_100%] py-2 text-xs sm:flex-1" placeholder="ID perangkat GPS" value="{{ $vehicle->gps_device_id }}" required aria-label="ID perangkat GPS {{ $vehicle->model }}">
                            <button class="btn-ghost btn-sm whitespace-nowrap max-lg:min-h-11">{{ $vehicle->gps_device_id ? 'Buat token baru' : 'Pasang GPS' }}</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-mitra-layout>
