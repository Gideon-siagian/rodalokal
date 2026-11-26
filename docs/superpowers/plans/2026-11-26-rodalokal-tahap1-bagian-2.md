# Rodalokal Tahap 1: Rencana Implementasi, Bagian 2 (Task 10–15)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

Lanjutan dari `2026-11-26-rodalokal-tahap1.md`. Aturan umum di file itu tetap berlaku: jalankan dari `D:\rodalokal`, test hijau sebelum commit, teks UI Bahasa Indonesia, dan pesan commit diakhiri baris `Co-Authored-By`.

---

### Task 10: Fondasi tampilan (Tailwind, peta Leaflet, layout, komponen, daftar perbandingan)

**Files:**
- Modify: `tailwind.config.js`, `resources/css/app.css`, `resources/js/app.js`
- Create: `resources/js/maps.js`
- Create: `app/Services/CompareList.php`
- Modify: `app/Providers/AppServiceProvider.php` (view composer)
- Create: `resources/views/components/{site-layout,mitra-layout,flash,icon,logo,nav-pill,vehicle-icon,price-summary,status-chip}.blade.php`, `resources/views/partials/compare-tray.blade.php`
- Modify: `resources/views/layouts/app.blade.php`, `resources/views/layouts/guest.blade.php` (font), `resources/views/profile/edit.blade.php` (pakai layout situs)
- Delete: `resources/views/dashboard.blade.php`
- Test: `tests/Feature/CompareListTest.php`

- [ ] **Step 1: Tulis test CompareList yang gagal**

`tests/Feature/CompareListTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Partner;
use App\Models\Vehicle;
use App\Services\CompareList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompareListTest extends TestCase
{
    use RefreshDatabase;

    private function list(): CompareList
    {
        $this->startSession();

        return app(CompareList::class);
    }

    public function test_adds_up_to_three_vehicles_from_same_city(): void
    {
        $partner = Partner::factory()->create();
        [$a, $b, $c, $d] = Vehicle::factory()->count(4)->for($partner)->create();
        $list = $this->list();

        foreach ([$a, $b, $c] as $v) {
            $this->assertSame(['added' => true, 'message' => null], $list->add($v));
        }
        $this->assertSame(['added' => false, 'message' => 'Maksimal 3 kendaraan. Hapus salah satu dulu.'], $list->add($d));
        $this->assertSame([$a->id, $b->id, $c->id], $list->ids());
    }

    public function test_adding_same_vehicle_twice_is_a_no_op(): void
    {
        $v = Vehicle::factory()->create();
        $list = $this->list();

        $list->add($v);
        $list->add($v);

        $this->assertSame([$v->id], $list->ids());
    }

    public function test_vehicle_from_other_city_resets_the_list(): void
    {
        $yogya = Vehicle::factory()->create();
        $bali = Vehicle::factory()->for(Partner::factory()->for(City::factory()->create(['name' => 'Bali'])))->create();
        $list = $this->list();

        $list->add($yogya);
        $result = $list->add($bali);

        $this->assertTrue($result['added']);
        $this->assertSame('Perbandingan diulang karena kendaraan dari kota yang berbeda.', $result['message']);
        $this->assertSame([$bali->id], $list->ids());
    }

    public function test_remove_and_vehicles_keep_order(): void
    {
        $partner = Partner::factory()->create();
        [$a, $b] = Vehicle::factory()->count(2)->for($partner)->create();
        $list = $this->list();
        $list->add($b);
        $list->add($a);

        $this->assertSame([$b->id, $a->id], $list->vehicles()->pluck('id')->all());

        $list->remove($b->id);
        $this->assertSame([$a->id], $list->ids());
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=CompareListTest`
Expected: FAIL, `Target class [App\Services\CompareList] does not exist`.

- [ ] **Step 3: Implementasi CompareList**

`app/Services/CompareList.php`:

```php
<?php

namespace App\Services;

use App\Models\Vehicle;
use Illuminate\Support\Collection;

/** Daftar kendaraan yang dibandingkan, disimpan di session (bisa tanpa login). */
class CompareList
{
    public const MAX = 3;

    private const KEY = 'compare';

    /** @return int[] */
    public function ids(): array
    {
        return array_values(array_map('intval', session(self::KEY, [])));
    }

    public function has(int $vehicleId): bool
    {
        return in_array($vehicleId, $this->ids(), true);
    }

    /** @return array{added: bool, message: ?string} */
    public function add(Vehicle $vehicle): array
    {
        $ids = $this->ids();
        if (in_array($vehicle->id, $ids, true)) {
            return ['added' => true, 'message' => null];
        }

        $message = null;
        if ($ids !== []) {
            $first = Vehicle::find($ids[0]);
            if (! $first || $first->city_id !== $vehicle->city_id) {
                $ids = [];
                $message = 'Perbandingan diulang karena kendaraan dari kota yang berbeda.';
            }
        }

        if (count($ids) >= self::MAX) {
            return ['added' => false, 'message' => 'Maksimal 3 kendaraan. Hapus salah satu dulu.'];
        }

        $ids[] = $vehicle->id;
        session([self::KEY => $ids]);

        return ['added' => true, 'message' => $message];
    }

    public function remove(int $vehicleId): void
    {
        session([self::KEY => array_values(array_diff($this->ids(), [$vehicleId]))]);
    }

    /** @return Collection<int, Vehicle> urut sesuai urutan ditambahkan */
    public function vehicles(): Collection
    {
        $ids = $this->ids();
        if ($ids === []) {
            return collect();
        }

        return Vehicle::with(['city', 'partner' => fn ($q) => $q->withRatingStats()])
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Vehicle $v) => array_search($v->id, $ids, true))
            ->values();
    }
}
```

- [ ] **Step 4: Jalankan test, pastikan lolos**

Run: `php artisan test --filter=CompareListTest`
Expected: PASS (4 test).

- [ ] **Step 5: Tailwind, CSS, dan JavaScript**

`tailwind.config.js` (ganti seluruh isi):

```js
import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'Arial', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: { DEFAULT: '#0B7A5C', dark: '#086148', soft: '#E2F3ED' },
                ink: '#18222C',
                muted: '#5E6B77',
                line: '#E0E6EB',
                accent: '#F2A516',
            },
            boxShadow: {
                soft: '0 1px 2px rgba(16,30,40,.06), 0 4px 16px rgba(16,30,40,.06)',
            },
        },
    },
    plugins: [forms],
};
```

`resources/css/app.css` (ganti seluruh isi):

```css
@tailwind base;
@tailwind components;
@tailwind utilities;

[x-cloak] { display: none !important; }

@layer base {
    body { @apply bg-slate-50 font-sans text-ink antialiased; }
    h1, h2, h3 { @apply font-bold tracking-tight text-balance; }
}

@layer components {
    .wrap { @apply mx-auto w-full max-w-7xl px-4 sm:px-6; }
    .btn { @apply inline-flex items-center justify-center gap-2 rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-accent disabled:cursor-not-allowed disabled:opacity-50; }
    .btn-ghost { @apply inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-ink transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent; }
    .btn-danger { @apply inline-flex items-center justify-center gap-2 rounded-lg border border-red-600 bg-white px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50; }
    .btn-accent { @apply inline-flex items-center justify-center gap-2 rounded-lg bg-accent px-4 py-2.5 text-sm font-semibold text-amber-950 transition hover:brightness-105; }
    .btn-sm { @apply px-3 py-1.5 text-xs; }
    .link { @apply font-semibold text-brand hover:underline; }
    .panel { @apply rounded-2xl border border-line bg-white p-5 shadow-soft; }
    .chip { @apply inline-flex items-center gap-1 whitespace-nowrap rounded-full border border-line bg-white px-2.5 py-0.5 text-xs font-semibold text-ink; }
    .chip-ok { @apply border-transparent bg-emerald-50 text-emerald-700; }
    .chip-warn { @apply border-transparent bg-amber-50 text-amber-800; }
    .chip-bad { @apply border-transparent bg-red-50 text-red-700; }
    .chip-brand { @apply border-transparent bg-brand-soft text-brand; }
    .plate { @apply inline-block whitespace-nowrap rounded border-2 border-white bg-neutral-900 px-1.5 text-xs font-bold leading-5 tracking-wider text-white outline outline-1 outline-neutral-900; }
    .field-label { @apply mb-1 block text-xs font-semibold text-muted; }
    .input { @apply w-full rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand; }
    .tog { @apply rounded-full border border-slate-300 bg-white px-3.5 py-1.5 text-sm font-medium hover:border-brand; }
    .tog-on { @apply border-brand bg-brand-soft font-semibold text-brand; }
    .step-n { @apply inline-grid h-7 w-7 place-items-center rounded-full bg-slate-100 text-sm text-muted; }
    .step-n.is-done { @apply bg-emerald-600 text-white; }
    .count { @apply inline-grid h-5 min-w-5 place-items-center rounded-full bg-brand px-1.5 text-[11px] font-bold text-white; }
    .count-bad { @apply bg-red-600; }
}

/* Penanda peta (dipakai dari resources/js/maps.js, di luar @layer agar tidak terbuang saat build) */
.map-icon { background: transparent; border: 0; }
.map-pill { display: inline-block; transform: translate(-50%, -125%); white-space: nowrap; background: #fff; border: 1px solid #c9d3da; border-radius: 999px; padding: 2px 10px; font: 700 12px Inter, Arial, sans-serif; color: #18222c; box-shadow: 0 2px 6px rgba(0,0,0,.15); cursor: pointer; }
.map-pill.is-active { background: #0B7A5C; border-color: #0B7A5C; color: #fff; }
.map-letter { display: grid; place-items: center; width: 26px; height: 26px; transform: translate(-50%, -50%); border-radius: 999px; border: 2px solid #fff; background: #0B7A5C; color: #fff; font: 700 12px Inter, Arial, sans-serif; box-shadow: 0 1px 4px rgba(0,0,0,.3); }
.map-garage { display: grid; place-items: center; width: 24px; height: 24px; transform: translate(-50%, -50%); border-radius: 6px; background: #18222c; color: #fff; font: 700 11px Inter, Arial, sans-serif; }
.map-veh { position: relative; display: block; width: 18px; height: 18px; transform: translate(-50%, -50%); border-radius: 999px; border: 3px solid #fff; background: #0B7A5C; box-shadow: 0 1px 4px rgba(0,0,0,.35); }
.map-veh b { position: absolute; top: 18px; left: 50%; transform: translateX(-50%); white-space: nowrap; font: 700 11px Inter, Arial, sans-serif; color: #18222c; background: rgba(255,255,255,.92); padding: 0 4px; border-radius: 4px; }
.map-veh.is-ready { background: #F2A516; }
.map-veh.is-idle { width: 12px; height: 12px; border-width: 2px; background: #8a97a1; }
.map-veh.is-alert { background: #C2372A; animation: rl-pulse 1.4s ease-out infinite; }
.map-veh.is-lost { background: #fff; border: 3px dashed #8a97a1; }
@keyframes rl-pulse { from { box-shadow: 0 0 0 0 rgba(194,55,42,.6); } to { box-shadow: 0 0 0 16px rgba(194,55,42,0); } }
@media (prefers-reduced-motion: reduce) { .map-veh.is-alert { animation: none; } }
```

`resources/js/app.js` (ganti seluruh isi):

```js
import './bootstrap';
import 'leaflet/dist/leaflet.css';
import Alpine from 'alpinejs';
import { registerMaps } from './maps';

window.Alpine = Alpine;
registerMaps(Alpine);
Alpine.start();
```

`resources/js/maps.js`:

