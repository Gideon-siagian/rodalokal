# Redesain Panel Mitra — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Give the Rodalokal partner panel the new customer-flow visual language. On phones that means a top bar plus a 5-tab bottom bar; on desktop, a white sidebar. Add three pages: Pendapatan, Klaim kerusakan, and Lainnya.

**Architecture:**
- Two query classes hold the stats/history and claims logic that currently lives in `Mitra\DashboardController`, so that the dashboard and the new pages share it.
- `x-mitra-layout` is rebuilt with a mobile top bar, a fixed bottom tab bar, and a desktop sidebar. Its view composer supplies the badges.
- Each partner view is then restyled with the component classes already in `resources/css/app.css`.
- No business rules change.

**Tech Stack:** Laravel 12, Blade, Tailwind CSS 3.4, Alpine.js, Leaflet, PHPUnit (SQLite in-memory).

**Spec:** `docs/superpowers/specs/2026-12-04-rodalokal-redesain-panel-mitra-design.md`

**Mockups (approved):**
- `docs/superpowers/mockups/redesain-mitra/navigasi.html` — direction A is the left phone.
- `docs/superpowers/mockups/redesain-mitra/layar-lain.html` — Armada, Lacak, Lainnya, Pendapatan, desktop.

Live copies with photos and fonts are in `C:\Users\TUF\AppData\Local\Temp\claude\81879d647508b44c\9965e058-d9eb-487b-bf75-5fb37ae7b461\scratchpad\mitra-mock\`. To view them, serve that folder with `python -m http.server 8765` and take screenshots with headless Edge or the browser pane.

## Conventions for every task

- Write files ONLY with Write/Edit tools. Never use python/sed/awk/heredoc to write files: they corrupted UTF-8 before. After editing, run `iconv -f UTF-8 -t UTF-8 <file> >/dev/null && echo OK` on every changed file.
- Run commands from Git Bash in `/d/rodalokal`. Run tests with `php artisan test`, or `php artisan test --filter=<Name>`. Run `npm run build` after any Blade/CSS change, before a visual check.
- Reuse the existing classes instead of inventing new ones:
  - `.btn`, `.btn-out`, `.btn-ghost`, `.btn-danger`, `.btn-accent`, `.btn-sm`
  - `.card`, `.input`, `.field-label`
  - `.seg`/`.seg-btn`/`.seg-btn-on`, `.pill`/`.pill-on`, `.chip` + `.chip-ok|warn|bad|brand`, `.plate`
  - Tailwind tokens: `brand`, `brand-soft`, `brand-deep`, `accent`, `accent-dark`, `ink`, `muted`, `line`, `line-strong`, `sand`, `mint`; shadows `shadow-card|float|bar`.
- Indonesian UI text, "kamu" voice. Touch targets ≥ 44 px.
- End every commit message with a blank line and `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`. Write the message to a file in the scratchpad and run `git commit -F <file>`.
- Visual check: the dev server is at http://127.0.0.1:8000. Partner demo login is `mitra@rodalokal.test` / `password`. Check at 375 px with the browser pane (`resize_window` preset mobile, then reset to desktop) and at desktop width.

## File structure

| File | Responsibility |
|---|---|
| `app/Services/PartnerEarnings.php` (new) | Partner monthly stats + payout history (moved from the dashboard controller) |
| `app/Services/PartnerClaims.php` (new) | Partner claims list: open first, plus those settled in the last 30 days |
| `app/Http/Controllers/Mitra/DashboardController.php` | Orders page data (incoming, returning, running, open claims, stats) |
| `app/Http/Controllers/Mitra/EarningsController.php` (new) | `/mitra/pendapatan` |
| `app/Http/Controllers/Mitra/MoreController.php` (new) | `/mitra/lainnya` |
| `app/Http/Controllers/Mitra/ClaimController.php` | add `index()` for `/mitra/klaim` |
| `app/Providers/AppServiceProvider.php` | mitra-layout composer adds `incomingCount` |
| `routes/web.php` | 3 new routes |
| `resources/views/components/mitra-layout.blade.php` | new shell: top bar, bottom tabs, sidebar |
| `resources/views/components/mitra-tab.blade.php` (new) | one bottom-bar tab |
| `resources/views/components/mitra-nav-link.blade.php` | sidebar link (restyle) |
| `resources/views/mitra/dashboard.blade.php` | orders page |
| `resources/views/mitra/partials/incoming-card.blade.php` (new) | new-order card |
| `resources/views/mitra/partials/order-card.blade.php` | compact card for running/returning |
| `resources/views/mitra/earnings.blade.php`, `mitra/more.blade.php`, `mitra/claims/index.blade.php` (new) | new pages |
| `resources/views/mitra/fleet/index.blade.php`, `fleet/form.blade.php`, `tracking/index.blade.php`, `chat/index.blade.php`, `claims/create.blade.php`, `profile/edit.blade.php`, `notifications/index.blade.php` | restyle |
| `tests/Unit/PartnerEarningsTest.php`, `tests/Feature/MitraPagesTest.php` (new) | tests |

---

### Task 1: Extract `PartnerEarnings` and `PartnerClaims`

**Files:**
- Create: `app/Services/PartnerEarnings.php`, `app/Services/PartnerClaims.php`, `tests/Unit/PartnerEarningsTest.php`
- Modify: `app/Http/Controllers/Mitra/DashboardController.php`

- [ ] **Step 1: Write the failing unit test** `tests/Unit/PartnerEarningsTest.php`

```php
<?php

