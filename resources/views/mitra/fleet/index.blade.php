<x-mitra-layout title="Armada">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-[26px] text-brand">Armada</h1>
            <p class="text-sm text-muted">Kendaraan yang tersedia langsung tampil di pencarian pelanggan.</p>
        </div>
        <a class="btn" href="{{ route('mitra.vehicles.create') }}">+ Tambah kendaraan</a>
    </div>

    @if (session('gps_token'))
        <div class="mb-5 grid gap-2 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm" x-data="{ copied: false }">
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
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($vehicles as $vehicle)
                <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-soft">
                    <div class="relative grid aspect-[16/10] place-items-center overflow-hidden bg-brand-soft/60 text-brand">
                        <x-vehicle-photo :vehicle="$vehicle" icon-class="w-1/2" />
                        <a class="btn btn-sm absolute left-3 top-3" aria-label="Ubah {{ $vehicle->model }}" href="{{ route('mitra.vehicles.edit', $vehicle) }}">Ubah</a>
                        <span class="plate absolute bottom-3 left-3">{{ $vehicle->plate }}</span>
                    </div>
                    <div class="grid gap-2 p-4">
                        <div class="flex items-baseline justify-between gap-2">
                            <b class="text-[17px]">{{ $vehicle->model }}</b>
                            <span class="text-sm text-muted">{{ $vehicle->year }}</span>
                        </div>
                        <p class="text-sm text-muted">{{ $vehicle->rentLabel() }} · <b class="text-ink">{{ rupiah($vehicle->price_per_day) }}</b>/hari · antar: {{ $vehicle->deliveryLabel() }}</p>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <form method="POST" action="{{ route('mitra.vehicles.toggle', $vehicle) }}">
                                @csrf @method('PATCH')
                                <button class="inline-flex items-center gap-2 text-sm font-semibold {{ $vehicle->is_available ? 'text-emerald-700' : 'text-red-700' }}" title="Ubah ketersediaan">
                                    <span aria-hidden="true" class="h-3.5 w-3.5 rounded {{ $vehicle->is_available ? 'bg-emerald-600' : 'bg-red-600' }}"></span>
                                    {{ $vehicle->is_available ? 'Tersedia' : 'Tidak tersedia' }}
                                </button>
                            </form>
                            @if ($vehicle->gps_device_id)
                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700"><x-icon name="gps" class="h-3.5 w-3.5" /> GPS: {{ $vehicle->gps_device_id }}</span>
                            @else
                                <span class="text-xs font-semibold text-amber-700">Belum ada perangkat GPS</span>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('mitra.vehicles.gps', $vehicle) }}" class="flex items-center gap-2 border-t border-line pt-3">
                            @csrf
                            <input name="gps_device_id" class="input min-w-0 py-2 text-xs" placeholder="ID perangkat GPS" value="{{ $vehicle->gps_device_id }}" required aria-label="ID perangkat GPS {{ $vehicle->model }}">
                            <button class="btn-out btn-sm whitespace-nowrap">{{ $vehicle->gps_device_id ? 'Buat token baru' : 'Pasang GPS' }}</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-mitra-layout>