```js
import L from 'leaflet';

const TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const TILE_ATTR = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';
const BRAND = '#0B7A5C';

function baseMap(el, lat, lng, zoom) {
    const map = L.map(el, { scrollWheelZoom: false }).setView([lat, lng], zoom);
    L.tileLayer(TILE_URL, { maxZoom: 19, attribution: TILE_ATTR }).addTo(map);
    return map;
}

function htmlIcon(html) {
    return L.divIcon({ className: 'map-icon', html, iconSize: null });
}

function escapeHtml(text) {
    return String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function centerMarker(map, center) {
    L.circleMarker([center.lat, center.lng], { radius: 5, color: '#18222C', weight: 2, fillColor: '#fff', fillOpacity: 1 })
        .addTo(map)
        .bindTooltip(escapeHtml(center.label), { direction: 'top' });
}

export function registerMaps(Alpine) {
    // Halaman cari: label harga per rental, klik untuk menyorot kartu.
    Alpine.data('searchMap', (cfg) => ({
        map: null,
        markers: {},
        selected: null,
        init() {
            this.map = baseMap(this.$refs.map, cfg.center.lat, cfg.center.lng, 12);
            centerMarker(this.map, cfg.center);
            const points = [[cfg.center.lat, cfg.center.lng]];
            cfg.pins.forEach((pin) => {
                const marker = L.marker([pin.lat, pin.lng], { icon: this.pinIcon(pin, false), title: pin.name }).addTo(this.map);
                marker.on('click', () => this.select(pin.partnerId));
                this.markers[pin.partnerId] = { marker, pin };
                points.push([pin.lat, pin.lng]);
            });
            if (points.length > 1) this.map.fitBounds(points, { padding: [40, 40], maxZoom: 14 });
        },
        pinIcon(pin, active) {
            return htmlIcon(`<span class="map-pill${active ? ' is-active' : ''}">${escapeHtml(pin.label)}</span>`);
        },
        select(id) {
            this.selected = this.selected === id ? null : id;
            Object.values(this.markers).forEach(({ marker, pin }) => marker.setIcon(this.pinIcon(pin, pin.partnerId === this.selected)));
            this.$dispatch('rental-selected', { id: this.selected });
        },
        selectedText() {
            const m = this.markers[this.selected];
            return m ? `${m.pin.name} · ${m.pin.count} kendaraan · ${m.pin.distance} dari ${cfg.center.label}` : '';
        },
        resize() {
            this.$nextTick(() => this.map.invalidateSize());
        },
    }));

    // Halaman detail & pesanan: lingkaran perkiraan area, atau pin persis setelah dikonfirmasi.
    Alpine.data('areaMap', (cfg) => ({
        init() {
            const map = baseMap(this.$refs.map, cfg.lat, cfg.lng, cfg.exact ? 15 : 14);
            if (cfg.exact) {
                L.marker([cfg.lat, cfg.lng], { icon: htmlIcon('<span class="map-letter">R</span>'), title: cfg.label || 'Rental' }).addTo(map);
            } else {
                L.circle([cfg.lat, cfg.lng], { radius: 600, color: BRAND, weight: 1.5, fillColor: BRAND, fillOpacity: 0.15 }).addTo(map);
            }
            if (cfg.center) centerMarker(map, cfg.center);
        },
    }));

    // Halaman bandingkan: pin huruf A/B/C.
    Alpine.data('compareMap', (cfg) => ({
        init() {
            const map = baseMap(this.$refs.map, cfg.center.lat, cfg.center.lng, 12);
            centerMarker(map, cfg.center);
            const points = [[cfg.center.lat, cfg.center.lng]];
            cfg.pins.forEach((p) => {
                const html = `<span class="map-letter" style="margin-left:${p.offset * 28}px">${escapeHtml(p.letter)}</span>`;
                L.marker([p.lat, p.lng], { icon: htmlIcon(html), title: p.name }).addTo(map);
                points.push([p.lat, p.lng]);
            });
            map.fitBounds(points, { padding: [40, 40], maxZoom: 14 });
        },
    }));

    // Dashboard mitra: posisi armada, diperbarui tiap 5 detik.
    Alpine.data('trackMap', (cfg) => ({
        map: null,
        layers: {},
        vehicles: {},
        timer: null,
        init() {
            this.map = baseMap(this.$refs.map, cfg.garage.lat, cfg.garage.lng, 12);
            L.rectangle(cfg.zone, { color: BRAND, weight: 1.5, dashArray: '6 5', fill: false })
                .addTo(this.map)
                .bindTooltip(escapeHtml(cfg.zoneLabel));
            L.marker([cfg.garage.lat, cfg.garage.lng], { icon: htmlIcon('<span class="map-garage">G</span>'), title: 'Garasi' }).addTo(this.map);
            this.apply(cfg.initial.vehicles);
            const points = cfg.initial.vehicles.map((v) => [v.lat, v.lng]);
            points.push([cfg.garage.lat, cfg.garage.lng]);
            this.map.fitBounds(points, { padding: [50, 50], maxZoom: 14 });
            this.timer = setInterval(() => this.refresh(), 5000);
        },
        destroy() {
            clearInterval(this.timer);
        },
        async refresh() {
            try {
                const res = await fetch(cfg.dataUrl, { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                // Daftar peringatan dirender server; muat ulang bila ada yang berubah.
                if (data.alertsSignature !== cfg.initial.alertsSignature) {
                    window.location.reload();
                    return;
                }
                this.apply(data.vehicles);
            } catch (e) {
                // Jaringan putus sesaat: coba lagi di putaran berikutnya.
            }
        },
        apply(list) {
            list.forEach((v) => {
                this.vehicles[v.id] = v;
                const label = v.moving ? `<b>${escapeHtml(v.plate)}</b>` : '';
                const icon = htmlIcon(`<span class="map-veh is-${v.state}">${label}</span>`);
                const layer = this.layers[v.id];
                if (!layer) {
                    this.layers[v.id] = {
                        marker: L.marker([v.lat, v.lng], { icon, title: `${v.model} ${v.plate}` }).addTo(this.map),
                        trail: L.polyline(v.trail, { color: BRAND, weight: 2, opacity: 0.5, dashArray: '2 4' }).addTo(this.map),
                    };
                } else {
                    layer.marker.setLatLng([v.lat, v.lng]);
                    layer.marker.setIcon(icon);
                    layer.trail.setLatLngs(v.trail);
                }
            });
        },
        info(id) {
            const v = this.vehicles[id];
            if (!v) return '';
            if (v.state === 'lost') return `Sinyal hilang · terakhir ${v.updated}`;
            if (!v.moving) return v.updated;
            return `${v.speed > 0 ? v.speed + ' km/j' : 'Berhenti'} · ${v.updated}`;
        },
    }));
}
```

- [ ] **Step 6: Komponen Blade**

`resources/views/components/logo.blade.php`:

```blade
<svg {{ $attributes->merge(['class' => 'h-7 w-7']) }} viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true">
    <circle cx="16" cy="16" r="12.5" />
    <circle cx="16" cy="16" r="3" fill="currentColor" />
    <path d="M16 3.5V13M16 19v9.5M3.5 16H13M19 16h9.5" stroke-width="2.2" />
</svg>
```

`resources/views/components/icon.blade.php`:

```blade
@props(['name'])
@php
    $paths = [
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'refund' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>',
        'id' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="12" r="2.5"/><path d="M14 10h4M14 14h4"/>',
        'pin' => '<path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
        'gps' => '<circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="7.5"/><path d="M12 1.5v3M12 19.5v3M1.5 12h3M19.5 12h3"/>',
        'alert' => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
        'cols' => '<rect x="3" y="4" width="7" height="16" rx="1.5"/><rect x="14" y="4" width="7" height="16" rx="1.5"/>',
        'ext' => '<path d="M14 4h6v6M20 4l-9 9"/><path d="M19 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'h-4 w-4 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$name] ?? '' !!}</svg>
```

`resources/views/components/nav-pill.blade.php`:

```blade
@props(['href', 'active' => false])
<a href="{{ $href }}" @class([
    'inline-flex items-center gap-1.5 rounded-lg px-3 py-2 font-medium',
    'bg-brand-soft font-semibold text-brand' => $active,
    'text-muted hover:bg-slate-100 hover:text-ink' => ! $active,
])>{{ $slot }}</a>
```

`resources/views/components/flash.blade.php`:

```blade
@foreach (['success' => 'bg-emerald-50 text-emerald-800', 'info' => 'bg-brand-soft text-brand', 'error' => 'bg-red-50 text-red-800'] as $key => $classes)
    @if (session($key))
        <div class="wrap pt-4">
            <div class="rounded-xl px-4 py-3 text-sm font-medium {{ $classes }}" role="{{ $key === 'error' ? 'alert' : 'status' }}">{{ session($key) }}</div>
        </div>
    @endif
@endforeach
```

`resources/views/components/vehicle-icon.blade.php`:

```blade
@props(['vehicle'])
<svg {{ $attributes->merge(['class' => 'h-auto']) }} viewBox="0 0 120 76" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @if ($vehicle->type === 'motor')
        <circle cx="24" cy="56" r="12" /><circle cx="96" cy="56" r="12" />
        <path d="M24 56h22l8-18h24l10 18h8" /><path d="M84 52 74 18h10" /><path d="M46 32h22" stroke-width="7" /><path d="M36 44h14" />
    @elseif ($vehicle->isLarge())
        <path d="M23 58H12V24q0-6 6-6h66l22 20v20H97" /><path d="M41 58h38" /><circle cx="32" cy="58" r="9" /><circle cx="88" cy="58" r="9" />
        <path d="M20 26h18v12H20zM46 26h18v12H46zM72 26h12l10 12H72z" />
    @else
        <path d="M23 56H10V44l14-16h46l18 16h14q6 0 6 6v6H97" /><path d="M41 56h38" /><circle cx="32" cy="56" r="9" /><circle cx="88" cy="56" r="9" />
        <path d="M28 42l8-9h16v9zM60 33h10l10 9H60z" />
    @endif
</svg>
```

`resources/views/components/status-chip.blade.php`:

```blade
@props(['status'])
<span {{ $attributes->merge(['class' => 'chip '.$status->chipClass()]) }}>{{ $status->label() }}</span>
```

`resources/views/components/price-summary.blade.php`:

```blade
@props(['q', 'totalLabel' => 'Total bayar'])
<div class="grid gap-2 text-sm tabular-nums">
    <div class="flex justify-between gap-3"><span>{{ rupiah($q->pricePerDay) }} × {{ $q->days }} hari</span><span>{{ rupiah($q->subtotal) }}</span></div>
    @if ($q->deliveryFee)
        <div class="flex justify-between gap-3"><span>Antar-jemput</span><span>{{ rupiah($q->deliveryFee) }}</span></div>
    @endif
    <div class="flex justify-between gap-3"><span>Biaya layanan</span><span>{{ rupiah($q->serviceFee) }}</span></div>
    <div class="flex justify-between gap-3 border-t border-line pt-2 text-base font-bold"><span>{{ $totalLabel }}</span><span>{{ rupiah($q->total) }}</span></div>
    @if ($q->deposit)
        <div class="flex justify-between gap-3 text-xs text-muted"><span>Deposit ditahan (kembali)</span><span>{{ rupiah($q->deposit) }}</span></div>
    @endif
</div>
```

`resources/views/components/site-layout.blade.php`:

```blade
@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}Rodalokal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="sticky top-0 z-[1100] border-b border-line bg-white">
        <div class="wrap flex min-h-16 flex-wrap items-center gap-x-5 gap-y-2 py-2">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-bold tracking-tight">
                <x-logo class="text-brand" /> Rodalokal
            </a>
            <nav class="ml-auto flex flex-wrap gap-1 text-sm" aria-label="Menu utama">
                <x-nav-pill :href="route('home')" :active="request()->routeIs('search', 'vehicles.show', 'checkout.*')">Cari kendaraan</x-nav-pill>
                <x-nav-pill :href="route('compare.index')" :active="request()->routeIs('compare.*')">
                    <x-icon name="cols" /> Bandingkan
                    @if ($compareVehicles->isNotEmpty())<span class="count">{{ $compareVehicles->count() }}</span>@endif
                </x-nav-pill>
                @auth
                    <x-nav-pill :href="route('bookings.index')" :active="request()->routeIs('bookings.*')">Pesanan saya</x-nav-pill>
                    <x-nav-pill :href="route('profile.edit')" :active="request()->routeIs('profile.*')">{{ Str::before(auth()->user()->name, ' ') }}</x-nav-pill>
                @else
                    <x-nav-pill :href="route('login')">Masuk</x-nav-pill>
                @endauth
                <x-nav-pill :href="route('mitra.dashboard')">Mitra rental</x-nav-pill>
            </nav>
        </div>
    </header>

    <x-flash />

    <main>{{ $slot }}</main>

    @if ($compareVehicles->isNotEmpty() && ! request()->routeIs('compare.index'))
        @include('partials.compare-tray', ['items' => $compareVehicles])
    @endif

    <footer class="mt-10 border-t border-line py-6 text-sm text-muted">
        <div class="wrap">Rodalokal · marketplace sewa motor &amp; mobil dari rental lokal. Pembayaran dan pelacakan di versi ini masih simulasi.</div>
    </footer>
</body>
</html>
```

`resources/views/partials/compare-tray.blade.php`:

```blade
<div class="h-20" aria-hidden="true"></div>
<div class="fixed inset-x-0 bottom-0 z-[1100] border-t border-line bg-white shadow-[0_-6px_20px_rgba(0,0,0,.08)]">
    <div class="wrap flex flex-wrap items-center gap-3 py-3">
        <span class="text-sm font-semibold">Bandingkan ({{ $items->count() }}/3)</span>
        <div class="flex min-w-0 flex-1 flex-wrap gap-2">
            @foreach ($items as $v)
                <form method="POST" action="{{ route('compare.remove', $v) }}" class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 py-1 pl-3 pr-1 text-sm">
                    @csrf @method('DELETE')
                    {{ $v->model }} · {{ $v->partner->name }}
                    <button class="grid h-6 w-6 place-items-center rounded-full bg-white" aria-label="Hapus {{ $v->model }} dari perbandingan">×</button>
                </form>
            @endforeach
        </div>
        @if ($items->count() >= 2)
            <a href="{{ route('compare.index') }}" class="btn">Bandingkan sekarang</a>
        @else
            <span class="btn pointer-events-none opacity-50">Pilih 1 lagi</span>
        @endif
    </div>
</div>
```

`resources/views/components/mitra-layout.blade.php`:

```blade
@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}Mitra Rodalokal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="sticky top-0 z-[1100] border-b border-line bg-white">
        <div class="wrap flex min-h-16 flex-wrap items-center gap-x-5 gap-y-2 py-2">
            <a href="{{ route('mitra.dashboard') }}" class="flex items-center gap-2 text-lg font-bold tracking-tight">
                <x-logo class="text-brand" /> Rodalokal <span class="chip chip-brand">Mitra</span>
            </a>
            <nav class="ml-auto flex flex-wrap items-center gap-1 text-sm" aria-label="Menu mitra">
                <x-nav-pill :href="route('mitra.dashboard')" :active="request()->routeIs('mitra.dashboard')">Pesanan</x-nav-pill>
                <x-nav-pill :href="route('mitra.vehicles.index')" :active="request()->routeIs('mitra.vehicles.*')">Armada</x-nav-pill>
                <x-nav-pill :href="route('mitra.chat.index')" :active="request()->routeIs('mitra.chat.*')">Chat</x-nav-pill>
                <x-nav-pill :href="route('mitra.tracking.index')" :active="request()->routeIs('mitra.tracking.*')">
                    <x-icon name="gps" /> Lacak armada
                    @if ($openAlertCount)<span class="count count-bad">{{ $openAlertCount }}</span>@endif
                </x-nav-pill>
                <form method="POST" action="{{ route('mitra.logout') }}">
                    @csrf
                    <button class="rounded-lg px-3 py-2 font-medium text-muted hover:bg-slate-100">Keluar</button>
                </form>
            </nav>
        </div>
    </header>

    <x-flash />

    <main class="wrap py-6">{{ $slot }}</main>
</body>
</html>
```

- [ ] **Step 7: View composer**

`app/Providers/AppServiceProvider.php` (ganti seluruh isi):