namespace Tests\Unit;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\DamageClaim;
use App\Models\Partner;
use App\Models\Vehicle;
use App\Services\PartnerClaims;
use App\Services\PartnerEarnings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerEarningsTest extends TestCase
{
    use RefreshDatabase;

    public function test_stats_count_only_accepted_bookings_of_this_month(): void
    {
        $partner = Partner::factory()->create();
        $vehicle = Vehicle::factory()->for($partner)->create();
        Booking::factory()->for($vehicle)->completed()->create(['subtotal' => 200000, 'delivery_fee' => 20000, 'partner_payout' => 193600, 'deposit_deduction' => 50000]);
        Booking::factory()->for($vehicle)->completed()->create(['created_at' => now()->subMonthNoOverflow()->startOfMonth()]);
        Booking::factory()->for($vehicle)->create(['status' => BookingStatus::Ditolak]);
        Booking::factory()->for($vehicle)->create(); // masih menunggu: tidak dihitung

        $stats = app(PartnerEarnings::class)->stats($partner);

        $this->assertSame(1, $stats['count']);
        $this->assertSame(220000, $stats['gmv']);
        $this->assertSame(243600, $stats['net']);
        $this->assertSame('67%', $stats['acceptance']); // 2 diterima dari 3 yang sudah dijawab
        $this->assertSame(Partner::query()->withRatingStats()->find($partner->id)->ratingLabel(), $stats['rating']);
    }

    public function test_history_lists_accepted_bookings_newest_first(): void
    {
        $partner = Partner::factory()->create();
        $vehicle = Vehicle::factory()->for($partner)->create();
        $old = Booking::factory()->for($vehicle)->completed()->create(['created_at' => now()->subDays(3)]);
        $new = Booking::factory()->for($vehicle)->active()->create();
        Booking::factory()->for($vehicle)->create(['status' => BookingStatus::Dibatalkan]);

        $this->assertSame([$new->id, $old->id], app(PartnerEarnings::class)->history($partner)->pluck('id')->all());
    }

    public function test_claims_are_scoped_to_partner_and_open_first(): void
    {
        $open = DamageClaim::factory()->create();
        $partner = $open->booking->partner;
        DamageClaim::factory()->create(); // mitra lain

        $claims = app(PartnerClaims::class)->forPartner($partner);

        $this->assertSame([$open->id], $claims->pluck('id')->all());
        $this->assertTrue($claims->first()->relationLoaded('booking'));
    }
}
```

- [ ] **Step 2: Run the test and confirm it fails**

Run: `php artisan test --filter=PartnerEarningsTest`
Expected: FAIL, class `App\Services\PartnerEarnings` not found.

(If the factory's `completed()` overrides `partner_payout`/`subtotal` after the attribute array, adjust the first test so its expected sums match what the factory actually stores. Do NOT change the service to fit the test.)

- [ ] **Step 3: Create `app/Services/PartnerEarnings.php`**

```php
<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Partner;
use Illuminate\Support\Collection;

/** Angka pendapatan & riwayat pencairan mitra (dipakai halaman Pesanan dan Pendapatan). */
class PartnerEarnings
{
    private const ACCEPTED = [
        BookingStatus::Dikonfirmasi, BookingStatus::Berjalan,
        BookingStatus::MenungguKonfirmasiKembali, BookingStatus::Selesai,
    ];

    /** Pesanan yang diterima mitra, terbaru dulu, dengan kendaraan & klaim. */
    public function history(Partner $partner): Collection
    {
        return $partner->bookings()
            ->whereIn('status', self::ACCEPTED)
            ->with(['vehicle', 'user', 'claim'])
            ->latest()
            ->get();
    }

    /** @return array{count:int, gmv:int, net:int, rating:string, acceptance:string} */
    public function stats(Partner $partner): array
    {
        $bookings = $partner->bookings()->get();
        $thisMonth = $bookings
            ->filter(fn (Booking $b) => in_array($b->status, self::ACCEPTED, true) && $b->created_at->isCurrentMonth());
        $decided = $bookings->filter(fn (Booking $b) => in_array($b->status, [...self::ACCEPTED, BookingStatus::Ditolak, BookingStatus::Kedaluwarsa], true));
        $accepted = $decided->filter(fn (Booking $b) => in_array($b->status, self::ACCEPTED, true))->count();

        return [
            'count' => $thisMonth->count(),
            'gmv' => (int) $thisMonth->sum(fn (Booking $b) => $b->subtotal + $b->delivery_fee),
            'net' => (int) $thisMonth->sum(fn (Booking $b) => $b->partner_payout + $b->deposit_deduction),
            'rating' => Partner::query()->withRatingStats()->find($partner->id)->ratingLabel(),
            'acceptance' => $decided->count() ? round($accepted / $decided->count() * 100).'%' : '–',
        ];
    }
}
```

- [ ] **Step 4: Create `app/Services/PartnerClaims.php`**

```php
<?php

namespace App\Services;

use App\Enums\DamageClaimStatus;
use App\Models\DamageClaim;
use App\Models\Partner;
use Illuminate\Support\Collection;

/** Klaim kerusakan milik mitra: yang terbuka dulu, lalu yang selesai dalam 30 hari terakhir. */
class PartnerClaims
{
    public function forPartner(Partner $partner): Collection
    {
        return DamageClaim::whereHas('booking', fn ($q) => $q->where('partner_id', $partner->id))
            ->where(fn ($q) => $q
                ->whereIn('status', [DamageClaimStatus::Diajukan, DamageClaimStatus::Dibantah])
                ->orWhere('updated_at', '>=', now()->subDays(30)))
            ->with(['booking.vehicle', 'booking.user'])
            ->latest()
            ->get()
            ->sortBy(fn (DamageClaim $c) => $c->status->isOpen() ? 0 : 1)
            ->values();
    }
}
```

- [ ] **Step 5: Use them in `DashboardController::index`.** Keep `pending`, `returning` and `running` exactly as they are. Replace `history`, `claims` and `stats` with the services, and drop the history computation:

```php
public function index(PartnerEarnings $earnings, PartnerClaims $claims): View
{
    $partner = $this->partner();
    $bookings = $partner->bookings()->with(['vehicle', 'user', 'claim'])->latest()->get();

    return view('mitra.dashboard', [
        'partner' => $partner,
        'pending' => $bookings->where('status', BookingStatus::MenungguKonfirmasi)
            ->sortBy(fn (Booking $b) => [$b->confirm_deadline === null ? 1 : 0, $b->confirm_deadline?->timestamp ?? 0]),
        'returning' => $bookings->where('status', BookingStatus::MenungguKonfirmasiKembali)->sortBy('return_requested_at'),
        'running' => $bookings->whereIn('status', [BookingStatus::Dikonfirmasi, BookingStatus::Berjalan]),
        'history' => $earnings->history($partner),
        'claims' => $claims->forPartner($partner),
        'stats' => $earnings->stats($partner),
    ]);
}
```

Update the imports: add `use App\Services\PartnerClaims; use App\Services\PartnerEarnings;`, and remove the now-unused `DamageClaim`, `DamageClaimStatus` and `Partner` imports. `history` stays passed until Task 4 removes the history table from the dashboard.

- [ ] **Step 6: Run tests**

Run: `php artisan test --filter="PartnerEarningsTest|MitraDashboardTest|MitraClaimTest"` and then `php artisan test`.
Expected: all PASS, and the full suite is unchanged (306+3 tests).

- [ ] **Step 7: Commit** `refactor(mitra): statistik, riwayat & klaim mitra dipindah ke PartnerEarnings/PartnerClaims`

---

### Task 2: New partner layout (top bar, bottom tabs, sidebar) + badges

**Files:**
- Modify: `resources/views/components/mitra-layout.blade.php`, `resources/views/components/mitra-nav-link.blade.php`, `app/Providers/AppServiceProvider.php`
- Create: `resources/views/components/mitra-tab.blade.php`, `tests/Feature/MitraPagesTest.php`

- [ ] **Step 1: Write failing tests** in a new `tests/Feature/MitraPagesTest.php`

```php
<?php

