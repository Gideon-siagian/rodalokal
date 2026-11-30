# Rodalokal perapian tampilan hijau ala asetkita — rencana implementasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Merapikan tampilan hijau Rodalokal dengan pola tata letak asetkita sesuai spec `docs/superpowers/specs/2026-11-30-rodalokal-desain-ulang-design.md`. Logika, data, dan rute tidak berubah.

**Architecture:** Hanya lapisan tampilan yang berubah:
- token Tailwind dan kelas komponen di `resources/css/app.css`;
- komponen Blade untuk layout situs, akun, mitra, kartu kendaraan, dan logo;
- view halaman.

Desain hijau yang ada dipertahankan. Bagian yang dirombak strukturnya: navbar/footer, banner beranda, kartu kendaraan, layout akun, sidebar mitra, dashboard, dan armada mitra.

**Tech Stack:** Laravel 12, Blade, Tailwind 3.4 (+ @tailwindcss/forms), Alpine 3, Leaflet, Vite, PHPUnit, paket npm `@fontsource/poppins`.

**Rujukan visual:** contoh tampilan yang disetujui ada di `docs/superpowers/mockups/2026-11-30-hijau-asetkita.html` (gambar dimuat dari server lokal `http://127.0.0.1:8000`). Rujukan pola: `D:\asetkita-gideon\resources\views` (hanya dibaca, jangan diubah).

## Aturan untuk setiap pelaksana

- Kerja di `D:\rodalokal`, branch `desain-ulang`.
- **Tulis file hanya dengan tool Write/Edit.** Jangan menulis file lewat Python, PowerShell, atau `sed -i`, karena ini pernah merusak karakter UTF-8 (×, ±, –, ·, ★, •). Setelah selesai, cek setiap file yang diubah:
  ```bash
  iconv -f UTF-8 -t UTF-8 <file> >/dev/null && echo OK
  ```
- Tes:
  ```bash
  cd /d/rodalokal && php artisan test
  ```
  Awal rencana ada 199 tes, semua harus lulus. Build aset bila CSS/JS/Tailwind atau kelas Blade berubah:
  ```bash
  cd /d/rodalokal && npm run build
  ```
- Commit di akhir task. Baris `Co-Authored-By` diambil dari system reminder agen masing-masing.
- **Teks yang dicari tes jangan diubah** kecuali task menyebutnya. Bila ragu, cari dulu di folder `tests`. Teks penting yang dicari tes:
  - "Jawab dalam", "KTP terverifikasi", "Terima pesanan", "Tolak", "Konfirmasi kendaraan kembali";
  - "Menunggu konfirmasi pengembalian", "Belum ada yang cocok";
  - label `BookingStatus`.
- Jangan mengubah controller, model, rute, atau migrasi. Satu pengecualian: menghapus kelas `GuestLayout`/`AppLayout` di Task 4/5.

---

### Task 1: Fondasi — Poppins, token, kelas komponen, ikon

**Files:**
- Modify: `package.json` (lewat npm)
- Modify: `resources/js/app.js`
- Modify: `tailwind.config.js`
- Modify: `resources/css/app.css`
- Modify: `resources/views/components/icon.blade.php`

- [ ] **Step 1: Pasang font**

Run:
```bash
cd /d/rodalokal && npm install @fontsource/poppins
```
Expected: `@fontsource/poppins` masuk `dependencies`.

- [ ] **Step 2: `resources/js/app.js`**

```js
import '@fontsource/poppins/400.css';
import '@fontsource/poppins/500.css';
import '@fontsource/poppins/600.css';
import '@fontsource/poppins/700.css';
import '@fontsource/poppins/800.css';
import './bootstrap';
import 'leaflet/dist/leaflet.css';
import Alpine from 'alpinejs';
import { registerMaps } from './maps';

window.Alpine = Alpine;
registerMaps(Alpine);
Alpine.start();
```

- [ ] **Step 3: `tailwind.config.js`**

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
                sans: ['Poppins', 'Arial', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: { DEFAULT: '#0B7A5C', dark: '#075A44', deep: '#08402F', soft: '#E2F3ED', tint: '#D3EBE1' },
                mint: '#F1F8F5',
                ink: '#0F2A22',
                muted: '#64748B',
                line: '#E2E8F0',
                accent: '#F2A516',
            },
            boxShadow: {
                soft: '0 1px 2px rgba(15,42,34,.05), 0 6px 20px rgba(15,42,34,.06)',
            },
        },
    },
    plugins: [forms],
};
```

- [ ] **Step 4: Ganti blok `@layer base` dan `@layer components` di `resources/css/app.css`**

Blok penanda peta di bawahnya tetap. Hanya ganti `font: … Inter, Arial, sans-serif` menjadi `font: … Poppins, Arial, sans-serif`.

```css
@layer base {
    body { @apply bg-white font-sans text-ink antialiased; }
    h1, h2, h3 { @apply font-bold tracking-tight text-balance; }
}

@layer components {
    .wrap { @apply mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8; }
    .btn { @apply inline-flex items-center justify-center gap-2 rounded-[10px] bg-brand px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-dark focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30 disabled:cursor-not-allowed disabled:opacity-50; }
    .btn-out { @apply inline-flex items-center justify-center gap-2 rounded-[10px] border-[1.5px] border-brand bg-white px-4 py-2 text-sm font-bold text-brand transition hover:bg-brand hover:text-white focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30; }
    .btn-ghost { @apply inline-flex items-center justify-center gap-2 rounded-[10px] border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-ink transition hover:border-brand hover:text-brand focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30; }
    .btn-danger { @apply inline-flex items-center justify-center gap-2 rounded-[10px] border-[1.5px] border-red-600 bg-white px-4 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50; }
    .btn-accent { @apply inline-flex items-center justify-center gap-2 rounded-[10px] bg-accent px-4 py-2.5 text-sm font-semibold text-amber-950 transition hover:brightness-105; }
    .btn-sm { @apply px-3.5 py-2 text-[13px]; }
    .link { @apply font-semibold text-brand hover:underline; }
    .panel { @apply rounded-2xl border border-line bg-white p-5 shadow-soft; }
    .band { @apply bg-mint; }
    .section-head { @apply flex flex-wrap items-end justify-between gap-3; }
    .section-head h2 { @apply text-[22px] font-bold text-ink; }
    .section-head p { @apply mt-1 text-sm text-muted; }
    .chip { @apply inline-flex items-center gap-1 whitespace-nowrap rounded-full border border-line bg-white px-2.5 py-0.5 text-xs font-semibold text-ink; }
    .chip-ok { @apply border-transparent bg-emerald-50 text-emerald-700; }
    .chip-warn { @apply border-transparent bg-amber-50 text-amber-800; }
    .chip-bad { @apply border-transparent bg-red-50 text-red-700; }
    .chip-brand { @apply border-transparent bg-brand-soft text-brand; }
    .badge { @apply inline-flex items-center whitespace-nowrap rounded-full bg-white px-2.5 py-0.5 text-[11px] font-bold text-brand-deep shadow-sm; }
    .plate { @apply inline-block whitespace-nowrap rounded border-2 border-white bg-neutral-900 px-1.5 text-xs font-bold leading-5 tracking-wider text-white outline outline-1 outline-neutral-900; }
    .field-label { @apply mb-1.5 block text-sm font-bold text-ink; }
    .input { @apply w-full rounded-[10px] border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-brand focus:ring-brand/20; }
    .tog { @apply inline-flex items-center rounded-full border border-line bg-white px-3.5 py-1.5 text-[13px] font-semibold text-slate-600 transition hover:border-brand hover:text-brand; }
    .tog-on { @apply border-brand bg-brand text-white hover:text-white; }
    .step-n { @apply inline-grid h-7 w-7 place-items-center rounded-full bg-slate-100 text-sm text-muted; }
    .step-n.is-done { @apply bg-emerald-600 text-white; }
    .count { @apply inline-grid h-5 min-w-5 place-items-center rounded-full bg-brand px-1.5 text-[11px] font-bold text-white; }
    .count-bad { @apply bg-red-600; }
}
```

- [ ] **Step 5: Tambah ikon di `resources/views/components/icon.blade.php`**

Tambahkan kunci berikut ke array `$paths`:
```php
        'gear' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'truck' => '<path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'wallet' => '<rect x="2" y="6" width="20" height="14" rx="2"/><path d="M16 13h2M2 10h20M6 6V4h12v2"/>',
        'star' => '<path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/>',
