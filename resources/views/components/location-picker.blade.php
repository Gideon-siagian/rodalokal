@props(['lat', 'lng'])
<div x-data="locationPicker(@js(['lat' => (float) $lat, 'lng' => (float) $lng, 'zoom' => 14]))"
    @city-changed.window="recenter($event.detail.lat, $event.detail.lng)"
    {{ $attributes->merge(['class' => 'grid gap-2']) }}>
    <div x-ref="map" class="h-64 rounded-xl border border-line" role="region" aria-label="Peta untuk memilih lokasi rental"></div>
    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
        <span class="text-muted">Geser pin atau klik peta. <span class="tabular-nums">Titik dipilih: <span x-text="lat.toFixed(5)">{{ number_format((float) $lat, 5, '.', '') }}</span>, <span x-text="lng.toFixed(5)">{{ number_format((float) $lng, 5, '.', '') }}</span></span></span>
        <button type="button" class="btn-ghost btn-sm" @click="useMyLocation()"><x-icon name="gps" /> Pakai lokasi saya</button>
    </div>
    <p class="text-sm text-red-700" x-show="error" x-text="error" x-cloak></p>
    <input type="hidden" name="lat" value="{{ $lat }}" :value="lat">
    <input type="hidden" name="lng" value="{{ $lng }}" :value="lng">
</div>
