@php
    $editing = $vehicle->exists;
    $deliveryMode = old('delivery_mode', $vehicle->delivery_fee === null ? 'tidak' : ($vehicle->delivery_fee === 0 ? 'gratis' : 'bayar'));
@endphp
<x-mitra-layout :title="$editing ? 'Ubah kendaraan' : 'Tambah kendaraan'" :back="route('mitra.vehicles.index')">
    <form method="POST" action="{{ $editing ? route('mitra.vehicles.update', $vehicle) : route('mitra.vehicles.store') }}"
        enctype="multipart/form-data"
        class="max-w-3xl pb-24 lg:pb-0"
        x-data="{ type: @js(old('type', $vehicle->type)), delivery: @js($deliveryMode), preview: @js($vehicle->photoUrl()) }">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="card grid gap-4 sm:grid-cols-2">
            <fieldset class="sm:col-span-2">
                <legend class="field-label">Jenis kendaraan</legend>
                <div class="flex gap-2">
                    @foreach (['motor' => 'Motor', 'mobil' => 'Mobil'] as $value => $label)
                        <label class="pill cursor-pointer has-[:checked]:border-brand has-[:checked]:bg-brand has-[:checked]:text-white">
                            <input type="radio" name="type" value="{{ $value }}" x-model="type" class="sr-only"> {{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <label><span class="field-label">Model</span><input name="model" class="input" value="{{ old('model', $vehicle->model) }}" placeholder="Honda Vario 125" required><x-input-error :messages="$errors->get('model')" class="mt-1" /></label>
            <label><span class="field-label">Tahun</span><input name="year" type="number" class="input" value="{{ old('year', $vehicle->year) }}" required><x-input-error :messages="$errors->get('year')" class="mt-1" /></label>
            <label><span class="field-label">Transmisi</span>
                <select name="transmission" class="input">
                    @foreach (['Matic', 'Manual'] as $t)<option @selected(old('transmission', $vehicle->transmission) === $t)>{{ $t }}</option>@endforeach
                </select>
            </label>
            <label><span class="field-label">Kapasitas</span><input name="capacity_label" class="input" value="{{ old('capacity_label', $vehicle->capacity_label) }}" placeholder="2 orang / 7 kursi" required><x-input-error :messages="$errors->get('capacity_label')" class="mt-1" /></label>
            <label><span class="field-label">Plat nomor</span><input name="plate" class="input uppercase" value="{{ old('plate', $vehicle->plate) }}" placeholder="AB 1234 CD" required><x-input-error :messages="$errors->get('plate')" class="mt-1" /></label>
            <label><span class="field-label">Harga per hari (Rp)</span><input name="price_per_day" type="number" min="10000" step="1000" class="input" value="{{ old('price_per_day', $vehicle->price_per_day) }}" required><x-input-error :messages="$errors->get('price_per_day')" class="mt-1" /></label>
            <label><span class="field-label">Deposit (Rp, kosongkan bila tanpa deposit)</span><input name="deposit" type="number" min="0" step="50000" class="input" value="{{ old('deposit', $vehicle->deposit ?: '') }}"><x-input-error :messages="$errors->get('deposit')" class="mt-1" /></label>

            <fieldset class="sm:col-span-2">
                <legend class="field-label">Antar-jemput</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (['tidak' => 'Tidak antar', 'gratis' => 'Gratis', 'bayar' => 'Berbayar'] as $value => $label)
                        <label class="pill cursor-pointer has-[:checked]:border-brand has-[:checked]:bg-brand has-[:checked]:text-white">
                            <input type="radio" name="delivery_mode" value="{{ $value }}" x-model="delivery" class="sr-only"> {{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <label x-show="delivery === 'bayar'" x-cloak><span class="field-label">Biaya antar (Rp)</span><input name="delivery_fee" type="number" min="1000" step="1000" class="input" value="{{ old('delivery_fee', $vehicle->delivery_fee ?: '') }}"></label>
            <x-input-error :messages="$errors->get('delivery_fee')" class="sm:col-span-2" />

            <label class="flex min-h-[44px] items-center gap-2 text-sm sm:col-span-2" x-show="type === 'mobil'" x-cloak>
                <input type="hidden" name="with_driver" value="0">
                <input type="checkbox" name="with_driver" value="1" @checked(old('with_driver', $vehicle->with_driver)) class="rounded border-slate-300 text-brand focus:ring-brand"> Disewakan dengan sopir
            </label>

            <label class="sm:col-span-2"><span class="field-label">Perlengkapan (pisahkan dengan koma)</span><input name="features" class="input" value="{{ old('features', implode(', ', $vehicle->features ?? [])) }}" placeholder="2 helm, Jas hujan, Holder HP"><x-input-error :messages="$errors->get('features')" class="mt-1" /></label>

            <div class="grid gap-3 sm:col-span-2 sm:grid-cols-[200px_1fr] sm:items-center">
                <div class="relative grid aspect-[16/9] place-items-center overflow-hidden rounded-xl bg-brand-soft/60 text-sm text-muted">
                    <img x-show="preview" :src="preview" alt="Pratinjau foto kendaraan" class="absolute inset-0 h-full w-full object-cover" x-cloak>
                    <span x-show="!preview" x-cloak>Belum ada foto</span>
                </div>
                <label>
                    <span class="field-label">Foto kendaraan (JPG/PNG/WebP, maks. 4 MB)</span>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                        @change="const f = $event.target.files[0]; if (f) preview = URL.createObjectURL(f)">
                    <span class="mt-1 block text-xs text-muted">Foto asli kendaraanmu, tampak samping atau depan, tanpa nomor plat terlihat jelas.</span>
                    <x-input-error :messages="$errors->get('photo')" class="mt-1" />
                </label>
            </div>
        </div>

        <div class="fixed inset-x-0 bottom-[72px] z-[999] flex gap-2 bg-white p-3 shadow-bar lg:static lg:mt-4 lg:bg-transparent lg:p-0 lg:shadow-none">
            <button class="btn flex-1 lg:flex-none">{{ $editing ? 'Simpan perubahan' : 'Tambah kendaraan' }}</button>
            <a class="btn-ghost" href="{{ route('mitra.vehicles.index') }}">Batal</a>
        </div>
    </form>
</x-mitra-layout>