namespace Tests\Feature;

use App\Enums\AlertType;
use App\Models\Booking;
use App\Models\Partner;
use App\Models\TrackingAlert;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_bottom_bar_badge_counts_waiting_orders(): void
    {
        $partner = Partner::factory()->create();
        $vehicle = Vehicle::factory()->for($partner)->create();
        Booking::factory()->for($vehicle)->count(2)->sequence(
            ['start_date' => today()->addDays(3), 'end_date' => today()->addDays(4)],
            ['start_date' => today()->addDays(8), 'end_date' => today()->addDays(9)],
        )->create();
        Booking::factory()->for($vehicle)->active()->create(['start_date' => today(), 'end_date' => today()->addDay()]);

        $this->actingAs($partner, 'partner')->get('/mitra/armada')
            ->assertOk()
            ->assertSee('data-incoming-count="2"', false)
            ->assertSee('data-mitra-tabbar', false);
    }

    public function test_tracking_tab_shows_alert_dot_only_with_open_alert(): void
    {
        $partner = Partner::factory()->create();
        $this->actingAs($partner, 'partner')->get('/mitra/armada')->assertDontSee('data-alert-dot', false);

        $booking = Booking::factory()->for(Vehicle::factory()->for($partner))->active()->create();
        TrackingAlert::create([
            'vehicle_id' => $booking->vehicle_id, 'booking_id' => $booking->id,
            'type' => AlertType::KeluarZona, 'status' => 'open', 'lat' => -7.7, 'lng' => 110.4,
        ]);

        $this->get('/mitra/armada')->assertSee('data-alert-dot', false);
    }
}
```

(If `AlertType` is not cast on the model, use `AlertType::KeluarZona->value`. Look at `app/Models/TrackingAlert.php` casts. If `scopeOpen` uses a different status value than `'open'`, use that value.)

- [ ] **Step 2: Run** `php artisan test --filter=MitraPagesTest`. Expected: FAIL, no `data-incoming-count` attribute.

- [ ] **Step 3: Composer.** In `AppServiceProvider`, inside the existing `View::composer('components.mitra-layout', ...)` closure, add:

```php
$view->with('incomingCount', $partner
    ? $partner->bookings()->where('status', \App\Enums\BookingStatus::MenungguKonfirmasi)->count()
    : 0);
```

- [ ] **Step 4: `resources/views/components/mitra-tab.blade.php`** (one bottom-bar tab)

```blade
@props(['href', 'active' => false, 'icon', 'label'])
<a href="{{ $href }}" @if ($active) aria-current="page" @endif @class([
    'relative flex min-h-[56px] flex-1 flex-col items-center justify-center gap-0.5 text-[11px] font-semibold',
    'text-brand' => $active,
    'text-muted' => ! $active,
])>
    {{ $slot }}
    <x-icon :name="$icon" class="h-[22px] w-[22px]" />
    <span>{{ $label }}</span>