```

- [ ] **Step 6: Build + tes**

Run:
```bash
cd /d/rodalokal && npm run build && php artisan test
```
Expected:
- build sukses;
- ada `poppins-latin-*.woff2` di `public/build/assets`;
- semua tes lulus.

- [ ] **Step 7: Commit**

```bash
git add package.json package-lock.json resources/js/app.js tailwind.config.js resources/css/app.css resources/views/components/icon.blade.php
git commit -m "feat(tampilan): Poppins self-host, token hijau baru (deep/tint/mint), kelas btn-out/section-head/badge, ikon spesifikasi"
```

---

### Task 2: Logo, navbar, footer situs pelanggan

**Files:**
- Modify: `resources/views/components/logo.blade.php`
- Modify: `resources/views/components/site-layout.blade.php`
- Modify: `resources/views/components/nav-pill.blade.php`
- Create: `tests/Feature/TampilanTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/TampilanTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TampilanTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_layout_has_tinted_navbar_logo_footer_and_no_google_fonts(): void
    {
        $city = City::factory()->create();

        $this->get(route('search', $city))
            ->assertOk()
            ->assertSee('data-logo="rodalokal"', false)
            ->assertSee('Daftarkan rental')
            ->assertSee('data-site-footer', false)
            ->assertDontSee('Mitra rental')
            ->assertDontSee('fonts.googleapis.com');
    }
}
```

Run:
```bash
php artisan test --filter=TampilanTest
```
Expected: FAIL.

- [ ] **Step 2: `resources/views/components/logo.blade.php`**

```blade
@props(['light' => false])
<span data-logo="rodalokal" {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span class="grid h-[34px] w-[34px] shrink-0 place-items-center rounded-[10px] bg-brand">
        <svg class="h-5 w-5" viewBox="0 0 32 32" fill="none" stroke="#fff" stroke-width="3" aria-hidden="true">
            <circle cx="16" cy="16" r="12.5" />
            <circle cx="16" cy="16" r="3" fill="#fff" />
            <path d="M16 3.5V13M16 19v9.5M3.5 16H13M19 16h9.5" stroke-width="2.2" />
        </svg>
    </span>
    <span @class(['text-[21px] font-bold tracking-tight', 'text-brand-deep' => ! $light, 'text-white' => $light])>rodalokal</span>
</span>
```

- [ ] **Step 3: `resources/views/components/nav-pill.blade.php`**

```blade
@props(['href', 'active' => false])
<a href="{{ $href }}" @if ($active) aria-current="page" @endif @class([
    'inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-2 py-1.5 text-sm font-semibold transition',
    'text-brand underline decoration-2 underline-offset-[10px]' => $active,
    'text-brand-deep hover:text-brand' => ! $active,
])>{{ $slot }}</a>
```

- [ ] **Step 4: `resources/views/components/site-layout.blade.php`**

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
    <header class="z-[1100] bg-brand-tint sm:sticky sm:top-0">
        <div class="wrap flex min-h-[72px] flex-wrap items-center gap-x-6 gap-y-1 py-2">
            <a href="{{ route('home') }}"><x-logo /></a>
            <nav class="order-last -mx-4 flex w-full items-center gap-3 overflow-x-auto whitespace-nowrap px-4 pb-1 sm:order-none sm:mx-0 sm:ml-auto sm:w-auto sm:px-0 sm:pb-0" aria-label="Menu utama">
                <x-nav-pill :href="route('home')" :active="request()->routeIs('search', 'vehicles.show', 'checkout.*')">Cari kendaraan</x-nav-pill>
                <x-nav-pill :href="route('compare.index')" :active="request()->routeIs('compare.*')">
                    Bandingkan @if ($compareVehicles->isNotEmpty())<span class="count">{{ $compareVehicles->count() }}</span>@endif
                </x-nav-pill>
                @auth
                    <x-nav-pill :href="route('bookings.index')" :active="request()->routeIs('bookings.*')">Pesanan saya</x-nav-pill>
                @endauth
                <a href="{{ route('mitra.register') }}" class="whitespace-nowrap rounded-full border border-brand/40 bg-white/60 px-3.5 py-1.5 text-sm font-semibold text-brand-deep transition hover:border-brand hover:bg-white">Daftarkan rental</a>
            </nav>
            <div class="ml-auto flex items-center gap-3 sm:ml-0">
                @auth
                    <a href="{{ route('profile.edit') }}" class="text-sm font-semibold text-brand-deep hover:text-brand">{{ Str::before(auth()->user()->name, ' ') }}</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-ghost btn-sm">Keluar</button></form>
                @else
                    <a class="btn btn-sm" href="{{ route('login') }}">Masuk</a>
                @endauth
            </div>
        </div>
    </header>

    <x-flash />

    <main>{{ $slot }}</main>

    @if ($compareVehicles->isNotEmpty() && ! request()->routeIs('compare.index'))
        @include('partials.compare-tray', ['items' => $compareVehicles])
    @endif

    <footer data-site-footer class="mt-14 bg-brand-deep py-10 text-sm text-brand-soft">
        <div class="wrap grid gap-8 md:grid-cols-[1.2fr_2fr_1fr]">
            <div>
                <x-logo light />
                <p class="mt-3 leading-relaxed">Marketplace sewa motor &amp; mobil dari rental lokal di Yogyakarta, Lombok, Malang–Batu, Bali, dan Labuan Bajo.</p>
            </div>
            <div>
                <h4 class="mb-2 text-[15px] font-semibold text-white">Tentang</h4>
                <p class="leading-relaxed">Rodalokal menghubungkan penyewa dengan rental lokal terverifikasi. Pembayaran ditahan sampai sewa selesai. Pembayaran dan pelacakan di versi ini masih simulasi.</p>
                <a class="mt-2 inline-block font-semibold text-white hover:underline" href="{{ route('photo-credits') }}">Kredit foto</a>
            </div>
            <div>
                <h4 class="mb-2 text-[15px] font-semibold text-white">Untuk rental</h4>
                <a class="block py-0.5 hover:text-white" href="{{ route('mitra.register') }}">Daftar mitra</a>
                <a class="block py-0.5 hover:text-white" href="{{ route('mitra.login') }}">Masuk panel mitra</a>
            </div>
        </div>
    </footer>
</body>
</html>
```

- [ ] **Step 5: Tes + build + commit**

```bash
npm run build && php artisan test
git add resources/views/components/logo.blade.php resources/views/components/site-layout.blade.php resources/views/components/nav-pill.blade.php tests/Feature/TampilanTest.php
git commit -m "feat(tampilan): navbar hijau muda dengan Daftarkan rental, logo baru, footer hijau tua"
```

Bila ada tes lama yang mencari "Mitra rental" di halaman pelanggan, sesuaikan ke "Daftarkan rental".

---

### Task 3: Sidebar panel mitra

**Files:**
- Modify: `resources/views/components/mitra-layout.blade.php`
- Create: `resources/views/components/mitra-nav-link.blade.php`
- Modify: `tests/Feature/TampilanTest.php`

- [ ] **Step 1: Tes yang gagal**

```php
    public function test_mitra_layout_has_sidebar_with_partner_info(): void
    {
        $partner = \App\Models\Partner::factory()->create(['name' => 'Rental Uji Tampilan']);

        $this->actingAs($partner, 'partner')->get('/mitra')
            ->assertOk()
            ->assertSee('data-mitra-sidebar', false)
            ->assertSee('Rental Uji Tampilan')
            ->assertSee('Profil rental')
            ->assertDontSee('fonts.googleapis.com');
    }
```

Run:
```bash
php artisan test --filter=test_mitra_layout
```
Expected: FAIL.

- [ ] **Step 2: Buat `resources/views/components/mitra-nav-link.blade.php`**

```blade
@props(['href', 'active' => false])
<a href="{{ $href }}" @if ($active) aria-current="page" @endif @class([
    'flex items-center justify-between gap-3 whitespace-nowrap rounded-[10px] px-3 py-2.5 text-sm font-semibold text-brand-deep transition',
    'bg-white shadow-sm' => $active,
    'hover:bg-white/60' => ! $active,
])>{{ $slot }}</a>
```

- [ ] **Step 3: Tulis ulang `resources/views/components/mitra-layout.blade.php`**

```blade
@props(['title' => null])
@php($me = auth('partner')->user())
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
    <aside data-mitra-sidebar class="z-[1100] bg-brand-tint lg:fixed lg:inset-y-0 lg:left-0 lg:w-64 lg:overflow-y-auto">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 lg:block lg:px-3.5 lg:py-5">
            <a href="{{ route('mitra.dashboard') }}" class="lg:mx-2 lg:mb-6 lg:block"><x-logo /></a>
            <nav class="order-last -mx-4 flex w-full gap-1 overflow-x-auto px-4 lg:order-none lg:mx-0 lg:grid lg:w-auto lg:px-0" aria-label="Menu mitra">
                <x-mitra-nav-link :href="route('mitra.dashboard')" :active="request()->routeIs('mitra.dashboard')">Pesanan</x-mitra-nav-link>
                <x-mitra-nav-link :href="route('mitra.vehicles.index')" :active="request()->routeIs('mitra.vehicles.*')">Armada</x-mitra-nav-link>
                <x-mitra-nav-link :href="route('mitra.chat.index')" :active="request()->routeIs('mitra.chat.*')">Chat</x-mitra-nav-link>
                <x-mitra-nav-link :href="route('mitra.tracking.index')" :active="request()->routeIs('mitra.tracking.*')">
                    <span>Lacak armada</span>
                    @if ($openAlertCount)<span class="count count-bad">{{ $openAlertCount }}</span>@endif
                </x-mitra-nav-link>
                <x-mitra-nav-link :href="route('mitra.profile.edit')" :active="request()->routeIs('mitra.profile.*')">Profil rental</x-mitra-nav-link>
                <form method="POST" action="{{ route('mitra.logout') }}">
                    @csrf
                    <button class="w-full whitespace-nowrap rounded-[10px] px-3 py-2.5 text-left text-sm font-semibold text-muted hover:bg-white/60">Keluar</button>
                </form>
            </nav>
            @if ($me)
                <div class="ml-auto rounded-xl bg-white px-3.5 py-3 text-xs leading-relaxed text-slate-600 lg:ml-0 lg:mt-6">
                    <b class="block text-[13px] text-brand-deep">{{ $me->name }}</b>
                    <span class="hidden lg:inline">{{ $me->area }} · mitra sejak {{ $me->since_year }} · komisi {{ (int) round(config('rodalokal.commission_rate') * 100) }}% dari nilai sewa</span>
                </div>
            @endif
        </div>
    </aside>

    <div class="lg:pl-64">
        <x-flash />
        <main class="px-4 py-7 sm:px-8 lg:px-10">{{ $slot }}</main>
    </div>
</body>
</html>
```

Catatan: `x-flash` memakai `.wrap`. Di dalam kolom konten itu tidak masalah.

- [ ] **Step 4: Tes + build + commit**

```bash
npm run build && php artisan test
git add resources/views/components/mitra-layout.blade.php resources/views/components/mitra-nav-link.blade.php tests/Feature/TampilanTest.php
git commit -m "feat(tampilan): panel mitra dengan sidebar hijau muda ala asetkita"
```

---

### Task 4: Layout akun + komponen Breeze + halaman akun pelanggan

**Files:**
- Create: `resources/views/components/auth-layout.blade.php`, `resources/views/components/auth-roles.blade.php`, `resources/views/components/demo-accounts.blade.php`
- Modify: `resources/views/components/{primary-button,secondary-button,danger-button,text-input,input-label,input-error,auth-session-status}.blade.php`
- Modify: `resources/views/auth/{login,register,forgot-password,reset-password,confirm-password,verify-email}.blade.php`
- Delete: `resources/views/layouts/app.blade.php`, `resources/views/layouts/navigation.blade.php`, `app/View/Components/AppLayout.php`, `resources/views/components/{application-logo,dropdown,dropdown-link,nav-link,responsive-nav-link}.blade.php`
- Modify: `resources/views/layouts/guest.blade.php` (sementara; dihapus di Task 5)
- Modify: `tests/Feature/TampilanTest.php`

- [ ] **Step 1: Tes yang gagal**

```php
    public function test_customer_auth_pages_use_auth_layout_in_indonesian_without_laravel_logo(): void
    {
        foreach (['/login' => 'Lupa kata sandi?', '/register' => 'Ulangi kata sandi', '/forgot-password' => 'Kirim tautan reset'] as $url => $text) {
            $this->get($url)
                ->assertOk()
                ->assertSee('data-auth-layout', false)
                ->assertSee('data-logo="rodalokal"', false)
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

Run:
```bash
php artisan test --filter=TampilanTest
```
Expected: dua tes baru FAIL.

- [ ] **Step 2: `resources/views/components/auth-layout.blade.php`**

```blade
@props(['title', 'photo' => 'honda-scoopy', 'background' => 'toyota-rush', 'heading', 'note' => null, 'wide' => false])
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
    <header class="bg-brand-tint">
        <div class="wrap flex h-[72px] items-center justify-between gap-4">
            <a href="{{ route('home') }}"><x-logo /></a>
            <nav class="flex items-center gap-5 text-sm font-semibold text-brand-deep">
                <a href="{{ route('home') }}" class="hidden hover:text-brand sm:inline">Cari kendaraan</a>
                <a href="{{ route('mitra.register') }}" class="rounded-full border border-brand/40 bg-white/60 px-3.5 py-1.5 hover:border-brand hover:bg-white">Daftarkan rental</a>
            </nav>
        </div>
    </header>

    <div data-auth-layout class="lg:grid lg:min-h-[calc(100vh-72px)] lg:grid-cols-[3fr_9fr]">
        <aside class="relative hidden overflow-hidden bg-brand px-9 pb-72 pt-14 lg:block">
            <h1 class="text-[38px] font-extrabold leading-[1.15] text-white drop-shadow">{{ $heading }}</h1>
            @if ($note)<p class="mt-3.5 text-sm leading-relaxed text-brand-soft">{{ $note }}</p>@endif
            <div class="absolute inset-x-7 bottom-7 h-56 overflow-hidden rounded-[18px] border-4 border-white/35">
                <img src="{{ asset('images/kendaraan/'.$photo.'.jpg') }}" alt="" class="h-full w-full object-cover">
            </div>
        </aside>
        <main class="relative bg-cover bg-center px-4 py-8 sm:px-8 lg:flex lg:items-center lg:py-14" style="background-image: url('{{ asset('images/kendaraan/'.$background.'.jpg') }}')">
            <div class="absolute inset-0 bg-white/75"></div>
            <div @class([
                'relative mx-auto w-full rounded-[22px] border border-line bg-white/85 px-6 py-9 shadow-[0_18px_50px_rgba(15,42,34,.12)] backdrop-blur sm:px-12 sm:py-11',
                'max-w-xl' => ! $wide,
                'max-w-2xl' => $wide,
            ])>
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
```

- [ ] **Step 3: `resources/views/components/auth-roles.blade.php`**

```blade
@props(['active'])
<div {{ $attributes->merge(['class' => 'flex gap-2']) }}>
    @foreach (['pelanggan' => ['Pelanggan', route('login')], 'mitra' => ['Mitra rental', route('mitra.login')]] as $key => [$label, $href])
        <a href="{{ $href }}" @class([
            'rounded-full border px-3 py-1.5 text-xs font-semibold transition',
            'border-brand/40 bg-brand-soft text-brand-deep' => $active === $key,
            'border-line text-muted hover:border-brand hover:text-brand' => $active !== $key,
        ])>{{ $label }}</a>
    @endforeach
</div>
```

- [ ] **Step 4: `resources/views/components/demo-accounts.blade.php`**

```blade
@props(['role' => 'pelanggan'])
@if (app()->isLocal())
    <p class="mt-4 rounded-[10px] border border-dashed border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-600">
        Akun demo: <b>{{ $role === 'mitra' ? 'mitra@rodalokal.test' : 'pelanggan@rodalokal.test' }}</b> / <b>password</b>
    </p>
@endif
```

- [ ] **Step 5: Komponen Breeze**

`primary-button.blade.php`:
```blade
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn']) }}>{{ $slot }}</button>
```
`secondary-button.blade.php`:
```blade
<button {{ $attributes->merge(['type' => 'button', 'class' => 'btn-ghost']) }}>{{ $slot }}</button>
```
`danger-button.blade.php`:
```blade
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn bg-red-600 hover:bg-red-700']) }}>{{ $slot }}</button>
```
`text-input.blade.php`:
```blade
@props(['disabled' => false])
<input @disabled($disabled) {{ $attributes->merge(['class' => 'input']) }}>
```
`input-label.blade.php`:
```blade
@props(['value'])
<label {{ $attributes->merge(['class' => 'field-label']) }}>{{ $value ?? $slot }}</label>
```
`input-error.blade.php`:
```blade
@props(['messages'])
@if ($messages)
    <ul {{ $attributes->merge(['class' => 'space-y-1 text-sm font-medium text-red-600']) }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
```
`auth-session-status.blade.php`:
```blade
@props(['status'])
@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-[10px] bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800']) }}>{{ $status }}</div>
@endif
```

- [ ] **Step 6: `resources/views/auth/login.blade.php`**

```blade
<x-auth-layout title="Masuk" photo="honda-scoopy" background="toyota-rush" heading="Sewa kendaraan dari rental lokal dalam sekejap" note="Bandingkan harga, lihat lokasi di peta, bayar aman.">
    <p class="text-right text-sm">Belum punya akun? <a class="link" href="{{ route('register') }}">Daftar sekarang</a></p>
    <x-auth-roles active="pelanggan" class="mt-4" />
    <h1 class="mt-4 text-2xl">Masuk sebagai pelanggan ke <span class="text-brand">rodalokal</span></h1>
    <p class="mt-1 text-sm text-muted">Pakai email yang kamu daftarkan.</p>

    <x-auth-session-status class="mt-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-6 grid gap-4">
        @csrf
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <div class="flex items-baseline justify-between">
                <x-input-label for="password" value="Kata sandi" />
                @if (Route::has('password.request'))
                    <a class="link text-[13px]" href="{{ route('password.request') }}">Lupa kata sandi?</a>
                @endif
            </div>
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <label for="remember_me" class="inline-flex items-center gap-2 text-sm">
            <input id="remember_me" type="checkbox" name="remember" class="rounded border-slate-300 text-brand focus:ring-brand"> Ingat saya
        </label>
        <x-primary-button class="h-12 w-full">Masuk</x-primary-button>
    </form>
    <x-demo-accounts role="pelanggan" />
</x-auth-layout>
```

- [ ] **Step 7: `resources/views/auth/register.blade.php`**

```blade
<x-auth-layout title="Daftar" photo="yamaha-fazzio" background="toyota-avanza" heading="Satu akun untuk sewa di banyak kota" note="Uangmu ditahan sampai sewa selesai, kontak rental terbuka setelah pesanan dikonfirmasi.">
    <p class="text-right text-sm">Sudah punya akun? <a class="link" href="{{ route('login') }}">Masuk</a></p>
    <h1 class="mt-4 text-2xl">Daftar ke <span class="text-brand">rodalokal</span></h1>
    <p class="mt-1 text-sm text-muted">Gratis. Verifikasi KTP dilakukan saat pertama kali memesan.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 grid gap-4">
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
</x-auth-layout>
```

- [ ] **Step 8: `resources/views/auth/forgot-password.blade.php`**

```blade
<x-auth-layout title="Lupa kata sandi" photo="honda-vario-125" background="mitsubishi-xpander" heading="Tenang, akunmu aman" note="Tautan untuk membuat kata sandi baru hanya dikirim ke email yang terdaftar.">
    <p class="text-right text-sm"><a class="link" href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
    <h1 class="mt-4 text-2xl">Lupa kata sandi</h1>
    <p class="mt-1 text-sm text-muted">Masukkan email akunmu. Kami kirim tautan untuk membuat kata sandi baru.</p>

    <x-auth-session-status class="mt-5" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 grid gap-4">
        @csrf
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <x-primary-button class="h-12 w-full">Kirim tautan reset</x-primary-button>
    </form>
</x-auth-layout>
```

- [ ] **Step 9: `resources/views/auth/reset-password.blade.php`**

```blade
<x-auth-layout title="Kata sandi baru" photo="honda-vario-125" background="mitsubishi-xpander" heading="Satu langkah lagi" note="Buat kata sandi baru, lalu masuk seperti biasa.">
    <h1 class="text-2xl">Buat kata sandi baru</h1>

    <form method="POST" action="{{ route('password.store') }}" class="mt-6 grid gap-4">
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
<x-auth-layout title="Konfirmasi kata sandi" photo="honda-vario-125" background="mitsubishi-xpander" heading="Area aman">
    <h1 class="text-2xl">Konfirmasi kata sandi</h1>
    <p class="mt-1 text-sm text-muted">Masukkan kata sandimu untuk melanjutkan.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-6 grid gap-4">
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
<x-auth-layout title="Verifikasi email" photo="honda-vario-125" background="mitsubishi-xpander" heading="Cek kotak masukmu">
    <h1 class="text-2xl">Verifikasi email</h1>
    <p class="mt-1 text-sm text-muted">Terima kasih sudah mendaftar. Klik tautan yang kami kirim ke emailmu untuk memverifikasi akun. Belum menerima? Kami bisa kirim ulang.</p>

    @if (session('status') == 'verification-link-sent')
        <div class="mt-5 rounded-[10px] bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">Tautan verifikasi baru sudah dikirim ke emailmu.</div>
    @endif

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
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

- [ ] **Step 12: Hapus sisa Breeze yang tak terpakai**

Pastikan dulu tidak ada pemakaian:
```bash
cd /d/rodalokal && grep -rn "x-app-layout\|layouts.app\|layouts.navigation\|x-application-logo\|x-dropdown\|x-nav-link\|x-responsive-nav-link" resources app
```
Expected: hanya `layouts/guest.blade.php` (memakai `x-application-logo`) dan file yang akan dihapus.

Lalu:
1. Ganti `<x-application-logo class="w-20 h-20 fill-current text-gray-500" />` di `layouts/guest.blade.php` dengan `<x-logo />`. Layout ini masih dipakai halaman mitra sampai Task 5.
2. Hapus file-file berikut:
   ```bash
   git rm resources/views/layouts/app.blade.php resources/views/layouts/navigation.blade.php app/View/Components/AppLayout.php resources/views/components/application-logo.blade.php resources/views/components/dropdown.blade.php resources/views/components/dropdown-link.blade.php resources/views/components/nav-link.blade.php resources/views/components/responsive-nav-link.blade.php
   ```

- [ ] **Step 13: Tes + build + commit**

```bash
npm run build && php artisan test
```
Expected: semua lulus, termasuk `tests/Feature/Auth`. Bila tes Breeze mencari teks Inggris, sesuaikan ke teks Indonesia yang baru.

```bash
git add -A resources app tests
git commit -m "feat(tampilan): layout akun ala asetkita (panel hijau + kartu transparan), halaman akun pelanggan berbahasa Indonesia"
```

---

### Task 5: Halaman akun mitra

**Files:**
- Modify: `resources/views/mitra/auth/login.blade.php`, `resources/views/mitra/auth/register.blade.php`
- Modify: `resources/views/components/location-picker.blade.php`
- Delete: `resources/views/layouts/guest.blade.php`, `app/View/Components/GuestLayout.php`
- Modify: `tests/Feature/TampilanTest.php`

- [ ] **Step 1: Tes yang gagal**

```php
    public function test_mitra_auth_pages_use_auth_layout(): void
    {
        foreach (['/mitra/login' => 'Masuk sebagai mitra rental', '/mitra/register' => 'Titik lokasi rental'] as $url => $text) {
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
<x-auth-layout title="Masuk mitra" photo="toyota-innova-reborn" background="honda-adv-160" heading="Kelola rentalmu dari satu panel" note="Terima pesanan, atur armada, dan pantau posisi kendaraan yang sedang disewa.">
    <p class="text-right text-sm">Belum jadi mitra? <a class="link" href="{{ route('mitra.register') }}">Daftar</a></p>
    <x-auth-roles active="mitra" class="mt-4" />
    <h1 class="mt-4 text-2xl">Masuk sebagai mitra rental</h1>
    <p class="mt-1 text-sm text-muted">Kelola pesanan, armada, dan pelacakan kendaraanmu.</p>

    <form method="POST" action="{{ route('mitra.login') }}" class="mt-6 grid gap-4">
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
            <input id="remember" type="checkbox" name="remember" class="rounded border-slate-300 text-brand focus:ring-brand"> Ingat saya
        </label>
        <x-primary-button class="h-12 w-full">Masuk</x-primary-button>
    </form>
    <x-demo-accounts role="mitra" />
</x-auth-layout>
```

Sebelum menulis, cek `tests/Feature/MitraAuthTest.php`. Bila ada tes yang mencari teks "Belum jadi mitra? Daftar" sebagai satu potongan HTML utuh, sesuaikan supaya tetap cocok.

- [ ] **Step 3: `resources/views/mitra/auth/register.blade.php`**

```blade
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
```

- [ ] **Step 4: `components/location-picker.blade.php`**

Wadah peta memakai `rounded-xl`, tombol "Pakai lokasi saya" memakai `btn-out btn-sm`. Teks, atribut Alpine, dan input tersembunyi tetap.

- [ ] **Step 5: Hapus layout tamu**

```bash
grep -rn "x-guest-layout\|GuestLayout\|layouts.guest" resources app tests
```
Expected: kosong, kecuali file yang dihapus.

```bash
git rm resources/views/layouts/guest.blade.php app/View/Components/GuestLayout.php
```

- [ ] **Step 6: Tes + build + commit**

```bash
npm run build && php artisan test
git add -A resources app tests
git commit -m "feat(tampilan): halaman masuk/daftar mitra memakai layout akun baru"
```

---

### Task 6: Beranda/pencarian dan kartu kendaraan ala asetkita

**Files:**
- Modify: `resources/views/search/index.blade.php`
- Modify: `resources/views/components/vehicle-card.blade.php`
- Modify: `tests/Feature/TampilanTest.php`

- [ ] **Step 1: Tes yang gagal**

```php
    public function test_search_page_has_photo_banner_rental_band_and_asetkita_cards(): void
    {
        $vehicle = \App\Models\Vehicle::factory()->create([
            'model' => 'Honda Scoopy', 'photo_path' => 'images/kendaraan/honda-scoopy.jpg',
        ]);

        $this->get(route('search', $vehicle->city))
            ->assertOk()
            ->assertSee('data-hero-banner', false)
            ->assertSee('images/kendaraan/honda-scoopy.jpg')
            ->assertSee('Rekomendasi di '.$vehicle->city->name)
            ->assertSee('Rental di '.$vehicle->city->name)
            ->assertSee($vehicle->partner->name)
            ->assertSee('Cara sewa di Rodalokal')
            ->assertSee('data-card-specs', false)
            ->assertSee($vehicle->rentLabel());
    }
```

Run:
```bash
php artisan test --filter=test_search_page_has
```
Expected: FAIL.

- [ ] **Step 2: Tulis ulang `resources/views/components/vehicle-card.blade.php`**

```blade
@props(['vehicle', 'days'])
@php
    $partner = $vehicle->partner;
    $inCompare = in_array($vehicle->id, $compareIds ?? [], true);
    $extra = match (true) {
        $vehicle->delivery_fee === 0 => ['truck', 'Gratis antar'],
        $vehicle->delivery_fee !== null => ['truck', 'Bisa diantar'],
        $vehicle->deposit === 0 => ['wallet', 'Tanpa deposit'],
        default => ['wallet', 'Deposit '.rupiah($vehicle->deposit)],
    };
@endphp
<article id="kendaraan-{{ $vehicle->id }}" class="group relative flex scroll-mt-24 flex-col rounded-2xl p-1.5 transition {{ $vehicle->bookable ? '' : 'opacity-60' }}"
    :class="selected === {{ $vehicle->partner_id }} && 'bg-brand-soft ring-2 ring-brand'">
    <div class="relative grid aspect-[16/11] place-items-center overflow-hidden rounded-[14px] bg-brand-soft/60 text-brand">
        <x-vehicle-photo :vehicle="$vehicle" icon-class="w-1/2" />
        <span class="absolute left-2.5 top-2.5 flex gap-1.5">
            <span class="badge">{{ $vehicle->rentLabel() }}</span>
            @unless ($vehicle->bookable)<span class="badge bg-red-600 text-white">Penuh</span>@endunless
        </span>
        <span class="plate absolute bottom-2.5 left-2.5">{{ $vehicle->maskedPlate() }}</span>
    </div>
    <div class="flex flex-1 flex-col px-1 pt-3">
        <p class="text-xl font-extrabold tabular-nums text-ink">{{ rupiah($vehicle->price_per_day) }} <span class="text-[13px] font-medium text-muted">/hari</span></p>
        <a href="{{ route('vehicles.show', $vehicle) }}" class="mt-0.5 text-[15px] font-bold after:absolute after:inset-0 after:content-['']">{{ $vehicle->model }} · {{ $vehicle->year }}</a>
        <p class="mt-0.5 text-[13px] text-muted">{{ $partner->name }} · {{ $partner->area }} · {{ km($vehicle->distance_km) }}</p>
        <hr class="my-2.5 border-slate-300">
        <div data-card-specs class="flex flex-wrap items-center gap-x-3.5 gap-y-1 text-[12.5px] text-slate-700">
            <span class="inline-flex items-center gap-1.5"><x-icon name="gear" class="h-[15px] w-[15px] text-brand" />{{ $vehicle->transmission }}</span>
            <span class="inline-flex items-center gap-1.5"><x-icon name="users" class="h-[15px] w-[15px] text-brand" />{{ $vehicle->capacity_label }}</span>
            <span class="inline-flex items-center gap-1.5"><x-icon :name="$extra[0]" class="h-[15px] w-[15px] text-brand" />{{ $extra[1] }}</span>
        </div>
        <div class="mt-auto flex items-center justify-between gap-2 pt-2.5">
            <form method="POST" action="{{ route($inCompare ? 'compare.remove' : 'compare.add', $vehicle) }}" class="relative z-10">
                @csrf
                @if ($inCompare) @method('DELETE') @endif
                <button class="-ml-1 inline-flex items-center gap-2 rounded-lg px-1 py-1 text-[12.5px] font-semibold text-slate-700 hover:bg-slate-100" aria-pressed="{{ $inCompare ? 'true' : 'false' }}">
                    <span @class(['grid h-4 w-4 place-items-center rounded border', 'border-brand bg-brand text-white' => $inCompare, 'border-slate-400 bg-white' => ! $inCompare])>
                        @if ($inCompare)<x-icon name="check" class="h-3 w-3" />@endif
                    </span>
                    Bandingkan
                </button>
            </form>
            <span class="text-[12.5px] text-muted"><span class="text-accent">★</span> {{ $partner->ratingLabel() }} ({{ $partner->trips_count }})</span>
        </div>
    </div>
</article>
```

Catatan foto: `x-vehicle-photo` sudah membuat `img` memenuhi wadah. Tambahkan efek zoom halus saat hover dengan mengubah kelas `img` di `components/vehicle-photo.blade.php` menjadi:
```
absolute inset-0 h-full w-full object-cover transition duration-300 group-hover:scale-105
```

- [ ] **Step 3: Tulis ulang `resources/views/search/index.blade.php`**

Ganti seluruh isi file dengan kode di bawah. Logika filter/urut/peta disalin dari versi lama.

```blade
@php
    $heroVehicle = $vehicles->first(fn ($v) => $v->photo_path);
    $rentals = $vehicles->pluck('partner')->unique('id')->values();
@endphp
<x-site-layout :title="'Sewa motor & mobil di '.$city->name">
    <section class="px-4 lg:px-14">
        <div data-hero-banner class="relative h-[400px] rounded-b-[28px] bg-brand-deep bg-cover bg-[center_60%] sm:h-[430px]"
            @if ($heroVehicle) style="background-image: url('{{ $heroVehicle->photoUrl() }}')" @endif>
            <div class="absolute inset-0 rounded-b-[28px] bg-gradient-to-r from-brand-deep/75 via-brand-deep/30 to-transparent"></div>
            <h1 class="absolute left-6 top-12 max-w-xl text-[34px] font-extrabold leading-[1.12] text-white drop-shadow-lg sm:left-14 sm:top-16 sm:text-[46px]">Sewa motor &amp; mobil dari rental lokal, dalam sekejap.</h1>
            <form method="GET" action="{{ route('search.go') }}" class="absolute inset-x-3 -bottom-24 mx-auto max-w-[980px] rounded-2xl bg-brand-deep p-4 text-white shadow-[0_18px_40px_rgba(8,64,47,.25)] sm:inset-x-8 sm:-bottom-16 sm:px-5 sm:pb-5">
                <p class="mb-3 text-center text-sm font-semibold sm:text-[17px]">Bandingkan harga rental di sekitarmu, bayar aman lewat Rodalokal</p>
                <div class="grid gap-1 rounded-[10px] bg-white p-1.5 text-ink sm:grid-cols-2 lg:grid-cols-[1.3fr_1fr_1fr_auto] lg:gap-0">
                    <label class="px-3.5 py-1.5 lg:border-r lg:border-line">
                        <span class="block text-[11px] font-medium text-muted">Kota</span>
                        <select name="kota" class="w-full border-0 bg-transparent p-0 pr-7 text-sm font-semibold focus:ring-0">
                            @foreach ($cities as $c)
                                <option value="{{ $c->slug }}" @selected($c->is($city))>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="px-3.5 py-1.5 lg:border-r lg:border-line">
                        <span class="block text-[11px] font-medium text-muted">Tanggal ambil</span>
                        <input type="date" name="mulai" value="{{ $filters->start->toDateString() }}" min="{{ today()->toDateString() }}" class="w-full border-0 bg-transparent p-0 text-sm font-semibold focus:ring-0">
                    </label>
                    <label class="px-3.5 py-1.5">
                        <span class="block text-[11px] font-medium text-muted">Tanggal kembali</span>
                        <input type="date" name="selesai" value="{{ $filters->end->toDateString() }}" min="{{ $filters->start->copy()->addDay()->toDateString() }}" class="w-full border-0 bg-transparent p-0 text-sm font-semibold focus:ring-0">
                    </label>
                    @foreach ($filters->persistentExceptDates() as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <button class="btn rounded-lg sm:col-span-2 lg:col-span-1 lg:px-7">Cari kendaraan</button>
                </div>
            </form>
        </div>
    </section>

    <ul class="wrap mt-32 flex flex-wrap justify-center gap-x-8 gap-y-2 text-[13px] text-muted sm:mt-24">
        <li><b class="text-brand">✓</b> Rental dicek legalitasnya</li>
        <li><b class="text-brand">✓</b> Uang ditahan sampai sewa selesai</li>
        <li><b class="text-brand">✓</b> 100% kembali jika rental batal</li>
    </ul>

    <div class="wrap pt-10" x-data="{ selected: null, view: 'list' }" @rental-selected.window="selected = $event.detail.id">
        <div class="section-head">
            <div>
                <h2>Rekomendasi di {{ $city->name }}</h2>
                <p>{{ $vehicles->count() }} kendaraan · {{ $filters->start->translatedFormat('D, j M') }} – {{ $filters->end->translatedFormat('D, j M') }} · {{ $filters->days() }} hari</p>
            </div>
            <div class="flex items-center gap-2">
                <form method="GET" action="{{ route('search', $city) }}">
                    @foreach (Arr::except($filters->query(), ['urut']) as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <select name="urut" class="input w-auto py-2 font-semibold" onchange="this.form.submit()" aria-label="Urutkan">
                        @foreach (['rekomendasi' => 'Urutkan: Rekomendasi', 'termurah' => 'Harga termurah', 'terdekat' => 'Terdekat dari '.$city->center_label, 'rating' => 'Rating tertinggi'] as $value => $label)
                            <option value="{{ $value }}" @selected($filters->urut === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <noscript><button class="btn-ghost btn-sm">Urutkan</button></noscript>
                </form>
                <button type="button" class="btn-out lg:hidden" @click="view = view === 'list' ? 'map' : 'list'; view === 'map' && $dispatch('map-shown')" x-text="view === 'list' ? 'Lihat di peta' : 'Lihat daftar'">Lihat di peta</button>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            @foreach (['semua' => 'Semua', 'motor' => 'Motor', 'mobil' => 'Mobil'] as $value => $label)
                <a href="{{ $filters->url($city, ['jenis' => $value]) }}" @if ($filters->type === $value) aria-current="true" @endif @class(['tog', 'tog-on' => $filters->type === $value])>{{ $label }}</a>
            @endforeach
            <a href="{{ $filters->url($city, ['antar' => $filters->antar ? null : 1]) }}" @if ($filters->antar) aria-current="true" @endif @class(['tog', 'tog-on' => $filters->antar])>Bisa diantar</a>
            <a href="{{ $filters->url($city, ['tanpa_deposit' => $filters->tanpaDeposit ? null : 1]) }}" @if ($filters->tanpaDeposit) aria-current="true" @endif @class(['tog', 'tog-on' => $filters->tanpaDeposit])>Tanpa deposit</a>
            <a href="{{ $filters->url($city, ['sopir' => $filters->sopir === 'lepas' ? null : 'lepas']) }}" @if ($filters->sopir === 'lepas') aria-current="true" @endif @class(['tog', 'tog-on' => $filters->sopir === 'lepas'])>Lepas kunci</a>
            <a href="{{ $filters->url($city, ['sopir' => $filters->sopir === 'sopir' ? null : 'sopir']) }}" @if ($filters->sopir === 'sopir') aria-current="true" @endif @class(['tog', 'tog-on' => $filters->sopir === 'sopir'])>Dengan sopir</a>
        </div>

        <div class="grid gap-6 pb-12 pt-5 lg:grid-cols-[minmax(0,1fr)_400px] lg:items-start">
            <section class="min-w-0" :class="view === 'map' && 'hidden lg:block'">
                @if ($vehicles->isEmpty())
                    <div class="grid justify-items-center gap-2 rounded-2xl bg-mint p-10 text-center">
                        <h3 class="text-lg">Belum ada yang cocok</h3>
                        <p class="text-muted">Coba hapus filter, atau pilih kota lain.</p>
                        <a class="btn-out" href="{{ $filters->url($city, ['jenis' => 'semua', 'antar' => null, 'tanpa_deposit' => null, 'sopir' => null]) }}">Hapus filter</a>
                    </div>
                @else
                    <div class="grid gap-x-4 gap-y-6 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($vehicles as $vehicle)
                            <x-vehicle-card :vehicle="$vehicle" :days="$filters->days()" />
                        @endforeach
                    </div>
                @endif
            </section>

            <aside class="grid gap-2 lg:sticky lg:top-24" :class="view === 'list' && 'hidden lg:grid'"
                x-data="searchMap(@js($mapConfig))" @map-shown.window="resize()">
                <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-soft">
                    <div x-ref="map" class="h-[440px]" role="region" aria-label="Peta lokasi rental di {{ $city->name }}"></div>
                    <p class="px-4 py-3 text-sm text-muted" x-show="!selected">Klik label harga di peta untuk menyorot rental itu di daftar.</p>
                    <div class="flex items-center justify-between gap-2 px-4 py-3 text-sm" x-show="selected" x-cloak>
                        <span x-text="selectedText()"></span>
                        <button type="button" class="btn-ghost btn-sm" @click="select(selected)">Tampilkan semua</button>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    <section class="band">
        <div class="wrap py-10">
            <div class="section-head">
                <div>
                    <h2>Rental di {{ $city->name }}</h2>
                    <p>Rental lokal yang armadanya muncul di pencarian ini</p>
                </div>
                <a class="btn-out" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ urlencode('rental motor '.$city->name) }}">Buka di Google Maps</a>
            </div>
            <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($rentals as $rental)
                    <div class="flex justify-between gap-3 rounded-2xl border border-line bg-white px-4 py-3.5">
                        <div>
                            <b class="block text-[15px]">{{ $rental->name }}</b>
                            <span class="text-[13px] text-muted">{{ $rental->area }} · membalas {{ $rental->response_label }}</span>
                        </div>
                        <span class="whitespace-nowrap font-bold text-brand"><span class="text-accent">★</span> {{ $rental->ratingLabel() }}</span>
                    </div>
                @endforeach
                <div class="flex items-center justify-between gap-3 rounded-2xl border border-brand/30 bg-brand-soft px-4 py-3.5">
                    <div>
                        <b class="block text-[15px]">Punya rental motor/mobil?</b>
                        <span class="text-[13px] text-muted">Daftar gratis, komisi {{ (int) round(config('rodalokal.commission_rate') * 100) }}% hanya saat ada pesanan.</span>
                    </div>
                    <a class="btn btn-sm" href="{{ route('mitra.register') }}">Daftar</a>
                </div>
            </div>
        </div>
    </section>

    <section class="wrap py-12" aria-label="Cara kerja">
        <div class="section-head">
            <div>
                <h2>Cara sewa di Rodalokal</h2>
                <p>Tiga langkah, tanpa titip KTP fisik</p>
            </div>
        </div>
        <div class="mt-5 grid gap-5 md:grid-cols-3">
            @foreach ([
                ['Cari & bandingkan', 'Lihat harga dan lokasi di peta. Centang "Bandingkan" untuk menjajarkan 2–3 rental.'],
                ['Bayar aman', 'Uang ditahan platform. Kontak dan alamat rental terbuka setelah pesanan dikonfirmasi.'],
                ['Ambil & jalan', 'Serah terima dengan foto kondisi. Deposit kembali otomatis setelah kendaraan dikembalikan.'],
            ] as $i => [$title, $text])
                <div class="rounded-2xl bg-slate-100 p-6">
                    <span class="mb-3 grid h-10 w-10 place-items-center rounded-xl bg-brand font-bold text-white">{{ $i + 1 }}</span>
                    <h3 class="text-base">{{ $title }}</h3>
                    <p class="mt-1 text-sm leading-relaxed text-muted">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </section>
</x-site-layout>
```

Pastikan `$cities` tersedia di view. Sekarang sudah dipakai select kota lama, jadi seharusnya ada. Bila `Partner::response_label` tidak ada, ambil nama atribut yang benar dari `vehicles/show.blade.php`, yang memakai `$partner->response_label`.

- [ ] **Step 4: Tes + build + commit**

```bash
npm run build && php artisan test
git add resources/views/search/index.blade.php resources/views/components/vehicle-card.blade.php resources/views/components/vehicle-photo.blade.php tests/Feature/TampilanTest.php
git commit -m "feat(tampilan): beranda ala asetkita — banner foto, kotak cari hijau tua, kartu harga-di-atas, daftar rental"
```

---

### Task 7: Detail kendaraan, bandingkan, kredit foto, baki bandingkan

**Files:**
- Modify: `resources/views/vehicles/show.blade.php`
- Modify: `resources/views/compare/index.blade.php`
- Modify: `resources/views/photo-credits.blade.php`
- Modify: `resources/views/partials/compare-tray.blade.php`

- [ ] **Step 1: `vehicles/show.blade.php`, foto dan spesifikasi**

- Wadah foto: `rounded-2xl` → `rounded-[20px]`, `aspect-[21/9]` → `aspect-[16/9] sm:aspect-[21/9]`.
- Chip "GPS aktif": `chip chip-ok` → `badge`.
- Chip "Penuh di tanggal ini": `chip chip-bad` → `badge bg-red-600 text-white`.
- Judul: `text-2xl sm:text-3xl` → `text-3xl sm:text-[34px]`.
- Ganti `<dl class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">…</dl>` dengan:

```blade
                <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ([
                        ['gear', 'Jenis sewa', $vehicle->rentLabel()],
                        ['users', 'Transmisi · kapasitas', $vehicle->transmission.' · '.$vehicle->capacity_label],
                        ['wallet', 'Deposit', $vehicle->deposit ? rupiah($vehicle->deposit) : 'Tanpa deposit'],
                        ['truck', 'Antar-jemput', $vehicle->deliveryLabel()],
                    ] as [$icon, $term, $value])
                        <div class="flex gap-3 rounded-2xl bg-mint px-3.5 py-3">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white text-brand"><x-icon :name="$icon" /></span>
                            <div><dt class="text-xs text-muted">{{ $term }}</dt><dd class="text-sm font-semibold">{{ $value }}</dd></div>
                        </div>
                    @endforeach
                </dl>
```

- [ ] **Step 2: Sisa `vehicles/show.blade.php`**

| Lama | Baru |
|---|---|
| kotak `rounded-xl bg-slate-100` | `rounded-2xl bg-mint` |
| judul bagian `text-lg` | `text-xl` |
| tombol pesan | `btn h-12 w-full text-base` |
| tombol sekunder | `btn-out` |

Struktur, teks, dan Alpine tetap.

- [ ] **Step 3: `compare/index.blade.php`**

- Kolom kendaraan: wadah foto `rounded-xl`, nama `font-bold`, harga `text-xl font-extrabold`.
- Sorotan nilai terbaik tetap hijau (`bg-brand-soft text-brand`).
- Tabel dibungkus `overflow-hidden rounded-2xl border border-line bg-white shadow-soft`.
- Kepala baris: `bg-mint text-xs font-semibold text-muted`.
- Tombol memakai `btn` / `btn-out`.
- Teks yang dicari `CompareTest` tetap.

- [ ] **Step 4: `photo-credits.blade.php`**

```blade
<x-site-layout title="Kredit foto">
    <div class="wrap max-w-3xl py-10">
        <h1 class="text-3xl">Kredit foto</h1>
        <p class="mt-2 text-sm text-muted">Foto contoh kendaraan berasal dari Wikimedia Commons dan dipakai sesuai lisensinya. Foto bisa berbeda dari unit yang disewakan; mitra bisa mengganti dengan foto kendaraannya sendiri.</p>

        <ul class="mt-6 grid gap-3">
            @foreach (config('vehicle_photos.files') as $slug => [$title, $author, $license, $source])
                <li class="flex items-center gap-4 rounded-2xl border border-line bg-white p-3 shadow-soft">
                    <img src="{{ asset("images/kendaraan/{$slug}.jpg") }}" alt="" loading="lazy" class="aspect-[4/3] w-24 shrink-0 rounded-xl object-cover">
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

- [ ] **Step 5: `partials/compare-tray.blade.php`**

Baki berlatar `bg-brand-deep text-white` dengan sudut `rounded-2xl` dan tombol "Bandingkan" `btn-accent`. Teks dan tautan tetap.

- [ ] **Step 6: Tes + build + commit**

```bash
npm run build && php artisan test
git add resources/views/vehicles/show.blade.php resources/views/compare/index.blade.php resources/views/photo-credits.blade.php resources/views/partials/compare-tray.blade.php
git commit -m "feat(tampilan): detail kendaraan dengan kotak spesifikasi berikon, bandingkan dan kredit foto dirapikan"
```

---

### Task 8: Checkout, pesanan, profil pelanggan

**Files:**
- Modify: `resources/views/checkout/create.blade.php`
- Modify: `resources/views/bookings/index.blade.php`, `resources/views/bookings/show.blade.php`
- Modify: `resources/views/profile/edit.blade.php`, `resources/views/profile/partials/*.blade.php`

- [ ] **Step 1: Checkout & pesanan**

| Lama | Baru |
|---|---|
| judul halaman `text-xl` / `text-2xl` | `text-2xl` / `text-3xl` |
| judul bagian di checkout `text-lg` | `text-lg font-bold` dengan nomor langkah `step-n` |
| kartu di `bookings/index` | `.panel` dengan `p-4 transition hover:border-brand`, foto `rounded-xl` |
| tombol utama | `btn h-12` bila tombol kirim formulir utama |
| tombol sekunder | `btn-out` (kecuali `btn-danger`) |
| input file KTP/selfie | tambah kelas `text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white` |

Garis waktu di `bookings/show` tetap hijau. Semua teks tetap.

- [ ] **Step 2: Profil pelanggan**

`profile/edit.blade.php`:
- `<div class="py-12"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">` → `<div class="wrap grid max-w-3xl gap-5 pb-10 pt-4">`, sesuaikan div penutupnya.
- `p-4 sm:p-8 bg-white shadow sm:rounded-lg` → `panel sm:p-8`.
- Judul `<h1 class="text-2xl">Profil</h1>` → `<h1 class="text-3xl">Profil</h1>`.

`profile/partials/*.blade.php`:

| Lama | Baru |
|---|---|
| `text-lg font-medium text-gray-900` | `text-lg font-bold text-ink` |
| `text-sm text-gray-600` | `text-sm text-muted` |
| `text-gray-800` / `text-gray-900` | `text-ink` |
| `underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500` | `link text-sm` |
| `mt-1 block w-full` pada `x-text-input` | `mt-1` |

Terjemahkan teks Breeze berikut. Bila `ProfileTest` mencari teks lama, sesuaikan tesnya.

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

- [ ] **Step 3: Tes + build + commit**

```bash
npm run build && php artisan test
git add resources/views/checkout resources/views/bookings resources/views/profile tests
git commit -m "feat(tampilan): checkout, pesanan, dan profil pelanggan dirapikan, profil berbahasa Indonesia"
```

---

### Task 9: Dashboard mitra, kartu pesanan, armada

**Files:**
- Modify: `resources/views/mitra/dashboard.blade.php`
- Modify: `resources/views/mitra/partials/order-card.blade.php`
- Modify: `resources/views/mitra/fleet/index.blade.php`, `resources/views/mitra/fleet/form.blade.php`

- [ ] **Step 1: Atas dashboard**

Ganti dari awal file sampai penutup kisi statistik (sebelum `<div class="mt-6 grid gap-6 lg:grid-cols-[1.2fr_1fr]">`):

```blade
<x-mitra-layout title="Pesanan">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-[26px] text-brand">Pesanan</h1>
            <p class="text-sm text-muted">{{ $partner->name }} · {{ $partner->area }} · mitra sejak {{ $partner->since_year }} · komisi platform {{ (int) round(config('rodalokal.commission_rate') * 100) }}% dari nilai sewa</p>
        </div>
        <a class="btn" href="{{ route('mitra.vehicles.create') }}">+ Tambah kendaraan</a>
    </div>

    @unless ($partner->hasPreciseLocation())
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm" role="status">
            <span><b>Lokasi rentalmu belum diatur.</b> Pelanggan belum bisa melihat petunjuk arah ke tempatmu.</span>
            <a class="btn btn-sm" href="{{ route('mitra.profile.edit') }}">Atur lokasi</a>
        </div>
    @endunless

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            'Pesanan bulan ini' => $stats['count'],
            'Nilai sewa (GMV)' => rupiah($stats['gmv']),
            'Pendapatan bersih' => rupiah($stats['net']),
            'Rating · tingkat terima' => $stats['rating'].' · '.$stats['acceptance'],
        ] as $label => $value)
            <div class="rounded-2xl bg-mint px-5 py-4">
                <span class="text-[13px] font-medium text-muted">{{ $label }}</span>
                <span class="mt-0.5 block text-[22px] font-bold tabular-nums text-ink">{{ $value }}</span>
            </div>
        @endforeach
    </div>
```

Bila `MitraDashboardTest` mencari `<h1>` berisi nama rental, nama rental sekarang ada di paragraf bawah judul dan di sidebar, jadi `assertSee` tetap lulus.

- [ ] **Step 2: Sisa dashboard**

- Judul bagian `text-lg` → `text-base font-bold`. Isi teks tetap.
- Kotak kosong `rounded-2xl border border-dashed border-slate-300 bg-white` → `rounded-2xl bg-mint`.
- Tabel riwayat:
  - pembungkus `overflow-x-auto rounded-2xl border border-line bg-white shadow-soft` tetap;
  - `<thead>` diberi `bg-mint`.

- [ ] **Step 3: Tulis ulang `mitra/partials/order-card.blade.php`**

```blade
@use('App\Enums\BookingStatus')
@php($pending = $booking->status === BookingStatus::MenungguKonfirmasi)
<div @class([
    'grid gap-4 rounded-2xl border border-line bg-white p-3 sm:grid-cols-[96px_minmax(0,1fr)] xl:grid-cols-[96px_minmax(0,1fr)_auto] xl:items-center',
    'border-l-4 border-l-accent' => $pending,
])>
    <div class="relative hidden h-[72px] w-24 place-items-center overflow-hidden rounded-[10px] bg-brand-soft/60 text-brand sm:grid">
        <x-vehicle-photo :vehicle="$booking->vehicle" icon-class="w-3/4" />
    </div>
    <div class="grid min-w-0 gap-1">
        <div class="flex flex-wrap items-center gap-2">
            <b class="text-[15px]">{{ $booking->vehicle->model }}</b> <span class="plate">{{ $booking->vehicle->maskedPlate() }}</span>
            @if ($pending)
                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">Jawab dalam {{ $booking->minutesLeftToConfirm() }} menit</span>
            @elseif ($booking->status === BookingStatus::Dikonfirmasi)
                <span class="chip chip-brand">Siap diambil</span>
            @else
                <x-status-chip :status="$booking->status" />
            @endif
        </div>
        <p class="text-[13px] text-muted">
            <span class="text-ink">{{ $booking->user->name }}</span> · <span class="font-semibold text-emerald-700">KTP terverifikasi</span> · {{ $booking->code }} ·
            {{ $booking->start_date->translatedFormat('D, j M') }} – {{ $booking->end_date->translatedFormat('D, j M') }} · {{ $booking->days }} hari ·
            {{ $booking->deliver ? 'Diantar ke '.$booking->delivery_address : 'Ambil di lokasi' }}
        </p>
        @if ($booking->note)
            <p class="text-[13px]">Catatan: {{ $booking->note }}</p>
        @endif
        <p class="text-[13px] tabular-nums text-muted">
            Nilai sewa {{ rupiah($booking->subtotal + $booking->delivery_fee) }} · Komisi {{ (int) round(config('rodalokal.commission_rate') * 100) }}% −{{ rupiah($booking->commission_amount) }} ·
            <b class="text-ink">Kamu terima {{ rupiah($booking->partner_payout) }}</b>
        </p>
        @if ($booking->status === BookingStatus::MenungguKonfirmasiKembali)
            <p class="text-[13px]">Penyewa menandai sudah dikembalikan {{ $booking->return_requested_at->diffForHumans() }}. Bila tidak kamu konfirmasi, sistem mengonfirmasi otomatis {{ $booking->return_requested_at->copy()->addHours((int) config('rodalokal.return_auto_confirm_hours'))->translatedFormat('j M H.i') }}.</p>
        @endif
    </div>
    @if ($pending)
        <div class="flex flex-wrap gap-2 sm:col-start-2 xl:col-start-auto">
            <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'terima']) }}">@csrf<button class="btn btn-sm">Terima pesanan</button></form>
            <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'tolak']) }}" onsubmit="return confirm('Tolak pesanan ini? Penyewa mendapat uang kembali 100%.')">@csrf<button class="btn-danger btn-sm">Tolak</button></form>
        </div>
    @elseif (in_array($booking->status, BookingStatus::inRental(), true))
        <div class="flex flex-wrap gap-2 sm:col-start-2 xl:col-start-auto">
            <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'kembali']) }}" onsubmit="return confirm('Konfirmasi kendaraan sudah kembali dalam kondisi baik? Dana sewa akan dicairkan dan deposit dikembalikan.')">@csrf<button class="btn btn-sm">Konfirmasi kendaraan kembali</button></form>
            <a class="btn-out btn-sm" href="{{ route('mitra.tracking.index') }}"><x-icon name="gps" /> Lacak di peta</a>
        </div>
    @endif
</div>
```

- [ ] **Step 4: Daftar armada `mitra/fleet/index.blade.php`**

- Judul: `<h1 class="text-2xl">Armada</h1>` → `<h1 class="text-[26px] text-brand">Armada</h1>`.
- Kotak token GPS tetap, dengan `rounded-2xl`.
- Ganti `<div class="grid gap-3">@forelse … @endforelse</div>` dengan:

```blade
    @if ($vehicles->isEmpty())
        <div class="rounded-2xl bg-mint p-8 text-center text-muted">Belum ada kendaraan. Tambahkan kendaraan pertamamu.</div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($vehicles as $vehicle)
                <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-soft">
                    <div class="relative grid aspect-[16/10] place-items-center overflow-hidden bg-brand-soft/60 text-brand">
                        <x-vehicle-photo :vehicle="$vehicle" icon-class="w-1/2" />
                        <a class="btn btn-sm absolute left-3 top-3" href="{{ route('mitra.vehicles.edit', $vehicle) }}">Ubah</a>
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
                                    <span class="h-3.5 w-3.5 rounded {{ $vehicle->is_available ? 'bg-emerald-600' : 'bg-red-600' }}"></span>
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
                            <input name="gps_device_id" class="input py-2 text-xs" placeholder="ID perangkat GPS" value="{{ $vehicle->gps_device_id }}" required aria-label="ID perangkat GPS {{ $vehicle->model }}">
                            <button class="btn-out btn-sm whitespace-nowrap">{{ $vehicle->gps_device_id ? 'Buat token baru' : 'Pasang GPS' }}</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
```

- [ ] **Step 5: `mitra/fleet/form.blade.php`**

- Judul `text-2xl` → `text-[26px] text-brand`.
- Pilihan jenis/antar (`tog … has-[:checked]:…`): pertahankan, ubah `has-[:checked]:bg-brand-soft has-[:checked]:text-brand` → `has-[:checked]:bg-brand has-[:checked]:text-white`.
- Input file foto: tambah kelas `file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white`.

- [ ] **Step 6: Tes + build + commit**

```bash
npm run build && php artisan test
git add resources/views/mitra/dashboard.blade.php resources/views/mitra/partials/order-card.blade.php resources/views/mitra/fleet
git commit -m "feat(tampilan): dashboard mitra dengan kotak statistik, kartu pesanan berfoto, armada berupa kartu ala asetkita"
```

---

### Task 10: Lacak armada, chat, profil mitra

**Files:**
- Modify: `resources/views/mitra/tracking/index.blade.php`
- Modify: `resources/views/mitra/chat/index.blade.php`
- Modify: `resources/views/mitra/profile/edit.blade.php`

- [ ] **Step 1: Seragamkan dengan halaman mitra lain**

| Lama | Baru |
|---|---|
| `<h1 class="text-2xl">…</h1>` | `<h1 class="text-[26px] text-brand">…</h1>` |
| judul bagian `text-lg` | `text-base font-bold` |
| kotak putih bulat dengan `shadow-soft` | tetap, `rounded-2xl` |
| kotak abu `bg-slate-50` / `bg-slate-100` | `bg-mint` |
| tombol sekunder `btn-ghost` yang berupa aksi utama kedua | `btn-out` |

Gelembung chat milik mitra tetap `bg-brand text-white`. Semua teks dan atribut Alpine tetap.

- [ ] **Step 2: Tes + build + commit**

```bash
npm run build && php artisan test
git add resources/views/mitra/tracking resources/views/mitra/chat resources/views/mitra/profile
git commit -m "feat(tampilan): halaman lacak, chat, dan profil mitra diseragamkan"
```

---

### Task 11: Pemeriksaan akhir (pengendali)

- [ ] Cek UTF-8 semua file yang berubah:
  ```bash
  cd /d/rodalokal && for f in $(git diff --name-only cdb3469..HEAD -- resources tests app); do [ -f "$f" ] && (iconv -f UTF-8 -t UTF-8 "$f" >/dev/null || echo "RUSAK: $f"); done; echo selesai
  ```
- [ ] Isi ulang data dan jalankan ulang server:
  ```bash
  php artisan migrate:fresh --seed --force
  ```
  Server, scheduler, dan simulator dijalankan di tab terminal.
- [ ] Buka halaman berikut di browser pada 1280px dan 375px:
  - `/sewa/yogyakarta`, detail kendaraan, `/bandingkan`;
  - `/login`, `/register`, `/mitra/login`, `/mitra/register`;
  - checkout dan pesanan (pelanggan demo);
  - `/mitra`, `/mitra/armada`, `/mitra/lacak`, `/mitra/profil` (mitra demo).

  Perbaiki masalah yang ditemukan, lalu commit `fix(tampilan): …`.
- [ ] README: tambah catatan font Poppins self-host (`npm run build` setelah `npm install`).
