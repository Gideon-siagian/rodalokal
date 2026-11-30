# Rodalokal desain ulang "Lokal & tegas": rencana implementasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mengganti tampilan generik (hijau mint, logo Laravel, kartu bulat berbayang) dengan bahasa visual "Lokal & tegas" sesuai spec `docs/superpowers/specs/2026-11-30-rodalokal-desain-ulang-design.md`, tanpa mengubah logika, data, atau rute.

**Architecture:**
- Hampir semua perubahan ada di lapisan tampilan: token Tailwind, kelas komponen di `resources/css/app.css`, komponen Blade, dan view.
- Token lama (`brand`, `accent`, `shadow-soft`, radius `lg`/`xl`/`2xl`) dipetakan ulang di Task 1, sehingga seluruh situs langsung berganti warna dan bentuk.
- Task berikutnya merombak struktur halaman satu per satu, lalu Task 11 menghapus alias lama.

**Tech Stack:** Laravel 12, Blade, Tailwind 3.4 (+ @tailwindcss/forms), Alpine 3, Leaflet, Vite, PHPUnit, paket npm `@fontsource-variable/plus-jakarta-sans`.

## Aturan untuk setiap pelaksana

- Kerja di `D:\rodalokal`, branch `desain-ulang`.
- **Tulis file hanya dengan tool Write/Edit.** Jangan menulis file lewat Python, PowerShell `Set-Content`, atau `sed -i`, karena ini pernah merusak karakter UTF-8 (×, ±, –, ·, ★, •).
- Setelah selesai, cek setiap file yang diubah:
  ```bash
  iconv -f UTF-8 -t UTF-8 <file> > /dev/null && echo OK
  ```
- Tes:
  ```bash
  cd /d/rodalokal && php artisan test
  ```
  Semua harus lulus. Awal rencana: 199 tes.
- Build aset bila CSS/JS/Tailwind berubah:
  ```bash
  cd /d/rodalokal && npm run build
  ```
- Commit di akhir setiap task. Baris `Co-Authored-By` diambil dari system reminder agen masing-masing.
- **Teks yang diuji tes jangan diubah** kecuali task menyebutnya. Teks yang ditanyakan tes antara lain:
  - "Jawab dalam", "KTP terverifikasi", "Terima pesanan", "Tolak", "Konfirmasi kendaraan kembali";
  - "Menunggu konfirmasi pengembalian", "Kontak rental", "Belum ada yang cocok";
  - label status dari `BookingStatus::label()`.
  - Bila ragu, cari di folder `tests` dulu (grep).
- Jangan mengubah controller, model, rute, atau migrasi. Satu pengecualian: penghapusan kelas `GuestLayout`/`AppLayout` di Task 4.

## Peta file

| File | Tanggung jawab | Task |
|---|---|---|
| `package.json`, `resources/js/app.js` | impor font self-host | 1 |
| `tailwind.config.js` | token warna/radius/bayangan baru + alias lama | 1, 11 |
| `resources/css/app.css` | kelas komponen (`.btn`, `.panel`, `.note`, `.sec`, `.seg`, `.table-plain`, …) + penanda peta | 1 |
| `resources/views/components/logo.blade.php` | logo plat "RODA lokal" | 2 |
| `components/site-layout`, `nav-pill`, `flash`, `status-chip` | kerangka situs pelanggan | 2 |
| `components/mitra-layout` | kerangka panel mitra (header hitam) | 3 |
| `components/auth-layout.blade.php` (baru), `components/demo-accounts.blade.php` (baru) | layout login/daftar dua kolom | 4 |
| `components/primary-button`, `secondary-button`, `danger-button`, `text-input`, `input-label`, `input-error`, `auth-session-status` | komponen Breeze bergaya baru | 4 |
| `auth/*.blade.php` | halaman akun pelanggan (bahasa Indonesia) | 4 |
| `mitra/auth/*.blade.php` | halaman akun mitra | 5 |
| `search/index`, `components/vehicle-card` | beranda/pencarian | 6 |
| `vehicles/show`, `compare/index`, `photo-credits` | detail & bandingkan | 7 |
| `checkout/create`, `bookings/*`, `components/price-summary`, `profile/**` | alur pesan & profil | 8 |
| `mitra/dashboard`, `mitra/partials/order-card`, `mitra/fleet/*` | dashboard & armada mitra | 9 |
| `mitra/tracking/index`, `mitra/chat/index`, `mitra/profile/edit`, `components/location-picker` | halaman mitra lain | 10 |
| `tests/Feature/TampilanTest.php` (baru) | tes tampilan | 2–6, 11 |

---

### Task 1: Fondasi — font, token, kelas komponen

**Files:**
- Modify: `package.json` (lewat npm)
- Modify: `resources/js/app.js`
- Modify: `tailwind.config.js`
- Modify: `resources/css/app.css` (tulis ulang)

- [ ] **Step 1: Pasang font**

Run:
```bash
cd /d/rodalokal && npm install @fontsource-variable/plus-jakarta-sans
```
Expected: paket masuk ke `dependencies` di `package.json`.

- [ ] **Step 2: Impor font di `resources/js/app.js`**

Isi file menjadi:
```js
import '@fontsource-variable/plus-jakarta-sans';
import './bootstrap';
import 'leaflet/dist/leaflet.css';
import Alpine from 'alpinejs';
import { registerMaps } from './maps';

window.Alpine = Alpine;
registerMaps(Alpine);
Alpine.start();
```

- [ ] **Step 3: Tulis ulang `tailwind.config.js`**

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
                sans: ['"Plus Jakarta Sans Variable"', 'Arial', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                paper: '#F6F4EF',
                surface: '#FFFFFF',
                well: '#ECE8DF',
                ink: { DEFAULT: '#121417', 2: '#2A2E33' },
                muted: '#5D636B',
                line: { DEFAULT: '#E3DFD6', 2: '#CFC9BD' },
                plate: { DEFAULT: '#FFC400', ink: '#1A1400', soft: '#FFF4CC' },
                ok: '#0F7A4F',
                warn: '#B45309',
                bad: '#B42318',
                // Alias lama, dihapus di Task 11. Jangan dipakai di kode baru.
                brand: { DEFAULT: '#121417', dark: '#000000', soft: '#ECE8DF' },
                accent: '#FFC400',
            },
            borderRadius: {
                // Semua sudut kartu/panel lama (lg/xl/2xl) jadi 6px.
                lg: '6px',
                xl: '6px',
                '2xl': '6px',
            },
            boxShadow: {
                // Alias lama: bayangan lembut dihapus dari desain.
                soft: 'none',
            },
        },
    },
    plugins: [forms],
};
```

- [ ] **Step 4: Tulis ulang `resources/css/app.css`**

```css
@tailwind base;
@tailwind components;
@tailwind utilities;

[x-cloak] { display: none !important; }

