<x-auth-layout title="Daftar mitra" photo="toyota-hiace-premio" background="honda-pcx-160" heading="Armadamu tampil di depan penyewa" :note="'Komisi '.(int) round(config('rodalokal.commission_rate') * 100).'% dari nilai sewa, hanya saat ada pesanan. Tanpa biaya bulanan.'" wide>
    <p class="text-right text-sm">Sudah terdaftar? <a class="link" href="{{ route('mitra.login') }}">Masuk</a></p>
    <h1 class="mt-4 text-2xl">Daftar mitra rental</h1>
    <p class="mt-1 text-sm text-muted">Komisi {{ (int) round(config('rodalokal.commission_rate') * 100) }}% dari nilai sewa, hanya saat ada pesanan.</p>

    <form method="POST" action="{{ route('mitra.register') }}" class="mt-6 grid gap-4 sm:grid-cols-2">
        @csrf
        @foreach ([
            ['name', 'Nama rental', 'text', 'organization'],
            ['email', 'Email', 'email', 'email'],
            ['phone', 'Nomor HP / WhatsApp', 'tel', 'tel'],
            ['area', 'Kecamatan / area', 'text', 'off'],
        ] as [$field, $label, $type, $auto])
            <div>
                <x-input-label :for="$field" :value="$label" />
                <x-text-input :id="$field" :type="$type" :name="$field" :value="old($field)" required :autocomplete="$auto" />
                <x-input-error :messages="$errors->get($field)" class="mt-2" />
            </div>
        @endforeach
        <div class="sm:col-span-2">
            <x-input-label for="address" value="Alamat lengkap" />
            <x-text-input id="address" type="text" name="address" :value="old('address')" required autocomplete="street-address" />
            <x-input-error :messages="$errors->get('address')" class="mt-2" />
        </div>
        <div class="sm:col-span-2" x-data="{ centers: @js($cities->mapWithKeys(fn ($c) => [$c->id => ['lat' => $c->center_lat, 'lng' => $c->center_lng]])) }">
            <x-input-label for="city_id" value="Kota" />
            <select id="city_id" name="city_id" class="input" required @change="$dispatch('city-changed', centers[$event.target.value])">
                @foreach ($cities as $city)
                    <option value="{{ $city->id }}" @selected(old('city_id') == $city->id)>{{ $city->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('city_id')" class="mt-2" />
        </div>
        @php($startCity = $cities->firstWhere('id', (int) old('city_id')) ?? $cities->first())
        <div class="sm:col-span-2">
            <x-input-label value="Titik lokasi rental" />
            <x-location-picker :lat="old('lat', $startCity?->center_lat)" :lng="old('lng', $startCity?->center_lng)" />
            <x-input-error :messages="$errors->get('lat')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Kata sandi (min. 8 karakter)" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" value="Ulangi kata sandi" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
        </div>
        <x-primary-button class="h-12 w-full sm:col-span-2">Daftar</x-primary-button>
    </form>
</x-auth-layout>