</a>
```

The slot carries the badge or dot. Check `resources/views/components/icon.blade.php` for the icon names: `orders` and `menu` exist. Add `fleet` (scooter: `<circle cx="6" cy="17" r="3"/><circle cx="18" cy="17" r="3"/><path d="M9 17h6l-2-7h-3M15 6h2l2 8"/>`), `pin` (`<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>`) and `chat` if missing, following that file's existing pattern.

- [ ] **Step 5: Rewrite `components/mitra-layout.blade.php`.** Props: `['title' => null, 'subtitle' => null, 'back' => null, 'actions' => null]`, where `actions` is an optional slot for buttons such as "+ Tambah". Keep the existing `<head>` (meta, csrf, `partials.head-icons`, `@vite`) and `<x-flash />`. The structure is:

```blade
<body class="bg-mint">
    {{-- Desktop sidebar --}}
    <aside data-mitra-sidebar class="hidden lg:fixed lg:inset-y-0 lg:left-0 lg:flex lg:w-[248px] lg:flex-col lg:gap-1 lg:border-r lg:border-line lg:bg-white lg:px-3.5 lg:py-5">
        <a href="{{ route('mitra.dashboard') }}" class="mb-4 px-2"><x-logo pin="h-8" text="text-[21px]" /><span class="mt-1 block text-xs text-muted">Panel mitra</span></a>
        <x-mitra-nav-link :href="route('mitra.dashboard')" :active="request()->routeIs('mitra.dashboard')">Pesanan @if ($incomingCount)<span class="ml-auto grid h-5 min-w-5 place-items-center rounded-full bg-accent px-1.5 text-[11px] font-bold text-ink">{{ $incomingCount }}</span>@endif</x-mitra-nav-link>
        <x-mitra-nav-link :href="route('mitra.vehicles.index')" :active="request()->routeIs('mitra.vehicles.*')">Armada</x-mitra-nav-link>
        <x-mitra-nav-link :href="route('mitra.tracking.index')" :active="request()->routeIs('mitra.tracking.*')">Lacak armada @if ($openAlertCount)<span data-alert-dot class="ml-auto h-2.5 w-2.5 rounded-full bg-red-700" aria-label="{{ $openAlertCount }} peringatan"></span>@endif</x-mitra-nav-link>
        <x-mitra-nav-link :href="route('mitra.chat.index')" :active="request()->routeIs('mitra.chat.*')">Chat</x-mitra-nav-link>
        <x-mitra-nav-link :href="route('mitra.earnings')" :active="request()->routeIs('mitra.earnings')">Pendapatan</x-mitra-nav-link>
        <x-mitra-nav-link :href="route('mitra.claims.index')" :active="request()->routeIs('mitra.claims.*')">Klaim kerusakan</x-mitra-nav-link>
        <x-mitra-nav-link :href="route('mitra.profile.edit')" :active="request()->routeIs('mitra.profile.*')">Profil rental</x-mitra-nav-link>
        <form method="POST" action="{{ route('mitra.logout') }}">@csrf<button class="flex min-h-11 w-full items-center rounded-[10px] px-3 text-left text-[15px] font-medium text-muted hover:bg-mint">Keluar</button></form>
        @if ($me)<div class="card mt-auto"><b class="block text-sm">{{ $me->name }}</b><span class="text-xs text-muted">{{ $me->area }}</span></div>@endif
    </aside>

    <div class="pb-[88px] lg:pb-0 lg:pl-[248px]">
        {{-- Top bar --}}
        <header class="sticky top-0 z-[1000] flex min-h-[60px] items-center gap-3 border-b border-line bg-white px-4 lg:px-8">
            @if ($back)<a href="{{ $back }}" class="-ml-2 grid h-11 w-11 place-items-center rounded-full" aria-label="Kembali"><x-icon name="chevron-left" /></a>@endif
            <div class="min-w-0 flex-1 py-2"><h1 class="truncate text-[17px] font-semibold leading-6 lg:text-xl">{{ $title }}</h1>@if ($subtitle)<p class="truncate text-xs text-muted">{{ $subtitle }}</p>@endif</div>
            {{ $actions ?? '' }}
            <x-notification-bell :href="route('mitra.notifications.index')" :count="$unreadCount" />
        </header>
        <x-flash />
        <main class="px-4 py-4 lg:px-8 lg:py-6"><div class="mx-auto max-w-[1200px]">{{ $slot }}</div></main>
    </div>

    {{-- Mobile bottom tab bar --}}
    <nav data-mitra-tabbar data-incoming-count="{{ $incomingCount }}" aria-label="Menu mitra" class="fixed inset-x-0 bottom-0 z-[1000] flex h-[72px] border-t border-line bg-white px-1 pb-2 pt-1 shadow-bar lg:hidden">
        <x-mitra-tab :href="route('mitra.dashboard')" :active="request()->routeIs('mitra.dashboard')" icon="orders" label="Pesanan">@if ($incomingCount)<span class="absolute left-1/2 top-1 ml-1.5 grid h-[17px] min-w-[17px] place-items-center rounded-full bg-accent px-1 text-[10px] font-bold text-ink">{{ $incomingCount }}</span>@endif</x-mitra-tab>
        <x-mitra-tab :href="route('mitra.vehicles.index')" :active="request()->routeIs('mitra.vehicles.*')" icon="fleet" label="Armada" />
        <x-mitra-tab :href="route('mitra.tracking.index')" :active="request()->routeIs('mitra.tracking.*')" icon="pin" label="Lacak">@if ($openAlertCount)<span data-alert-dot class="absolute left-1/2 top-1.5 ml-2 h-2.5 w-2.5 rounded-full border-2 border-white bg-red-700"></span>@endif</x-mitra-tab>
        <x-mitra-tab :href="route('mitra.chat.index')" :active="request()->routeIs('mitra.chat.*')" icon="chat" label="Chat" />
        <x-mitra-tab :href="route('mitra.more')" :active="request()->routeIs('mitra.more', 'mitra.earnings', 'mitra.claims.*', 'mitra.profile.*', 'mitra.notifications.*')" icon="menu" label="Lainnya" />
    </nav>
</body>
```

The `data-alert-dot` appears in both the sidebar and the tab bar. The test only checks presence, which is fine.

Adjust the icon names to what exists or what you add (`chevron-left` if missing: `<path d="M15 18l-6-6 6-6"/>`). The routes `mitra.earnings`, `mitra.claims.index` and `mitra.more` do not exist until Task 3, so add them now (Task 3 Step 3 lists them) with temporary closures returning `redirect()->route('mitra.dashboard')`. Task 3 replaces those closures.

- [ ] **Step 6: `components/mitra-nav-link.blade.php`.** Restyle it as `flex min-h-11 items-center gap-2.5 rounded-[10px] px-3 text-[15px]`: active = `bg-brand-soft font-semibold text-brand`, inactive = `font-medium text-ink hover:bg-mint`. Keep its props.

- [ ] **Step 7: Existing pages.** Every partner view currently passes only `title`. Pages that render their own big `<h1>` will now show the title twice; remove those inner `<h1>`s in Tasks 4–7. For now just make sure everything renders.

- [ ] **Step 8: Run** `php artisan test` (all pass) and `npm run build`. Do a visual check at 375 and desktop on `/mitra/armada`: the bottom bar is visible on mobile and the sidebar on desktop.

- [ ] **Step 9: Commit** `feat(mitra): layout baru — bar atas, tab bawah di ponsel, sidebar di desktop`

---

### Task 3: New pages — Pendapatan, Klaim kerusakan, Lainnya

**Files:**
- Create: `app/Http/Controllers/Mitra/EarningsController.php`, `app/Http/Controllers/Mitra/MoreController.php`, `resources/views/mitra/earnings.blade.php`, `resources/views/mitra/more.blade.php`, `resources/views/mitra/claims/index.blade.php`
- Modify: `app/Http/Controllers/Mitra/ClaimController.php` (add `index`), `routes/web.php`, `tests/Feature/MitraPagesTest.php`, `tests/Feature/MitraDashboardTest.php`, `tests/Feature/MitraClaimTest.php`

- [ ] **Step 1: Add failing tests** to `MitraPagesTest`

```php
public function test_new_pages_require_partner_login(): void
{
    foreach (['/mitra/pendapatan', '/mitra/klaim', '/mitra/lainnya'] as $url) {
        $this->get($url)->assertRedirect(route('mitra.login'));
    }
}

