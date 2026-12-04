<x-mitra-layout title="Profil rental" :back="route('mitra.more')">
    <form method="POST" action="{{ route('mitra.profile.update') }}" class="grid max-w-3xl gap-4 pb-24 lg:pb-0">
        @csrf
        @method('PUT')

        <p class="text-sm text-muted">Kota: <b>{{ $partner->city->name }}</b> (tidak bisa diubah karena armadamu terdaftar di kota ini).</p>

        <div class="card grid gap-4 sm:grid-cols-2">
            <label><span class="field-label">Nama rental</span>
                <input name="name" class="input" value="{{ old('name', $partner->name) }}" required>
                <x-input-error :messages="$errors->get('name')" class="mt-1" /></label>
            <label><span class="field-label">Nomor HP / WhatsApp</span>
                <input name="phone" class="input" value="{{ old('phone', $partner->phone) }}" inputmode="tel" required>
                <x-input-error :messages="$errors->get('phone')" class="mt-1" /></label>
            <label class="sm:col-span-2"><span class="field-label">Alamat lengkap</span>
                <input name="address" class="input" value="{{ old('address', $partner->address) }}" required>
                <x-input-error :messages="$errors->get('address')" class="mt-1" /></label>
            <label><span class="field-label">Kecamatan / area</span>
                <input name="area" class="input" value="{{ old('area', $partner->area) }}" required>
                <x-input-error :messages="$errors->get('area')" class="mt-1" /></label>
            <label><span class="field-label">Biasanya membalas dalam</span>
                <select name="response_label" class="input">
                    @foreach ($responseOptions as $option)
                        <option @selected(old('response_label', $partner->response_label) === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('response_label')" class="mt-1" /></label>
        </div>

        <div class="card isolate">
            <span class="field-label">Titik lokasi rental</span>
            <p class="mb-2 text-xs text-muted">Pelanggan melihat titik ini (dan petunjuk arah) setelah pesanannya kamu terima. Sebelum itu hanya perkiraan ± 400 m.</p>
            <x-location-picker :lat="old('lat', $partner->lat)" :lng="old('lng', $partner->lng)" />
            <x-input-error :messages="$errors->get('lat')" class="mt-1" />
        </div>

        <div class="fixed inset-x-0 bottom-[72px] z-[999] flex gap-2 bg-white p-3 shadow-bar lg:static lg:bg-transparent lg:p-0 lg:shadow-none">
            <button class="btn flex-1 lg:flex-none">Simpan profil</button>
        </div>
    </form>
</x-mitra-layout>