```php
<?php

namespace App\Providers;

use App\Models\TrackingAlert;
use App\Services\CompareList;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CompareList::class);
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        RateLimiter::for('gps', fn (Request $request) => Limit::perMinute(120)
            ->by($request->header('X-Device-Token') ?: $request->ip()));

        View::composer('components.site-layout', function ($view) {
            $view->with('compareVehicles', app(CompareList::class)->vehicles());
        });

        View::composer(['components.vehicle-card', 'vehicles.show'], function ($view) {
            $view->with('compareIds', app(CompareList::class)->ids());
        });

        View::composer('components.mitra-layout', function ($view) {
            $partner = Auth::guard('partner')->user();
            $view->with('openAlertCount', $partner
                ? TrackingAlert::open()->whereHas('vehicle', fn ($q) => $q->where('partner_id', $partner->id))->count()
                : 0);
        });
    }
}
```

- [ ] **Step 8: Rapikan view bawaan Breeze**

```bash
sed -i 's#https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap#https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700\&display=swap#' resources/views/layouts/app.blade.php resources/views/layouts/guest.blade.php
sed -i 's#<x-app-layout>#<x-site-layout title="Profil">#; s#</x-app-layout>#</x-site-layout>#' resources/views/profile/edit.blade.php
rm resources/views/dashboard.blade.php
grep -n "fonts" resources/views/layouts/guest.blade.php
```
Expected: baris font mengarah ke `fonts.googleapis.com/css2?family=Inter`.

Layout situs memakai `route('compare.index')`, `route('bookings.index')`, dan route mitra yang baru dibuat di Task 11–19. Supaya halaman profil tidak error sebelum itu, tambahkan sementara route berikut ke `routes/web.php`, tepat di atas `require __DIR__.'/auth.php';`. Route-route ini dihapus dan diganti di task yang membuat controllernya.

```php
// SEMENTARA (Task 10): dihapus bertahap di Task 11–19.
Route::get('/bandingkan', fn () => abort(404))->name('compare.index');
Route::get('/pesanan', fn () => abort(404))->name('bookings.index');
Route::prefix('mitra')->name('mitra.')->middleware('auth:partner')->group(function () {
    Route::get('/armada', fn () => abort(404))->name('vehicles.index');
    Route::get('/chat', fn () => abort(404))->name('chat.index');
    Route::get('/lacak', fn () => abort(404))->name('tracking.index');
});
```

- [ ] **Step 9: Build dan jalankan semua test**

```bash
npm run build
php artisan test
```
Expected: build sukses tanpa error. Semua test PASS, termasuk `ProfileTest` Breeze (halaman profil kini memakai layout situs).

- [ ] **Step 10: Commit**