@layer base {
    body { @apply bg-paper font-sans text-ink antialiased; }
    h1, h2, h3 { @apply font-extrabold tracking-tight text-balance; }
    h1 { letter-spacing: -0.03em; }
    :focus-visible { outline: 3px solid #FFC400; outline-offset: 2px; }
}

@layer components {
    .wrap { @apply mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8; }

    /* Tombol */
    .btn { @apply inline-flex h-11 items-center justify-center gap-2 rounded-md bg-ink px-5 text-sm font-bold text-white transition hover:bg-black disabled:cursor-not-allowed disabled:opacity-50; }
    .btn-ghost { @apply inline-flex h-11 items-center justify-center gap-2 rounded-md bg-transparent px-5 text-sm font-bold text-ink shadow-[inset_0_0_0_1.5px_#121417] transition hover:bg-ink hover:text-white; }
    .btn-danger { @apply inline-flex h-11 items-center justify-center gap-2 rounded-md bg-transparent px-5 text-sm font-bold text-bad shadow-[inset_0_0_0_1.5px_#B42318] transition hover:bg-bad hover:text-white; }
    .btn-accent { @apply inline-flex h-11 items-center justify-center gap-2 rounded-md bg-plate px-5 text-sm font-bold text-plate-ink transition hover:brightness-95; }
    .btn-sm { @apply h-[34px] px-3.5 text-[13px]; }
    .link { @apply font-bold text-ink underline decoration-1 underline-offset-[3px] hover:decoration-2; }

    /* Wadah */
    .panel { @apply rounded-md border border-line bg-surface p-5; }
    .note { @apply flex gap-3 rounded-md border border-line border-l-4 border-l-ink bg-surface px-4 py-3 text-sm; }
    .note-ok { @apply border-l-ok; }
    .note-warn { @apply border-l-plate; }
    .note-bad { @apply border-l-bad; }
    .empty { @apply rounded-md border border-dashed border-line-2 bg-surface p-8 text-center text-sm text-muted; }

    /* Label & judul */
    .kicker { @apply text-[11px] font-bold uppercase tracking-[.14em] text-muted; }
    .sec { @apply flex items-center gap-2 text-[13px] font-extrabold uppercase tracking-[.1em] text-ink before:inline-block before:h-2 before:w-2 before:shrink-0 before:rounded-[2px] before:bg-plate before:outline before:outline-[1.5px] before:outline-ink before:content-['']; }
    .mark-plate { background: linear-gradient(transparent 62%, #FFC400 62%, #FFC400 92%, transparent 92%); padding: 0 .06em; -webkit-box-decoration-break: clone; box-decoration-break: clone; }

    /* Penanda kecil */
    .chip { @apply inline-flex items-center gap-1 whitespace-nowrap rounded-[4px] border border-line bg-surface px-2 py-0.5 text-xs font-bold text-ink; }
    .chip-ok { @apply border-transparent bg-ok/10 text-ok; }
    .chip-warn { @apply border-transparent bg-plate-soft text-warn; }
    .chip-bad { @apply border-transparent bg-bad/10 text-bad; }
    .chip-brand { @apply border-transparent bg-well text-ink; }
    .dot-status { @apply inline-flex items-center gap-1.5 whitespace-nowrap text-xs font-bold before:inline-block before:h-2 before:w-2 before:rounded-full before:bg-current before:content-['']; }
    .tag-plate { @apply inline-flex items-center gap-1 whitespace-nowrap rounded-[3px] bg-plate px-1.5 py-0.5 text-[11px] font-extrabold tracking-wide text-plate-ink; }
    .tag-dark { @apply inline-flex items-center gap-1 whitespace-nowrap rounded-[3px] bg-ink px-1.5 py-0.5 text-[11px] font-extrabold tracking-wide text-white; }
    .plate { @apply inline-block whitespace-nowrap rounded-[3px] bg-ink px-1.5 text-[11px] font-extrabold leading-5 tracking-[.12em] text-white shadow-[inset_0_0_0_1px_#121417,inset_0_0_0_2px_#fff]; }
    .count { @apply inline-grid h-[18px] min-w-[18px] place-items-center rounded-full bg-ink px-1.5 text-[11px] font-bold text-white; }
    .count-bad { @apply bg-bad; }

    /* Formulir */
    .field-label { @apply mb-1.5 block text-[13px] font-bold text-ink; }
    .input { @apply w-full rounded-md border-[1.5px] border-line-2 bg-surface px-3.5 py-2.5 text-sm focus:border-ink focus:ring-[3px] focus:ring-plate/60; }
    .tog { @apply inline-flex items-center rounded-md border-[1.5px] border-line-2 bg-surface px-3 py-1.5 text-[13px] font-semibold hover:border-ink; }
    .tog-on { @apply border-ink bg-ink text-white; }
    .seg { @apply inline-flex overflow-hidden rounded-md border-[1.5px] border-ink bg-surface text-[13px] font-bold; }
    .seg > * { @apply px-3.5 py-1.5; }
    .seg-on { @apply bg-ink text-white; }

    /* Tabel */
    .table-plain { @apply w-full border-collapse text-sm; }
    .table-plain th { @apply whitespace-nowrap border-b border-line bg-[#FBFAF7] px-3.5 py-2.5 text-left text-[11px] font-bold uppercase tracking-[.08em] text-muted; }
    .table-plain td { @apply border-b border-line px-3.5 py-3 align-middle; }
    .table-plain tr:last-child td { @apply border-b-0; }

    /* Garis waktu pesanan */
    .step-n { @apply inline-grid h-7 w-7 place-items-center rounded-full bg-well text-sm text-muted; }
    .step-n.is-done { @apply bg-ink text-white; }
}

/* Penanda peta (dipakai dari resources/js/maps.js, di luar @layer agar tidak terbuang saat build) */
.map-icon { background: transparent; border: 0; }
.map-pill { display: inline-block; transform: translate(-50%, -125%); white-space: nowrap; background: #fff; border: 1.5px solid #121417; border-radius: 4px; padding: 2px 8px; font: 800 12px "Plus Jakarta Sans Variable", Arial, sans-serif; color: #121417; cursor: pointer; }
.map-pill.is-active { background: #121417; border-color: #121417; color: #fff; }
.map-letter { display: grid; place-items: center; width: 26px; height: 26px; transform: translate(-50%, -50%); border-radius: 4px; border: 2px solid #fff; background: #121417; color: #FFC400; font: 800 12px "Plus Jakarta Sans Variable", Arial, sans-serif; box-shadow: 0 1px 4px rgba(0,0,0,.3); }
.map-garage { display: grid; place-items: center; width: 24px; height: 24px; transform: translate(-50%, -50%); border-radius: 4px; background: #FFC400; color: #1A1400; border: 2px solid #121417; font: 800 11px "Plus Jakarta Sans Variable", Arial, sans-serif; }
.map-veh { position: relative; display: block; width: 18px; height: 18px; transform: translate(-50%, -50%); border-radius: 999px; border: 3px solid #fff; background: #121417; box-shadow: 0 1px 4px rgba(0,0,0,.35); }
.map-veh b { position: absolute; top: 18px; left: 50%; transform: translateX(-50%); white-space: nowrap; font: 800 11px "Plus Jakarta Sans Variable", Arial, sans-serif; color: #121417; background: rgba(255,255,255,.94); padding: 0 4px; border-radius: 3px; }
.map-veh.is-ready { background: #FFC400; border-color: #121417; }
.map-veh.is-idle { width: 12px; height: 12px; border-width: 2px; background: #8a97a1; }
.map-veh.is-alert { background: #B42318; animation: rl-pulse 1.4s ease-out infinite; }
.map-veh.is-lost { background: #fff; border: 3px dashed #8a97a1; }
@keyframes rl-pulse { from { box-shadow: 0 0 0 0 rgba(180,35,24,.6); } to { box-shadow: 0 0 0 16px rgba(180,35,24,0); } }
@media (prefers-reduced-motion: reduce) { .map-veh.is-alert { animation: none; } }
```

- [ ] **Step 5: Build dan tes**

Run:
```bash
cd /d/rodalokal && npm run build && php artisan test
```
Expected:
- build berhasil tanpa error `@apply`;
- `public/build/assets/` berisi file `plus-jakarta-sans-*.woff2`;
- semua tes lulus.

- [ ] **Step 6: Commit**

```bash
git add package.json package-lock.json resources/js/app.js tailwind.config.js resources/css/app.css
git commit -m "feat(tampilan): fondasi Lokal & tegas — Plus Jakarta Sans, token warna, kelas komponen"
```

---

### Task 2: Logo, kerangka situs pelanggan, navigasi, flash, status

**Files:**
- Modify: `resources/views/components/logo.blade.php`
- Modify: `resources/views/components/site-layout.blade.php`
- Modify: `resources/views/components/nav-pill.blade.php`
- Modify: `resources/views/components/flash.blade.php`
- Modify: `resources/views/components/status-chip.blade.php`
- Create: `tests/Feature/TampilanTest.php`

- [ ] **Step 1: Tulis tes yang gagal — `tests/Feature/TampilanTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TampilanTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_layout_uses_plate_logo_new_nav_and_no_google_fonts(): void
    {
        $city = City::factory()->create();

        $this->get(route('search', $city))
            ->assertOk()
            ->assertSee('data-logo="rodalokal"', false)
            ->assertSee('Untuk rental')
            ->assertDontSee('Mitra rental')
            ->assertDontSee('fonts.googleapis.com');
    }
}
```

- [ ] **Step 2: Jalankan tes, pastikan gagal**

Run:
```bash
cd /d/rodalokal && php artisan test --filter=TampilanTest
```
Expected: FAIL karena `data-logo="rodalokal"` tidak ditemukan.

- [ ] **Step 3: `resources/views/components/logo.blade.php`**

```blade
@props(['inverse' => false])
<span data-logo="rodalokal" {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 text-[17px] font-extrabold tracking-tight']) }}>
    <span aria-hidden="true" @class([
        'inline-flex items-center gap-1.5 rounded-[4px] px-[7px] py-[3px] text-xs font-extrabold tracking-[.14em]',
        'bg-ink text-white shadow-[inset_0_0_0_1.5px_#121417,inset_0_0_0_2.5px_#fff]' => ! $inverse,
        'bg-white text-ink shadow-[inset_0_0_0_1.5px_#fff,inset_0_0_0_2.5px_#121417]' => $inverse,
    ])><span class="h-[5px] w-[5px] rounded-full bg-plate"></span>RODA</span>
    <span aria-hidden="true" @class(['text-white' => $inverse])>lokal</span>
    <span class="sr-only">Rodalokal</span>
</span>
```

- [ ] **Step 4: `resources/views/components/nav-pill.blade.php`**

```blade
@props(['href', 'active' => false, 'variant' => 'site'])
<a href="{{ $href }}" @if ($active) aria-current="page" @endif @class([
    'inline-flex items-center gap-1.5 whitespace-nowrap font-semibold',
    'border-b-2 py-2 sm:py-[21px]' => $variant === 'site',
    'border-ink text-ink' => $variant === 'site' && $active,
    'border-transparent text-ink-2 hover:text-ink' => $variant === 'site' && ! $active,
    'rounded-[4px] px-3 py-2' => $variant === 'mitra',
    'bg-plate text-plate-ink' => $variant === 'mitra' && $active,
    'text-[#C9CCD1] hover:text-white' => $variant === 'mitra' && ! $active,
])>{{ $slot }}</a>
```

- [ ] **Step 5: `resources/views/components/site-layout.blade.php`**

```blade
@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}Rodalokal</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="z-[1100] border-b border-line bg-paper sm:sticky sm:top-0">
        <div class="wrap flex min-h-16 flex-wrap items-center gap-x-8 gap-y-1 py-2 sm:py-0">
            <a href="{{ route('home') }}" class="py-2"><x-logo /></a>
            <nav class="order-last -mx-4 flex w-full gap-6 overflow-x-auto whitespace-nowrap px-4 text-sm sm:order-none sm:mx-0 sm:w-auto sm:px-0" aria-label="Menu utama">
                <x-nav-pill :href="route('home')" :active="request()->routeIs('search', 'vehicles.show', 'checkout.*')">Cari kendaraan</x-nav-pill>
                <x-nav-pill :href="route('compare.index')" :active="request()->routeIs('compare.*')">
                    Bandingkan
                    @if ($compareVehicles->isNotEmpty())<span class="count">{{ $compareVehicles->count() }}</span>@endif
                </x-nav-pill>
                @auth
                    <x-nav-pill :href="route('bookings.index')" :active="request()->routeIs('bookings.*')">Pesanan saya</x-nav-pill>
                @endauth
                <x-nav-pill :href="route('mitra.dashboard')">Untuk rental</x-nav-pill>
            </nav>
            <div class="ml-auto flex items-center gap-3 text-sm">
                @auth
                    <a href="{{ route('profile.edit') }}" @class(['font-semibold hover:underline', 'underline underline-offset-4' => request()->routeIs('profile.*')])>{{ Str::before(auth()->user()->name, ' ') }}</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-ghost btn-sm">Keluar</button></form>
                @else
                    <a class="btn-ghost btn-sm" href="{{ route('login') }}">Masuk</a>
                @endauth
            </div>
        </div>
    </header>

    <x-flash />

    <main>{{ $slot }}</main>

    @if ($compareVehicles->isNotEmpty() && ! request()->routeIs('compare.index'))
        @include('partials.compare-tray', ['items' => $compareVehicles])
    @endif

    <footer class="mt-12 border-t border-line py-6 text-sm text-muted">
        <div class="wrap flex flex-wrap items-center justify-between gap-2">
            <span>Rodalokal · marketplace sewa motor &amp; mobil dari rental lokal. Pembayaran dan pelacakan di versi ini masih simulasi.</span>
            <a class="link" href="{{ route('photo-credits') }}">Kredit foto</a>
        </div>
    </footer>
</body>
</html>
```

- [ ] **Step 6: `resources/views/components/flash.blade.php`**

```blade
@foreach (['success' => 'note-ok', 'info' => '', 'error' => 'note-bad'] as $key => $variant)
    @if (session($key))
        <div class="wrap pt-4">
            <div class="note {{ $variant }} font-semibold" role="{{ $key === 'error' ? 'alert' : 'status' }}">{{ session($key) }}</div>
        </div>
    @endif
@endforeach
```

- [ ] **Step 7: `resources/views/components/status-chip.blade.php`**

```blade
@props(['status'])
@php
    $color = match ($status->chipClass()) {
        'chip-ok' => 'text-ok',
        'chip-warn' => 'text-warn',
        'chip-bad' => 'text-bad',
        default => 'text-ink',
    };
@endphp
<span {{ $attributes->merge(['class' => 'dot-status '.$color]) }}>{{ $status->label() }}</span>
```

- [ ] **Step 8: Cek `partials/compare-tray.blade.php`**

Ganti kelas lama di file ini:

| Lama | Baru |
|---|---|
| `rounded-2xl`, `shadow-soft`, `shadow-lg` | `rounded-md` / tidak pakai bayangan |
| `bg-brand` | `bg-ink` |
| `text-brand` | `text-ink` |
| `bg-brand-soft` | `bg-well` |

Baki tetap mengapung di bawah layar, tapi berlatar `bg-ink text-white` dengan tombol `btn-accent`.

- [ ] **Step 9: Build, jalankan tes**

Run:
```bash
cd /d/rodalokal && npm run build && php artisan test
```
Expected: semua lulus, termasuk `TampilanTest`.

- [ ] **Step 10: Commit**

```bash
git add resources/views/components tests/Feature/TampilanTest.php resources/views/partials/compare-tray.blade.php
git commit -m "feat(tampilan): logo plat, header & navigasi baru, flash dan status bergaya Lokal & tegas"
```

---

### Task 3: Kerangka panel mitra

**Files:**
- Modify: `resources/views/components/mitra-layout.blade.php`
- Modify: `tests/Feature/TampilanTest.php`

- [ ] **Step 1: Tambah tes yang gagal di `TampilanTest`**

```php
    public function test_mitra_layout_has_dark_header_with_partner_name_and_no_google_fonts(): void
    {
        $partner = \App\Models\Partner::factory()->create(['name' => 'Rental Uji Tampilan']);

        $this->actingAs($partner, 'partner')->get('/mitra')
            ->assertOk()
            ->assertSee('data-logo="rodalokal"', false)
            ->assertSee('data-mitra-header', false)
            ->assertSee('Rental Uji Tampilan')
            ->assertDontSee('fonts.googleapis.com');
    }
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run:
```bash
php artisan test --filter=test_mitra_layout
```
Expected: FAIL (`data-mitra-header` tidak ada).

- [ ] **Step 3: Tulis ulang `resources/views/components/mitra-layout.blade.php`**

```blade
@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}Mitra Rodalokal</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header data-mitra-header class="z-[1100] bg-ink text-white sm:sticky sm:top-0">
        <div class="wrap flex min-h-[60px] flex-wrap items-center gap-x-6 gap-y-1 py-2">
            <a href="{{ route('mitra.dashboard') }}" class="flex items-center gap-2 py-1.5">
                <x-logo inverse /> <span class="text-xs font-semibold text-[#9AA0A6]">mitra</span>
            </a>
            <nav class="order-last -mx-4 flex w-full items-center gap-1 overflow-x-auto whitespace-nowrap px-4 pb-1 text-sm sm:order-none sm:mx-0 sm:w-auto sm:px-0 sm:pb-0" aria-label="Menu mitra">
                <x-nav-pill variant="mitra" :href="route('mitra.dashboard')" :active="request()->routeIs('mitra.dashboard')">Pesanan</x-nav-pill>
                <x-nav-pill variant="mitra" :href="route('mitra.vehicles.index')" :active="request()->routeIs('mitra.vehicles.*')">Armada</x-nav-pill>
                <x-nav-pill variant="mitra" :href="route('mitra.chat.index')" :active="request()->routeIs('mitra.chat.*')">Chat</x-nav-pill>
                <x-nav-pill variant="mitra" :href="route('mitra.tracking.index')" :active="request()->routeIs('mitra.tracking.*')">
                    Lacak armada
                    @if ($openAlertCount)<span class="count count-bad">{{ $openAlertCount }}</span>@endif
                </x-nav-pill>
                <x-nav-pill variant="mitra" :href="route('mitra.profile.edit')" :active="request()->routeIs('mitra.profile.*')">Profil</x-nav-pill>
            </nav>
            <div class="ml-auto flex items-center gap-3 text-sm text-[#C9CCD1]">
                <span class="hidden md:inline">{{ auth('partner')->user()?->name }}</span>
                <form method="POST" action="{{ route('mitra.logout') }}">
                    @csrf
                    <button class="font-semibold text-white underline underline-offset-[3px] hover:decoration-2">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <x-flash />

    <main class="wrap py-7">{{ $slot }}</main>
</body>
</html>
```

- [ ] **Step 4: Tes + build**

Run:
```bash
npm run build && php artisan test
```
Expected: semua lulus.

- [ ] **Step 5: Commit**

```bash
git add resources/views/components/mitra-layout.blade.php tests/Feature/TampilanTest.php
git commit -m "feat(tampilan): header panel mitra hitam dengan menu aktif kuning"
```

---

### Task 4: Layout akun dua kolom + halaman akun pelanggan

**Files:**
- Create: `resources/views/components/auth-layout.blade.php`
- Create: `resources/views/components/demo-accounts.blade.php`
- Modify: `resources/views/components/{primary-button,secondary-button,danger-button,text-input,input-label,input-error,auth-session-status}.blade.php`
- Modify: `resources/views/auth/{login,register,forgot-password,reset-password,confirm-password,verify-email}.blade.php`
- Delete: `resources/views/layouts/guest.blade.php`, `resources/views/layouts/app.blade.php`, `resources/views/layouts/navigation.blade.php`, `app/View/Components/GuestLayout.php`, `app/View/Components/AppLayout.php`, `resources/views/components/application-logo.blade.php`, `resources/views/components/{dropdown,dropdown-link,nav-link,responsive-nav-link}.blade.php`
- Modify: `tests/Feature/TampilanTest.php`

- [ ] **Step 1: Tambah tes yang gagal**

```php
    public function test_customer_auth_pages_use_new_layout_in_indonesian_without_laravel_logo(): void
    {
        foreach (['/login' => 'Lupa kata sandi?', '/register' => 'Ulangi kata sandi', '/forgot-password' => 'Kirim tautan reset'] as $url => $text) {
            $this->get($url)
                ->assertOk()
                ->assertSee('data-logo="rodalokal"', false)
                ->assertSee('data-auth-layout', false)
                ->assertSee($text)
                ->assertDontSee('viewBox="0 0 316 316"', false)
                ->assertDontSee('fonts.googleapis.com');
        }
    }

    public function test_demo_accounts_only_shown_in_local_environment(): void
    {
        $this->get('/login')->assertDontSee('pelanggan@rodalokal.test');

        $this->app['env'] = 'local';
        $this->get('/login')->assertSee('pelanggan@rodalokal.test');
    }
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run:
```bash
php artisan test --filter=TampilanTest
```
Expected: dua tes baru FAIL.

- [ ] **Step 3: Buat `resources/views/components/auth-layout.blade.php`**

```blade
@props(['title', 'photo' => 'honda-adv-160', 'heading', 'note' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Rodalokal</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div data-auth-layout class="min-h-screen lg:grid lg:grid-cols-2 lg:items-start">
        <div class="relative h-40 overflow-hidden bg-ink lg:sticky lg:top-0 lg:h-screen">
            <img src="{{ asset('images/kendaraan/'.$photo.'.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/25 to-black/10"></div>
            <a href="{{ route('home') }}" class="absolute left-5 top-5 lg:left-8 lg:top-7"><x-logo inverse /></a>
            <div class="absolute inset-x-5 bottom-4 max-w-md text-white lg:inset-x-8 lg:bottom-9">
                <p class="text-lg font-extrabold tracking-tight lg:text-[26px] lg:leading-tight">{{ $heading }}</p>
                @if ($note)<p class="mt-2 hidden text-[15px] leading-relaxed text-white/85 lg:block">{{ $note }}</p>@endif
            </div>
        </div>
        <main class="flex justify-center px-5 py-10 sm:px-10 lg:min-h-screen lg:items-center lg:px-16 lg:py-14">
            <div class="w-full max-w-md">{{ $slot }}</div>
        </main>
    </div>
</body>
</html>
```

- [ ] **Step 4: Buat `resources/views/components/demo-accounts.blade.php`**

```blade
@props(['role' => 'pelanggan'])
@if (app()->isLocal())
    <p class="mt-4 rounded-md border border-dashed border-line-2 bg-surface px-3 py-2.5 text-xs text-ink-2">
        Akun demo: <b>{{ $role === 'mitra' ? 'mitra@rodalokal.test' : 'pelanggan@rodalokal.test' }}</b> / <b>password</b>
    </p>
@endif
```

- [ ] **Step 5: Tata ulang komponen Breeze**

`components/primary-button.blade.php`:
```blade
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn']) }}>{{ $slot }}</button>
```
`components/secondary-button.blade.php`:
```blade
<button {{ $attributes->merge(['type' => 'button', 'class' => 'btn-ghost']) }}>{{ $slot }}</button>
```
`components/danger-button.blade.php`:
```blade
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn bg-bad hover:bg-red-800']) }}>{{ $slot }}</button>
```
`components/text-input.blade.php`:
```blade
@props(['disabled' => false])
<input @disabled($disabled) {{ $attributes->merge(['class' => 'input']) }}>
```
`components/input-label.blade.php`:
```blade
@props(['value'])
<label {{ $attributes->merge(['class' => 'field-label']) }}>{{ $value ?? $slot }}</label>
```
`components/input-error.blade.php`:
```blade
@props(['messages'])
@if ($messages)
    <ul {{ $attributes->merge(['class' => 'space-y-1 text-sm font-semibold text-bad']) }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
```
`components/auth-session-status.blade.php`:
```blade
@props(['status'])
@if ($status)
    <div {{ $attributes->merge(['class' => 'note note-ok font-semibold']) }}>{{ $status }}</div>
@endif
```

- [ ] **Step 6: `resources/views/auth/login.blade.php`**

```blade
<x-auth-layout title="Masuk" photo="honda-adv-160" heading="Kendaraan dari rental di sekitarmu." note="Masuk untuk memesan, melihat status pesanan, dan mengobrol dengan rental.">
    <p class="kicker">Akun pelanggan</p>
    <h1 class="mt-2 text-[34px] leading-tight">Masuk</h1>
    <p class="mt-1 text-muted">Pakai email yang kamu daftarkan.</p>

    <x-auth-session-status class="mt-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-7 grid gap-4">
        @csrf
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div class="flex items-center justify-between gap-3 text-sm">
            <label for="remember_me" class="inline-flex items-center gap-2">
                <input id="remember_me" type="checkbox" name="remember" class="rounded-[3px] border-line-2 text-ink focus:ring-plate"> Ingat saya
            </label>
            @if (Route::has('password.request'))
                <a class="link" href="{{ route('password.request') }}">Lupa kata sandi?</a>
            @endif
        </div>
        <x-primary-button class="h-12 w-full">Masuk</x-primary-button>
    </form>

    <p class="mt-7 border-t border-line pt-5 text-sm text-muted">
        Belum punya akun? <a class="link" href="{{ route('register') }}">Daftar gratis</a> ·
        Pemilik rental? <a class="link" href="{{ route('mitra.login') }}">Masuk panel mitra</a>
    </p>
    <x-demo-accounts role="pelanggan" />
</x-auth-layout>
```

- [ ] **Step 7: `resources/views/auth/register.blade.php`**

```blade
<x-auth-layout title="Daftar" photo="honda-scoopy" heading="Sewa dari rental lokal, bayar di satu tempat." note="Uangmu ditahan sampai sewa selesai, dan kontak rental terbuka setelah pesanan dikonfirmasi.">
    <p class="kicker">Akun pelanggan</p>
    <h1 class="mt-2 text-[34px] leading-tight">Daftar</h1>
    <p class="mt-1 text-muted">Gratis. Verifikasi KTP dilakukan saat pertama kali memesan.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-7 grid gap-4">
        @csrf
        <div>
            <x-input-label for="name" value="Nama lengkap" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Kata sandi (min. 8 karakter)" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" value="Ulangi kata sandi" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>
        <x-primary-button class="h-12 w-full">Daftar</x-primary-button>
    </form>

    <p class="mt-7 border-t border-line pt-5 text-sm text-muted">Sudah punya akun? <a class="link" href="{{ route('login') }}">Masuk</a></p>
</x-auth-layout>
```

- [ ] **Step 8: `resources/views/auth/forgot-password.blade.php`**

```blade
<x-auth-layout title="Lupa kata sandi" photo="honda-vario-125" heading="Tenang, akunmu aman." note="Tautan untuk membuat kata sandi baru hanya dikirim ke email yang terdaftar.">
    <p class="kicker">Akun pelanggan</p>
    <h1 class="mt-2 text-[34px] leading-tight">Lupa kata sandi</h1>
    <p class="mt-1 text-muted">Masukkan email akunmu. Kami kirim tautan untuk membuat kata sandi baru.</p>

    <x-auth-session-status class="mt-5" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-7 grid gap-4">
        @csrf
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <x-primary-button class="h-12 w-full">Kirim tautan reset</x-primary-button>
    </form>

    <p class="mt-7 border-t border-line pt-5 text-sm text-muted"><a class="link" href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
</x-auth-layout>
```

- [ ] **Step 9: `resources/views/auth/reset-password.blade.php`**

```blade
<x-auth-layout title="Kata sandi baru" photo="honda-vario-125" heading="Satu langkah lagi." note="Buat kata sandi baru, lalu masuk seperti biasa.">
    <p class="kicker">Akun pelanggan</p>
    <h1 class="mt-2 text-[34px] leading-tight">Buat kata sandi baru</h1>

    <form method="POST" action="{{ route('password.store') }}" class="mt-7 grid gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Kata sandi baru" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" value="Ulangi kata sandi" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>
        <x-primary-button class="h-12 w-full">Simpan kata sandi</x-primary-button>
    </form>
</x-auth-layout>
```

- [ ] **Step 10: `resources/views/auth/confirm-password.blade.php`**

```blade
<x-auth-layout title="Konfirmasi kata sandi" photo="honda-vario-125" heading="Area aman.">
    <p class="kicker">Akun pelanggan</p>
    <h1 class="mt-2 text-[34px] leading-tight">Konfirmasi kata sandi</h1>
    <p class="mt-1 text-muted">Masukkan kata sandimu untuk melanjutkan.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-7 grid gap-4">
        @csrf
        <div>
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <x-primary-button class="h-12 w-full">Konfirmasi</x-primary-button>
    </form>
</x-auth-layout>
```

- [ ] **Step 11: `resources/views/auth/verify-email.blade.php`**

```blade
<x-auth-layout title="Verifikasi email" photo="honda-vario-125" heading="Cek kotak masukmu.">
    <p class="kicker">Akun pelanggan</p>
    <h1 class="mt-2 text-[34px] leading-tight">Verifikasi email</h1>
    <p class="mt-1 text-muted">Terima kasih sudah mendaftar. Klik tautan yang kami kirim ke emailmu untuk memverifikasi akun. Belum menerima? Kami bisa kirim ulang.</p>

    @if (session('status') == 'verification-link-sent')
        <div class="note note-ok mt-5 font-semibold">Tautan verifikasi baru sudah dikirim ke emailmu.</div>
    @endif

    <div class="mt-7 flex flex-wrap items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>Kirim ulang email verifikasi</x-primary-button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="link text-sm">Keluar</button>
        </form>
    </div>
</x-auth-layout>
```

- [ ] **Step 12: Hapus layout dan komponen Breeze yang tak terpakai**

Pastikan dulu tidak ada pemakaian:
```bash
cd /d/rodalokal && grep -rn "x-guest-layout\|x-app-layout\|layouts.guest\|layouts.app\|layouts.navigation\|x-application-logo\|x-dropdown\|x-nav-link\|x-responsive-nav-link" resources app
```
Expected: hanya `mitra/auth/*.blade.php` (masih `x-guest-layout`; diganti di Task 5) dan file yang akan dihapus.

Hapus sekarang:
- `layouts/app.blade.php`
- `layouts/navigation.blade.php`
- `app/View/Components/AppLayout.php`
- `components/application-logo.blade.php`
- `components/dropdown.blade.php`
- `components/dropdown-link.blade.php`
- `components/nav-link.blade.php`
- `components/responsive-nav-link.blade.php`

`layouts/guest.blade.php` dan `GuestLayout.php` dihapus di Task 5, setelah halaman mitra pindah.

```bash
git rm resources/views/layouts/app.blade.php resources/views/layouts/navigation.blade.php app/View/Components/AppLayout.php resources/views/components/application-logo.blade.php resources/views/components/dropdown.blade.php resources/views/components/dropdown-link.blade.php resources/views/components/nav-link.blade.php resources/views/components/responsive-nav-link.blade.php
```

`layouts/guest.blade.php` masih memanggil `x-application-logo`. Supaya halaman mitra tetap jalan sampai Task 5, ganti baris itu dengan `<x-logo />`.

- [ ] **Step 13: Tes + build**

Run:
```bash
npm run build && php artisan test
```
Expected: semua lulus, termasuk tes Breeze di `tests/Feature/Auth`. Bila tes Breeze gagal karena teks bahasa Inggris (mis. mencari "Log in"), sesuaikan teks yang dicari di tes ke teks Indonesia yang baru.

- [ ] **Step 14: Commit**

```bash
git add -A resources app tests
git commit -m "feat(tampilan): layout akun dua kolom berfoto, halaman akun pelanggan berbahasa Indonesia, buang sisa Breeze"
```

---

### Task 5: Halaman akun mitra

**Files:**
- Modify: `resources/views/mitra/auth/login.blade.php`
- Modify: `resources/views/mitra/auth/register.blade.php`
- Delete: `resources/views/layouts/guest.blade.php`, `app/View/Components/GuestLayout.php`
- Modify: `tests/Feature/TampilanTest.php`

- [ ] **Step 1: Tes yang gagal**

```php
    public function test_mitra_auth_pages_use_auth_layout(): void
    {
        foreach (['/mitra/login' => 'Panel mitra rental', '/mitra/register' => 'Titik lokasi rental'] as $url => $text) {
            $this->get($url)->assertOk()->assertSee('data-auth-layout', false)->assertSee($text);
        }

        $this->app['env'] = 'local';
        $this->get('/mitra/login')->assertSee('mitra@rodalokal.test');
    }
```

Run:
```bash
php artisan test --filter=test_mitra_auth_pages
```
Expected: FAIL.

- [ ] **Step 2: `resources/views/mitra/auth/login.blade.php`**

```blade
<x-auth-layout title="Masuk mitra" photo="toyota-innova-reborn" heading="Panel untuk rental lokal." note="Terima pesanan, atur armada, dan pantau posisi kendaraan yang sedang disewa.">
    <p class="kicker">Panel mitra rental</p>
    <h1 class="mt-2 text-[34px] leading-tight">Masuk sebagai mitra rental</h1>
    <p class="mt-1 text-muted">Kelola pesanan, armada, dan pelacakan kendaraanmu.</p>

    <form method="POST" action="{{ route('mitra.login') }}" class="mt-7 grid gap-4">
        @csrf
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
        </div>
        <label for="remember" class="inline-flex items-center gap-2 text-sm">
            <input id="remember" type="checkbox" name="remember" class="rounded-[3px] border-line-2 text-ink focus:ring-plate"> Ingat saya
        </label>
        <x-primary-button class="h-12 w-full">Masuk</x-primary-button>
    </form>

    <p class="mt-7 border-t border-line pt-5 text-sm text-muted">
        Belum jadi mitra? <a class="link" href="{{ route('mitra.register') }}">Daftar</a> ·
        Mau menyewa? <a class="link" href="{{ route('login') }}">Masuk sebagai pelanggan</a>
    </p>
    <x-demo-accounts role="mitra" />
</x-auth-layout>
```

Cek dulu dengan grep di `tests/Feature/MitraAuthTest.php`. Bila tes mencari "Belum jadi mitra? Daftar" sebagai satu teks utuh, pertahankan teks itu persis dalam satu tautan.

- [ ] **Step 3: `resources/views/mitra/auth/register.blade.php`**

```blade
<x-auth-layout title="Daftar mitra" photo="toyota-avanza" heading="Armadamu tampil di depan penyewa." :note="'Komisi '.(int) round(config('rodalokal.commission_rate') * 100).'% dari nilai sewa, hanya saat ada pesanan. Tanpa biaya bulanan.'">
    <p class="kicker">Panel mitra rental</p>
    <h1 class="mt-2 text-[34px] leading-tight">Daftar mitra rental</h1>
    <p class="mt-1 text-muted">Komisi {{ (int) round(config('rodalokal.commission_rate') * 100) }}% dari nilai sewa, hanya saat ada pesanan.</p>

    <form method="POST" action="{{ route('mitra.register') }}" class="mt-7 grid gap-4">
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
                <x-text-input :id="$field" :type="$type" :name="$field" :value="old($field)" required :autocomplete="$auto" />
                <x-input-error :messages="$errors->get($field)" class="mt-2" />
            </div>
        @endforeach
        <div x-data="{ centers: @js($cities->mapWithKeys(fn ($c) => [$c->id => ['lat' => $c->center_lat, 'lng' => $c->center_lng]])) }">
            <x-input-label for="city_id" value="Kota" />
            <select id="city_id" name="city_id" class="input" required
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
        <x-primary-button class="h-12 w-full">Daftar</x-primary-button>
    </form>

    <p class="mt-7 border-t border-line pt-5 text-sm text-muted">Sudah terdaftar? <a class="link" href="{{ route('mitra.login') }}">Masuk</a></p>
</x-auth-layout>
```

Catatan: prop `note` sengaja memakai binding `:note`, karena `{{ }}` di dalam atribut komponen Blade tidak dievaluasi sebagai nilai prop.

- [ ] **Step 4: Rapikan `components/location-picker.blade.php`**

Ganti kelas lama (`rounded-xl`, `shadow-soft`, `text-brand`, `bg-brand-soft`) dengan `rounded-md`, `text-ink`, dan `bg-well`. Tombol "Pakai lokasi saya" memakai `btn-ghost btn-sm`. Teks dan atribut Alpine tetap.

- [ ] **Step 5: Hapus layout tamu lama**

```bash
grep -rn "x-guest-layout\|GuestLayout\|layouts.guest" resources app tests
```
Expected: tidak ada hasil selain file yang akan dihapus.

```bash
git rm resources/views/layouts/guest.blade.php app/View/Components/GuestLayout.php
```

- [ ] **Step 6: Tes + build, lalu commit**

```bash
npm run build && php artisan test
git add -A resources app tests
git commit -m "feat(tampilan): halaman masuk/daftar mitra memakai layout akun berfoto"
```

---

### Task 6: Beranda/pencarian dan kartu kendaraan

**Files:**
- Modify: `resources/views/search/index.blade.php`
- Modify: `resources/views/components/vehicle-card.blade.php`
- Modify: `tests/Feature/TampilanTest.php`

- [ ] **Step 1: Tes yang gagal**

```php
    public function test_search_hero_shows_city_vehicle_photo_and_numbered_promises(): void
    {
        $vehicle = \App\Models\Vehicle::factory()->create([
            'model' => 'Honda Scoopy', 'photo_path' => 'images/kendaraan/honda-scoopy.jpg', 'with_driver' => false,
        ]);

        $this->get(route('search', $vehicle->city))
            ->assertOk()
            ->assertSee('rental lokal.')
            ->assertSee('data-hero-photo', false)
            ->assertSee('Rental terverifikasi')
            ->assertSee('Bayar ditahan dulu')
            ->assertDontSee('Tanpa titip KTP fisik');
    }

    public function test_vehicle_card_marks_driver_and_full_with_plate_tags(): void
    {
        $car = \App\Models\Vehicle::factory()->mobil(withDriver: true)->create(['model' => 'Toyota Innova']);

        $this->get(route('search', $car->city).'?jenis=mobil')
            ->assertOk()
            ->assertSee('+ SOPIR');
    }
```

Run:
```bash
php artisan test --filter=TampilanTest
```
Expected: dua tes baru FAIL.

- [ ] **Step 2: Tulis ulang `resources/views/components/vehicle-card.blade.php`**

```blade
@props(['vehicle', 'days'])
@php
    $partner = $vehicle->partner;
    $inCompare = in_array($vehicle->id, $compareIds ?? [], true);
    $specs = array_filter([
        $vehicle->transmission,
        $vehicle->capacity_label,
        $vehicle->deposit === 0 ? 'Tanpa deposit' : 'Deposit '.rupiah($vehicle->deposit),
        $vehicle->delivery_fee === 0 ? 'Gratis antar' : ($vehicle->delivery_fee ? 'Bisa diantar' : null),
    ]);
@endphp
<article id="kendaraan-{{ $vehicle->id }}"
    class="relative flex scroll-mt-24 flex-col overflow-hidden rounded-md border border-line bg-surface transition hover:border-ink {{ $vehicle->bookable ? '' : 'opacity-70' }}"
    :class="selected === {{ $vehicle->partner_id }} && 'border-ink ring-2 ring-ink'">
    <div class="relative grid aspect-[4/3] place-items-center overflow-hidden bg-well text-ink">
        <x-vehicle-photo :vehicle="$vehicle" icon-class="w-1/2" />
        <span class="plate absolute bottom-2.5 left-2.5">{{ $vehicle->maskedPlate() }}</span>
        <span class="absolute right-2.5 top-2.5 flex flex-wrap justify-end gap-1.5">
            @unless ($vehicle->bookable)<span class="tag-dark">PENUH</span>@endunless
            @if ($vehicle->with_driver)<span class="tag-plate">+ SOPIR</span>@endif
        </span>
    </div>
    <div class="flex flex-1 flex-col gap-1.5 p-3.5">
        <div class="flex items-baseline justify-between gap-2">
            <a href="{{ route('vehicles.show', $vehicle) }}" class="font-extrabold tracking-tight after:absolute after:inset-0 after:content-['']">{{ $vehicle->model }}</a>
            <span class="text-[13px] text-muted">{{ $vehicle->year }}</span>
        </div>
        <p class="text-[13px] leading-relaxed text-muted">
            <b class="font-bold text-ink">{{ $partner->name }}</b> · ★ {{ $partner->ratingLabel() }} ({{ $partner->trips_count }})<br>
            {{ km($vehicle->distance_km) }} dari {{ $vehicle->city->center_label }} · {{ implode(' · ', $specs) }}
        </p>
        <div class="mt-auto flex items-baseline justify-between gap-2 border-t border-line pt-2.5">
            <span class="whitespace-nowrap"><b class="text-lg tracking-tight tabular-nums">{{ rupiah($vehicle->price_per_day) }}</b><span class="text-xs text-muted"> /hari</span></span>
            <span class="whitespace-nowrap text-xs tabular-nums text-muted">{{ $days }} hari {{ rupiah($vehicle->price_per_day * $days) }}</span>
        </div>
        <form method="POST" action="{{ route($inCompare ? 'compare.remove' : 'compare.add', $vehicle) }}" class="relative z-10 w-fit">
            @csrf
            @if ($inCompare) @method('DELETE') @endif
            <button class="-ml-1 inline-flex items-center gap-2 rounded-[4px] px-1 py-1 text-xs font-bold hover:bg-well" aria-pressed="{{ $inCompare ? 'true' : 'false' }}">
                <span @class(['grid h-4 w-4 place-items-center rounded-[3px] border-[1.5px]', 'border-ink bg-ink text-white' => $inCompare, 'border-line-2 bg-surface' => ! $inCompare])>
                    @if ($inCompare)<x-icon name="check" class="h-3 w-3" />@endif
                </span>
                Bandingkan
            </button>
        </form>
    </div>
</article>
```

Sebelum menghapus "Lihat detail →" dan chip `rentLabel()`, cek:
```bash
grep -rn "Lihat detail\|rentLabel" tests resources/views
```
Bila ada tes yang mencarinya di halaman pencarian, pertahankan elemen itu.

- [ ] **Step 3: Ganti bagian hero di `resources/views/search/index.blade.php`**

Seluruh `<section class="bg-brand-soft">…</section>` (baris 2–37) diganti dengan:

```blade
    @php($heroVehicle = $vehicles->first(fn ($v) => $v->photo_path))
    <section class="border-b border-line">
        <div class="wrap grid gap-7 pb-8 pt-8 lg:grid-cols-[1.05fr_.95fr] lg:items-end lg:gap-x-12 lg:pt-12">
            <div>
                <p class="kicker">
                    @foreach ($cities as $c)
                        <a href="{{ route('search', $c) }}" @class(['hover:text-ink', 'text-ink' => $c->is($city)])>{{ $c->name }}</a>@unless ($loop->last) · @endunless
                    @endforeach
                </p>
                <h1 class="mt-3 text-4xl leading-[1.03] sm:text-5xl lg:text-[56px]">Sewa motor &amp; mobil langsung dari <span class="mark-plate">rental lokal.</span></h1>
                <p class="mt-4 max-w-xl text-[17px] leading-relaxed text-ink-2">Lihat letak rentalnya di peta, bandingkan harga dan syaratnya, lalu bayar lewat Rodalokal. Uangmu baru diteruskan ke rental setelah sewa selesai.</p>
            </div>
            @if ($heroVehicle)
                <figure data-hero-photo class="relative hidden aspect-[4/3] overflow-hidden rounded-md bg-well lg:block">
                    <img src="{{ $heroVehicle->photoUrl() }}" alt="Foto {{ $heroVehicle->model }}" class="h-full w-full object-cover">
                    <figcaption class="absolute bottom-3 left-3 rounded-[4px] bg-surface px-2.5 py-2 text-xs leading-snug">
                        <b class="block text-[13px]">{{ $heroVehicle->model }} {{ $heroVehicle->year }}</b>
                        {{ $heroVehicle->partner->name }} · {{ rupiah($heroVehicle->price_per_day) }}/hari
                    </figcaption>
                </figure>
            @endif

            <form method="GET" action="{{ route('search.go') }}" class="grid overflow-hidden rounded-md border-[1.5px] border-ink bg-surface sm:grid-cols-2 lg:col-span-2 lg:grid-cols-[1.3fr_1fr_1fr_auto]">
                <label class="border-b border-line px-4 py-2.5 focus-within:bg-plate-soft sm:col-span-2 lg:col-span-1 lg:border-b-0 lg:border-r">
                    <span class="kicker block">Kota</span>
                    <select name="kota" class="mt-0.5 w-full border-0 bg-transparent p-0 pr-8 text-[15px] font-semibold focus:ring-0">
                        @foreach ($cities as $c)
                            <option value="{{ $c->slug }}" @selected($c->is($city))>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="border-b border-line px-4 py-2.5 focus-within:bg-plate-soft sm:border-r lg:border-b-0">
                    <span class="kicker block">Ambil</span>
                    <input type="date" name="mulai" value="{{ $filters->start->toDateString() }}" min="{{ today()->toDateString() }}" class="mt-0.5 w-full border-0 bg-transparent p-0 text-[15px] font-semibold focus:ring-0">
                </label>
                <label class="border-b border-line px-4 py-2.5 focus-within:bg-plate-soft lg:border-b-0 lg:border-r">
                    <span class="kicker block">Kembali</span>
                    <input type="date" name="selesai" value="{{ $filters->end->toDateString() }}" min="{{ $filters->start->copy()->addDay()->toDateString() }}" class="mt-0.5 w-full border-0 bg-transparent p-0 text-[15px] font-semibold focus:ring-0">
                </label>
                @foreach ($filters->persistentExceptDates() as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <button class="btn h-auto min-h-12 rounded-none px-7 text-[15px] sm:col-span-2 lg:col-span-1">Cari kendaraan</button>
            </form>

            <ol class="grid gap-x-8 gap-y-3 border-t border-line pt-5 text-sm text-ink-2 sm:grid-cols-3 lg:col-span-2">
                @foreach ([
                    ['Rental terverifikasi', 'Izin usaha dan armadanya dicek sebelum tampil.'],
                    ['Bayar ditahan dulu', 'Dana diteruskan ke rental setelah kendaraan kembali.'],
                    ['Batal, uang kembali', '100% jika rental menolak atau tidak menjawab.'],
                ] as $i => [$title, $text])
                    <li><b class="block text-[13px] text-ink"><span class="mr-1.5 text-xs font-extrabold text-muted">0{{ $i + 1 }}</span>{{ $title }}</b>{{ $text }}</li>
                @endforeach
            </ol>
        </div>
    </section>
```

- [ ] **Step 4: Ganti baris alat di `search/index.blade.php`**

Ganti `<div class="flex flex-wrap items-center gap-2 pb-2 pt-5">…</div>` (blok segmen jenis sampai tombol Daftar/Peta) dengan:

```blade
        <div class="flex flex-wrap items-center gap-2 pb-2 pt-6">
            <div class="seg">
                @foreach (['semua' => 'Semua', 'motor' => 'Motor', 'mobil' => 'Mobil'] as $value => $label)
                    <a href="{{ $filters->url($city, ['jenis' => $value]) }}" @if ($filters->type === $value) aria-current="true" @endif @class(['seg-on' => $filters->type === $value])>{{ $label }}</a>
                @endforeach
            </div>
            <a href="{{ $filters->url($city, ['antar' => $filters->antar ? null : 1]) }}" @if ($filters->antar) aria-current="true" @endif @class(['tog', 'tog-on' => $filters->antar])>Bisa diantar</a>
            <a href="{{ $filters->url($city, ['tanpa_deposit' => $filters->tanpaDeposit ? null : 1]) }}" @if ($filters->tanpaDeposit) aria-current="true" @endif @class(['tog', 'tog-on' => $filters->tanpaDeposit])>Tanpa deposit</a>
            <a href="{{ $filters->url($city, ['sopir' => $filters->sopir === 'lepas' ? null : 'lepas']) }}" @if ($filters->sopir === 'lepas') aria-current="true" @endif @class(['tog', 'tog-on' => $filters->sopir === 'lepas'])>Lepas kunci</a>
            <a href="{{ $filters->url($city, ['sopir' => $filters->sopir === 'sopir' ? null : 'sopir']) }}" @if ($filters->sopir === 'sopir') aria-current="true" @endif @class(['tog', 'tog-on' => $filters->sopir === 'sopir'])>Dengan sopir</a>
            <form method="GET" action="{{ route('search', $city) }}" class="ml-auto">
                @foreach (Arr::except($filters->query(), ['urut']) as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <select name="urut" class="input w-auto py-1.5 font-semibold" onchange="this.form.submit()" aria-label="Urutkan">
                    @foreach (['rekomendasi' => 'Urutkan: Rekomendasi', 'termurah' => 'Harga termurah', 'terdekat' => 'Terdekat dari '.$city->center_label, 'rating' => 'Rating tertinggi'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters->urut === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn-ghost btn-sm">Urutkan</button></noscript>
            </form>
            <div class="seg lg:hidden" role="group" aria-label="Tampilan">
                <button type="button" :class="view === 'list' && 'seg-on'" @click="view = 'list'">Daftar</button>
                <button type="button" :class="view === 'map' && 'seg-on'" @click="view = 'map'; $dispatch('map-shown')">Peta</button>
            </div>
        </div>
```

- [ ] **Step 5: Rapikan sisa `search/index.blade.php`**

- Judul jumlah: `<h2 class="text-[22px]">`.
- Keadaan kosong: `grid justify-items-center gap-2 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center` → `empty grid justify-items-center gap-2 p-10`.
- Kisi kartu: `grid gap-4 sm:grid-cols-2 xl:grid-cols-3` → `grid gap-5 sm:grid-cols-2 xl:grid-cols-3`.
- Kotak peta: `rounded-2xl border border-line bg-white p-2 shadow-soft` → `rounded-md border border-line bg-surface p-2`. Peta: `h-[420px] rounded-xl` → `h-[460px] rounded-[4px]`.
- Hapus seluruh `<section … aria-label="Cara kerja">…</section>` di bagian bawah. Isinya sudah diganti tiga poin bernomor di hero. Pastikan dulu tidak ada tes yang mencari "Cari & bandingkan" / "Ambil & jalan" (grep `tests`).

- [ ] **Step 6: Tes + build + commit**

```bash
npm run build && php artisan test
git add resources/views/search/index.blade.php resources/views/components/vehicle-card.blade.php tests/Feature/TampilanTest.php
git commit -m "feat(tampilan): beranda dengan hero berfoto, bilah cari tegas, kartu kendaraan bergaya plat"
```

---

### Task 7: Detail kendaraan, bandingkan, kredit foto

**Files:**
- Modify: `resources/views/vehicles/show.blade.php`
- Modify: `resources/views/compare/index.blade.php`
- Modify: `resources/views/photo-credits.blade.php`

Tidak ada logika baru. Tes yang ada (`VehiclePageTest`, `CompareTest`, `VehiclePhotoTest`) menjaga perilaku.

- [ ] **Step 1: Bagian atas `vehicles/show.blade.php`**

Ganti blok foto, judul, dan `<dl>` spesifikasi (dari `<div class="relative grid aspect-[21/9]` sampai penutup `</dl>`) dengan:

```blade
                <div class="relative grid aspect-[16/9] place-items-center overflow-hidden rounded-md bg-well text-ink sm:aspect-[21/9]">
                    <x-vehicle-photo :vehicle="$vehicle" icon-class="w-1/3" />
                    <span class="plate absolute bottom-3 left-3">{{ $vehicle->maskedPlate() }}</span>
                    <span class="absolute right-3 top-3 flex flex-wrap justify-end gap-1.5">
                        @if ($booked)<span class="tag-dark">Penuh di tanggal ini</span>@endif
                        @if ($vehicle->with_driver)<span class="tag-plate">+ SOPIR</span>@endif
                        <span class="tag-dark"><x-icon name="gps" class="h-3 w-3" /> GPS aktif</span>
                    </span>
                </div>

                <div class="grid gap-1.5">
                    <h1 class="text-3xl sm:text-4xl">{{ $vehicle->model }} <span class="font-semibold text-muted">{{ $vehicle->year }}</span></h1>
                    <p class="text-sm text-muted">
                        <b class="text-ink">{{ $partner->name }}</b> · ★ <b class="text-ink">{{ $partner->ratingLabel() }}</b> ({{ $partner->trips_count }} sewa) · membalas {{ $partner->response_label }}
                    </p>
                </div>

                <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-md border border-line bg-line sm:grid-cols-4">
                    @foreach ([
                        'Jenis sewa' => $vehicle->rentLabel(),
                        'Transmisi · kapasitas' => $vehicle->transmission.' · '.$vehicle->capacity_label,
                        'Deposit' => $vehicle->deposit ? rupiah($vehicle->deposit) : 'Tanpa deposit',
                        'Antar-jemput' => $vehicle->deliveryLabel(),
                    ] as $term => $value)
                        <div class="bg-surface px-4 py-3">
                            <dt class="kicker">{{ $term }}</dt>
                            <dd class="mt-0.5 font-bold">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
```

- [ ] **Step 2: Sisa `vehicles/show.blade.php`**

Terapkan pemetaan berikut di seluruh file:

| Lama | Baru |
|---|---|
| `rounded-2xl` / `rounded-xl` pada kotak | `rounded-md` |
| `bg-slate-100` (kotak info) | `bg-well` |
| `bg-emerald-50 … text-sm` (kotak info) | `note note-ok` |
| `bg-amber-50 …` (kotak info) | `note note-warn` |
| `bg-brand-soft …` (kotak info) | `note` |
| `text-brand`, `text-emerald-600/700` pada ikon | `text-ink` / `text-ok` |
| `text-accent` (bintang) | `text-ink` |
| `shadow-soft` | hapus |
| judul bagian `h2 class="text-lg"` | `h2 class="sec"` |

Panel pemesanan di kanan tetap `.panel`. Totalnya memakai `x-price-summary` (diatur di Task 8). Tombol pesan memakai `btn h-12 w-full`.

- [ ] **Step 3: `compare/index.blade.php`**

| Lama | Baru |
|---|---|
| `rounded-2xl`, `rounded-xl` | `rounded-md` |
| `shadow-soft` | hapus |
| `bg-brand-soft/60` (wadah foto) | `bg-well` |
| sorotan nilai terbaik (`bg-emerald-50` / `text-emerald-700` / `chip-ok`) | `bg-plate-soft` + `font-bold text-ink` |
| tabel | kelas `table-plain` pada `<table>` (hapus utilitas `[&_th]`/`[&_td]` bila ada), dibungkus `overflow-x-auto rounded-md border border-line bg-surface` |
| judul kolom kendaraan | `font-extrabold tracking-tight` |

Teks "Terbaik", "Pilih", tombol "Hapus", dan semua yang dicari `CompareTest` tetap sama.

- [ ] **Step 4: `photo-credits.blade.php`**

```blade
<x-site-layout title="Kredit foto">
    <div class="wrap max-w-3xl py-10">
        <p class="kicker">Rodalokal</p>
        <h1 class="mt-2 text-3xl">Kredit foto</h1>
        <p class="mt-2 text-sm text-muted">Foto contoh kendaraan berasal dari Wikimedia Commons dan dipakai sesuai lisensinya. Foto bisa berbeda dari unit yang disewakan; mitra bisa mengganti dengan foto kendaraannya sendiri.</p>

        <ul class="mt-6 divide-y divide-line overflow-hidden rounded-md border border-line bg-surface">
            @foreach (config('vehicle_photos.files') as $slug => [$title, $author, $license, $source])
                <li class="flex items-center gap-4 p-3">
                    <img src="{{ asset("images/kendaraan/{$slug}.jpg") }}" alt="" loading="lazy" class="aspect-[4/3] w-20 shrink-0 rounded-[4px] object-cover">
                    <div class="min-w-0 text-sm">
                        <a class="link block truncate" href="{{ $source }}" target="_blank" rel="noopener">{{ $title }}</a>
                        <span class="text-muted">oleh {{ $author }} · {{ $license }}</span>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</x-site-layout>
```

- [ ] **Step 5: Tes + build + commit**

```bash
npm run build && php artisan test
git add resources/views/vehicles/show.blade.php resources/views/compare/index.blade.php resources/views/photo-credits.blade.php
git commit -m "feat(tampilan): detail kendaraan, bandingkan, dan kredit foto bergaya baru"
```

---

### Task 8: Checkout, pesanan, profil pelanggan

**Files:**
- Modify: `resources/views/checkout/create.blade.php`
- Modify: `resources/views/bookings/index.blade.php`, `resources/views/bookings/show.blade.php`
- Modify: `resources/views/components/price-summary.blade.php`
- Modify: `resources/views/profile/edit.blade.php`, `resources/views/profile/partials/*.blade.php`

- [ ] **Step 1: `components/price-summary.blade.php`**

```blade
@props(['q', 'totalLabel' => 'Total bayar'])
<div class="grid gap-2 text-sm tabular-nums">
    <div class="flex justify-between gap-3"><span class="text-ink-2">{{ rupiah($q->pricePerDay) }} × {{ $q->days }} hari</span><span>{{ rupiah($q->subtotal) }}</span></div>
    @if ($q->deliveryFee)
        <div class="flex justify-between gap-3"><span class="text-ink-2">Antar-jemput</span><span>{{ rupiah($q->deliveryFee) }}</span></div>
    @endif
    <div class="flex justify-between gap-3"><span class="text-ink-2">Biaya layanan</span><span>{{ rupiah($q->serviceFee) }}</span></div>
    <div class="flex items-baseline justify-between gap-3 border-t-[1.5px] border-ink pt-2.5"><span class="font-bold">{{ $totalLabel }}</span><span class="text-xl font-extrabold tracking-tight">{{ rupiah($q->total) }}</span></div>
    @if ($q->deposit)
        <div class="flex justify-between gap-3 text-xs text-muted"><span>Deposit ditahan (kembali)</span><span>{{ rupiah($q->deposit) }}</span></div>
    @endif
</div>
```

- [ ] **Step 2: Garis waktu di `bookings/show.blade.php`**

Pada `@foreach ($steps …)`, ubah dua bagian:

1. Garis penghubung:
   - `'bg-emerald-500' => $state === 'done'` → `'bg-ink' => $state === 'done'`
   - `'bg-line' => …` tetap.
2. Lingkaran langkah:
   - `'bg-emerald-600 text-white' => $state === 'done'` → `'bg-ink text-white' => $state === 'done'`
   - `'bg-accent text-amber-950' => $state === 'now'` → `'bg-plate text-plate-ink' => $state === 'now'`
   - `'bg-slate-100 text-muted'` → `'bg-well text-muted'`

- [ ] **Step 3: Kotak info dan wadah di `bookings/show`, `bookings/index`, `checkout/create`**

| Lama | Baru |
|---|---|
| `flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm` | `note note-warn` |
| `flex gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm` / `grid gap-1 rounded-xl bg-emerald-50 px-4 py-3 text-sm` | `note note-ok` (versi grid: `note note-ok grid gap-1`) |
| `flex gap-3 rounded-xl bg-brand-soft px-4 py-3 text-sm` | `note` |
| `text-amber-700` / `text-emerald-700` / `text-brand` pada `<x-icon>` | `text-warn` / `text-ok` / `text-ink` |
| `relative grid aspect-[4/3] … bg-brand-soft/60 text-brand` (wadah foto kecil) | `relative grid aspect-[4/3] … rounded-[4px] bg-well text-ink` |
| `text-accent` (bintang di form nilai) | `text-ink`, dan `text-slate-300` jadi `text-line-2` |
| kartu daftar pesanan di `bookings/index` | `.panel` dengan `p-4`, tanpa `shadow-soft`, `hover:border-ink` |
| judul langkah di checkout (`h2 class="text-lg"`) | `h2 class="sec"` |
| input file KTP/selfie | tambah kelas `text-sm file:mr-3 file:rounded-md file:border-0 file:bg-ink file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-white` |

Teks tidak berubah. Pastikan `CustomerBookingTest` dan `CheckoutTest` tetap lulus.

- [ ] **Step 4: Profil pelanggan**

Di `profile/edit.blade.php`:
- `<div class="py-12"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">` → `<div class="wrap grid max-w-3xl gap-5 py-6">`, dan tutup div yang sesuai;
- setiap `p-4 sm:p-8 bg-white shadow sm:rounded-lg` → `panel`;
- judul halaman → `<p class="kicker">Akun</p><h1 class="mt-1 text-3xl">Profil</h1>`.

Di `profile/partials/*.blade.php`:

| Lama | Baru |
|---|---|
| `text-lg font-medium text-gray-900` | `sec` |
| `text-sm text-gray-600` | `text-sm text-muted` |
| `text-gray-800`, `text-gray-900` | `text-ink` |
| `underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500` | `link text-sm` |
| `text-green-600` | `text-ok` |
| `mt-1 block w-full` pada `x-text-input` | `mt-1` |

Komponen tombol/input sudah bergaya baru (Task 4). Ganti teks bahasa Inggris Breeze dengan bahasa Indonesia sesuai tabel berikut. Bila `ProfileTest` mencari teks lama, sesuaikan tesnya.

| Inggris | Indonesia |
|---|---|
| Profile Information | Informasi profil |
| Update your account's profile information and email address. | Ubah nama dan email akunmu. |
| Name | Nama |
| Save | Simpan |
| Saved. | Tersimpan. |
| Update Password | Ganti kata sandi |
| Ensure your account is using a long, random password to stay secure. | Pakai kata sandi yang panjang dan acak supaya akunmu aman. |
| Current Password | Kata sandi sekarang |
| New Password | Kata sandi baru |
| Confirm Password | Ulangi kata sandi |
| Delete Account | Hapus akun |
| Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain. | Setelah akun dihapus, semua datanya ikut terhapus permanen. |
| Are you sure you want to delete your account? | Yakin ingin menghapus akunmu? |
| Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account. | Semua data akun terhapus permanen. Masukkan kata sandimu untuk konfirmasi. |
| Password | Kata sandi |
| Cancel | Batal |
| Your email address is unverified. | Emailmu belum terverifikasi. |
| Click here to re-send the verification email. | Kirim ulang email verifikasi. |
| A new verification link has been sent to your email address. | Tautan verifikasi baru sudah dikirim ke emailmu. |

- [ ] **Step 5: Tes + build + commit**

```bash
npm run build && php artisan test
git add resources/views/checkout resources/views/bookings resources/views/components/price-summary.blade.php resources/views/profile tests
git commit -m "feat(tampilan): checkout, pesanan, dan profil pelanggan bergaya baru"
```

---

### Task 9: Dashboard mitra, kartu pesanan, armada

**Files:**
- Modify: `resources/views/mitra/dashboard.blade.php`
- Modify: `resources/views/mitra/partials/order-card.blade.php`
- Modify: `resources/views/mitra/fleet/index.blade.php`, `resources/views/mitra/fleet/form.blade.php`

- [ ] **Step 1: Bagian atas dan statistik `mitra/dashboard.blade.php`**

Ganti dari awal file sampai penutup kisi statistik (sebelum `<div class="mt-6 grid gap-6 lg:grid-cols-[1.2fr_1fr]">`) dengan:

```blade
<x-mitra-layout title="Pesanan">
    <div class="mb-6 grid gap-1">
        <p class="kicker">Dashboard mitra</p>
        <h1 class="text-3xl">{{ $partner->name }}</h1>
        <p class="text-sm text-muted">{{ $partner->area }} · mitra sejak {{ $partner->since_year }} · komisi platform {{ (int) round(config('rodalokal.commission_rate') * 100) }}% dari nilai sewa</p>
    </div>

    @unless ($partner->hasPreciseLocation())
        <div class="note note-warn mb-6 flex-wrap items-center justify-between" role="status">
            <span><b>Lokasi rentalmu belum diatur.</b> Pelanggan belum bisa melihat petunjuk arah ke tempatmu.</span>
            <a class="btn btn-sm" href="{{ route('mitra.profile.edit') }}">Atur lokasi</a>
        </div>
    @endunless

    <div class="grid grid-cols-2 gap-px overflow-hidden rounded-md border border-line bg-line lg:grid-cols-4">
        @foreach ([
            'Pesanan bulan ini' => $stats['count'],
            'Nilai sewa (GMV)' => rupiah($stats['gmv']),
            'Pendapatan bersih' => rupiah($stats['net']),
            'Rating · tingkat terima' => $stats['rating'].' · '.$stats['acceptance'],
        ] as $label => $value)
            <div class="bg-surface px-5 py-4">
                <span class="kicker block">{{ $label }}</span>
                <span class="mt-1 block text-[22px] font-extrabold tracking-tight tabular-nums sm:text-[26px]">{{ $value }}</span>
            </div>
        @endforeach
    </div>
```

- [ ] **Step 2: Sisa dashboard**

- Kolom: `mt-6 grid gap-6 lg:grid-cols-[1.2fr_1fr]` → `mt-8 grid gap-8 lg:grid-cols-[1.2fr_1fr]`.
- Judul bagian:
  - `<h2 class="text-lg">Pesanan masuk <span class="font-medium text-muted">(…)</span></h2>` → `<h2 class="sec">Pesanan masuk <span class="text-muted">({{ $pending->count() }})</span></h2>`;
  - ubah dengan cara yang sama untuk "Menunggu konfirmasi pengembalian" (`class="sec mt-4"`), "Sedang berjalan" (`class="sec mt-4"`), dan "Riwayat &amp; pencairan" (`class="sec"`).
- Kotak kosong `rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-muted` → `empty p-6`.
- Tabel riwayat:
  - pembungkus → `overflow-x-auto rounded-md border border-line bg-surface`;
  - `<table class="w-full text-sm tabular-nums">` → `<table class="table-plain tabular-nums">`;
  - hapus `class="text-left text-xs text-muted"` di `<thead>`, `class="[&_th]:px-3 [&_th]:py-2.5"` di `<tr>`, dan `class="[&_td]:…"` di `<tbody>`;
  - tambah `class="whitespace-nowrap"` pada `<td>` angka;
  - status "Dicairkan" → `<span class="dot-status text-ok">Dicairkan</span>`, "Ditahan" → `<span class="dot-status text-warn">Ditahan</span>`.

- [ ] **Step 3: Tulis ulang `mitra/partials/order-card.blade.php`**

```blade
@use('App\Enums\BookingStatus')
@php($pending = $booking->status === BookingStatus::MenungguKonfirmasi)
<div @class([
    'grid gap-3 rounded-md border border-line bg-surface p-3.5 sm:grid-cols-[76px_minmax(0,1fr)]',
    'border-l-4 border-l-plate' => $pending,
])>
    <div class="relative hidden aspect-[4/3] place-items-center overflow-hidden rounded-[4px] bg-well text-ink sm:grid">
        <x-vehicle-photo :vehicle="$booking->vehicle" icon-class="w-3/4" />
    </div>
    <div class="grid min-w-0 gap-1.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <b class="tracking-tight">{{ $booking->vehicle->model }} <span class="plate">{{ $booking->vehicle->maskedPlate() }}</span></b>
            @if ($pending)
                <span class="tag-plate tabular-nums">Jawab dalam {{ $booking->minutesLeftToConfirm() }} menit</span>
            @elseif ($booking->status === BookingStatus::Dikonfirmasi)
                <span class="dot-status text-ink">Siap diambil</span>
            @else
                <x-status-chip :status="$booking->status" />
            @endif
        </div>
        <p class="flex flex-wrap items-center gap-x-2 text-sm">{{ $booking->user->name }} <span class="dot-status text-ok">KTP terverifikasi</span> <span class="text-muted">· {{ $booking->code }}</span></p>
        <p class="text-sm text-muted">
            {{ $booking->start_date->translatedFormat('D, j M') }} – {{ $booking->end_date->translatedFormat('D, j M') }} · {{ $booking->days }} hari ·
            {{ $booking->deliver ? 'Diantar ke '.$booking->delivery_address : 'Ambil di lokasi' }}
        </p>
        @if ($booking->note)
            <p class="text-sm">Catatan: {{ $booking->note }}</p>
        @endif
        <p class="text-sm tabular-nums text-muted">
            Nilai sewa {{ rupiah($booking->subtotal + $booking->delivery_fee) }} · Komisi {{ (int) round(config('rodalokal.commission_rate') * 100) }}% −{{ rupiah($booking->commission_amount) }} ·
            <b class="text-ink">Kamu terima {{ rupiah($booking->partner_payout) }}</b>
        </p>
        @if ($pending)
            <div class="flex flex-wrap gap-2 pt-1">
                <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'terima']) }}">@csrf<button class="btn btn-sm">Terima pesanan</button></form>
                <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'tolak']) }}" onsubmit="return confirm('Tolak pesanan ini? Penyewa mendapat uang kembali 100%.')">@csrf<button class="btn-danger btn-sm">Tolak</button></form>
            </div>
        @elseif (in_array($booking->status, BookingStatus::inRental(), true))
            @if ($booking->status === BookingStatus::MenungguKonfirmasiKembali)
                <p class="text-sm">Penyewa menandai sudah dikembalikan {{ $booking->return_requested_at->diffForHumans() }}. Bila tidak kamu konfirmasi, sistem mengonfirmasi otomatis {{ $booking->return_requested_at->copy()->addHours((int) config('rodalokal.return_auto_confirm_hours'))->translatedFormat('j M H.i') }}.</p>
            @endif
            <div class="flex flex-wrap gap-2 pt-1">
                <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'kembali']) }}" onsubmit="return confirm('Konfirmasi kendaraan sudah kembali dalam kondisi baik? Dana sewa akan dicairkan dan deposit dikembalikan.')">@csrf<button class="btn btn-sm">Konfirmasi kendaraan kembali</button></form>
                <a class="btn-ghost btn-sm" href="{{ route('mitra.tracking.index') }}"><x-icon name="gps" /> Lacak di peta</a>
            </div>
        @endif
    </div>
</div>
```

- [ ] **Step 4: Tulis ulang daftar di `mitra/fleet/index.blade.php`**

Ganti blok kotak token GPS:
- `mb-5 grid gap-2 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm` → `note note-warn mb-5 grid gap-2`;
- `<code class="break-all rounded-lg bg-white …">` → `<code class="break-all rounded-[4px] border border-line bg-paper px-3 py-2 font-mono">`.

Ganti judul halaman: `<h1 class="text-2xl">Armada</h1>` → `<p class="kicker">Panel mitra</p><h1 class="text-3xl">Armada</h1>`.

Ganti `<div class="grid gap-3">@forelse … @endforelse</div>` dengan:

```blade
    @if ($vehicles->isEmpty())
        <div class="empty">Belum ada kendaraan. Tambahkan kendaraan pertamamu.</div>
    @else
        <div class="overflow-x-auto rounded-md border border-line bg-surface">
            <table class="table-plain">
                <thead>
                    <tr><th class="w-[88px]"></th><th>Kendaraan</th><th>Harga &amp; antar</th><th>Status</th><th>GPS</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($vehicles as $vehicle)
                        <tr>
                            <td>
                                <div class="relative grid aspect-[4/3] w-[72px] place-items-center overflow-hidden rounded-[4px] bg-well text-ink"><x-vehicle-photo :vehicle="$vehicle" icon-class="w-3/4" /></div>
                            </td>
                            <td class="min-w-[180px]">
                                <b class="tracking-tight">{{ $vehicle->model }}</b> <span class="text-muted">{{ $vehicle->year }}</span>
                                <div class="mt-1"><span class="plate">{{ $vehicle->plate }}</span> <span class="text-xs text-muted">{{ $vehicle->rentLabel() }}</span></div>
                            </td>
                            <td class="whitespace-nowrap tabular-nums">
                                <b>{{ rupiah($vehicle->price_per_day) }}</b><span class="text-muted">/hari</span>
                                <div class="text-xs text-muted">antar: {{ $vehicle->deliveryLabel() }}</div>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('mitra.vehicles.toggle', $vehicle) }}">
                                    @csrf @method('PATCH')
                                    <button class="dot-status {{ $vehicle->is_available ? 'text-ok' : 'text-bad' }} hover:underline" title="Ubah ketersediaan">{{ $vehicle->is_available ? 'Tersedia' : 'Tidak tersedia' }}</button>
                                </form>
                            </td>
                            <td class="min-w-[230px]">
                                <div class="mb-1.5 text-xs">
                                    @if ($vehicle->gps_device_id)
                                        <span class="dot-status text-ok">GPS: {{ $vehicle->gps_device_id }}</span>
                                    @else
                                        <span class="dot-status text-warn">Belum ada perangkat GPS</span>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('mitra.vehicles.gps', $vehicle) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    <input name="gps_device_id" class="input w-32 px-2.5 py-1.5 text-xs" placeholder="ID perangkat GPS" value="{{ $vehicle->gps_device_id }}" required aria-label="ID perangkat GPS {{ $vehicle->model }}">
                                    <button class="btn-ghost btn-sm">{{ $vehicle->gps_device_id ? 'Buat token baru' : 'Pasang GPS' }}</button>
                                </form>
                            </td>
                            <td class="text-right"><a class="btn-ghost btn-sm" href="{{ route('mitra.vehicles.edit', $vehicle) }}">Ubah</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
```

- [ ] **Step 5: `mitra/fleet/form.blade.php`**

- Pilihan jenis/antar: `has-[:checked]:border-brand has-[:checked]:bg-brand-soft has-[:checked]:text-brand` → `has-[:checked]:border-ink has-[:checked]:bg-ink has-[:checked]:text-white` (dua tempat).
- Judul: `<h1 class="mb-5 mt-2 text-2xl">` → `<h1 class="mb-5 mt-2 text-3xl">`.
- Wadah pratinjau foto: `rounded-xl bg-brand-soft/60` → `rounded-md bg-well`.
- Input file foto: tambah kelas `file:mr-3 file:rounded-md file:border-0 file:bg-ink file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-white`.
- Checkbox sopir: `text-brand focus:ring-brand` → `text-ink focus:ring-plate`, dan `rounded border-slate-300` → `rounded-[3px] border-line-2`.

- [ ] **Step 6: Tes + build + commit**

```bash
npm run build && php artisan test
git add resources/views/mitra/dashboard.blade.php resources/views/mitra/partials/order-card.blade.php resources/views/mitra/fleet
git commit -m "feat(tampilan): dashboard mitra dengan bilah statistik, kartu pesanan berfoto, tabel armada"
```

Bila `MitraFleetTest` mencari teks tertentu di daftar armada (mis. `GT06-9999`), teks itu tetap muncul di sel GPS.

---

### Task 10: Lacak armada, chat, profil mitra

**Files:**
- Modify: `resources/views/mitra/tracking/index.blade.php`
- Modify: `resources/views/mitra/chat/index.blade.php`
- Modify: `resources/views/mitra/profile/edit.blade.php`

- [ ] **Step 1: Pemetaan kelas di ketiga file**

| Lama | Baru |
|---|---|
| `rounded-2xl` / `rounded-xl` (kotak, peta) | `rounded-md` (peta di dalam kotak: `rounded-[4px]`) |
| `shadow-soft` | hapus |
| `bg-white` (kotak) | `bg-surface` |
| `bg-slate-50` / `bg-slate-100` | `bg-paper` / `bg-well` |
| `border-slate-300` | `border-line-2` |
| `text-brand` | `text-ink` |
| `bg-brand-soft` | `bg-well` |
| `bg-brand text-white` (gelembung chat milik mitra) | `bg-ink text-white` |
| `text-emerald-600/700` | `text-ok` |
| `text-amber-700` | `text-warn` |
| `text-red-600/700` | `text-bad` |
| kotak peringatan `bg-red-50 …` | `note note-bad` |
| kotak peringatan `bg-amber-50 …` | `note note-warn` |
| kotak peringatan `bg-emerald-50 …` | `note note-ok` |
| `h1 class="text-2xl"` | `h1 class="text-3xl"`, didahului `<p class="kicker">Panel mitra</p>` |
| `h2 class="text-lg"` / `h2 class="font-bold"` (judul bagian) | `h2 class="sec"` |
| daftar kendaraan dilacak berupa kartu bulat | tetap kartu, kelas `rounded-md border border-line bg-surface p-3` |
| status kendaraan berupa `chip chip-*` | `dot-status text-ok/text-warn/text-bad` sesuai warna lama |

Teks yang dicari `MitraTrackingTest`, `MitraChatTest`, dan `MitraProfileTest` tetap sama. Cek dengan grep sebelum mengubah teks apa pun.

- [ ] **Step 2: Tes + build + commit**

```bash
npm run build && php artisan test
git add resources/views/mitra/tracking resources/views/mitra/chat resources/views/mitra/profile
git commit -m "feat(tampilan): halaman lacak, chat, dan profil mitra bergaya baru"
```

---

### Task 11: Bersihkan alias lama dan tes penjaga

**Files:**
- Modify: `tailwind.config.js`
- Modify: `resources/views/**` (sisa kelas lama)
- Modify: `tests/Feature/TampilanTest.php`

- [ ] **Step 1: Tes penjaga yang gagal**

```php
    public function test_views_no_longer_use_legacy_green_theme_classes(): void
    {
        $legacy = '/\b(?:bg|text|border|ring|from|to|via)-(?:brand|accent|emerald|indigo|gray|slate)(?:-[a-z0-9\/]+)?\b|\bshadow-soft\b/';
        $offenders = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')
                && preg_match_all($legacy, file_get_contents($file->getPathname()), $m)) {
                $offenders[] = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', $file->getPathname()).': '.implode(', ', array_unique($m[0]));
            }
        }

        $this->assertSame([], $offenders, "Kelas tema lama masih dipakai:\n".implode("\n", $offenders));
    }
```

Run:
```bash
php artisan test --filter=legacy
```
Expected: FAIL dengan daftar file yang masih memakai kelas lama.

- [ ] **Step 2: Ganti setiap sisa kelas lama di daftar itu**

| Lama | Baru |
|---|---|
| `brand` | `ink` |
| `brand-soft` | `well` |
| `brand-dark` | `black` |
| `accent` | `plate` |
| `emerald-*` | `ok` atau `ok/10` |
| `slate-100` | `well` |
| `slate-50` | `paper` |
| `slate-300` / `slate-400` | `line-2` |
| `gray-600/700` | `muted` |
| `gray-800/900` | `ink` |
| `indigo-*` | `ink` / `plate` |
| `shadow-soft` | hapus |

Untuk ikon dan aksen kecil, pakai padanan yang paling dekat maknanya.

- [ ] **Step 3: Hapus alias di `tailwind.config.js`**

Hapus `brand: {…}`, `accent: '#FFC400'`, dan blok `boxShadow`. Biarkan override `borderRadius` (lg/xl/2xl = 6px) tetap.

- [ ] **Step 4: Build + seluruh tes**

```bash
npm run build && php artisan test
```
Expected: build sukses, semua tes lulus (199 + tes baru `TampilanTest`).

- [ ] **Step 5: Cek UTF-8 seluruh view**

```bash
cd /d/rodalokal && for f in $(git diff --name-only master...HEAD -- resources tests); do [ -f "$f" ] && (iconv -f UTF-8 -t UTF-8 "$f" >/dev/null || echo "RUSAK: $f"); done; echo selesai
```
Expected: hanya `selesai`.

- [ ] **Step 6: Commit**

```bash
git add -A resources tailwind.config.js tests
git commit -m "chore(tampilan): buang alias tema hijau lama dan tambah tes penjaga"
```

---

### Task 12: Pemeriksaan visual (dikerjakan pengendali, bukan subagent)

- [ ] Isi ulang data demo:
  ```bash
  php artisan migrate:fresh --seed --force
  ```
  Lalu jalankan server.
- [ ] Buka di browser pada lebar 1280px dan 375px, lalu catat masalah tata letak:
  - `/sewa/yogyakarta`
  - `/kendaraan/{id}`
  - `/bandingkan` (dengan 2 kendaraan)
  - `/login`, `/register`
  - `/mitra/login`, `/mitra/register`
  - checkout dan detail pesanan (masuk sebagai pelanggan demo)
  - `/mitra`, `/mitra/armada`, `/mitra/lacak`, `/mitra/profil` (masuk sebagai mitra demo)
- [ ] Perbaiki masalah yang ditemukan, jalankan tes, lalu commit `fix(tampilan): …`.
- [ ] Update README bagian tampilan: font self-host dan perintah `npm run build`.
