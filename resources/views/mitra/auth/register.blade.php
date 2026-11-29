<x-guest-layout>
    <h1 class="mb-1 text-xl font-bold">Daftar mitra rental</h1>
    <p class="mb-5 text-sm text-gray-600">Komisi {{ (int) round(config('rodalokal.commission_rate') * 100) }}% dari nilai sewa, hanya saat ada pesanan.</p>

    <form method="POST" action="{{ route('mitra.register') }}" class="grid gap-4">
        @csrf
        @foreach ([
            ['name', 'Nama rental', 'text', 'organization'],
            ['email', 'Email', 'email', 'email'],
            ['phone', 'Nomor HP / WhatsApp', 'tel', 'tel'],
            ['address', 'Alamat lengkap', 'text', 'street-address'],
            ['area', 'Kecamatan / area', 'text', 'off'],
        ] as [$field, $label, $type, $auto])
            <div>
                <x-input-label :for="$field" :value="$label" />
                <x-text-input :id="$field" class="mt-1 block w-full" :type="$type" :name="$field" :value="old($field)" required :autocomplete="$auto" />
                <x-input-error :messages="$errors->get($field)" class="mt-2" />
            </div>
        @endforeach
        <div x-data="{ centers: @js($cities->mapWithKeys(fn ($c) => [$c->id => ['lat' => $c->center_lat, 'lng' => $c->center_lng]])) }">
            <x-input-label for="city_id" value="Kota" />
            <select id="city_id" name="city_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand" required
                @change="$dispatch('city-changed', centers[$event.target.value])">
                @foreach ($cities as $city)
                    <option value="{{ $city->id }}" @selected(old('city_id') == $city->id)>{{ $city->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('city_id')" class="mt-2" />
        </div>
        @php($startCity = $cities->firstWhere('id', (int) old('city_id')) ?? $cities->first())
        <div>
            <x-input-label value="Titik lokasi rental" />
            <x-location-picker class="mt-1" :lat="old('lat', $startCity?->center_lat)" :lng="old('lng', $startCity?->center_lng)" />
            <x-input-error :messages="$errors->get('lat')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Kata sandi (min. 8 karakter)" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" value="Ulangi kata sandi" />
            <x-text-input id="password_confirmation" class="mt-1 block w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
        </div>
        <div class="flex items-center justify-between gap-3">
            <a class="text-sm text-gray-600 underline" href="{{ route('mitra.login') }}">Sudah terdaftar? Masuk</a>
            <x-primary-button>Daftar</x-primary-button>
        </div>
    </form>
</x-guest-layout>