```bash
git add -A
git commit -m "feat: fondasi tampilan (Tailwind, Leaflet, layout, komponen, daftar perbandingan)

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 11: Halaman cari (filter, urutan, peta)

**Files:**
- Create: `app/Support/SearchFilters.php`, `app/Services/VehicleSearch.php`, `app/Http/Controllers/SearchController.php`
- Create: `resources/views/search/index.blade.php`, `resources/views/components/vehicle-card.blade.php`
- Modify: `routes/web.php`
- Delete: `resources/views/welcome.blade.php`
- Test: `tests/Feature/SearchTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/SearchTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\Partner;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    private City $city;

    private Partner $partner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->city = City::factory()->create(['name' => 'Yogyakarta', 'slug' => 'yogyakarta']);
        $this->partner = Partner::factory()->for($this->city)->create(['name' => 'Kaliurang Motor']);
    }

    public function test_home_redirects_to_first_city(): void
    {
        $this->get('/')->assertRedirect('/sewa/yogyakarta');
    }

    public function test_lists_only_vehicles_in_that_city(): void
    {
        Vehicle::factory()->for($this->partner)->create(['model' => 'Honda Scoopy']);
        $bali = City::factory()->create(['name' => 'Bali', 'slug' => 'bali']);
        Vehicle::factory()->for(Partner::factory()->for($bali))->create(['model' => 'Honda PCX 160']);

        $this->get('/sewa/yogyakarta')
            ->assertOk()
            ->assertSee('1 kendaraan di Yogyakarta')
            ->assertSee('Honda Scoopy')
            ->assertDontSee('Honda PCX 160')
            ->assertSee('AB 48•• KJ');
    }

    public function test_type_filter_and_sort_by_price(): void
    {
        Vehicle::factory()->for($this->partner)->create(['model' => 'Yamaha NMAX', 'price_per_day' => 150000]);
        Vehicle::factory()->for($this->partner)->create(['model' => 'Honda BeAT', 'price_per_day' => 65000]);
        Vehicle::factory()->for($this->partner)->mobil()->create(['model' => 'Toyota Avanza']);

        $this->get('/sewa/yogyakarta?jenis=motor&urut=termurah')
            ->assertSee('2 kendaraan di Yogyakarta')
            ->assertDontSee('Toyota Avanza')
            ->assertSeeInOrder(['Honda BeAT', 'Yamaha NMAX']);
    }

    public function test_booked_vehicle_is_marked_full_for_overlapping_dates(): void
    {
        $vehicle = Vehicle::factory()->for($this->partner)->create();
        Booking::factory()->for($vehicle)->create(['start_date' => today()->addDays(2), 'end_date' => today()->addDays(5)]);

        $query = http_build_query(['mulai' => today()->addDays(3)->toDateString(), 'selesai' => today()->addDays(4)->toDateString()]);
        $this->get('/sewa/yogyakarta?'.$query)->assertSee('Penuh');
    }

    public function test_search_form_redirects_and_remembers_dates(): void
    {
        $start = today()->addDays(5)->toDateString();
        $end = today()->addDays(7)->toDateString();

        $this->get("/cari?kota=yogyakarta&mulai={$start}&selesai={$end}")
            ->assertRedirect("/sewa/yogyakarta?mulai={$start}&selesai={$end}&jenis=semua&urut=rekomendasi")
            ->assertSessionHas('tanggal', ['mulai' => $start, 'selesai' => $end]);
    }

    public function test_invalid_dates_fall_back_to_valid_range(): void
    {
        $this->get('/sewa/yogyakarta?mulai=kemarin&selesai=2000-01-01')
            ->assertOk()
            ->assertSessionHas('tanggal', ['mulai' => today()->addDay()->toDateString(), 'selesai' => today()->addDays(4)->toDateString()]);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=SearchTest`
Expected: FAIL (route `/sewa/{city}` belum ada, 404).

- [ ] **Step 3: SearchFilters dan VehicleSearch**

`app/Support/SearchFilters.php`:

```php
<?php

namespace App\Support;

use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Filter halaman cari, dibaca dari query string (tanggal juga diingat di session). */
final class SearchFilters
{
    public const TYPES = ['semua', 'motor', 'mobil'];

    public const SORTS = ['rekomendasi', 'termurah', 'terdekat', 'rating'];

    public const DRIVER = ['', 'lepas', 'sopir'];

    public function __construct(
        public Carbon $start,
        public Carbon $end,
        public string $type = 'semua',
        public bool $antar = false,
        public bool $tanpaDeposit = false,
        public string $sopir = '',
        public string $urut = 'rekomendasi',
    ) {}

    public static function fromRequest(Request $request): self
    {
        $saved = $request->session()->get('tanggal', []);

        $start = self::date($request->query('mulai', $saved['mulai'] ?? null));
        if (! $start || $start->lt(today())) {
            $start = today()->addDay();
        }
        $end = self::date($request->query('selesai', $saved['selesai'] ?? null));
        if (! $end || $end->lte($start)) {
            $end = $start->copy()->addDays(3);
        }

        $request->session()->put('tanggal', ['mulai' => $start->toDateString(), 'selesai' => $end->toDateString()]);

        $pick = fn (string $key, array $allowed, string $default) => in_array($request->query($key), $allowed, true) ? $request->query($key) : $default;

        return new self(
            start: $start,
            end: $end,
            type: $pick('jenis', self::TYPES, 'semua'),
            antar: $request->boolean('antar'),
            tanpaDeposit: $request->boolean('tanpa_deposit'),
            sopir: $pick('sopir', self::DRIVER, ''),
            urut: $pick('urut', self::SORTS, 'rekomendasi'),
        );
    }

    private static function date(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    public function days(): int
    {
        return max(1, (int) round($this->start->diffInDays($this->end)));
    }

    /** Query string untuk tautan; nilai null di $override menghapus kunci itu. */
    public function query(array $override = []): array
    {
        $query = array_merge([
            'mulai' => $this->start->toDateString(),
            'selesai' => $this->end->toDateString(),
            'jenis' => $this->type,
            'antar' => $this->antar ? 1 : null,
            'tanpa_deposit' => $this->tanpaDeposit ? 1 : null,
            'sopir' => $this->sopir ?: null,
            'urut' => $this->urut,
        ], $override);

        return array_filter($query, fn ($v) => $v !== null && $v !== '');
    }

    public function url(City $city, array $override = []): string
    {
        return route('search', ['city' => $city->slug, ...$this->query($override)]);
    }

    public function persistentExceptDates(): array
    {
        return array_diff_key($this->query(), array_flip(['mulai', 'selesai']));
    }
}
```

`app/Services/VehicleSearch.php`:

```php
<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\City;
use App\Models\Vehicle;
use App\Support\SearchFilters;
use Illuminate\Support\Collection;

class VehicleSearch
{
    /** @return Collection<int, Vehicle> dengan atribut tambahan distance_km dan bookable */
    public function run(City $city, SearchFilters $f): Collection
    {
        $vehicles = Vehicle::query()
            ->where('city_id', $city->id)
            ->with(['city', 'partner' => fn ($q) => $q->withRatingStats()])
            ->when($f->type !== 'semua', fn ($q) => $q->where('type', $f->type))
            ->when($f->antar, fn ($q) => $q->whereNotNull('delivery_fee'))
            ->when($f->tanpaDeposit, fn ($q) => $q->where('deposit', 0))
            ->when($f->sopir !== '', fn ($q) => $q->where('type', 'mobil')->where('with_driver', $f->sopir === 'sopir'))
            ->get();

        $booked = Booking::whereIn('vehicle_id', $vehicles->modelKeys())
            ->whereIn('status', BookingStatus::blocking())
            ->whereDate('start_date', '<', $f->end->toDateString())
            ->whereDate('end_date', '>', $f->start->toDateString())
            ->pluck('vehicle_id')
            ->all();

        foreach ($vehicles as $vehicle) {
            $vehicle->setAttribute('distance_km', $city->distanceKmTo($vehicle->partner->lat, $vehicle->partner->lng));
            $vehicle->setAttribute('bookable', $vehicle->is_available && ! in_array($vehicle->id, $booked));
        }

        $sorted = match ($f->urut) {
            'termurah' => $vehicles->sortBy('price_per_day'),
            'terdekat' => $vehicles->sortBy('distance_km'),
            'rating' => $vehicles->sortByDesc(fn (Vehicle $v) => (float) ($v->partner->rating_avg ?? 0)),
            default => $vehicles->sortBy([
                fn (Vehicle $a, Vehicle $b) => $b->bookable <=> $a->bookable,
                fn (Vehicle $a, Vehicle $b) => $b->partner->trips_count <=> $a->partner->trips_count,
            ]),
        };

        return $sorted->values();
    }
}
```

- [ ] **Step 4: Controller dan route**

`app/Http/Controllers/SearchController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Vehicle;
use App\Services\VehicleSearch;
use App\Support\SearchFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function home(): RedirectResponse
    {
        return redirect()->route('search', City::orderBy('id')->firstOrFail());
    }

    public function go(Request $request): RedirectResponse
    {
        $city = City::where('slug', $request->query('kota'))->first() ?? City::orderBy('id')->firstOrFail();

        return redirect()->to(SearchFilters::fromRequest($request)->url($city));
    }

    public function index(Request $request, City $city, VehicleSearch $search): View
    {
        $filters = SearchFilters::fromRequest($request);
        $vehicles = $search->run($city, $filters);

        $pins = $vehicles->groupBy('partner_id')->map(function ($group) {
            /** @var Vehicle $first */
            $first = $group->first();

            return [
                'partnerId' => $first->partner->id,
                'name' => $first->partner->name,
                'lat' => $first->partner->lat,
                'lng' => $first->partner->lng,
                'label' => ($group->count() > 1 ? 'mulai ' : '').rupiah_singkat($group->min('price_per_day')),
                'count' => $group->count(),
                'distance' => km($first->distance_km),
            ];
        })->values();

        return view('search.index', [
            'city' => $city,
            'cities' => City::orderBy('id')->get(),
            'filters' => $filters,
            'vehicles' => $vehicles,
            'mapConfig' => ['center' => $city->mapConfig()['center'], 'pins' => $pins],
        ]);
    }
}
```

Di `routes/web.php`, ganti baris `Route::get('/', fn () => view('welcome'))->name('home');` dengan:

```php
Route::get('/', [SearchController::class, 'home'])->name('home');
Route::get('/cari', [SearchController::class, 'go'])->name('search.go');
Route::get('/sewa/{city:slug}', [SearchController::class, 'index'])->name('search');
```

dan tambahkan `use App\Http\Controllers\SearchController;` di bagian atas. Lalu hapus view welcome dan test bawaan Laravel yang mengharapkan `/` berstatus 200 (sekarang `/` mengarahkan ke kota pertama, dan perilaku ini sudah diuji `SearchTest::test_home_redirects_to_first_city`):

```bash
rm resources/views/welcome.blade.php tests/Feature/ExampleTest.php
```

Route `vehicles.show` dipakai kartu kendaraan, dan baru dibuat di Task 12. Tambahkan sementara ke blok "SEMENTARA":

```php
Route::get('/kendaraan/{vehicle}', fn () => abort(404))->name('vehicles.show');
Route::post('/bandingkan/{vehicle}', fn () => abort(404))->name('compare.add');
Route::delete('/bandingkan/{vehicle}', fn () => abort(404))->name('compare.remove');
```

- [ ] **Step 5: View**

`resources/views/components/vehicle-card.blade.php`:

```blade
@props(['vehicle', 'days'])
@php
    $partner = $vehicle->partner;
    $inCompare = in_array($vehicle->id, $compareIds ?? [], true);
@endphp
<article id="kendaraan-{{ $vehicle->id }}"
    class="relative flex scroll-mt-24 flex-col overflow-hidden rounded-2xl border border-line bg-white shadow-soft transition hover:-translate-y-0.5 hover:border-brand {{ $vehicle->bookable ? '' : 'opacity-60' }}"
    :class="selected === {{ $vehicle->partner_id }} && 'ring-2 ring-brand border-brand'">
    <div class="relative grid aspect-[16/9] place-items-center bg-brand-soft/60 text-brand">
        <x-vehicle-icon :vehicle="$vehicle" class="w-1/2" />
        <span class="plate absolute bottom-2.5 left-2.5">{{ $vehicle->maskedPlate() }}</span>
        <span class="absolute right-2.5 top-2.5 flex flex-wrap justify-end gap-1.5">
            @unless ($vehicle->bookable)<span class="chip chip-bad">Penuh</span>@endunless
            <span class="chip">{{ $vehicle->rentLabel() }}</span>
        </span>
    </div>
    <div class="flex flex-1 flex-col gap-1.5 p-4">
        <a href="{{ route('vehicles.show', $vehicle) }}" class="font-bold after:absolute after:inset-0 after:content-['']">
            {{ $vehicle->model }} <span class="text-sm font-medium text-muted">{{ $vehicle->year }}</span>
        </a>
        <p class="flex flex-wrap items-center gap-1.5 text-sm text-muted">
            <x-icon name="shield" class="text-emerald-600" /> {{ $partner->name }} ·
            <span class="text-accent">★</span><b class="text-ink">{{ $partner->ratingLabel() }}</b> ({{ $partner->trips_count }})
        </p>
        <p class="flex items-center gap-1.5 text-sm text-muted">
            <x-icon name="pin" /> {{ km($vehicle->distance_km) }} dari {{ $vehicle->city->center_label }} · {{ $partner->area }}
        </p>
        <div class="flex flex-wrap gap-1.5">
            @foreach (array_filter([
                $vehicle->transmission,
                $vehicle->capacity_label,
                $vehicle->deposit === 0 ? 'Tanpa deposit' : null,
                $vehicle->delivery_fee === 0 ? 'Gratis antar' : ($vehicle->delivery_fee ? 'Bisa diantar' : null),
            ]) as $spec)
                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs text-muted">{{ $spec }}</span>
            @endforeach
        </div>
        <div class="mt-auto flex items-baseline justify-between gap-2 border-t border-line pt-2">
            <span><b class="text-lg tabular-nums">{{ rupiah($vehicle->price_per_day) }}</b><span class="text-sm text-muted"> /hari</span></span>
            <span class="text-sm tabular-nums text-muted">{{ $days }} hari {{ rupiah($vehicle->price_per_day * $days) }}</span>
        </div>
        <div class="flex items-center justify-between gap-2">
            <form method="POST" action="{{ route($inCompare ? 'compare.remove' : 'compare.add', $vehicle) }}" class="relative z-10">
                @csrf
                @if ($inCompare) @method('DELETE') @endif
                <button class="inline-flex items-center gap-2 rounded-lg py-1 pl-1 pr-2 text-sm font-medium hover:bg-slate-100" aria-pressed="{{ $inCompare ? 'true' : 'false' }}">
                    <span @class(['grid h-4 w-4 place-items-center rounded border', 'border-brand bg-brand text-white' => $inCompare, 'border-slate-400' => ! $inCompare])>
                        @if ($inCompare)<x-icon name="check" class="h-3 w-3" />@endif
                    </span>
                    Bandingkan
                </button>
            </form>
            <span class="text-sm font-semibold text-brand">Lihat detail →</span>
        </div>
    </div>
</article>
```

`resources/views/search/index.blade.php`:

```blade
<x-site-layout :title="'Sewa motor & mobil di '.$city->name">
    <section class="bg-brand-soft">
        <div class="wrap grid gap-5 py-8">
            <div class="grid gap-2">
                <h1 class="text-3xl sm:text-4xl">Sewa motor &amp; mobil dari rental lokal terpercaya</h1>
                <p class="max-w-2xl text-muted">Lihat lokasi rental di peta, bandingkan harga dan layanannya, lalu bayar aman lewat platform.</p>
            </div>
            <form method="GET" action="{{ route('search.go') }}" class="grid gap-3 rounded-2xl bg-white p-4 shadow-soft sm:grid-cols-2 lg:grid-cols-[1.3fr_1fr_1fr_auto] lg:items-end">
                <label class="sm:col-span-2 lg:col-span-1">
                    <span class="field-label">Mau sewa di kota mana?</span>
                    <select name="kota" class="input">
                        @foreach ($cities as $c)
                            <option value="{{ $c->slug }}" @selected($c->is($city))>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span class="field-label">Tanggal ambil</span>
                    <input type="date" name="mulai" value="{{ $filters->start->toDateString() }}" min="{{ today()->toDateString() }}" class="input">
                </label>
                <label>
                    <span class="field-label">Tanggal kembali</span>
                    <input type="date" name="selesai" value="{{ $filters->end->toDateString() }}" min="{{ $filters->start->copy()->addDay()->toDateString() }}" class="input">
                </label>
                @foreach ($filters->persistentExceptDates() as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <button class="btn sm:col-span-2 lg:col-span-1">Cari kendaraan</button>
            </form>
            <ul class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
                <li class="flex items-center gap-2"><x-icon name="shield" class="text-brand" /> Rental dicek legalitas &amp; armadanya</li>
                <li class="flex items-center gap-2"><x-icon name="lock" class="text-brand" /> Uang ditahan sampai sewa selesai</li>
                <li class="flex items-center gap-2"><x-icon name="refund" class="text-brand" /> Uang kembali 100% jika rental batal</li>
                <li class="flex items-center gap-2"><x-icon name="id" class="text-brand" /> Tanpa titip KTP fisik</li>
            </ul>
        </div>
    </section>

    <div class="wrap" x-data="{ selected: null, view: 'list' }" @rental-selected.window="selected = $event.detail.id">
        <div class="flex flex-wrap items-center gap-2 pb-2 pt-5">
            <div class="inline-flex rounded-xl bg-slate-100 p-1">
                @foreach (['semua' => 'Semua', 'motor' => 'Motor', 'mobil' => 'Mobil'] as $value => $label)
                    <a href="{{ $filters->url($city, ['jenis' => $value]) }}" @class([
                        'rounded-lg px-3.5 py-1.5 text-sm',
                        'bg-white font-semibold shadow-soft' => $filters->type === $value,
                        'text-muted' => $filters->type !== $value,
                    ])>{{ $label }}</a>
                @endforeach
            </div>
            <a href="{{ $filters->url($city, ['antar' => $filters->antar ? null : 1]) }}" @class(['tog', 'tog-on' => $filters->antar])>Bisa diantar</a>
            <a href="{{ $filters->url($city, ['tanpa_deposit' => $filters->tanpaDeposit ? null : 1]) }}" @class(['tog', 'tog-on' => $filters->tanpaDeposit])>Tanpa deposit</a>
            <a href="{{ $filters->url($city, ['sopir' => $filters->sopir === 'lepas' ? null : 'lepas']) }}" @class(['tog', 'tog-on' => $filters->sopir === 'lepas'])>Lepas kunci</a>
            <a href="{{ $filters->url($city, ['sopir' => $filters->sopir === 'sopir' ? null : 'sopir']) }}" @class(['tog', 'tog-on' => $filters->sopir === 'sopir'])>Dengan sopir</a>
            <form method="GET" action="{{ route('search', $city) }}" class="ml-auto">
                @foreach (Arr::except($filters->query(), ['urut']) as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <select name="urut" class="input w-auto" onchange="this.form.submit()" aria-label="Urutkan">
                    @foreach (['rekomendasi' => 'Urutkan: Rekomendasi', 'termurah' => 'Harga termurah', 'terdekat' => 'Terdekat dari '.$city->center_label, 'rating' => 'Rating tertinggi'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters->urut === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn-ghost btn-sm">Urutkan</button></noscript>
            </form>
            <div class="inline-flex rounded-xl bg-slate-100 p-1 lg:hidden" role="group" aria-label="Tampilan">
                <button type="button" class="rounded-lg px-3 py-1.5 text-sm" :class="view === 'list' ? 'bg-white font-semibold shadow-soft' : 'text-muted'" @click="view = 'list'">Daftar</button>
                <button type="button" class="rounded-lg px-3 py-1.5 text-sm" :class="view === 'map' ? 'bg-white font-semibold shadow-soft' : 'text-muted'" @click="view = 'map'; $dispatch('map-shown')">Peta</button>
            </div>
        </div>

        <div class="grid gap-6 pb-10 pt-3 lg:grid-cols-[minmax(0,1fr)_420px] lg:items-start">
            <section class="min-w-0" :class="view === 'map' && 'hidden lg:block'">
                <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-xl">{{ $vehicles->count() }} kendaraan di {{ $city->name }}</h2>
                    <span class="text-sm text-muted">{{ $filters->start->translatedFormat('D, j M') }} – {{ $filters->end->translatedFormat('D, j M') }} · {{ $filters->days() }} hari</span>
                </div>
                @if ($vehicles->isEmpty())
                    <div class="grid justify-items-center gap-2 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                        <h3 class="text-lg">Belum ada yang cocok</h3>
                        <p class="text-muted">Coba hapus filter, atau pilih kota lain.</p>
                        <a class="btn-ghost" href="{{ $filters->url($city, ['jenis' => 'semua', 'antar' => null, 'tanpa_deposit' => null, 'sopir' => null]) }}">Hapus filter</a>
                    </div>
                @else
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($vehicles as $vehicle)
                            <x-vehicle-card :vehicle="$vehicle" :days="$filters->days()" />
                        @endforeach
                    </div>
                @endif
            </section>

            <aside class="grid gap-2 lg:sticky lg:top-24" :class="view === 'list' && 'hidden lg:grid'"
                x-data="searchMap(@js($mapConfig))" @map-shown.window="resize()">
                <div class="rounded-2xl border border-line bg-white p-2 shadow-soft">
                    <div x-ref="map" class="h-[420px] rounded-xl" role="region" aria-label="Peta lokasi rental di {{ $city->name }}"></div>
                    <p class="px-2 pt-2 text-sm text-muted" x-show="!selected">Klik label harga di peta untuk menyorot rental itu di daftar.</p>
                    <div class="flex items-center justify-between gap-2 px-2 pt-2 text-sm" x-show="selected" x-cloak>
                        <span x-text="selectedText()"></span>
                        <button type="button" class="btn-ghost btn-sm" @click="select(selected)">Tampilkan semua</button>
                    </div>
                </div>
                <a class="link inline-flex items-center gap-1.5 text-sm" target="_blank" rel="noopener"
                    href="https://www.google.com/maps/search/?api=1&query={{ urlencode('rental motor '.$city->name) }}">
                    <x-icon name="ext" /> Buka area {{ $city->name }} di Google Maps
                </a>
            </aside>
        </div>

        <section class="grid gap-4 pb-6 md:grid-cols-3" aria-label="Cara kerja">
            @foreach ([
                ['Cari & bandingkan', 'Lihat harga dan lokasi di peta. Centang "Bandingkan" untuk menjajarkan 2–3 rental.'],
                ['Bayar aman', 'Uang ditahan platform. Kontak dan alamat rental terbuka setelah pesanan dikonfirmasi.'],
                ['Ambil & jalan', 'Serah terima dengan foto kondisi. Deposit kembali otomatis setelah kendaraan dikembalikan.'],
            ] as $i => [$title, $text])
                <div class="panel grid gap-1.5">
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-brand-soft font-bold text-brand">{{ $i + 1 }}</span>
                    <h3>{{ $title }}</h3>
                    <p class="text-sm text-muted">{{ $text }}</p>
                </div>
            @endforeach
        </section>
    </div>
</x-site-layout>
```

- [ ] **Step 6: Jalankan test, pastikan lolos**

Run: `npm run build && php artisan test --filter=SearchTest`
Expected: PASS (6 test). Lalu `php artisan test` seluruhnya hijau.

Bila `test_search_form_redirects_and_remembers_dates` gagal hanya karena urutan query string, sesuaikan string `assertRedirect` dengan urutan dari `SearchFilters::query()`: mulai, selesai, jenis, urut.

- [ ] **Step 7: Commit**

```bash
git add -A
git commit -m "feat: halaman cari dengan filter, urutan, jarak, dan peta Leaflet

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 12: Halaman detail kendaraan + chat bersensor

**Files:**
- Create: `app/Http/Controllers/VehicleController.php`, `app/Http/Controllers/ChatController.php`, `resources/views/vehicles/show.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/VehiclePageTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/VehiclePageTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Message;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehiclePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_details_but_not_exact_address_or_phone(): void
    {
        $vehicle = Vehicle::factory()->create(['model' => 'Honda Vario 125']);

        $this->get(route('vehicles.show', $vehicle))
            ->assertOk()
            ->assertSee('Honda Vario 125')
            ->assertSee('AB 48•• KJ')
            ->assertSee('Ngaglik, Sleman')
            ->assertDontSee('Jl. Kaliurang Km 9')
            ->assertDontSee('0812 3000 4101')
            ->assertSee('Masuk</a> untuk bertanya', false);
    }

    public function test_price_follows_dates_and_delivery_choice(): void
    {
        $vehicle = Vehicle::factory()->create();
        $query = ['mulai' => today()->addDays(3)->toDateString(), 'selesai' => today()->addDays(6)->toDateString(), 'antar' => 1];

        $this->get(route('vehicles.show', $vehicle).'?'.http_build_query($query))
            ->assertSee('Rp85.000 × 3 hari')
            ->assertSee('Rp275.000');
    }

    public function test_guest_cannot_chat(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->post(route('chat.store', $vehicle), ['body' => 'halo'])->assertRedirect(route('login'));
    }

    public function test_chat_masks_contact_before_confirmed_booking(): void
    {
        $user = User::factory()->create();
        $vehicle = Vehicle::factory()->create();

        $this->actingAs($user)
            ->post(route('chat.store', $vehicle), ['body' => 'minta WA 0812 3456 7890'])
            ->assertRedirect(route('vehicles.show', $vehicle).'#chat')
            ->assertSessionHas('info');

        $message = Message::firstOrFail();
        $this->assertSame('minta •••• ••••', $message->body);
        $this->assertTrue($message->was_masked);

        $this->get(route('vehicles.show', $vehicle))->assertSee('minta •••• ••••');
    }

    public function test_chat_is_not_masked_after_confirmed_booking(): void
    {
        $user = User::factory()->kycVerified()->create();
        $vehicle = Vehicle::factory()->create();
        Booking::factory()->for($user)->for($vehicle)->confirmed()->create();

        $this->actingAs($user)->post(route('chat.store', $vehicle), ['body' => 'saya di 0812 3456 7890']);

        $this->assertSame('saya di 0812 3456 7890', Message::firstOrFail()->body);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=VehiclePageTest`
Expected: FAIL (route sementara `vehicles.show` mengembalikan 404).

- [ ] **Step 3: Controller**

`app/Http/Controllers/VehicleController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Vehicle;
use App\Services\PricingService;
use App\Support\SearchFilters;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function show(Request $request, Vehicle $vehicle, PricingService $pricing): View
    {
        $vehicle->load(['city', 'partner' => fn ($q) => $q->withRatingStats()]);
        $filters = SearchFilters::fromRequest($request);
        $deliver = $request->boolean('antar') && $vehicle->delivery_fee !== null;
        [$lat, $lng] = $vehicle->partner->approxPoint();

        return view('vehicles.show', [
            'vehicle' => $vehicle,
            'filters' => $filters,
            'deliver' => $deliver,
            'quote' => $pricing->quote($vehicle, $filters->start, $filters->end, $deliver),
            'booked' => ! $vehicle->is_available || $vehicle->isBookedBetween($filters->start, $filters->end),
            'distance' => $vehicle->city->distanceKmTo($vehicle->partner->lat, $vehicle->partner->lng),
            'areaMap' => ['lat' => $lat, 'lng' => $lng, 'exact' => false, 'center' => $vehicle->city->mapConfig()['center']],
            'messages' => $request->user()
                ? Message::where('vehicle_id', $vehicle->id)->where('user_id', $request->user()->id)->oldest()->get()
                : collect(),
        ]);
    }
}
```

`app/Http/Controllers/ChatController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Vehicle;
use App\Services\ContactMasker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function store(Request $request, Vehicle $vehicle, ContactMasker $masker): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:500']]);

        $message = Message::post($vehicle, $request->user(), 'user', $data['body'], $masker);

        $redirect = redirect()->to(route('vehicles.show', $vehicle).'#chat');

        return $message->was_masked
            ? $redirect->with('info', 'Nomor dan ajakan transaksi di luar platform disensor otomatis. Kontak rental terbuka setelah pesanan dikonfirmasi.')
            : $redirect->with('success', 'Pesan terkirim ke rental.');
    }
}
```

Di `routes/web.php`:
- hapus route sementara `vehicles.show`
- tambahkan di bawah route `search`: `Route::get('/kendaraan/{vehicle}', [VehicleController::class, 'show'])->name('vehicles.show');`
- tambahkan di dalam grup `auth`: `Route::post('/kendaraan/{vehicle}/chat', [ChatController::class, 'store'])->name('chat.store');`
- tambahkan `use App\Http\Controllers\ChatController;` dan `use App\Http\Controllers\VehicleController;`

Halaman detail memakai route `checkout.create` (Task 14). Tambahkan sementara ke blok "SEMENTARA":

```php
Route::get('/pesan/{vehicle}', fn () => abort(404))->name('checkout.create');
```

- [ ] **Step 4: View**

`resources/views/vehicles/show.blade.php`:

```blade
@php
    $partner = $vehicle->partner;
    $inCompare = in_array($vehicle->id, $compareIds ?? [], true);
    $checkoutQuery = array_filter(['mulai' => $filters->start->toDateString(), 'selesai' => $filters->end->toDateString(), 'antar' => $deliver ? 1 : null]);
@endphp
<x-site-layout :title="$vehicle->model.' · '.$partner->name">
    <div class="wrap py-5">
        <a href="{{ $filters->url($vehicle->city) }}" class="link text-sm">← Kembali ke {{ $vehicle->city->name }}</a>

        <div class="mt-4 grid gap-7 lg:grid-cols-[minmax(0,1fr)_370px] lg:items-start">
            <div class="grid min-w-0 gap-5">
                <div class="relative grid aspect-[21/9] place-items-center rounded-2xl bg-brand-soft/60 text-brand">
                    <x-vehicle-icon :vehicle="$vehicle" class="w-1/3" />
                    <span class="plate absolute bottom-3 left-3">{{ $vehicle->maskedPlate() }}</span>
                    <span class="absolute right-3 top-3 flex flex-wrap justify-end gap-1.5">
                        @if ($booked)<span class="chip chip-bad">Penuh di tanggal ini</span>@endif
                        <span class="chip chip-ok"><x-icon name="gps" class="h-3.5 w-3.5" /> GPS aktif</span>
                    </span>
                </div>

                <div class="grid gap-1">
                    <h1 class="text-2xl sm:text-3xl">{{ $vehicle->model }} <span class="font-medium text-muted">{{ $vehicle->year }}</span></h1>
                    <p class="flex flex-wrap items-center gap-1.5 text-sm text-muted">
                        <x-icon name="shield" class="text-emerald-600" /> {{ $partner->name }} ·
                        <span class="text-accent">★</span><b class="text-ink">{{ $partner->ratingLabel() }}</b> ({{ $partner->trips_count }} sewa) ·
                        membalas {{ $partner->response_label }}
                    </p>
                </div>

                <dl class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                    @foreach ([
                        'Jenis sewa' => $vehicle->rentLabel(),
                        'Transmisi · kapasitas' => $vehicle->transmission.' · '.$vehicle->capacity_label,
                        'Deposit' => $vehicle->deposit ? rupiah($vehicle->deposit) : 'Tanpa deposit',
                        'Antar-jemput' => $vehicle->deliveryLabel(),
                    ] as $term => $value)
                        <div class="rounded-xl bg-slate-100 px-3 py-2.5">
                            <dt class="text-xs text-muted">{{ $term }}</dt>
                            <dd class="font-semibold">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if ($vehicle->features)
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($vehicle->features as $feature)
                            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs text-muted">{{ $feature }}</span>
                        @endforeach
                    </div>
                @endif

                <section class="panel grid gap-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-lg">Lokasi rental</h2>
                        <span class="text-sm text-muted">{{ km($distance) }} dari {{ $vehicle->city->center_label }}</span>
                    </div>
                    <div x-data="areaMap(@js($areaMap))">
                        <div x-ref="map" class="h-72 rounded-xl" role="region" aria-label="Perkiraan lokasi {{ $partner->name }}"></div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                        <span><b>{{ $partner->area }}</b><br><span class="text-muted">Alamat persis dibagikan setelah pesanan dikonfirmasi.</span></span>
                        <a class="btn-ghost btn-sm" target="_blank" rel="noopener"
                            href="https://www.google.com/maps/search/?api=1&query={{ urlencode($partner->area.', '.$vehicle->city->name) }}">
                            <x-icon name="ext" /> Lihat area di Google Maps
                        </a>
                    </div>
                </section>

                <section class="panel grid gap-2">
                    <h2 class="text-lg">Ketentuan sewa</h2>
                    <ul class="list-disc space-y-1.5 pl-5 text-sm">
                        <li>Identitas diverifikasi online (foto KTP + selfie). Rental tidak boleh meminta KTP fisik.</li>
                        <li>{{ $vehicle->with_driver ? 'Sudah dengan sopir, tidak perlu SIM.' : 'Wajib punya SIM '.($vehicle->type === 'motor' ? 'C' : 'A').' yang masih berlaku.' }}</li>
                        <li>Kendaraan dilengkapi GPS tracker. Lokasinya terlihat oleh rental hanya selama masa sewa, untuk mencegah pencurian.</li>
                        <li>Kondisi kendaraan difoto bersama saat serah terima dan saat kembali.</li>
                        @if ($vehicle->deposit)
                            <li>Deposit {{ rupiah($vehicle->deposit) }} ditahan platform, kembali otomatis 1×24 jam setelah unit dikembalikan dalam kondisi baik.</li>
                        @endif
                        <li>Gratis batal sebelum rental mengonfirmasi. Setelah dikonfirmasi: batal lebih dari 48 jam sebelum ambil, uang kembali 100%; 24–48 jam, 50%; kurang dari 24 jam, tidak kembali.</li>
                    </ul>
                </section>

                <section id="chat" class="panel grid scroll-mt-24 gap-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-lg">Tanya rental</h2>
                        <span class="text-sm text-muted">Biasanya membalas {{ $partner->response_label }}</span>
                    </div>
                    <div class="flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm">
                        <x-icon name="lock" class="mt-0.5 text-amber-700" />
                        <span>Nomor HP, alamat lengkap, dan ajakan transaksi di luar Rodalokal disensor otomatis sampai pesanan dikonfirmasi. Transaksi di luar platform tidak dilindungi.</span>
                    </div>
                    @auth
                        <div class="grid max-h-72 gap-2 overflow-y-auto p-1">
                            @forelse ($messages as $message)
                                <div @class([
                                    'max-w-[80%] rounded-2xl px-3 py-2 text-sm',
                                    'justify-self-end rounded-br-sm bg-brand text-white' => $message->sender === 'user',
                                    'justify-self-start rounded-bl-sm bg-slate-100' => $message->sender !== 'user',
                                ])>{{ $message->body }}</div>
                            @empty
                                <p class="text-sm text-muted">Belum ada percakapan. Tanyakan apa saja soal kendaraan ini.</p>
                            @endforelse
                        </div>
                        <form method="POST" action="{{ route('chat.store', $vehicle) }}" class="flex gap-2">
                            @csrf
                            <input name="body" class="input" placeholder="Contoh: boleh dibawa ke luar kota?" maxlength="500" required aria-label="Pesan untuk rental">
                            <button class="btn">Kirim</button>
                        </form>
                        <x-input-error :messages="$errors->get('body')" />
                    @else
                        <p class="text-sm"><a class="link" href="{{ route('login') }}">Masuk</a> untuk bertanya ke rental.</p>
                    @endauth
                </section>
            </div>

            <aside class="panel grid gap-4 lg:sticky lg:top-24">
                <p><span class="text-2xl font-bold tabular-nums">{{ rupiah($vehicle->price_per_day) }}</span> <span class="text-muted">/hari</span></p>
                <form method="GET" action="{{ route('vehicles.show', $vehicle) }}" class="grid gap-3">
                    <div class="grid grid-cols-2 gap-2">
                        <label><span class="field-label">Ambil</span>
                            <input type="date" name="mulai" value="{{ $filters->start->toDateString() }}" min="{{ today()->toDateString() }}" class="input" onchange="this.form.submit()"></label>
                        <label><span class="field-label">Kembali</span>
                            <input type="date" name="selesai" value="{{ $filters->end->toDateString() }}" min="{{ $filters->start->copy()->addDay()->toDateString() }}" class="input" onchange="this.form.submit()"></label>
                    </div>
                    @if ($vehicle->delivery_fee !== null)
                        <label class="flex items-start gap-2 text-sm">
                            <input type="checkbox" name="antar" value="1" @checked($deliver) onchange="this.form.submit()" class="mt-0.5 rounded border-slate-300 text-brand focus:ring-brand">
                            Antar ke hotel/rumah ({{ $vehicle->delivery_fee === 0 ? 'gratis' : '+'.rupiah($vehicle->delivery_fee) }})
                        </label>
                    @else
                        <p class="text-sm text-muted">Ambil dan kembalikan di lokasi rental, area {{ $partner->area }}.</p>
                    @endif
                    <noscript><button class="btn-ghost btn-sm">Hitung ulang</button></noscript>
                </form>

                <x-price-summary :q="$quote" />

                @if ($booked)
                    <button class="btn w-full" disabled>Penuh di tanggal ini</button>
                @else
                    <a class="btn w-full" href="{{ route('checkout.create', ['vehicle' => $vehicle, ...$checkoutQuery]) }}">Lanjut pesan</a>
                @endif

                <form method="POST" action="{{ route($inCompare ? 'compare.remove' : 'compare.add', $vehicle) }}">
                    @csrf
                    @if ($inCompare) @method('DELETE') @endif
                    <button class="btn-ghost w-full"><x-icon name="cols" /> {{ $inCompare ? 'Hapus dari perbandingan' : 'Tambah ke perbandingan' }}</button>
                </form>
                <p class="text-xs text-muted">Kamu belum ditagih. Kontak dan alamat lengkap rental dibuka setelah pesanan dikonfirmasi.</p>
            </aside>
        </div>
    </div>
</x-site-layout>
```

- [ ] **Step 5: Jalankan test, pastikan lolos**

Run: `php artisan test --filter=VehiclePageTest`
Expected: PASS (5 test). Lalu `php artisan test` seluruhnya hijau.

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "feat: halaman detail kendaraan dengan peta perkiraan area dan chat bersensor

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 13: Halaman bandingkan

**Files:**
- Create: `app/Http/Controllers/CompareController.php`, `resources/views/compare/index.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/CompareTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/CompareTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Partner;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompareTest extends TestCase
{
    use RefreshDatabase;

    public function test_needs_two_vehicles(): void
    {
        $this->get('/bandingkan')->assertOk()->assertSee('Pilih minimal 2 kendaraan');
    }

    public function test_add_remove_and_compare_two_rentals(): void
    {
        $first = Partner::factory()->create(['name' => 'Kaliurang Motor']);
        $second = Partner::factory()->create(['name' => 'Prawirotaman Rent', 'city_id' => $first->city_id, 'lat' => -7.8186, 'lng' => 110.3684]);
        $cheap = Vehicle::factory()->for($first)->create(['model' => 'Honda BeAT', 'price_per_day' => 65000]);
        $pricey = Vehicle::factory()->for($second)->create(['model' => 'Yamaha NMAX', 'price_per_day' => 150000, 'deposit' => 300000]);
        Booking::factory()->for($pricey)->completed()->create(['rating' => 5]);

        $this->from('/sewa/x')->post(route('compare.add', $cheap))->assertRedirect('/sewa/x#kendaraan-'.$cheap->id);
        $this->post(route('compare.add', $pricey))->assertSessionHas('success', 'Ditambahkan ke perbandingan.');

        $this->get('/bandingkan')
            ->assertOk()
            ->assertSee('Kaliurang Motor')
            ->assertSee('Prawirotaman Rent')
            ->assertSee('paling hemat')
            ->assertSee('Termurah')
            ->assertSee('Rating tertinggi')
            ->assertSee('Terdekat')
            ->assertSee('Tanpa deposit');

        $this->delete(route('compare.remove', $cheap))->assertSessionHas('success', 'Dihapus dari perbandingan.');
        $this->get('/bandingkan')->assertSee('Pilih minimal 2 kendaraan');
    }

    public function test_fourth_vehicle_is_refused(): void
    {
        $partner = Partner::factory()->create();
        $vehicles = Vehicle::factory()->count(4)->for($partner)->create();
        foreach ($vehicles->take(3) as $v) {
            $this->post(route('compare.add', $v));
        }

        $this->post(route('compare.add', $vehicles[3]))->assertSessionHas('error', 'Maksimal 3 kendaraan. Hapus salah satu dulu.');
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=CompareTest`
Expected: FAIL (route sementara mengembalikan 404).

- [ ] **Step 3: Controller dan route**

`app/Http/Controllers/CompareController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Services\CompareList;
use App\Services\PricingService;
use App\Support\SearchFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompareController extends Controller
{
    public function index(Request $request, CompareList $list, PricingService $pricing): View
    {
        $filters = SearchFilters::fromRequest($request);
        $vehicles = $list->vehicles();

        $items = $vehicles->values()->map(fn (Vehicle $v, int $i) => [
            'letter' => chr(65 + $i),
            'vehicle' => $v,
            'quote' => $pricing->quote($v, $filters->start, $filters->end, false),
            'km' => $v->city->distanceKmTo($v->partner->lat, $v->partner->lng),
            'booked' => ! $v->is_available || $v->isBookedBetween($filters->start, $filters->end),
        ]);

        $best = null;
        $mapConfig = null;
        if ($items->count() >= 2) {
            $best = [
                'cheap' => $items->sortBy(fn ($x) => $x['quote']->total)->keys()->first(),
                'rating' => $items->sortByDesc(fn ($x) => (float) ($x['vehicle']->partner->rating_avg ?? 0))->keys()->first(),
                'near' => $items->sortBy('km')->keys()->first(),
            ];

            $seen = [];
            $mapConfig = [
                'center' => $vehicles->first()->city->mapConfig()['center'],
                'pins' => $items->map(function ($x) use (&$seen) {
                    $partnerId = $x['vehicle']->partner_id;
                    $offset = $seen[$partnerId] = ($seen[$partnerId] ?? -1) + 1;

                    return ['letter' => $x['letter'], 'name' => $x['vehicle']->partner->name, 'lat' => $x['vehicle']->partner->lat, 'lng' => $x['vehicle']->partner->lng, 'offset' => $offset];
                })->values(),
            ];
        }

        return view('compare.index', compact('items', 'best', 'filters', 'mapConfig'));
    }

    public function store(Vehicle $vehicle, CompareList $list): RedirectResponse
    {
        $result = $list->add($vehicle);

        return match (true) {
            ! $result['added'] => $this->back($vehicle)->with('error', $result['message']),
            $result['message'] !== null => $this->back($vehicle)->with('info', $result['message']),
            default => $this->back($vehicle)->with('success', 'Ditambahkan ke perbandingan.'),
        };
    }

    public function destroy(Vehicle $vehicle, CompareList $list): RedirectResponse
    {
        $list->remove($vehicle->id);

        return $this->back($vehicle)->with('success', 'Dihapus dari perbandingan.');
    }

    private function back(Vehicle $vehicle): RedirectResponse
    {
        return redirect()->to(url()->previous().'#kendaraan-'.$vehicle->id);
    }
}
```

Di `routes/web.php`:
- hapus route sementara `compare.index`, `compare.add`, dan `compare.remove`
- tambahkan di bawah route `vehicles.show`:

```php
Route::get('/bandingkan', [CompareController::class, 'index'])->name('compare.index');
Route::post('/bandingkan/{vehicle}', [CompareController::class, 'store'])->name('compare.add');
Route::delete('/bandingkan/{vehicle}', [CompareController::class, 'destroy'])->name('compare.remove');
```

- tambahkan `use App\Http\Controllers\CompareController;`

- [ ] **Step 4: View**

`resources/views/compare/index.blade.php`:

```blade
<x-site-layout title="Bandingkan rental">
    <div class="wrap grid gap-5 py-6">
        @if ($items->count() < 2)
            <div class="grid justify-items-center gap-2 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <h1 class="text-xl">Pilih minimal 2 kendaraan</h1>
                <p class="text-muted">Centang "Bandingkan" di kartu kendaraan. Bisa dari rental yang berbeda, asalkan di kota yang sama.</p>
                <a class="btn" href="{{ route('home') }}">Pilih kendaraan</a>
            </div>
        @else
            @php
                $city = $items->first()['vehicle']->city;
                $cheap = $items[$best['cheap']];
                $top = $items[$best['rating']];
                $near = $items[$best['near']];
                $cell = fn (int $i, string $key) => $best[$key] === $i ? 'bg-emerald-50' : '';
            @endphp
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="grid gap-1">
                    <h1 class="text-2xl sm:text-3xl">Bandingkan rental</h1>
                    <p class="text-muted">{{ $city->name }} · {{ $filters->start->translatedFormat('D, j M') }} – {{ $filters->end->translatedFormat('D, j M') }} ({{ $filters->days() }} hari). Harga total sudah termasuk biaya layanan.</p>
                </div>
                <a class="btn-ghost" href="{{ $filters->url($city) }}">+ Tambah kendaraan</a>
            </div>

            <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_380px]">
                <div class="grid content-start gap-2 rounded-2xl bg-brand-soft p-5">
                    <h2 class="text-lg">Ringkasan</h2>
                    <ul class="list-disc space-y-1 pl-5">
                        <li><b>{{ $cheap['letter'] }}. {{ $cheap['vehicle']->model }}</b> ({{ $cheap['vehicle']->partner->name }}) paling hemat: {{ rupiah($cheap['quote']->total) }} untuk {{ $filters->days() }} hari.</li>
                        <li><b>{{ $top['letter'] }}. {{ $top['vehicle']->partner->name }}</b> punya rating tertinggi: {{ $top['vehicle']->partner->ratingLabel() }} dari {{ $top['vehicle']->partner->trips_count }} sewa.</li>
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
                    <thead>
                        <tr>
                            <th class="w-44"></th>
                            @foreach ($items as $item)
                                <th class="border-b border-line p-4 text-left align-bottom">
                                    <div class="grid gap-2">
                                        <div class="relative grid aspect-[16/8] place-items-center rounded-xl bg-brand-soft/60 text-brand">
                                            <x-vehicle-icon :vehicle="$item['vehicle']" class="w-2/5" />
                                            <span class="plate absolute bottom-2 left-2">{{ $item['vehicle']->maskedPlate() }}</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand text-xs font-bold text-white">{{ $item['letter'] }}</span>
                                            <span><b>{{ $item['vehicle']->model }}</b><br><span class="font-normal text-muted">{{ $item['vehicle']->partner->name }}</span></span>
                                        </div>
                                        <form method="POST" action="{{ route('compare.remove', $item['vehicle']) }}">
                                            @csrf @method('DELETE')
                                            <button class="btn-ghost btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="[&_td]:border-b [&_td]:border-line [&_td]:p-4 [&_td]:align-top [&_th]:sticky [&_th]:left-0 [&_th]:border-b [&_th]:border-line [&_th]:bg-white [&_th]:p-4 [&_th]:text-left [&_th]:font-medium [&_th]:text-muted">
                        <tr>
                            <th scope="row">Total {{ $filters->days() }} hari</th>
                            @foreach ($items as $i => $item)
                                <td class="{{ $cell($i, 'cheap') }}"><b class="tabular-nums">{{ rupiah($item['quote']->total) }}</b> @if ($best['cheap'] === $i)<span class="chip chip-ok">Termurah</span>@endif</td>
                            @endforeach
                        </tr>
                        <tr>
                            <th scope="row">Harga per hari</th>
                            @foreach ($items as $item)<td class="tabular-nums">{{ rupiah($item['vehicle']->price_per_day) }}</td>@endforeach
                        </tr>
                        <tr>
                            <th scope="row">Deposit</th>
                            @foreach ($items as $item)
                                <td class="{{ $item['vehicle']->deposit === 0 ? 'bg-emerald-50' : '' }}">{{ $item['vehicle']->deposit ? rupiah($item['vehicle']->deposit).' (kembali)' : 'Tanpa deposit' }}</td>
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
                            @foreach ($items as $item)<td class="{{ $item['vehicle']->delivery_fee === 0 ? 'bg-emerald-50' : '' }}">{{ $item['vehicle']->deliveryLabel() }}</td>@endforeach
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
```

- [ ] **Step 5: Jalankan test, pastikan lolos**

Run: `npm run build && php artisan test --filter=CompareTest`
Expected: PASS (3 test). Lalu `php artisan test` seluruhnya hijau.

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "feat: halaman bandingkan rental (ringkasan, peta A/B/C, tabel nilai terbaik)

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 14: Checkout + KYC

**Files:**
- Create: `app/Http/Requests/StoreBookingRequest.php`, `app/Http/Controllers/CheckoutController.php`, `app/Http/Controllers/KycFileController.php`, `resources/views/checkout/create.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/CheckoutTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/CheckoutTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'phone' => '0812 1111 2222',
            'start_date' => today()->addDays(3)->toDateString(),
            'end_date' => today()->addDays(6)->toDateString(),
            'deliver' => '1',
            'delivery_address' => 'Hotel Tugu, kamar 12',
            'note' => 'Ambil jam 09.00',
            'payment_method' => 'qris',
            'gps_consent' => '1',
        ], $override);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('checkout.create', Vehicle::factory()->create()))->assertRedirect(route('login'));
    }

    public function test_form_shows_kyc_upload_for_unverified_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('checkout.create', Vehicle::factory()->create()))
            ->assertOk()
            ->assertSee('Foto KTP')
            ->assertSee('Saya setuju kendaraan dilacak GPS');
    }

    public function test_first_booking_uploads_kyc_privately_and_creates_booking(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $vehicle = Vehicle::factory()->create();

        $response = $this->actingAs($user)->post(route('checkout.store', $vehicle), $this->payload([
            'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ]));

        $booking = Booking::firstOrFail();
        $response->assertRedirect(route('bookings.show', $booking));
        $this->assertSame(BookingStatus::MenungguKonfirmasi, $booking->status);
        $this->assertSame(275000, $booking->total);
        $this->assertSame('Hotel Tugu, kamar 12', $booking->delivery_address);

        $user->refresh();
        $this->assertTrue($user->isKycVerified());
        $this->assertSame('0812 1111 2222', $user->phone);
        Storage::disk('local')->assertExists($user->ktp_path);
        Storage::disk('local')->assertExists($user->selfie_path);
    }

    public function test_unverified_user_must_upload_kyc(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('checkout.store', Vehicle::factory()->create()), $this->payload())
            ->assertSessionHasErrors(['ktp', 'selfie']);
    }

    public function test_gps_consent_is_required(): void
    {
        $this->actingAs(User::factory()->kycVerified()->create())
            ->post(route('checkout.store', Vehicle::factory()->create()), $this->payload(['gps_consent' => null]))
            ->assertSessionHasErrors(['gps_consent' => 'Centang persetujuan pelacakan GPS selama masa sewa untuk melanjutkan.']);
    }

    public function test_overlapping_dates_show_booking_error(): void
    {
        $vehicle = Vehicle::factory()->create();
        Booking::factory()->for($vehicle)->create(['start_date' => today()->addDays(4), 'end_date' => today()->addDays(8)]);

        $this->actingAs(User::factory()->kycVerified()->create())
            ->post(route('checkout.store', $vehicle), $this->payload())
            ->assertSessionHasErrors(['booking' => 'Kendaraan sudah dipesan di tanggal itu. Pilih tanggal lain.']);
    }

    public function test_kyc_file_is_only_visible_to_owner(): void
    {
        Storage::fake('local');
        $owner = User::factory()->kycVerified()->create(['ktp_path' => UploadedFile::fake()->image('ktp.jpg')->store('kyc/1', 'local')]);

        $this->actingAs($owner)->get(route('kyc.file', [$owner, 'ktp']))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('kyc.file', [$owner, 'ktp']))->assertForbidden();
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=CheckoutTest`
Expected: FAIL (route sementara 404 / `checkout.store` tidak ada).

- [ ] **Step 3: Request, controller, dan route**

`app/Http/Requests/StoreBookingRequest.php`:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $needsKyc = ! $this->user()->isKycVerified();

        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^(\+62|62|0)8[0-9\s\-]{7,14}$/'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'deliver' => ['nullable', 'boolean'],
            'delivery_address' => ['nullable', 'required_if:deliver,1', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['required', Rule::in(['qris', 'va', 'ewallet'])],
            'gps_consent' => ['accepted'],
            'ktp' => [Rule::requiredIf($needsKyc), 'nullable', 'image', 'max:4096'],
            'selfie' => [Rule::requiredIf($needsKyc), 'nullable', 'image', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'gps_consent.accepted' => 'Centang persetujuan pelacakan GPS selama masa sewa untuk melanjutkan.',
            'phone.regex' => 'Nomor HP belum benar. Gunakan format 08xx atau +628xx.',
            'ktp.required' => 'Unggah foto KTP untuk verifikasi identitas.',
            'selfie.required' => 'Unggah selfie dengan KTP untuk verifikasi identitas.',
            'payment_method.required' => 'Pilih metode pembayaran.',
            'delivery_address.required_if' => 'Isi alamat antar, atau hapus centang antar.',
        ];
    }
}
```

`app/Http/Controllers/CheckoutController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingNotAllowed;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Vehicle;
use App\Services\BookingService;
use App\Services\PricingService;
use App\Support\SearchFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request, Vehicle $vehicle, PricingService $pricing): View
    {
        $vehicle->load(['city', 'partner']);
        $filters = SearchFilters::fromRequest($request);

        return view('checkout.create', [
            'vehicle' => $vehicle,
            'filters' => $filters,
            'deliver' => $request->boolean('antar') && $vehicle->delivery_fee !== null,
            // Total tanpa antar; biaya antar ditambahkan di layar (Alpine) bila dicentang.
            'quote' => $pricing->quote($vehicle, $filters->start, $filters->end, false),
            'user' => $request->user(),
        ]);
    }

    public function store(StoreBookingRequest $request, Vehicle $vehicle, BookingService $bookings): RedirectResponse
    {
        $user = $request->user();
        $user->fill(['name' => $request->input('name'), 'phone' => $request->input('phone')]);

        if ($request->hasFile('ktp') && $request->hasFile('selfie')) {
            $user->fill([
                'ktp_path' => $request->file('ktp')->store("kyc/{$user->id}", 'local'),
                'selfie_path' => $request->file('selfie')->store("kyc/{$user->id}", 'local'),
                'kyc_status' => 'verified', // tahap 1: verifikasi otomatis (simulasi)
                'kyc_verified_at' => now(),
            ]);
        }
        $user->save();

        try {
            $booking = $bookings->create($user, $vehicle, [
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
                'deliver' => $request->boolean('deliver'),
                'delivery_address' => $request->input('delivery_address'),
                'note' => $request->input('note'),
                'payment_method' => $request->input('payment_method'),
                'gps_consent' => $request->boolean('gps_consent'),
            ]);
        } catch (BookingNotAllowed $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Pembayaran diterima (simulasi). Menunggu konfirmasi rental, paling lama 60 menit.');
    }
}
```

`app/Http/Controllers/KycFileController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KycFileController extends Controller
{
    public function __invoke(Request $request, User $user, string $jenis): StreamedResponse
    {
        abort_unless($request->user()->is($user), 403);

        $path = $jenis === 'ktp' ? $user->ktp_path : $user->selfie_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
```

Di `routes/web.php`:
- hapus route sementara `checkout.create`
- tambahkan di dalam grup `auth`:

```php
    Route::get('/pesan/{vehicle}', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/pesan/{vehicle}', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/kyc/{user}/{jenis}', KycFileController::class)->whereIn('jenis', ['ktp', 'selfie'])->name('kyc.file');
```

- tambahkan `use App\Http\Controllers\CheckoutController;` dan `use App\Http\Controllers\KycFileController;`

Redirect ke `bookings.show` butuh route itu (Task 15). Tambahkan sementara ke blok "SEMENTARA":

```php
Route::get('/pesanan/{booking:code}', fn () => abort(404))->name('bookings.show');
```

- [ ] **Step 4: View**

`resources/views/checkout/create.blade.php`:

```blade
<x-site-layout :title="'Pesan '.$vehicle->model">
    <div class="wrap py-5">
        <a href="{{ route('vehicles.show', $vehicle) }}" class="link text-sm">← Kembali ke {{ $vehicle->model }}</a>

        <form method="POST" action="{{ route('checkout.store', $vehicle) }}" enctype="multipart/form-data"
            class="mt-4 grid gap-7 lg:grid-cols-[minmax(0,1fr)_370px] lg:items-start"
            x-data="{
                deliver: @js((bool) old('deliver', $deliver)),
                fee: {{ (int) $vehicle->delivery_fee }},
                base: {{ $quote->total }},
                get total() { return this.base + (this.deliver ? this.fee : 0) },
                rupiah(n) { return 'Rp' + n.toLocaleString('id-ID') },
            }">
            @csrf
            <input type="hidden" name="start_date" value="{{ old('start_date', $filters->start->toDateString()) }}">
            <input type="hidden" name="end_date" value="{{ old('end_date', $filters->end->toDateString()) }}">

            <div class="panel grid gap-7">
                @error('booking')
                    <div class="rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" role="alert">{{ $message }}</div>
                @enderror
                @if ($errors->hasAny(['start_date', 'end_date']))
                    <div class="rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" role="alert">
                        {{ $errors->first('start_date') ?: $errors->first('end_date') }}
                        <a class="underline" href="{{ route('vehicles.show', $vehicle) }}">Ubah tanggal</a>
                    </div>
                @endif

                <section class="grid gap-3">
                    <h2 class="flex items-center gap-2.5 text-lg"><span class="step-n">1</span> Data penyewa</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label>
                            <span class="field-label">Nama lengkap (sesuai KTP)</span>
                            <input name="name" class="input" value="{{ old('name', $user->name) }}" required autocomplete="name">
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                        </label>
                        <label>
                            <span class="field-label">Nomor HP</span>
                            <input name="phone" class="input" value="{{ old('phone', $user->phone) }}" inputmode="tel" placeholder="08xx xxxx xxxx" required autocomplete="tel">
                            <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                        </label>
                        @if ($vehicle->delivery_fee !== null)
                            <label class="flex items-start gap-2 text-sm sm:col-span-2">
                                <input type="hidden" name="deliver" value="0">
                                <input type="checkbox" name="deliver" value="1" x-model="deliver" class="mt-0.5 rounded border-slate-300 text-brand focus:ring-brand">
                                Antar ke hotel/rumah ({{ $vehicle->delivery_fee === 0 ? 'gratis' : '+'.rupiah($vehicle->delivery_fee) }})
                            </label>
                            <label class="sm:col-span-2" x-show="deliver" x-cloak>
                                <span class="field-label">Alamat antar</span>
                                <input name="delivery_address" class="input" value="{{ old('delivery_address') }}" placeholder="Nama hotel atau alamat, nomor kamar">
                                <x-input-error :messages="$errors->get('delivery_address')" class="mt-1" />
                            </label>
                        @endif
                        <label class="sm:col-span-2">
                            <span class="field-label">Catatan untuk rental (opsional)</span>
                            <input name="note" class="input" value="{{ old('note') }}" placeholder="Misalnya: ambil jam 09.00">
                        </label>
                    </div>
                </section>

                <section class="grid gap-3">
                    <h2 class="flex items-center gap-2.5 text-lg"><span @class(['step-n', 'is-done' => $user->isKycVerified()])>2</span> Verifikasi identitas</h2>
                    @if ($user->isKycVerified())
                        <div class="flex gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm"><x-icon name="check" class="mt-0.5 text-emerald-700" /> Identitasmu sudah terverifikasi.</div>
                    @else
                        <p class="text-sm text-muted">Cukup sekali untuk semua sewa berikutnya. Rental hanya melihat nama dan status terverifikasi, bukan foto KTP-mu.</p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="grid gap-1 rounded-xl border-2 border-dashed border-slate-300 p-3 text-sm">
                                <b>Foto KTP</b>
                                <input type="file" name="ktp" accept="image/*" required class="text-xs">
                                <x-input-error :messages="$errors->get('ktp')" />
                            </label>
                            <label class="grid gap-1 rounded-xl border-2 border-dashed border-slate-300 p-3 text-sm">
                                <b>Selfie dengan KTP</b>
                                <input type="file" name="selfie" accept="image/*" required class="text-xs">
                                <x-input-error :messages="$errors->get('selfie')" />
                            </label>
                        </div>
                    @endif
                </section>

                <section class="grid gap-3">
                    <h2 class="flex items-center gap-2.5 text-lg"><span class="step-n">3</span> Pembayaran</h2>
                    <div class="grid gap-2">
                        @foreach (['qris' => ['QRIS', 'Semua e-wallet & m-banking'], 'va' => ['Virtual Account', 'BCA, BNI, BRI, Mandiri'], 'ewallet' => ['E-wallet', 'GoPay, OVO, DANA, ShopeePay']] as $value => [$label, $hint])
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-300 px-4 py-3 has-[:checked]:border-brand has-[:checked]:bg-brand-soft">
                                <input type="radio" name="payment_method" value="{{ $value }}" @checked(old('payment_method') === $value) class="text-brand focus:ring-brand" required>
                                <span><b>{{ $label }}</b><br><span class="text-sm text-muted">{{ $hint }}</span></span>
                            </label>
                        @endforeach
                        <x-input-error :messages="$errors->get('payment_method')" />
                    </div>
                    <label class="flex items-start gap-2.5 text-sm">
                        <input type="checkbox" name="gps_consent" value="1" @checked(old('gps_consent')) class="mt-0.5 rounded border-slate-300 text-brand focus:ring-brand">
                        <span>Saya setuju kendaraan dilacak GPS <b>selama masa sewa</b>. Lokasinya hanya terlihat oleh rental dan saya, dan pelacakan berhenti otomatis setelah kendaraan dikembalikan.</span>
                    </label>
                    <x-input-error :messages="$errors->get('gps_consent')" />
                    <div class="flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm">
                        <x-icon name="lock" class="mt-0.5 text-amber-700" />
                        <span>Dana ditahan payment gateway dan baru diteruskan ke rental 1×24 jam setelah sewa selesai. Jika rental menolak atau tidak merespons dalam 60 menit, uang kembali 100%.</span>
                    </div>
                </section>

                <button class="btn-accent w-full py-3 text-base">Bayar <span x-text="rupiah(total)">{{ rupiah($quote->total) }}</span> (simulasi)</button>
            </div>

            <aside class="panel grid gap-4 lg:sticky lg:top-24">
                <div class="flex items-center gap-3">
                    <div class="grid aspect-[4/3] w-24 shrink-0 place-items-center rounded-xl bg-brand-soft/60 text-brand"><x-vehicle-icon :vehicle="$vehicle" class="w-3/4" /></div>
                    <div><b>{{ $vehicle->model }}</b><div class="text-sm text-muted">{{ $vehicle->partner->name }}</div><span class="plate">{{ $vehicle->maskedPlate() }}</span></div>
                </div>
                <dl class="grid gap-1.5 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Ambil</dt><dd>{{ $filters->start->translatedFormat('D, j M Y') }}, 09.00</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Kembali</dt><dd>{{ $filters->end->translatedFormat('D, j M Y') }}, 09.00</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Serah terima</dt><dd x-text="deliver ? 'Diantar' : 'Di lokasi rental'"></dd></div>
                </dl>
                <div class="grid gap-2 text-sm tabular-nums">
                    <div class="flex justify-between gap-3"><span>{{ rupiah($quote->pricePerDay) }} × {{ $quote->days }} hari</span><span>{{ rupiah($quote->subtotal) }}</span></div>
                    <div class="flex justify-between gap-3" x-show="deliver && fee > 0" x-cloak><span>Antar-jemput</span><span>{{ rupiah((int) $vehicle->delivery_fee) }}</span></div>
                    <div class="flex justify-between gap-3"><span>Biaya layanan</span><span>{{ rupiah($quote->serviceFee) }}</span></div>
                    <div class="flex justify-between gap-3 border-t border-line pt-2 text-base font-bold"><span>Total</span><span x-text="rupiah(total)">{{ rupiah($quote->total) }}</span></div>
                    @if ($quote->deposit)
                        <div class="flex justify-between gap-3 text-xs text-muted"><span>+ Deposit ditahan (kembali)</span><span>{{ rupiah($quote->deposit) }}</span></div>
                    @endif
                </div>
            </aside>
        </form>
    </div>
</x-site-layout>
```

- [ ] **Step 5: Jalankan test, pastikan lolos**

Run: `npm run build && php artisan test --filter=CheckoutTest`
Expected: PASS (7 test). Lalu `php artisan test` seluruhnya hijau.

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "feat: checkout 3 langkah dengan upload KYC privat dan persetujuan GPS

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 15: Halaman pesanan pelanggan

**Files:**
- Create: `app/Http/Controllers/BookingController.php`, `resources/views/bookings/index.blade.php`, `resources/views/bookings/show.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/CustomerBookingTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/CustomerBookingTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_only_own_bookings(): void
    {
        $mine = Booking::factory()->create();
        $other = Booking::factory()->create();

        $this->actingAs($mine->user)->get(route('bookings.index'))
            ->assertOk()
            ->assertSee($mine->code)
            ->assertDontSee($other->code);
    }

    public function test_cannot_open_someone_elses_booking(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('bookings.show', $booking))->assertForbidden();
    }

    public function test_contact_is_hidden_until_confirmed(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($booking->user)->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Menunggu konfirmasi')
            ->assertDontSee('0812 3000 4101');

        $booking->update(['status' => BookingStatus::Dikonfirmasi]);

        $this->get(route('bookings.show', $booking))
            ->assertSee('0812 3000 4101')
            ->assertSee('Jl. Kaliurang Km 9');
    }

    public function test_cancel_pending_booking(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($booking->user)
            ->post(route('bookings.action', [$booking, 'batal']))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(BookingStatus::Dibatalkan, $booking->fresh()->status);
        $this->get(route('bookings.show', $booking))->assertSee('Rp260.000 (100%) dikembalikan');
    }

    public function test_handover_return_and_rate(): void
    {
        $booking = Booking::factory()->confirmed()->create();
        $this->actingAs($booking->user);

        $this->post(route('bookings.action', [$booking, 'serah-terima']));
        $this->assertSame(BookingStatus::Berjalan, $booking->fresh()->status);
        $this->get(route('bookings.show', $booking))->assertSee('Pelacakan GPS aktif');

        $this->post(route('bookings.action', [$booking, 'kembali']));
        $this->assertSame(BookingStatus::Selesai, $booking->fresh()->status);

        $this->post(route('bookings.action', [$booking, 'nilai']), ['rating' => 5, 'review' => 'Mantap']);
        $this->assertSame(5, $booking->fresh()->rating);
    }

    public function test_invalid_transition_shows_error(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($booking->user)
            ->post(route('bookings.action', [$booking, 'kembali']))
            ->assertSessionHas('error', 'Pesanan berstatus "Menunggu konfirmasi" tidak bisa diubah dengan cara ini.');
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=CustomerBookingTest`
Expected: FAIL (route sementara 404 / `bookings.action` tidak ada).

- [ ] **Step 3: Controller dan route**

`app/Http/Controllers/BookingController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingTransition;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    private const MESSAGES = [
        'batal' => 'Pesanan dibatalkan. Refund diproses ke metode pembayaranmu dalam 1×24 jam.',
        'serah-terima' => 'Serah terima tercatat. Selamat jalan! GPS aktif selama masa sewa.',
        'kembali' => 'Sewa selesai. Terima kasih! Pelacakan GPS berhenti.',
        'nilai' => 'Terima kasih atas ulasanmu.',
    ];

    public function index(Request $request): View
    {
        return view('bookings.index', [
            'bookings' => $request->user()->bookings()->with(['vehicle', 'partner'])->latest()->get(),
        ]);
    }

    public function show(Request $request, Booking $booking, BookingService $service): View
    {
        $this->ensureOwner($request, $booking);
        $booking->load(['vehicle.city', 'partner']);

        return view('bookings.show', [
            'booking' => $booking,
            'refundIfCancel' => $booking->status === BookingStatus::Dikonfirmasi ? $service->refundPercent($booking, now()) : 100,
        ]);
    }

    public function action(Request $request, Booking $booking, string $aksi, BookingService $service): RedirectResponse
    {
        $this->ensureOwner($request, $booking);

        try {
            match ($aksi) {
                'batal' => $service->cancelByCustomer($booking),
                'serah-terima' => $service->handOver($booking),
                'kembali' => $service->complete($booking),
                'nilai' => $service->rate($booking, ...$this->ratingInput($request)),
            };
        } catch (InvalidBookingTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('bookings.show', $booking)->with('success', self::MESSAGES[$aksi]);
    }

    /** @return array{0:int,1:?string} */
    private function ratingInput(Request $request): array
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'review' => ['nullable', 'string', 'max:500'],
        ]);

        return [(int) $data['rating'], $data['review'] ?? null];
    }

    private function ensureOwner(Request $request, Booking $booking): void
    {
        abort_unless((int) $booking->user_id === $request->user()->id, 403);
    }
}
```

Di `routes/web.php`:
- hapus route sementara `bookings.index` dan `bookings.show`
- ubah route `dashboard` di grup `auth` menjadi `Route::get('/dashboard', fn () => redirect()->route('bookings.index'))->name('dashboard');`
- tambahkan di dalam grup `auth`:

```php
    Route::get('/pesanan', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/pesanan/{booking:code}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/pesanan/{booking:code}/{aksi}', [BookingController::class, 'action'])
        ->whereIn('aksi', ['batal', 'serah-terima', 'kembali', 'nilai'])
        ->name('bookings.action');
```

- tambahkan `use App\Http\Controllers\BookingController;`

- [ ] **Step 4: View**

`resources/views/bookings/index.blade.php`:

```blade
<x-site-layout title="Pesanan saya">
    <div class="wrap grid gap-4 py-6">
        <h1 class="text-2xl">Pesanan saya</h1>
        @forelse ($bookings as $booking)
            <a href="{{ route('bookings.show', $booking) }}" class="panel flex flex-wrap items-center gap-4 transition hover:border-brand">
                <div class="grid aspect-[4/3] w-20 shrink-0 place-items-center rounded-xl bg-brand-soft/60 text-brand"><x-vehicle-icon :vehicle="$booking->vehicle" class="w-3/4" /></div>
                <div class="min-w-0 flex-1">
                    <b>{{ $booking->vehicle->model }}</b> <span class="text-sm text-muted">· {{ $booking->partner->name }}</span>
                    <div class="text-sm text-muted">{{ $booking->code }} · {{ $booking->start_date->translatedFormat('j M') }} – {{ $booking->end_date->translatedFormat('j M Y') }} · {{ rupiah($booking->total) }}</div>
                </div>
                <x-status-chip :status="$booking->status" />
            </a>
        @empty
            <div class="grid justify-items-center gap-2 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <h2 class="text-lg">Belum ada pesanan</h2>
                <p class="text-muted">Cari kendaraan, bandingkan, lalu pesan. Pesananmu akan muncul di sini.</p>
                <a class="btn" href="{{ route('home') }}">Cari kendaraan</a>
            </div>
        @endforelse
    </div>
</x-site-layout>
```

`resources/views/bookings/show.blade.php`:

```blade
@use('App\Enums\BookingStatus')
@php
    $vehicle = $booking->vehicle;
    $partner = $booking->partner;
    $order = [BookingStatus::MenungguKonfirmasi, BookingStatus::Dikonfirmasi, BookingStatus::Berjalan, BookingStatus::Selesai];
    $index = array_search($booking->status, $order, true);
    $ended = $index === false;
    $steps = [
        ['Pembayaran diterima', rupiah($booking->total).' ditahan aman oleh payment gateway ('.$booking->paymentLabel().').'],
        ['Dikonfirmasi rental', $booking->status === BookingStatus::MenungguKonfirmasi
            ? "Menunggu {$partner->name}. Batas jawab {$booking->minutesLeftToConfirm()} menit lagi."
            : 'Kontak dan alamat rental dibuka.'],
        ['Serah terima & sewa berjalan', 'Foto kondisi kendaraan bersama rental. GPS aktif selama sewa.'],
        ['Selesai', 'Dana diteruskan ke rental'.($booking->deposit ? ', deposit '.rupiah($booking->deposit).' kembali ke kamu' : '').'. GPS berhenti melacak.'],
    ];
@endphp
<x-site-layout :title="'Pesanan '.$booking->code">
    <div class="wrap py-6">
        <a href="{{ route('bookings.index') }}" class="link text-sm">← Semua pesanan</a>
        <div class="mt-4 grid gap-7 lg:grid-cols-[minmax(0,1fr)_370px] lg:items-start">
            <div class="panel grid gap-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h1 class="text-xl">Pesanan {{ $booking->code }}</h1>
                    <x-status-chip :status="$booking->status" />
                </div>

                <ol class="grid">
                    @foreach ($steps as $i => [$title, $text])
                        @php
                            $state = $ended ? ($i === 0 ? 'done' : '') : ($i <= $index ? 'done' : ($i === $index + 1 ? 'now' : ''));
                        @endphp
                        <li class="relative grid grid-cols-[28px_1fr] gap-3 pb-5 last:pb-0">
                            @unless ($loop->last)
                                <span @class(['absolute bottom-0 left-[13px] top-7 w-0.5', 'bg-emerald-500' => $state === 'done', 'bg-line' => $state !== 'done'])></span>
                            @endunless
                            <span @class([
                                'z-10 grid h-7 w-7 place-items-center rounded-full text-xs font-bold',
                                'bg-emerald-600 text-white' => $state === 'done',
                                'bg-accent text-amber-950' => $state === 'now',
                                'bg-slate-100 text-muted' => $state === '',
                            ])>{{ $state === 'done' ? '✓' : $i + 1 }}</span>
                            <div><b class="block">{{ $title }}</b><span class="text-sm text-muted">{{ $text }}</span></div>
                        </li>
                    @endforeach
                </ol>

                @switch ($booking->status)
                    @case (BookingStatus::MenungguKonfirmasi)
                        <div class="flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm"><x-icon name="lock" class="mt-0.5 text-amber-700" /> Kontak dan alamat lengkap rental dibuka setelah rental menerima pesanan.</div>
                        <form method="POST" action="{{ route('bookings.action', [$booking, 'batal']) }}" onsubmit="return confirm('Batalkan pesanan ini? Uang kembali 100%.')">
                            @csrf
                            <button class="btn-danger">Batalkan (uang kembali 100%)</button>
                        </form>
                        @break

                    @case (BookingStatus::Dikonfirmasi)
                        <div class="grid gap-1 rounded-xl bg-emerald-50 px-4 py-3 text-sm" x-data="{ copied: false }">
                            <b>Kontak rental sudah dibuka</b>
                            <span>{{ $partner->name }} · {{ $partner->address }}</span>
                            <span class="tabular-nums">WhatsApp/telepon: <b>{{ $partner->phone }}</b>
                                <button type="button" class="btn-ghost btn-sm ml-1" @click="navigator.clipboard.writeText(@js($partner->phone)).then(() => copied = true)" x-text="copied ? 'Tersalin' : 'Salin'">Salin</button>
                            </span>
                        </div>
                        <div x-data="areaMap(@js(['lat' => $partner->lat, 'lng' => $partner->lng, 'exact' => true, 'label' => $partner->name]))">
                            <div x-ref="map" class="h-64 rounded-xl" role="region" aria-label="Lokasi {{ $partner->name }}"></div>
                        </div>
                        <a class="link inline-flex items-center gap-1.5 text-sm" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination={{ $partner->lat }},{{ $partner->lng }}"><x-icon name="ext" /> Petunjuk arah di Google Maps</a>
                        <div class="flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('bookings.action', [$booking, 'serah-terima']) }}">@csrf<button class="btn">Kendaraan sudah saya terima</button></form>
                            <form method="POST" action="{{ route('bookings.action', [$booking, 'batal']) }}" onsubmit="return confirm('Batalkan pesanan ini? Uang kembali {{ $refundIfCancel }}%.')">@csrf<button class="btn-danger">Batalkan (kembali {{ $refundIfCancel }}%)</button></form>
                        </div>
                        @break

                    @case (BookingStatus::Berjalan)
                        <div class="flex gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm"><x-icon name="gps" class="mt-0.5 text-emerald-700" /> <span><b>Pelacakan GPS aktif.</b> Rental bisa melihat posisi kendaraan selama masa sewa untuk keamanan. Pelacakan berhenti otomatis saat kendaraan dikembalikan.</span></div>
                        <p class="text-sm">Kontak rental: <b class="tabular-nums">{{ $partner->phone }}</b> · {{ $partner->address }}</p>
                        <form method="POST" action="{{ route('bookings.action', [$booking, 'kembali']) }}">@csrf<button class="btn">Kendaraan sudah saya kembalikan</button></form>
                        @break

                    @case (BookingStatus::Selesai)
                        <div class="flex gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm"><x-icon name="check" class="mt-0.5 text-emerald-700" /> Sewa selesai.{{ $booking->deposit ? ' Deposit '.rupiah($booking->deposit).' dikembalikan.' : '' }}</div>
                        @if ($booking->rating)
                            <p>Nilaimu: <span class="text-accent">{{ str_repeat('★', $booking->rating) }}</span> {{ $booking->review }}</p>
                        @else
                            <form method="POST" action="{{ route('bookings.action', [$booking, 'nilai']) }}" class="grid gap-3" x-data="{ rating: 0 }">
                                @csrf
                                <span class="text-sm font-semibold">Beri nilai untuk {{ $partner->name }}</span>
                                <div class="flex gap-1" role="radiogroup" aria-label="Nilai">
                                    @for ($n = 1; $n <= 5; $n++)
                                        <label class="cursor-pointer text-3xl leading-none" :class="rating >= {{ $n }} ? 'text-accent' : 'text-slate-300'">
                                            <input type="radio" name="rating" value="{{ $n }}" class="sr-only" x-model.number="rating" required> ★
                                        </label>
                                    @endfor
                                </div>
                                <textarea name="review" rows="2" class="input" placeholder="Ceritakan pengalamanmu (opsional)" maxlength="500"></textarea>
                                <button class="btn w-fit">Kirim ulasan</button>
                            </form>
                        @endif
                        @break

                    @default
                        <div class="flex gap-3 rounded-xl bg-brand-soft px-4 py-3 text-sm"><x-icon name="refund" class="mt-0.5 text-brand" />
                            <span>{{ $booking->status === BookingStatus::Ditolak ? 'Rental tidak bisa melayani tanggal ini.' : ($booking->status === BookingStatus::Kedaluwarsa ? 'Rental tidak menjawab dalam 60 menit.' : 'Pesanan dibatalkan.') }}
                                {{ rupiah($booking->refund_amount) }} ({{ $booking->refund_percent }}%) dikembalikan ke metode pembayaranmu dalam 1×24 jam.</span>
                        </div>
                        <a class="btn w-fit" href="{{ route('home') }}">Cari kendaraan lain</a>
                @endswitch
            </div>

            <aside class="panel grid gap-4 lg:sticky lg:top-24">
                <div class="flex items-center gap-3">
                    <div class="grid aspect-[4/3] w-24 shrink-0 place-items-center rounded-xl bg-brand-soft/60 text-brand"><x-vehicle-icon :vehicle="$vehicle" class="w-3/4" /></div>
                    <div><b>{{ $vehicle->model }}</b><div class="text-sm text-muted">{{ $partner->name }}</div><span class="plate">{{ $vehicle->maskedPlate() }}</span></div>
                </div>
                <dl class="grid gap-1.5 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Penyewa</dt><dd>{{ $booking->user->name }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Ambil</dt><dd>{{ $booking->start_date->translatedFormat('D, j M Y') }}, 09.00</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Kembali</dt><dd>{{ $booking->end_date->translatedFormat('D, j M Y') }}, 09.00</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Serah terima</dt><dd>{{ $booking->deliver ? 'Diantar' : 'Di lokasi rental' }}</dd></div>
                </dl>
                <x-price-summary :q="$booking->asQuote()" total-label="Total dibayar" />
            </aside>
        </div>
    </div>
</x-site-layout>
```

- [ ] **Step 5: Jalankan test, pastikan lolos**

Run: `npm run build && php artisan test --filter=CustomerBookingTest`
Expected: PASS (6 test). Lalu `php artisan test` seluruhnya hijau.

`test_cancel_pending_booking` mencari teks `Rp260.000 (100%) dikembalikan`. Total factory Rp260.000, dan di view jumlah serta persen ada pada satu baris teks. Kalau assertion gagal karena spasi/baris baru di view, gabungkan kalimat refund di view menjadi satu baris tanpa pemisah baris di antara `{{ rupiah(...) }}` dan `({{ ...}}%)`.

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "feat: halaman pesanan pelanggan (timeline, kontak terbuka, batal, serah terima, rating)

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

Lanjut ke `2026-11-26-rodalokal-tahap1-bagian-3.md` (Task 16–22).