public function test_earnings_page_shows_payouts_and_status(): void
{
    $partner = Partner::factory()->create();
    $vehicle = Vehicle::factory()->for($partner)->create();
    $done = Booking::factory()->for($vehicle)->completed()->create();

    $this->actingAs($partner, 'partner')->get('/mitra/pendapatan')
        ->assertOk()
        ->assertSee($done->code)
        ->assertSee(rupiah($done->partner_payout + $done->deposit_deduction))
        ->assertSee('Dicairkan')
        ->assertSee('Dana dicairkan 1×24 jam setelah sewa selesai');
}

public function test_earnings_marks_deposit_held_while_claim_open(): void
{
    $claim = \App\Models\DamageClaim::factory()->create();

    $this->actingAs($claim->booking->partner, 'partner')->get('/mitra/pendapatan')
        ->assertSee('deposit ditahan (klaim berjalan)');
}

public function test_claims_page_lists_only_own_claims_with_outcome(): void
{
    $claim = \App\Models\DamageClaim::factory()->disputed()->create();
    app(\App\Services\DamageClaimService::class)->decide($claim, 50000, 'Hanya bemper yang terbukti rusak baru.');
    $other = \App\Models\DamageClaim::factory()->create();

    $this->actingAs($claim->booking->partner, 'partner')->get('/mitra/klaim')
        ->assertOk()
        ->assertSee('Diputuskan admin')
        ->assertSee('potongan '.rupiah(50000))
        ->assertSee('Hanya bemper yang terbukti rusak baru.')
        ->assertDontSee($other->booking->code);
}

public function test_more_page_links_secondary_pages(): void
{
    $partner = Partner::factory()->create();

    $this->actingAs($partner, 'partner')->get('/mitra/lainnya')
        ->assertOk()
        ->assertSee(route('mitra.earnings'))
        ->assertSee(route('mitra.claims.index'))
        ->assertSee(route('mitra.profile.edit'))
        ->assertSee(route('mitra.notifications.index'))
        ->assertSee(route('mitra.logout'));
}
```

- [ ] **Step 2: Run** `php artisan test --filter=MitraPagesTest`. Expected: the new tests FAIL, because the routes redirect to the dashboard (temporary closures from Task 2).

- [ ] **Step 3: Routes.** In `routes/web.php`, inside the `auth:partner` + `partner.not-suspended` group, replace the temporary closures with:

```php
Route::get('/pendapatan', [MitraEarningsController::class, 'index'])->name('earnings');
Route::get('/klaim', [MitraClaimController::class, 'index'])->name('claims.index');
Route::get('/lainnya', [MitraMoreController::class, 'index'])->name('more');
```

Add the imports `use App\Http\Controllers\Mitra\EarningsController as MitraEarningsController;` and `use App\Http\Controllers\Mitra\MoreController as MitraMoreController;`.

- [ ] **Step 4: Controllers**

`app/Http/Controllers/Mitra/EarningsController.php`:
```php
<?php

namespace App\Http\Controllers\Mitra;

use App\Services\PartnerEarnings;
use Illuminate\View\View;

class EarningsController extends MitraController
{
    public function index(PartnerEarnings $earnings): View
    {
        $partner = $this->partner();

        return view('mitra.earnings', [
            'stats' => $earnings->stats($partner),
            'history' => $earnings->history($partner),
        ]);
    }
}
```

`app/Http/Controllers/Mitra/MoreController.php`:
```php
<?php

namespace App\Http\Controllers\Mitra;

use App\Services\PartnerClaims;
use App\Services\PartnerEarnings;
use Illuminate\View\View;

