<x-mitra-layout title="Armada">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl">Armada</h1>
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

    <div class="grid gap-3">
        @forelse ($vehicles as $vehicle)
            <div class="grid gap-3 rounded-2xl border border-line bg-white p-4 shadow-soft md:grid-cols-[1fr_auto] md:items-center">
                <div class="flex items-center gap-3">
                    <div class="relative grid aspect-[4/3] w-20 shrink-0 place-items-center overflow-hidden rounded-xl bg-brand-soft/60 text-brand"><x-vehicle-photo :vehicle="$vehicle" icon-class="w-3/4" /></div>
                    <div class="min-w-0">
                        <b>{{ $vehicle->model }}</b> <span class="text-sm text-muted">{{ $vehicle->year }}</span> <span class="plate">{{ $vehicle->plate }}</span>
                        <div class="text-sm text-muted">{{ $vehicle->rentLabel() }} · {{ rupiah($vehicle->price_per_day) }}/hari · antar: {{ $vehicle->deliveryLabel() }}</div>
                        <div class="text-sm">
                            @if ($vehicle->gps_device_id)
                                <span class="inline-flex items-center gap-1 text-emerald-700"><x-icon name="gps" /> GPS: {{ $vehicle->gps_device_id }}</span>
                            @else
                                <span class="text-amber-700">Belum ada perangkat GPS</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('mitra.vehicles.toggle', $vehicle) }}">
                        @csrf @method('PATCH')
                        <button class="{{ $vehicle->is_available ? 'chip chip-ok' : 'chip chip-bad' }}" title="Ubah ketersediaan">{{ $vehicle->is_available ? 'Tersedia' : 'Tidak tersedia' }}</button>
                    </form>
                    <a class="btn-ghost btn-sm" href="{{ route('mitra.vehicles.edit', $vehicle) }}">Ubah</a>
                    <form method="POST" action="{{ route('mitra.vehicles.gps', $vehicle) }}" class="flex items-center gap-1.5">
                        @csrf
                        <input name="gps_device_id" class="input w-36 py-1.5 text-xs" placeholder="ID perangkat GPS" value="{{ $vehicle->gps_device_id }}" required aria-label="ID perangkat GPS {{ $vehicle->model }}">
                        <button class="btn-ghost btn-sm">{{ $vehicle->gps_device_id ? 'Buat token baru' : 'Pasang GPS' }}</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-muted">Belum ada kendaraan. Tambahkan kendaraan pertamamu.</div>
        @endforelse
    </div>
</x-mitra-layout>