class MoreController extends MitraController
{
    public function index(PartnerEarnings $earnings, PartnerClaims $claims): View
    {
        $partner = $this->partner();

        return view('mitra.more', [
            'partner' => $partner,
            'net' => $earnings->stats($partner)['net'],
            'openClaims' => $claims->forPartner($partner)->filter(fn ($c) => $c->status->isOpen())->count(),
        ]);
    }
}
```

`Mitra\ClaimController`: add
```php
public function index(\App\Services\PartnerClaims $claims): \Illuminate\View\View
{
    return view('mitra.claims.index', ['claims' => $claims->forPartner($this->partner())]);
}
```

- [ ] **Step 5: Views** (follow `layar-lain.html`: the "Lainnya" and "Pendapatan" phones)

`mitra/earnings.blade.php`:
- `<x-mitra-layout title="Pendapatan" :subtitle="now()->translatedFormat('F Y')" :back="route('mitra.more')">`.
- A navy card (`rounded-2xl bg-brand p-4 text-white`) with "Pendapatan bersih bulan ini" and `rupiah($stats['net'])` at 26 px/600.
- A 3-column grid of `bg-white/10` tiles: Pesanan `$stats['count']`, Nilai sewa `rupiah($stats['gmv'])`, Rating · terima `"$stats['rating'] · $stats['acceptance']"`.
- An info note (`rounded-[10px] bg-brand-soft p-3 text-xs text-brand`), with text kept verbatim: "Biaya layanan pelanggan (Rp5.000 motor / Rp15.000 mobil) masuk ke platform dan tidak mengurangi pendapatanmu. Dana dicairkan 1×24 jam setelah sewa selesai." plus "Komisi {{ (int) round(config('rodalokal.commission_rate') * 100) }}% dari nilai sewa."
- "Riwayat" heading, then one `.card` per `$history` item:
  - left: vehicle model · code, then the dates `start_date–end_date` with `translatedFormat('j M')` and the commission `−rupiah(commission_amount)`;
  - right: received `rupiah(partner_payout + deposit_deduction)` and a chip `chip-ok "Dicairkan"` when `payout_status === 'released'`, else `chip-warn "Ditahan"`;
  - under it, "termasuk potongan deposit X" when `deposit_deduction`, and "deposit ditahan (klaim berjalan)" when `depositHeld()` (both texts verbatim from the old dashboard).
- Empty state: "Belum ada transaksi."

On desktop (`lg:`), show the history as a table, the same columns as the old dashboard table (Kode, Unit, Nilai sewa, Komisi, Diterima, Status), inside a `.card` with `overflow-x-auto`. Use `hidden lg:block` / `lg:hidden` to switch between list and table.

`mitra/claims/index.blade.php`:
- `<x-mitra-layout title="Klaim kerusakan" subtitle="Terbuka dulu, lalu yang selesai 30 hari terakhir" :back="route('mitra.more')">`.
- One `.card` per claim:
  - vehicle model + `.plate`-free code, renter name, `rupiah(amount)`, and a chip from `$claim->status->chipClass()` / `label()`;
  - while `status === Diajukan`, show "Pelanggan menanggapi sebelum {{ $claim->responseDeadline()->translatedFormat('D, j M · H.i') }}";
  - when not open, show "potongan {{ rupiah($claim->approved_amount) }}" plus " · {{ $claim->admin_note }}" when present (old dashboard text);
  - link the card to `route('claims.photo', [$claim, 0])` only if it has photos; otherwise no link.
- Empty state: "Belum ada klaim kerusakan."

`mitra/more.blade.php`:
- `<x-mitra-layout title="Lainnya">`.
- A profile `.card`: initials avatar (`h-12 w-12 rounded-xl bg-brand text-white`, first letters of the first two words of `$partner->name`), name, `area · mitra sejak since_year`, and a status chip (`$partner->status->chipClass()`/`label()` if the enum has them; otherwise map Active→chip-ok "Aktif", Pending→chip-warn, Rejected/Suspended→chip-bad).
- A menu `.card` with rows (`flex min-h-14 items-center gap-3 border-b border-[#EEECE6] last:border-0`):
  - Pendapatan & pencairan → `mitra.earnings` (right: `rupiah($net)`);
  - Klaim kerusakan → `mitra.claims.index` (right: chip-warn "n terbuka" when > 0);
  - Notifikasi → `mitra.notifications.index` (right: count badge when `$unreadCount`);
  - Profil & lokasi rental → `mitra.profile.edit`;
  - Cara kerja & aturan → `route('search', ['city' => $partner->city->slug]).'#cara'` if the partner has a city relation, else `route('home').'#cara'`.
- A second `.card` with the logout form (POST `mitra.logout`, red text "Keluar").

- [ ] **Step 6: Move the old dashboard assertions** that belong to the moved sections:
  - in `MitraDashboardTest::test_shows_pending_order_and_monthly_stats`, keep the pending-order assertions and change `->assertSee('Rp255.000')->assertSee('Dicairkan')` to a request to `/mitra/pendapatan` asserting the same two strings;
  - in `MitraClaimTest`, point `test_partner_dashboard_shows_decided_claim_outcome` to `/mitra/klaim` (rename it to `test_partner_claims_page_shows_decided_claim_outcome`) and `test_history_marks_deposit_held_while_claim_open` to `/mitra/pendapatan`.

  Do this in this task even though the dashboard still shows them; Task 4 removes them from the dashboard.

- [ ] **Step 7: Run** `php artisan test`. Expected: all PASS.

- [ ] **Step 8: Build and check visually** at 375 and desktop: `/mitra/lainnya`, `/mitra/pendapatan`, `/mitra/klaim` (use `prawirotaman@rodalokal.test`, which has a claim). Compare with the mockup.

- [ ] **Step 9: Commit** `feat(mitra): halaman Pendapatan, Klaim kerusakan, dan Lainnya`

---

### Task 4: Orders page (dashboard) redesign

**Files:**
- Modify: `resources/views/mitra/dashboard.blade.php`, `resources/views/mitra/partials/order-card.blade.php`
- Create: `resources/views/mitra/partials/incoming-card.blade.php`
- Test: `tests/Feature/MitraDashboardTest.php`

Reference: `navigasi.html` direction A (phone) and the desktop board in `layar-lain.html`.

- [ ] **Step 1: Read the current `mitra/partials/order-card.blade.php` fully.** It holds the accept/reject forms, the KYC-hold and deadline logic, the return confirmation, the "Ada kerusakan" link, and texts asserted by tests ("Jawab dalam", "Kamu terima Rp…", "Menunggu verifikasi KTP penyewa", "Konfirmasi kendaraan kembali", the codes for `KycHoldTest`). Every form and every one of those texts must survive. Run `grep -rn "assertSee" tests/Feature | grep -i mitra` and check KycHoldTest, KycFlowTest, DemoSeederTest and PartnerReviewTest for strings rendered by this page.

- [ ] **Step 2: Write a failing test** in `MitraDashboardTest`:

```php
public function test_new_order_card_and_tabs_on_orders_page(): void
{
    $partner = Partner::factory()->create();
    $vehicle = Vehicle::factory()->for($partner)->create();
    $waiting = Booking::factory()->for($vehicle)->for(User::factory()->kycVerified())->create();
    Booking::factory()->for($vehicle)->returnRequested()->create(['start_date' => today()->subDays(3), 'end_date' => today()->subDay()]);

    $this->actingAs($partner, 'partner')->get('/mitra')
        ->assertOk()
        ->assertSee('data-incoming-card', false)
        ->assertSee($waiting->code)
        ->assertSee('Terima pesanan')
        ->assertSeeInOrder(['Berjalan', 'Kembali', 'Klaim'])
        ->assertDontSee('Riwayat &amp; pencairan', false);
}
```

Run it and confirm it FAILS.

- [ ] **Step 3: `incoming-card.blade.php`.** Move the `MenungguKonfirmasi` branch of `order-card` here with the new look:
  - Wrapper: `.card` with `data-incoming-card`, a 2 px accent border (`border-2 border-accent`).
  - Top row: label "PESANAN BARU" (`text-xs font-semibold uppercase tracking-[.06em] text-accent-dark`) and on the right either the countdown chip (`rounded-full bg-accent px-2.5 h-7 text-[13px] font-bold text-ink`, icon `clock`, text "{{ sisa_waktu(...) }} lagi"; keep the existing "Jawab dalam N menit" text as visible or sr-only so tests pass) or, for KYC-held bookings, `chip-warn "Menunggu verifikasi KTP penyewa"`.
  - Body: 64 px thumbnail (`x-vehicle-photo` if used in the old card), model + `.plate`, renter + KYC status text, dates · days · pickup mode, code in `text-xs text-muted`.
  - Divider, then "Kamu terima" + `rupiah(partner_payout)` (keep the exact text "Kamu terima Rp…" on one line for the test, e.g. `<span class="sr-only">Kamu terima {{ rupiah(...) }}</span>` next to the styled version), the commission note.
  - Buttons: `btn-danger` "Tolak" (fixed width) and `.btn` "Terima pesanan" (flex-1), using the existing forms and any confirms. When KYC is held, the Terima button is disabled with the existing helper text.

- [ ] **Step 4: Compact `order-card.blade.php`** for the other statuses:
  - `.card` with a 52 px thumbnail, status chip, model, renter · relevant date;
  - for `MenungguKonfirmasiKembali`: the warning note (existing auto-confirm text) and the buttons `btn-out` "Ada kerusakan" (only when deposit > 0, existing link) + `.btn` "Konfirmasi kendaraan kembali" (existing form);
  - for running rentals the existing confirm-return button stays as `btn-out btn-sm`.

- [ ] **Step 5: `dashboard.blade.php`:**
  - `<x-mitra-layout title="Pesanan" :subtitle="$partner->name.' · '.$partner->area">`, with an `actions` slot holding a desktop-only `btn btn-sm` "+ Tambah kendaraan" (`hidden lg:inline-flex`).
  - Keep the three status banners (Pending, Rejected, location unset) with the same texts, restyled as notes (`rounded-xl border p-3 text-sm`, amber/red).
  - Layout grid `lg:grid-cols-[1fr_300px] gap-6`. Left column:
    - each `$pending` as `@include('mitra.partials.incoming-card')`;
    - if there is none, a `.card` empty state with the existing text "Tidak ada pesanan yang menunggu. Pesanan baru muncul di sini dan harus dijawab dalam 60 menit.";
    - then an Alpine segmented control `x-data="{ tab: '{{ $returning->isNotEmpty() ? 'kembali' : 'berjalan' }}' }"`, `.seg` with buttons "Berjalan · {{ $running->count() }}", "Kembali · {{ $returning->count() }}" and "Klaim · {{ $openClaims->count() }}", where `$openClaims = $claims->filter(fn ($c) => $c->status->isOpen())` is computed in an `@php` block;
    - one panel per tab (`x-show`, the non-default panels with `x-cloak`). Berjalan and Kembali list order cards with empty states "Belum ada sewa yang berjalan." / "Tidak ada kendaraan yang menunggu dicek." Klaim lists open claims (model, renter, amount, chip) with a link "Semua klaim" → `mitra.claims.index`.
  - Keep the section heading text "Menunggu konfirmasi pengembalian" somewhere visible for DemoSeederTest, e.g. as the Kembali panel's heading.
  - Right column (`hidden lg:flex flex-col gap-4`):
    - a navy card "Pendapatan bersih {{ now()->translatedFormat('F') }}" with `rupiah($stats['net'])` and "n pesanan · rating · terima", linking to `mitra.earnings`;
    - a `.card` "Perlu perhatian" listing an open-alert line linking to `mitra.tracking.index` ("{{ $alertCount }} peringatan pelacakan" in red). `DashboardController` passes `'alertCount' => \App\Models\TrackingAlert::open()->whereHas('vehicle', fn ($q) => $q->where('partner_id', $partner->id))->count()`; the composer variables are not visible inside the page view. and open claims, or "Semua aman." when there is nothing.
  - Remove the old stats grid and the "Riwayat & pencairan" table; they live on Pendapatan now. Remove `history` from the controller.

- [ ] **Step 6: Run** `php artisan test`. Expected: all PASS. Fix any moved texts by keeping them, not by deleting assertions.

- [ ] **Step 7: Build and check visually** at 375 and desktop with `mitra@rodalokal.test`, which has a KYC-held order and a return waiting. Compare with the mockups.

- [ ] **Step 8: Commit** `feat(mitra): halaman Pesanan baru — kartu pesanan baru, tab, kolom ringkasan`

---

### Task 5: Armada list & vehicle form

**Files:**
- Modify: `resources/views/mitra/fleet/index.blade.php`, `resources/views/mitra/fleet/form.blade.php`
- Test: `tests/Feature/MitraFleetTest.php` (run; update only changed texts)

- [ ] **Step 1: Read both views and `MitraFleetTest` fully.** Keep:
  - the toggle form (`PATCH mitra.vehicles.toggle`);
  - the GPS token issue form and the one-time token display ("Salin token" and the `X-Device-Token` instructions);
  - every form field name.

- [ ] **Step 2: `fleet/index`:**
  - `<x-mitra-layout title="Armada" :subtitle="$vehicles->count().' kendaraan · '.$vehicles->where('is_available', true)->count().' tampil di pencarian'">`, with an actions slot `<a class="btn btn-sm" href="{{ route('mitra.vehicles.create') }}">+ Tambah</a>`.
  - Cards in a grid `gap-3 lg:grid-cols-2 xl:grid-cols-3`. Each card has:
    - a 64 px photo or placeholder ("Belum ada foto");
    - the model, "Transmisi · tahun · `.plate`", and the price "Rp…/hari · deposit …" (`text-brand font-semibold text-[13px]`);
    - a divider;
    - a status chip: `chip-ok` "GPS aktif" when the vehicle has a device token, `chip-brand` "Disewa s.d. {date}" when there is a running booking (read the model for the relation; if computing it needs a query, eager-load it in `VehicleController@index` with `with(['bookings' => fn ($q) => $q->whereIn('status', [Dikonfirmasi, Berjalan])])`, which is a display-only change), else `chip-warn` "Belum ada GPS";
    - on the right a switch-styled submit button for the toggle form: a 44 px tap area showing a 44×26 pill, `bg-brand` when on and `bg-line-strong` when off, with label "Tampil" / "Disembunyikan" and `aria-pressed`;
    - an "Ubah" link and the GPS token button as `btn-ghost btn-sm`.
  - Keep the empty state text.

- [ ] **Step 3: `fleet/form`:**
  - `<x-mitra-layout :title="$vehicle->exists ? 'Ubah kendaraan' : 'Tambah kendaraan'" :back="route('mitra.vehicles.index')">`;
  - wrap the fields in a `.card` and use `.input`/`.field-label`;
  - radio groups become `.pill` labels with `has-[:checked]:` classes as in the current file;
  - photo upload gets a preview (Alpine `URL.createObjectURL`), same as the checkout KTP upload in `resources/views/checkout/create.blade.php`;
  - sticky bottom save button on mobile: `fixed inset-x-0 bottom-[72px] z-[999] bg-white p-3 shadow-bar lg:static`. It sits above the tab bar; add `pb-24` to the form wrapper.

- [ ] **Step 4: Run** `php artisan test --filter=MitraFleetTest`, then the full suite. Expected: PASS.

- [ ] **Step 5: Build and check visually** at 375 and desktop: list, add form, edit form, and issuing a GPS token.

- [ ] **Step 6: Commit** `feat(mitra): armada & form kendaraan bergaya baru`

---

### Task 6: Lacak armada

**Files:**
- Modify: `resources/views/mitra/tracking/index.blade.php`, `resources/js/maps.js` (tracking map styling only), `resources/css/app.css` (map marker classes only if needed)
- Test: `tests/Feature/MitraTrackingTest.php`

- [ ] **Step 1: Read the view, the tracking part of `maps.js`, and `MitraTrackingTest` fully.** Keep:
  - the polling (`mitra.tracking.data`);
  - the alert forms (`mitra.alerts.update` with `hubungi`/`kunci`/`aman`) and their texts ("Hubungi penyewa", "Kunci mesin saat berhenti", "Tandai aman", "Perintah kunci mesin terkirim…", "Mesin terkunci.");
  - the GPS explanation and the simulator help.

- [ ] **Step 2: Restyle:**
  - `<x-mitra-layout title="Lacak armada" subtitle="Diperbarui tiap 5 detik">`;
  - on mobile, the order is: alerts, map (`h-[260px] rounded-2xl border border-line`), legend, vehicle list;
  - on desktop (`lg:grid lg:grid-cols-[1fr_380px]`), the map is on the left (`lg:h-[calc(100vh-140px)] lg:sticky lg:top-[76px]`), with alerts and the list on the right;
  - alert cards: `rounded-2xl border-2 border-red-200 bg-red-50 p-4`, a red uppercase label (alert type label), the time ago, model + `.plate`, renter · distance/speed (whatever the existing data shows), and three buttons in one row: `btn-out` Hubungi, `.btn` Kunci mesin, `btn-ghost` Aman (existing forms; button texts may be shortened when the full text stays as `aria-label`/`title` and the tests still find it, otherwise keep the full texts);
  - vehicle list items are `.card` rows with model, renter · status, and a status chip;
  - the "all safe" state ("Semua kendaraan aman di dalam zona sewa.") is a `chip-ok`-styled note;
  - the GPS explanation and simulator help go into `<details>` cards.

- [ ] **Step 3: Run** `php artisan test --filter=MitraTrackingTest` and the full suite. Expected: PASS.

- [ ] **Step 4: Build and check visually** at 375 and desktop, with `gps:simulate` running. To see an alert, run `php artisan gps:simulate --keluar-zona=<code>` in a second terminal for a running booking code. Stop it afterwards.

- [ ] **Step 5: Commit** `feat(mitra): lacak armada bergaya baru`

---

### Task 7: Chat, ajukan klaim, profil, notifikasi

**Files:**
- Modify: `resources/views/mitra/chat/index.blade.php`, `resources/views/mitra/claims/create.blade.php`, `resources/views/mitra/profile/edit.blade.php`, `resources/views/mitra/notifications/index.blade.php`
- Tests: `MitraChatTest`, `MitraClaimTest`, `MitraProfileTest`, `NotificationBellTest`

- [ ] **Step 1: Read each view and its tests fully.** Keep every form, field name and asserted text.

- [ ] **Step 2: Restyle:**
  - **chat:** `<x-mitra-layout title="Chat pelanggan">`; threads as `.card`s with a header (vehicle + customer); bubbles: customer `bg-mint rounded-2xl rounded-bl-md`, partner `bg-brand text-white rounded-2xl rounded-br-md ml-auto`, max-w-[80%]; reply form as `.input` + `.btn`; the censorship note as `bg-brand-soft` note.
  - **claims/create:** `<x-mitra-layout title="Ajukan klaim kerusakan" :back="route('mitra.dashboard')">`; an order summary `.card`, then a form `.card` (amount ≤ deposit with the max shown, description textarea `.input`, photo input with previews of up to 4 images); a sticky submit above the tab bar, as in Task 5.
  - **profile/edit:** `<x-mitra-layout title="Profil rental" :back="route('mitra.more')">`; a fields `.card`, a location picker `.card`, and a sticky save.
  - **notifications/index:** `<x-mitra-layout title="Notifikasi" :back="route('mitra.more')">`; keep including `partials.notification-list` and check that it looks right in the `.card` style.
  - Remove inner `<h1>` titles that duplicate the top bar.

- [ ] **Step 3: Run** the full suite. Expected: PASS.

- [ ] **Step 4: Build and check visually** at 375 and desktop for each page.

- [ ] **Step 5: Commit** `feat(mitra): chat, klaim, profil & notifikasi bergaya baru`

---

### Task 8: Cleanup & final verification

**Files:**
- Modify: `resources/css/app.css` (remove `.tog`/`.tog-on` only if `grep -rn "tog" resources/views` finds no use outside admin), `README.md` (partner panel note)

- [ ] **Step 1:** Run `grep -rn "\btog\b\|tog-on\|count-bad" resources/views`. Remove the CSS classes only if nothing uses them, admin views included.
- [ ] **Step 2:** In the README section about the partner panel, mention the new menu: "Di ponsel menu mitra ada di tab bawah (Pesanan, Armada, Lacak, Chat, Lainnya); Pendapatan dan Klaim kerusakan ada di Lainnya."
- [ ] **Step 3:** Run `npm run build && php artisan test && php artisan migrate:fresh --seed --force`. Expected: all PASS and the seed succeeds.
- [ ] **Step 4: Visual pass** over every partner page at 375 and 1280 as `mitra@rodalokal.test` and `prawirotaman@rodalokal.test`. Also check `gili@rodalokal.test` (pending partner banner).
- [ ] **Step 5: Commit** `chore(mitra): bersihkan kelas lama, README panel mitra`
