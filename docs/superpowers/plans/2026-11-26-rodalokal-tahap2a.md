# Rodalokal Tahap 2A Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menutup tiga celah tahap 1:
- pengembalian kendaraan dikonfirmasi mitra, dengan konfirmasi otomatis 24 jam;
- kunci checkout supaya tidak ada pesanan ganda;
- pemilih lokasi mitra, saat daftar dan di halaman Profil rental.

Acuannya `docs/superpowers/specs/2026-11-26-rodalokal-tahap2a-design.md`.

**Architecture:**
- Logika tetap di service yang sudah ada (`BookingService`, `TrackingService`, `TrackingBoard`). Status baru `menunggu_konfirmasi_kembali` ditambahkan ke enum `BookingStatus`, dengan helper `inRental()` yang dipakai bersama oleh pelacakan dan aksi mitra.
- Kunci checkout memakai atomic lock cache Laravel.
- Pemilih lokasi adalah komponen Alpine baru di `resources/js/maps.js`, dibungkus komponen Blade `x-location-picker`. Komponen ini dipakai di form daftar mitra dan halaman profil.

**Tech Stack:** Laravel 12, Blade + Alpine 3 + Tailwind 3, Leaflet 1.9.4, SQLite, PHPUnit 11.

**Aturan umum:**
- Kerjakan di `D:\rodalokal`, branch `tahap-2a`. Pakai Git Bash.
- Ikuti TDD: test dulu, pastikan gagal, implementasi, pastikan lolos.
- Sebelum commit, `php artisan test` harus hijau seluruhnya. Bila Blade, CSS, atau JS berubah, jalankan juga `npm run build`.
- Teks UI berbahasa Indonesia.
- Pesan commit seperti di task, diakhiri baris `Co-Authored-By` dari system reminder sesi masing-masing.
- Working copy memakai CRLF; abaikan peringatan CRLF dari git.
- Untuk membuat atau menulis ulang file Blade, pakai tool Write, jangan heredoc.

**Kondisi awal:** `master` = `169800c`, ditambah commit spesifikasi `141201d` di `tahap-2a`. Ada 169 test yang hijau.

---

## Peta file

```
app/Enums/BookingStatus.php                      + case MenungguKonfirmasiKembali, inRental()
database/migrations/2026_11_27_000001_add_return_columns_to_bookings_table.php   (baru)
app/Models/Booking.php                           + fillable/cast return_requested_at, return_confirmed_by
database/factories/BookingFactory.php            + state returnRequested()
config/rodalokal.php                             + return_auto_confirm_hours, booking_lock_wait_seconds
app/Services/BookingService.php                  requestReturn, confirmReturn, autoConfirmReturns, kunci checkout; complete() dihapus
app/Http/Controllers/BookingController.php       aksi 'kembali' → requestReturn
resources/views/bookings/show.blade.php          cabang status baru + timeline
app/Http/Controllers/Mitra/BookingController.php aksi 'kembali' → confirmReturn
app/Http/Controllers/Mitra/DashboardController.php  daftar $returning
resources/views/mitra/dashboard.blade.php        bagian "Menunggu konfirmasi pengembalian" + banner lokasi
resources/views/mitra/partials/order-card.blade.php tombol "Konfirmasi kendaraan kembali"
routes/web.php                                   aksi mitra 'kembali', route profil mitra
app/Services/TrackingService.php, app/Services/TrackingBoard.php, app/Console/Commands/SimulateGps.php   pakai inRental()
routes/console.php                               bookings:auto-confirm-returns
resources/js/maps.js                             + Alpine.data('locationPicker')
resources/views/components/location-picker.blade.php   (baru)
app/Http/Requests/Mitra/Concerns/ValidatesCityZone.php (baru)
app/Http/Requests/Mitra/RegisterPartnerRequest.php     + lat/lng + cek zona
app/Http/Controllers/Mitra/AuthController.php    register pakai lat/lng dari form
resources/views/mitra/auth/register.blade.php    + peta
app/Http/Requests/Mitra/ProfileRequest.php       (baru)
app/Http/Controllers/Mitra/ProfileController.php (baru)
resources/views/mitra/profile/edit.blade.php     (baru)
resources/views/components/mitra-layout.blade.php      + menu Profil
database/seeders/DemoSeeder.php                  + 1 pesanan menunggu konfirmasi pengembalian
README.md
tests: BookingServiceTest, CustomerBookingTest, MitraDashboardTest, TrackingServiceTest, MitraTrackingTest, ScheduledCommandsTest, MitraAuthTest, MitraProfileTest (baru), DemoSeederTest
```

---

### Task 1: Status baru, kolom pengembalian, dan BookingService

**Files:**
- Create: `database/migrations/2026_11_27_000001_add_return_columns_to_bookings_table.php`
- Modify:
  - `app/Enums/BookingStatus.php`
  - `app/Models/Booking.php`
  - `database/factories/BookingFactory.php`
  - `config/rodalokal.php`
  - `app/Services/BookingService.php`
  - `app/Http/Controllers/BookingController.php`
- Test: `tests/Feature/BookingServiceTest.php`, `tests/Feature/CustomerBookingTest.php`

- [ ] **Step 1: Ubah dan tambah test**

Di `tests/Feature/BookingServiceTest.php`, ganti tiga pemanggilan `complete()` yang lama:

Di `test_full_happy_path`, ganti

```php
        $this->service->complete($booking);
        $fresh = $booking->fresh();
```

dengan

```php
        $this->service->requestReturn($booking);
        $this->assertSame(BookingStatus::MenungguKonfirmasiKembali, $booking->fresh()->status);
        $this->assertSame('held', $booking->fresh()->payout_status);

        $this->service->confirmReturn($booking->fresh(), 'mitra');
        $fresh = $booking->fresh();
```

Di `test_invalid_transition_throws`, ganti `$this->service->complete($booking);` dengan `$this->service->confirmReturn($booking, 'mitra');`.

Di `test_completing_rental_resolves_open_alerts`, ganti `$this->service->complete($booking);` dengan `$this->service->confirmReturn($booking, 'mitra');`.

Tambahkan test berikut di dalam class:

```php
    public function test_request_return_only_from_running_rental(): void
    {
        $booking = Booking::factory()->confirmed()->create();

        $this->expectException(InvalidBookingTransition::class);
        $this->service->requestReturn($booking);
    }

    public function test_partner_can_confirm_return_directly_from_running(): void
    {
        $booking = Booking::factory()->active()->create();

        $this->service->confirmReturn($booking, 'mitra');

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::Selesai, $fresh->status);
        $this->assertSame('mitra', $fresh->return_confirmed_by);
        $this->assertSame('released', $fresh->payout_status);
        $this->assertNotNull($fresh->returned_at);
    }

    public function test_auto_confirm_returns_only_after_threshold(): void
    {
        $late = Booking::factory()->returnRequested()->create(['return_requested_at' => now()->subHours(25)]);
        $recent = Booking::factory()->returnRequested()->create(['return_requested_at' => now()->subHours(2)]);
        $running = Booking::factory()->active()->create();

        $this->assertSame(1, $this->service->autoConfirmReturns());

        $this->assertSame(BookingStatus::Selesai, $late->fresh()->status);
        $this->assertSame('otomatis', $late->fresh()->return_confirmed_by);
        $this->assertSame(BookingStatus::MenungguKonfirmasiKembali, $recent->fresh()->status);
        $this->assertSame(BookingStatus::Berjalan, $running->fresh()->status);
    }

    public function test_waiting_return_still_blocks_dates_and_unlocks_contact(): void
    {
        $booking = Booking::factory()->returnRequested()->create();

        $this->assertTrue($booking->vehicle->isBookedBetween($booking->start_date, $booking->end_date));
        $this->assertTrue($booking->contactUnlocked());
    }
```

Di `tests/Feature/CustomerBookingTest.php`, `test_handover_return_and_rate`, ganti

```php
        $this->post(route('bookings.action', [$booking, 'kembali']));
        $this->assertSame(BookingStatus::Selesai, $booking->fresh()->status);
```

dengan

```php
        $this->post(route('bookings.action', [$booking, 'kembali']))
            ->assertSessionHas('success', 'Pengembalian dicatat. Menunggu rental mengonfirmasi.');
        $this->assertSame(BookingStatus::MenungguKonfirmasiKembali, $booking->fresh()->status);

        app(\App\Services\BookingService::class)->confirmReturn($booking->fresh(), 'mitra');
        $this->assertSame(BookingStatus::Selesai, $booking->fresh()->status);
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter="BookingServiceTest|CustomerBookingTest"`
Expected: FAIL. Contoh pesannya: `Call to undefined method App\Services\BookingService::requestReturn()` atau `Undefined constant ... MenungguKonfirmasiKembali`.

- [ ] **Step 3: Migrasi, enum, model, factory, config**

`database/migrations/2026_11_27_000001_add_return_columns_to_bookings_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('return_requested_at')->nullable();
            $table->string('return_confirmed_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['return_requested_at', 'return_confirmed_by']);
        });
    }
};
```

`app/Enums/BookingStatus.php` (ganti seluruh isi):

```php
<?php

namespace App\Enums;

enum BookingStatus: string
{
    case MenungguKonfirmasi = 'menunggu_konfirmasi';
    case Dikonfirmasi = 'dikonfirmasi';
    case Berjalan = 'berjalan';
    case MenungguKonfirmasiKembali = 'menunggu_konfirmasi_kembali';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';
    case Kedaluwarsa = 'kedaluwarsa';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi => 'Menunggu konfirmasi',
            self::Dikonfirmasi => 'Dikonfirmasi',
            self::Berjalan => 'Sedang disewa',
            self::MenungguKonfirmasiKembali => 'Menunggu konfirmasi pengembalian',
            self::Selesai => 'Selesai',
            self::Ditolak => 'Ditolak rental',
            self::Kedaluwarsa => 'Kedaluwarsa',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function chipClass(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi, self::MenungguKonfirmasiKembali => 'chip-warn',
            self::Dikonfirmasi => 'chip-brand',
            self::Berjalan, self::Selesai => 'chip-ok',
            default => 'chip-bad',
        };
    }

    /** Status yang membuat tanggal kendaraan terpakai. */
    public static function blocking(): array
    {
        return [self::MenungguKonfirmasi, self::Dikonfirmasi, self::Berjalan, self::MenungguKonfirmasiKembali];
    }

    /** Status yang membuka kontak & alamat rental untuk pelanggan. */
    public static function contactUnlocked(): array
    {
        return [self::Dikonfirmasi, self::Berjalan, self::MenungguKonfirmasiKembali, self::Selesai];
    }

    /** Kendaraan masih di tangan penyewa / belum dikonfirmasi kembali: GPS tetap aktif. */
    public static function inRental(): array
    {
        return [self::Berjalan, self::MenungguKonfirmasiKembali];
    }
}
```

`app/Models/Booking.php`:
- Di array `$fillable`, tambahkan `'return_requested_at', 'return_confirmed_by',` setelah `'returned_at',`.
- Di `casts()`, tambahkan `'return_requested_at' => 'datetime',` setelah baris `'returned_at' => 'datetime',`.

`database/factories/BookingFactory.php`: tambahkan state setelah `active()`:

```php
    public function returnRequested(): static
    {
        return $this->active()->state(fn () => [
            'status' => BookingStatus::MenungguKonfirmasiKembali,
            'return_requested_at' => now()->subHours(2),
        ]);
    }
```

`config/rodalokal.php`: tambahkan dua kunci sebelum `];` penutup:

```php
    // Pengembalian yang tidak dikonfirmasi mitra dalam jam ini dikonfirmasi otomatis.
    'return_auto_confirm_hours' => (int) env('RODALOKAL_RETURN_AUTO_CONFIRM_HOURS', 24),

    // Lama checkout menunggu kunci kendaraan yang sedang dipakai checkout lain.
    'booking_lock_wait_seconds' => (int) env('RODALOKAL_BOOKING_LOCK_WAIT_SECONDS', 5),
```

- [ ] **Step 4: BookingService**

Di `app/Services/BookingService.php`, ganti seluruh method `complete()` dengan:

```php
    /** Pelanggan menandai kendaraan sudah dikembalikan. Dana tetap ditahan sampai mitra mengonfirmasi. */
    public function requestReturn(Booking $booking): void
    {
        $this->guard($booking, [BookingStatus::Berjalan]);
        $booking->update(['status' => BookingStatus::MenungguKonfirmasiKembali, 'return_requested_at' => now()]);
    }

    /** @param  'mitra'|'otomatis'  $by */
    public function confirmReturn(Booking $booking, string $by): void
    {
        if (! in_array($by, ['mitra', 'otomatis'], true)) {
            throw new \InvalidArgumentException("Nilai return_confirmed_by tidak dikenal: {$by}");
        }

        $this->guard($booking, BookingStatus::inRental());
        $booking->update([
            'status' => BookingStatus::Selesai,
            'returned_at' => now(),
            'payout_status' => 'released',
            'return_confirmed_by' => $by,
        ]);
        $booking->alerts()->open()->update(['status' => 'resolved', 'resolved_at' => now()]);
    }

    public function autoConfirmReturns(): int
    {
        $confirmed = 0;

        Booking::where('status', BookingStatus::MenungguKonfirmasiKembali)
            ->where('return_requested_at', '<=', now()->subHours((int) config('rodalokal.return_auto_confirm_hours')))
            ->get()
            ->each(function (Booking $b) use (&$confirmed) {
                $b->refresh();
                if ($b->status !== BookingStatus::MenungguKonfirmasiKembali) {
                    return;
                }

                try {
                    $this->confirmReturn($b, 'otomatis');
                    $confirmed++;
                } catch (InvalidBookingTransition) {
                    // dikonfirmasi mitra bersamaan; lewati
                }
            });

        return $confirmed;
    }
```

Di `app/Http/Controllers/BookingController.php`:
- Pada `MESSAGES`, ganti nilai `'kembali'` menjadi `'Pengembalian dicatat. Menunggu rental mengonfirmasi.'`.
- Pada `match`, ganti `'kembali' => $service->complete($booking),` menjadi `'kembali' => $service->requestReturn($booking),`.

Pastikan tidak ada lagi pemanggil `complete(`:

```bash
grep -rn "complete(" app tests --include=*.php
```

Expected: tidak ada hasil.

- [ ] **Step 5: Jalankan test**

Run: `php artisan migrate --no-interaction && php artisan test`
Expected: semua PASS (169 lama + 4 baru = 173).

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "feat: status menunggu konfirmasi pengembalian, requestReturn/confirmReturn/autoConfirmReturns"
```

---

### Task 2: Halaman pesanan pelanggan untuk status baru

**Files:**
- Modify: `resources/views/bookings/show.blade.php`
- Test: `tests/Feature/CustomerBookingTest.php`

- [ ] **Step 1: Tulis test yang gagal**

Tambahkan di `tests/Feature/CustomerBookingTest.php`:

```php
    public function test_waiting_return_page_shows_auto_confirm_deadline(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');

        try {
            $booking = Booking::factory()->returnRequested()->create(['return_requested_at' => '2026-12-01 08:00:00']);

            $this->actingAs($booking->user)->get(route('bookings.show', $booking))
                ->assertOk()
                ->assertSee('Menunggu rental mengonfirmasi pengembalian')
                ->assertSee('2 Des 08.00')
                ->assertSee('0812 3000 4101')
                ->assertDontSee('Kendaraan sudah saya kembalikan')
                ->assertDontSee('Pesanan dibatalkan');
        } finally {
            Carbon::setTestNow();
        }
    }
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php artisan test --filter=test_waiting_return_page_shows_auto_confirm_deadline`
Expected: FAIL. Status baru jatuh ke cabang `@default`, yang menampilkan "Pesanan dibatalkan".

- [ ] **Step 3: Ubah view**

Di `resources/views/bookings/show.blade.php`, ganti baris

```php
    $index = array_search($booking->status, $order, true);
```

dengan

```php
    // Status menunggu konfirmasi pengembalian = langkah "sewa berjalan" sudah lewat, langkah "Selesai" sedang berjalan.
    $index = $booking->status === BookingStatus::MenungguKonfirmasiKembali ? 2 : array_search($booking->status, $order, true);
```

Lalu sisipkan cabang baru tepat sebelum `@case (BookingStatus::Selesai)`:

```blade
                    @case (BookingStatus::MenungguKonfirmasiKembali)
                        <div class="flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm"><x-icon name="refund" class="mt-0.5 text-amber-700" />
                            <span><b>Menunggu rental mengonfirmasi pengembalian.</b> Dikonfirmasi otomatis paling lambat {{ $booking->return_requested_at->copy()->addHours((int) config('rodalokal.return_auto_confirm_hours'))->translatedFormat('j M H.i') }} bila rental tidak merespons. Dana sewa{{ $booking->deposit ? ' dan deposit' : '' }} diproses setelah dikonfirmasi.</span>
                        </div>
                        <p class="text-sm">Kontak rental: <b class="tabular-nums">{{ $partner->phone }}</b> · {{ $partner->address }}</p>
                        @break

```

- [ ] **Step 4: Jalankan test**

Run: `npm run build && php artisan test`
Expected: semua PASS.

- [ ] **Step 5: Commit**

```bash
git add -A
git commit -m "feat: halaman pesanan menampilkan status menunggu konfirmasi pengembalian"
```

---

### Task 3: Konfirmasi pengembalian oleh mitra

**Files:**
- Modify:
  - `routes/web.php` (baris `mitra.bookings.update`)
  - `app/Http/Controllers/Mitra/BookingController.php`
  - `app/Http/Controllers/Mitra/DashboardController.php`
  - `resources/views/mitra/dashboard.blade.php`
  - `resources/views/mitra/partials/order-card.blade.php`
- Test: `tests/Feature/MitraDashboardTest.php`

- [ ] **Step 1: Tulis test yang gagal**

Tambahkan di `tests/Feature/MitraDashboardTest.php`:

```php
    public function test_partner_confirms_return_from_dashboard(): void
    {
        $partner = Partner::factory()->create();
        $booking = Booking::factory()->for(Vehicle::factory()->for($partner))->returnRequested()->create();

        $this->actingAs($partner, 'partner')->get('/mitra')
            ->assertOk()
            ->assertSee('Menunggu konfirmasi pengembalian')
            ->assertSee('Konfirmasi kendaraan kembali');

        $this->post("/mitra/pesanan/{$booking->id}/kembali")
            ->assertRedirect('/mitra')
            ->assertSessionHas('success', 'Pengembalian dikonfirmasi. Dana dicairkan 1×24 jam.');

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::Selesai, $fresh->status);
        $this->assertSame('mitra', $fresh->return_confirmed_by);
    }

    public function test_partner_can_confirm_running_rental_returned_without_customer_button(): void
    {
        $partner = Partner::factory()->create();
        $booking = Booking::factory()->for(Vehicle::factory()->for($partner))->active()->create();

        $this->actingAs($partner, 'partner')->post("/mitra/pesanan/{$booking->id}/kembali");

        $this->assertSame(BookingStatus::Selesai, $booking->fresh()->status);
    }

    public function test_other_partner_cannot_confirm_return(): void
    {
        $booking = Booking::factory()->returnRequested()->create();

        $this->actingAs(Partner::factory()->create(), 'partner')
            ->post("/mitra/pesanan/{$booking->id}/kembali")
            ->assertForbidden();
    }
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php artisan test --filter=MitraDashboardTest`
Expected: FAIL. Route `kembali` mengembalikan 404 karena tidak termasuk `whereIn`.

- [ ] **Step 3: Implementasi**

`routes/web.php`: pada route `mitra.bookings.update`, ganti `->whereIn('aksi', ['terima', 'tolak'])` dengan `->whereIn('aksi', ['terima', 'tolak', 'kembali'])`.

`app/Http/Controllers/Mitra/BookingController.php` (ganti seluruh isi):

```php
<?php

namespace App\Http\Controllers\Mitra;

use App\Exceptions\InvalidBookingTransition;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;

class BookingController extends MitraController
{
    private const MESSAGES = [
        'terima' => 'Pesanan diterima. Kontak dan alamatmu kini terlihat oleh penyewa.',
        'tolak' => 'Pesanan ditolak. Penyewa mendapat uang kembali 100%.',
        'kembali' => 'Pengembalian dikonfirmasi. Dana dicairkan 1×24 jam.',
    ];

    public function update(Booking $booking, string $aksi, BookingService $service): RedirectResponse
    {
        $this->ensureOwns($booking->partner_id);

        try {
            match ($aksi) {
                'terima' => $service->accept($booking),
                'tolak' => $service->reject($booking),
                'kembali' => $service->confirmReturn($booking, 'mitra'),
            };
        } catch (InvalidBookingTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('mitra.dashboard')->with('success', self::MESSAGES[$aksi]);
    }
}
```

`app/Http/Controllers/Mitra/DashboardController.php`, di dalam `index()`:
- Setelah baris `$pending = ...;`, tambahkan:

```php
        $returning = $bookings->where('status', BookingStatus::MenungguKonfirmasiKembali)->sortBy('return_requested_at');
```

- Ganti baris `$history = ...;` dengan:

```php
        $history = $bookings->whereIn('status', [BookingStatus::Dikonfirmasi, BookingStatus::Berjalan, BookingStatus::MenungguKonfirmasiKembali, BookingStatus::Selesai]);
```

- Ganti dua baris `$decided = ...;` dan `$accepted = ...;` dengan:

```php
        $acceptedStatuses = [BookingStatus::Dikonfirmasi, BookingStatus::Berjalan, BookingStatus::MenungguKonfirmasiKembali, BookingStatus::Selesai];
        $decided = $bookings->whereIn('status', [...$acceptedStatuses, BookingStatus::Ditolak, BookingStatus::Kedaluwarsa]);
        $accepted = $decided->whereIn('status', $acceptedStatuses)->count();
```

- Di array view, tambahkan `'returning' => $returning,` setelah `'pending' => $pending,`.

`resources/views/mitra/dashboard.blade.php`: sisipkan tepat sebelum baris `<h2 class="mt-3 text-lg">Sedang berjalan</h2>`:

```blade
            @if ($returning->isNotEmpty())
                <h2 class="mt-3 text-lg">Menunggu konfirmasi pengembalian <span class="font-medium text-muted">({{ $returning->count() }})</span></h2>
                @foreach ($returning as $booking)
                    @include('mitra.partials.order-card', ['booking' => $booking])
                @endforeach
            @endif

```

`resources/views/mitra/partials/order-card.blade.php`: ganti blok

```blade
    @elseif ($booking->status === BookingStatus::Berjalan)
        <a class="btn-ghost btn-sm w-fit" href="{{ route('mitra.tracking.index') }}"><x-icon name="gps" /> Lacak di peta</a>
    @endif
```

dengan

```blade
    @elseif (in_array($booking->status, BookingStatus::inRental(), true))
        @if ($booking->status === BookingStatus::MenungguKonfirmasiKembali)
            <p class="text-sm">Penyewa menandai sudah dikembalikan {{ $booking->return_requested_at->diffForHumans() }}. Bila tidak kamu konfirmasi, sistem mengonfirmasi otomatis {{ $booking->return_requested_at->copy()->addHours((int) config('rodalokal.return_auto_confirm_hours'))->translatedFormat('j M H.i') }}.</p>
        @endif
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'kembali']) }}" onsubmit="return confirm('Konfirmasi kendaraan sudah kembali dalam kondisi baik? Dana sewa akan dicairkan dan deposit dikembalikan.')">@csrf<button class="btn btn-sm">Konfirmasi kendaraan kembali</button></form>
            <a class="btn-ghost btn-sm" href="{{ route('mitra.tracking.index') }}"><x-icon name="gps" /> Lacak di peta</a>
        </div>
    @endif
```

- [ ] **Step 4: Jalankan test**

Run: `npm run build && php artisan test`
Expected: semua PASS.

- [ ] **Step 5: Commit**

```bash
git add -A
git commit -m "feat: mitra mengonfirmasi kendaraan kembali dari dashboard"
```

---

### Task 4: Pelacakan tetap aktif sampai pengembalian dikonfirmasi

**Files:**
- Modify:
  - `app/Services/TrackingService.php`
  - `app/Services/TrackingBoard.php`
  - `app/Console/Commands/SimulateGps.php`
- Test:
  - `tests/Feature/TrackingServiceTest.php`
  - `tests/Feature/MitraTrackingTest.php`
  - `tests/Feature/ScheduledCommandsTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/TrackingServiceTest.php`, tambahkan:

```php
    public function test_position_accepted_while_return_awaits_confirmation(): void
    {
        $booking = Booking::factory()->returnRequested()->create();

        $this->tracking->ingest($booking->vehicle, -7.79, 110.36, 0, now());

        $this->assertSame(1, GpsPosition::where('booking_id', $booking->id)->count());
    }

    public function test_position_rejected_after_return_confirmed(): void
    {
        $booking = Booking::factory()->returnRequested()->create();
        app(\App\Services\BookingService::class)->confirmReturn($booking, 'mitra');

        $this->expectException(NoActiveRental::class);
        $this->tracking->ingest($booking->vehicle->fresh(), -7.79, 110.36, 0, now());
    }

    public function test_signal_loss_also_watches_rentals_awaiting_return_confirmation(): void
    {
        Booking::factory()->returnRequested()->create(['handed_over_at' => now()->subMinutes(30)]);

        $this->assertSame(1, $this->tracking->detectSignalLoss());
    }
```

`tests/Feature/MitraTrackingTest.php`, tambahkan:

```php
    public function test_vehicle_awaiting_return_confirmation_is_still_tracked(): void
    {
        $booking = Booking::factory()->returnRequested()->create();
        app(TrackingService::class)->ingest($booking->vehicle, -7.79, 110.36, 0, now());

        $this->actingAs($booking->partner, 'partner')->getJson('/mitra/lacak/data')
            ->assertJsonPath('vehicles.0.moving', true)
            ->assertJsonPath('vehicles.0.lat', -7.79);
    }
```

`tests/Feature/ScheduledCommandsTest.php`, tambahkan:

```php
    public function test_simulator_parks_vehicle_awaiting_return_at_garage(): void
    {
        $booking = Booking::factory()->returnRequested()->create();

        $this->artisan('gps:simulate', ['--sekali' => true])->assertSuccessful();

        $position = GpsPosition::where('booking_id', $booking->id)->firstOrFail();
        $this->assertEqualsWithDelta($booking->partner->lat, $position->lat, 0.00001);
        $this->assertSame(0, $position->speed_kmh);
    }
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php artisan test --filter="TrackingServiceTest|MitraTrackingTest|ScheduledCommandsTest"`
Expected: FAIL. `NoActiveRental` dilempar untuk status baru, dan simulator tidak membuat posisi.

- [ ] **Step 3: Implementasi**

`app/Services/TrackingService.php`:
- Di `activeBooking()`, ganti `->where('status', BookingStatus::Berjalan)` dengan `->whereIn('status', BookingStatus::inRental())`.
- Di `detectSignalLoss()`, ganti `Booking::where('status', BookingStatus::Berjalan)` dengan `Booking::whereIn('status', BookingStatus::inRental())`.

`app/Services/TrackingBoard.php`:
- Ganti `->whereIn('status', [BookingStatus::Berjalan, BookingStatus::Dikonfirmasi])` dengan `->whereIn('status', [...BookingStatus::inRental(), BookingStatus::Dikonfirmasi])`.
- Ganti `->sortBy(fn (Booking $b) => $b->status === BookingStatus::Berjalan ? 1 : 0)` dengan `->sortBy(fn (Booking $b) => in_array($b->status, BookingStatus::inRental(), true) ? 1 : 0)`.
- Ganti `$active = $booking?->status === BookingStatus::Berjalan;` dengan `$active = $booking !== null && in_array($booking->status, BookingStatus::inRental(), true);`.

`app/Console/Commands/SimulateGps.php`:
- Ganti query `Booking::where('status', BookingStatus::Berjalan)` dengan `Booking::whereIn('status', BookingStatus::inRental())`.
- Di loop, ganti penentuan `[$lat, $lng, $speed] = ...` menjadi:

```php
                [$lat, $lng, $speed] = match (true) {
                    // Sudah ditandai dikembalikan: kendaraan diparkir di garasi menunggu konfirmasi mitra.
                    $booking->status === BookingStatus::MenungguKonfirmasiKembali => [(float) $booking->partner->lat, (float) $booking->partner->lng, 0],
                    $this->option('keluar-zona') === $booking->code => $this->escapePoint($booking),
                    default => $this->routePoint($booking, $step),
                };
```

- [ ] **Step 4: Jalankan test**

Run: `php artisan test`
Expected: semua PASS.

- [ ] **Step 5: Commit**

```bash
git add -A
git commit -m "feat: pelacakan GPS aktif sampai pengembalian dikonfirmasi"
```

---

### Task 5: Konfirmasi pengembalian otomatis terjadwal

**Files:**
- Modify: `routes/console.php`
- Test: `tests/Feature/ScheduledCommandsTest.php`

- [ ] **Step 1: Tulis test yang gagal**

Tambahkan di `tests/Feature/ScheduledCommandsTest.php`:

```php
    public function test_auto_confirm_returns_command(): void
    {
        $late = Booking::factory()->returnRequested()->create(['return_requested_at' => now()->subHours(30)]);

        $this->artisan('bookings:auto-confirm-returns')
            ->expectsOutput('1 pengembalian dikonfirmasi otomatis.')
            ->assertSuccessful();

        $this->assertSame(BookingStatus::Selesai, $late->fresh()->status);
    }
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php artisan test --filter=test_auto_confirm_returns_command`
Expected: FAIL, dengan pesan `The command "bookings:auto-confirm-returns" does not exist.`

- [ ] **Step 3: Implementasi**

Di `routes/console.php`, tambahkan setelah command `tracking:detect-signal-loss`:

```php
Artisan::command('bookings:auto-confirm-returns', function (BookingService $bookings) {
    $this->info($bookings->autoConfirmReturns().' pengembalian dikonfirmasi otomatis.');
})->purpose('Konfirmasi otomatis pengembalian yang tidak dijawab mitra dalam batas waktu (default 24 jam).');
```

Lalu tambahkan di bagian jadwal paling bawah:

```php
Schedule::command('bookings:auto-confirm-returns')->everyMinute()->withoutOverlapping();
```

- [ ] **Step 4: Jalankan test**

Run: `php artisan test && php artisan schedule:list`
Expected: semua PASS, dan `schedule:list` menampilkan tiga perintah tiap menit.

- [ ] **Step 5: Commit**

```bash
git add -A
git commit -m "feat: jadwal konfirmasi pengembalian otomatis"
```

---

### Task 6: Kunci checkout anti pesanan ganda

**Files:**
- Modify: `app/Services/BookingService.php` (method `create`)
- Test: `tests/Feature/BookingServiceTest.php`

- [ ] **Step 1: Tulis test yang gagal**

Tambahkan di `tests/Feature/BookingServiceTest.php`. Tambahkan juga `use Illuminate\Support\Facades\Cache;` di bagian atas file.

```php
    public function test_create_refuses_while_another_checkout_holds_the_vehicle_lock(): void
    {
        config(['rodalokal.booking_lock_wait_seconds' => 0]);
        $vehicle = Vehicle::factory()->create();
        $lock = Cache::lock("pesan-kendaraan:{$vehicle->id}", 10);
        $this->assertTrue($lock->get());

        try {
            $this->service->create(User::factory()->kycVerified()->create(), $vehicle, $this->input());
            $this->fail('BookingNotAllowed tidak dilempar');
        } catch (BookingNotAllowed $e) {
            $this->assertSame('Kendaraan ini sedang dipesan orang lain. Coba lagi sebentar.', $e->getMessage());
        } finally {
            $lock->release();
        }

        $this->assertSame(0, Booking::count());
    }

    public function test_lock_is_released_after_a_successful_booking(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->service->create(User::factory()->kycVerified()->create(), $vehicle, $this->input());

        $this->assertTrue(Cache::lock("pesan-kendaraan:{$vehicle->id}", 10)->get());
    }
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php artisan test --filter=test_create_refuses_while_another_checkout_holds_the_vehicle_lock`
Expected: FAIL, karena booking tetap dibuat dan exception tidak dilempar.

- [ ] **Step 3: Implementasi**

Di `app/Services/BookingService.php`, tambahkan import:

```php
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
```

Ganti blok `return DB::transaction(function () use ($user, $vehicle, $data, $start, $end, $deliver) { ... });` di akhir `create()` dengan:

```php
        try {
            return Cache::lock("pesan-kendaraan:{$vehicle->id}", 10)->block(
                (int) config('rodalokal.booking_lock_wait_seconds'),
                fn () => DB::transaction(function () use ($user, $vehicle, $data, $start, $end, $deliver) {
                    // Di MySQL mengunci baris kendaraan; di SQLite diabaikan (penulisan sudah berurutan).
                    Vehicle::whereKey($vehicle->id)->lockForUpdate()->first();

                    if ($vehicle->isBookedBetween($start, $end)) {
                        throw new BookingNotAllowed('Kendaraan sudah dipesan di tanggal itu. Pilih tanggal lain.');
                    }

                    $quote = $this->pricing->quote($vehicle, $start, $end, $deliver);

                    return Booking::create([
                        'code' => Booking::newCode(),
                        'user_id' => $user->id,
                        'vehicle_id' => $vehicle->id,
                        'partner_id' => $vehicle->partner_id,
                        'start_date' => $start,
                        'end_date' => $end,
                        'deliver' => $deliver,
                        'delivery_address' => $deliver ? ($data['delivery_address'] ?? null) : null,
                        'note' => $data['note'] ?? null,
                        ...$quote->toBookingAttributes(),
                        'status' => BookingStatus::MenungguKonfirmasi,
                        'payment_method' => $data['payment_method'],
                        'paid_at' => now(),
                        'confirm_deadline' => now()->addMinutes((int) config('rodalokal.confirm_minutes')),
                        'gps_consent_at' => now(),
                    ]);
                })
            );
        } catch (LockTimeoutException) {
            throw new BookingNotAllowed('Kendaraan ini sedang dipesan orang lain. Coba lagi sebentar.');
        }
```

`block()` melepas kunci otomatis setelah callback selesai, termasuk bila callback melempar exception.

- [ ] **Step 4: Jalankan test**

Run: `php artisan test`
Expected: semua PASS. Test bentrok tanggal yang lama juga tetap lolos.

- [ ] **Step 5: Commit**

```bash
git add -A
git commit -m "feat: kunci per kendaraan saat checkout untuk mencegah pesanan ganda"
```

---

### Task 7: Pemilih lokasi di form daftar mitra

**Files:**
- Modify: `resources/js/maps.js`
- Create:
  - `resources/views/components/location-picker.blade.php`
  - `app/Http/Requests/Mitra/Concerns/ValidatesCityZone.php`
- Modify:
  - `app/Http/Requests/Mitra/RegisterPartnerRequest.php`
  - `app/Http/Controllers/Mitra/AuthController.php` (method `register`)
  - `resources/views/mitra/auth/register.blade.php`
- Test: `tests/Feature/MitraAuthTest.php`

- [ ] **Step 1: Ubah dan tambah test**

Di `tests/Feature/MitraAuthTest.php`, ganti seluruh `test_register_creates_partner_at_city_center` dengan tiga test berikut:

```php
    public function test_register_saves_chosen_location(): void
    {
        $city = City::factory()->create();

        $this->post('/mitra/register', [
            'name' => 'Rental Baru', 'email' => 'baru@rodalokal.test', 'phone' => '081200001111',
            'address' => 'Jl. Magelang Km 5', 'area' => 'Mlati, Sleman', 'city_id' => $city->id,
            'lat' => -7.7512, 'lng' => 110.3421,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('mitra.dashboard'));

        $partner = Partner::where('email', 'baru@rodalokal.test')->firstOrFail();
        $this->assertEqualsWithDelta(-7.7512, $partner->lat, 0.000001);
        $this->assertEqualsWithDelta(110.3421, $partner->lng, 0.000001);
        $this->assertSame((int) now()->year, $partner->since_year);
        $this->assertAuthenticatedAs($partner, 'partner');
    }

    public function test_register_rejects_point_outside_city_zone(): void
    {
        $city = City::factory()->create(['name' => 'Yogyakarta']);

        $this->post('/mitra/register', [
            'name' => 'Rental Jauh', 'email' => 'jauh@rodalokal.test', 'phone' => '081200001112',
            'address' => 'Jl. Sudirman', 'area' => 'Jakarta', 'city_id' => $city->id,
            'lat' => -6.2000, 'lng' => 106.8166,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors(['lat' => 'Titik lokasi harus di dalam wilayah Yogyakarta.']);

        $this->assertSame(0, Partner::count());
    }

    public function test_register_page_has_location_picker(): void
    {
        City::factory()->create();

        $this->get('/mitra/register')->assertOk()->assertSee('Pakai lokasi saya');
    }
```

Di `test_register_lowercases_email`, tambahkan `'lat' => -7.7512, 'lng' => 110.3421,` ke payload POST-nya.

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php artisan test --filter=MitraAuthTest`
Expected: FAIL. Lat/lng belum dipakai, sehingga titik di luar zona tetap diterima dan "Pakai lokasi saya" tidak ada.

- [ ] **Step 3: Komponen JS**

Di `resources/js/maps.js`, sisipkan sebelum `}` penutup fungsi `registerMaps` (baris terakhir file):

```js

    // Form mitra: pilih titik lokasi rental dengan menggeser pin, klik peta, atau GPS perangkat.
    Alpine.data('locationPicker', (cfg) => {
        let map = null;
        let marker = null;

        return {
            lat: Number(cfg.lat),
            lng: Number(cfg.lng),
            error: '',
            init() {
                map = baseMap(this.$refs.map, this.lat, this.lng, cfg.zoom || 14);
                marker = L.marker([this.lat, this.lng], {
                    draggable: true,
                    icon: htmlIcon('<span class="map-letter">R</span>'),
                    title: 'Lokasi rental',
                }).addTo(map);
                marker.on('dragend', () => {
                    const p = marker.getLatLng();
                    this.set(p.lat, p.lng);
                });
                map.on('click', (e) => this.set(e.latlng.lat, e.latlng.lng));
            },
            set(lat, lng) {
                this.lat = Math.round(lat * 1e6) / 1e6;
                this.lng = Math.round(lng * 1e6) / 1e6;
                marker.setLatLng([this.lat, this.lng]);
                this.error = '';
            },
            recenter(lat, lng) {
                this.set(Number(lat), Number(lng));
                map.setView([this.lat, this.lng], 13);
            },
            useMyLocation() {
                const fail = () => { this.error = 'Lokasi tidak bisa dibaca. Geser pin secara manual.'; };
                if (!navigator.geolocation) {
                    fail();
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.set(pos.coords.latitude, pos.coords.longitude);
                        map.setView([this.lat, this.lng], 16);
                    },
                    fail,
                    { enableHighAccuracy: true, timeout: 10000 },
                );
            },
        };
    });
```

- [ ] **Step 4: Komponen Blade**

`resources/views/components/location-picker.blade.php`:

```blade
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
```

- [ ] **Step 5: Validasi zona**

`app/Http/Requests/Mitra/Concerns/ValidatesCityZone.php`:

```php
<?php

namespace App\Http\Requests\Mitra\Concerns;

use App\Models\City;
use Illuminate\Validation\Validator;

trait ValidatesCityZone
{
    /** Tambah error di "lat" bila titik di luar kotak zona kota. Dilewati bila lat/lng sudah tidak valid. */
    protected function checkCityZone(Validator $validator, ?City $city): void
    {
        if (! $city || $validator->errors()->hasAny(['lat', 'lng'])) {
            return;
        }

        if (! $city->containsPoint((float) $this->input('lat'), (float) $this->input('lng'))) {
            $validator->errors()->add('lat', "Titik lokasi harus di dalam wilayah {$city->name}.");
        }
    }
}
```

`app/Http/Requests/Mitra/RegisterPartnerRequest.php` (ganti seluruh isi):

```php
<?php

namespace App\Http\Requests\Mitra;

use App\Http\Requests\Mitra\Concerns\ValidatesCityZone;
use App\Models\City;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class RegisterPartnerRequest extends FormRequest
{
    use ValidatesCityZone;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:partners,email'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:255'],
            'area' => ['required', 'string', 'max:100'],
            'city_id' => ['required', 'exists:cities,id'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->checkCityZone($validator, City::find($this->integer('city_id'))),
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama rental', 'lat' => 'titik lokasi', 'lng' => 'titik lokasi'];
    }
}
```

`app/Http/Controllers/Mitra/AuthController.php`: ganti isi method `register()` sampai sebelum `Auth::guard('partner')->login($partner);` dengan:

```php
        $partner = Partner::create([
            ...$request->validated(),
            'since_year' => now()->year,
        ]);
```

Hapus baris `$city = City::findOrFail(...)` yang tidak dipakai lagi. Biarkan `use App\Models\City;` tetap ada, karena masih dipakai `showRegister()`.

- [ ] **Step 6: View daftar**

Di `resources/views/mitra/auth/register.blade.php`, ganti blok `<div>` pilihan kota (dari `<x-input-label for="city_id" value="Kota" />` sampai `</div>`-nya) dengan:

```blade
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
```

- [ ] **Step 7: Jalankan test**

Run: `npm run build && php artisan test`
Expected: semua PASS.

- [ ] **Step 8: Commit**

```bash
git add -A
git commit -m "feat: pemilih lokasi (geser pin / GPS) di form daftar mitra dengan cek zona kota"
```

---

### Task 8: Halaman Profil rental dan banner lokasi

**Files:**
- Create:
  - `app/Http/Requests/Mitra/ProfileRequest.php`
  - `app/Http/Controllers/Mitra/ProfileController.php`
  - `resources/views/mitra/profile/edit.blade.php`
- Modify:
  - `routes/web.php`
  - `resources/views/components/mitra-layout.blade.php`
  - `resources/views/mitra/dashboard.blade.php`
- Test: `tests/Feature/MitraProfileTest.php`, `tests/Feature/MitraDashboardTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/MitraProfileTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Partner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraProfileTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Kaliurang Motor Baru', 'phone' => '0812 3000 9999', 'address' => 'Jl. Kaliurang Km 10',
            'area' => 'Ngaglik, Sleman', 'response_label' => '± 10 menit', 'lat' => -7.7000, 'lng' => 110.4200,
        ], $override);
    }

    public function test_guest_is_sent_to_mitra_login(): void
    {
        $this->get('/mitra/profil')->assertRedirect(route('mitra.login'));
    }

    public function test_page_shows_current_values_and_picker(): void
    {
        $partner = Partner::factory()->create(['name' => 'Kaliurang Motor']);

        $this->actingAs($partner, 'partner')->get('/mitra/profil')
            ->assertOk()
            ->assertSee('Kaliurang Motor')
            ->assertSee('Pakai lokasi saya')
            ->assertSee($partner->city->name);
    }

    public function test_update_saves_values_but_not_city(): void
    {
        $partner = Partner::factory()->create();
        $otherCity = City::factory()->create();

        $this->actingAs($partner, 'partner')
            ->put('/mitra/profil', $this->payload(['city_id' => $otherCity->id]))
            ->assertRedirect('/mitra/profil')
            ->assertSessionHas('success', 'Profil rental disimpan.');

        $fresh = $partner->fresh();
        $this->assertSame('Kaliurang Motor Baru', $fresh->name);
        $this->assertSame('± 10 menit', $fresh->response_label);
        $this->assertEqualsWithDelta(-7.7, $fresh->lat, 0.000001);
        $this->assertSame($partner->city_id, $fresh->city_id);
    }

    public function test_point_outside_zone_is_rejected(): void
    {
        $partner = Partner::factory()->create();

        $this->actingAs($partner, 'partner')
            ->put('/mitra/profil', $this->payload(['lat' => -6.2, 'lng' => 106.8166]))
            ->assertSessionHasErrors(['lat' => "Titik lokasi harus di dalam wilayah {$partner->city->name}."]);
    }

    public function test_existing_unlisted_response_label_is_still_accepted(): void
    {
        $partner = Partner::factory()->create(['response_label' => '± 8 menit']);

        $this->actingAs($partner, 'partner')
            ->put('/mitra/profil', $this->payload(['response_label' => '± 8 menit']))
            ->assertSessionHasNoErrors();
    }
}
```

Tambahkan juga di `tests/Feature/MitraDashboardTest.php`:

```php
    public function test_location_banner_only_when_location_not_set(): void
    {
        $atCenter = Partner::factory()->create();
        $atCenter->update(['lat' => $atCenter->city->center_lat, 'lng' => $atCenter->city->center_lng]);
        $precise = Partner::factory()->create();

        $this->actingAs($atCenter, 'partner')->get('/mitra')->assertSee('Lokasi rentalmu belum diatur');
        $this->actingAs($precise, 'partner')->get('/mitra')->assertDontSee('Lokasi rentalmu belum diatur');
    }
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php artisan test --filter="MitraProfileTest|test_location_banner_only_when_location_not_set"`
Expected: FAIL. Route `/mitra/profil` belum ada (404) dan banner belum ada.

- [ ] **Step 3: Request dan controller**

`app/Http/Requests/Mitra/ProfileRequest.php`:

```php
<?php

namespace App\Http\Requests\Mitra;

use App\Http\Requests\Mitra\Concerns\ValidatesCityZone;
use App\Models\Partner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProfileRequest extends FormRequest
{
    use ValidatesCityZone;

    public const RESPONSE_LABELS = ['± 5 menit', '± 10 menit', '± 15 menit', '± 30 menit', '± 60 menit'];

    public function authorize(): bool
    {
        return $this->partner() !== null;
    }

    /** Pilihan waktu balas; label lama mitra (mis. dari seeder) tetap boleh dipertahankan. */
    public static function responseOptions(Partner $partner): array
    {
        return array_values(array_unique([...self::RESPONSE_LABELS, $partner->response_label]));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:255'],
            'area' => ['required', 'string', 'max:100'],
            'response_label' => ['required', Rule::in(self::responseOptions($this->partner()))],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    public function after(): array
    {
        return [fn (Validator $validator) => $this->checkCityZone($validator, $this->partner()->city)];
    }

    public function attributes(): array
    {
        return ['name' => 'nama rental', 'response_label' => 'waktu balas', 'lat' => 'titik lokasi', 'lng' => 'titik lokasi'];
    }

    private function partner(): ?Partner
    {
        return Auth::guard('partner')->user();
    }
}
```

`app/Http/Controllers/Mitra/ProfileController.php`:

```php
<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Requests\Mitra\ProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfileController extends MitraController
{
    public function edit(): View
    {
        $partner = $this->partner()->load('city');

        return view('mitra.profile.edit', [
            'partner' => $partner,
            'responseOptions' => ProfileRequest::responseOptions($partner),
        ]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        // validated() tidak memuat city_id, jadi kota mitra tidak bisa diubah lewat form ini.
        $this->partner()->update($request->validated());

        return redirect()->route('mitra.profile.edit')->with('success', 'Profil rental disimpan.');
    }
}
```

`routes/web.php`:
- Tambahkan `use App\Http\Controllers\Mitra\ProfileController as MitraProfileController;` di blok `use`, urut abjad di antara `MitraDashboardController` dan `MitraTrackingController`.
- Di dalam grup `auth:partner`, setelah baris route `mitra.bookings.update`, tambahkan:

```php
        Route::get('/profil', [MitraProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profil', [MitraProfileController::class, 'update'])->name('profile.update');
```

- [ ] **Step 4: View**

`resources/views/mitra/profile/edit.blade.php`:

```blade
<x-mitra-layout title="Profil rental">
    <h1 class="mb-1 text-2xl">Profil rental</h1>
    <p class="mb-5 text-sm text-muted">Kota: <b>{{ $partner->city->name }}</b> (tidak bisa diubah karena armadamu terdaftar di kota ini).</p>

    <form method="POST" action="{{ route('mitra.profile.update') }}" class="panel grid max-w-3xl gap-4 sm:grid-cols-2">
        @csrf
        @method('PUT')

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

        <div class="sm:col-span-2">
            <span class="field-label">Titik lokasi rental</span>
            <p class="mb-2 text-xs text-muted">Pelanggan melihat titik ini (dan petunjuk arah) setelah pesanannya kamu terima. Sebelum itu hanya perkiraan ± 400 m.</p>
            <x-location-picker :lat="old('lat', $partner->lat)" :lng="old('lng', $partner->lng)" />
            <x-input-error :messages="$errors->get('lat')" class="mt-1" />
        </div>

        <div class="sm:col-span-2"><button class="btn">Simpan profil</button></div>
    </form>
</x-mitra-layout>
```

`resources/views/components/mitra-layout.blade.php`: sisipkan tepat sebelum `<form method="POST" action="{{ route('mitra.logout') }}">`:

```blade
                <x-nav-pill :href="route('mitra.profile.edit')" :active="request()->routeIs('mitra.profile.*')">Profil</x-nav-pill>
```

`resources/views/mitra/dashboard.blade.php`: sisipkan tepat setelah `</div>` penutup blok judul (blok yang berisi `<h1 class="text-2xl">{{ $partner->name }}</h1>`), sebelum grid statistik:

```blade
    @unless ($partner->hasPreciseLocation())
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm" role="status">
            <span><b>Lokasi rentalmu belum diatur.</b> Pelanggan belum bisa melihat petunjuk arah ke tempatmu.</span>
            <a class="btn btn-sm" href="{{ route('mitra.profile.edit') }}">Atur lokasi</a>
        </div>
    @endunless
```

- [ ] **Step 5: Jalankan test**

Run: `npm run build && php artisan test && php artisan route:list --except-vendor --path=mitra`
Expected: semua PASS, dan `mitra/profil` muncul dengan GET dan PUT.

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "feat: halaman Profil rental dengan pemilih lokasi dan banner pengingat"
```

---

### Task 9: Data contoh dan README

**Files:**
- Modify: `database/seeders/DemoSeeder.php`, `tests/Feature/DemoSeederTest.php`, `README.md`

- [ ] **Step 1: Tulis test yang gagal**

Di `tests/Feature/DemoSeederTest.php`, setelah baris `assertSame(1, ... MenungguKonfirmasi ...)`, tambahkan:

```php
        $this->assertSame(1, Booking::where('status', BookingStatus::MenungguKonfirmasiKembali)->count());
```

Setelah baris `$this->get('/mitra')->assertOk()->assertSee('Rina Anggraini');`, tambahkan:

```php
        $this->get('/mitra')->assertSee('Menunggu konfirmasi pengembalian')->assertSee('Konfirmasi kendaraan kembali');
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php artisan test --filter=DemoSeederTest`
Expected: FAIL, karena jumlah booking `menunggu_konfirmasi_kembali` = 0.

- [ ] **Step 3: Seeder**

Di `database/seeders/DemoSeeder.php`, sisipkan setelah loop `foreach ($active as $i => $booking) { ... }`, sebelum `}` penutup `run()`:

```php

        // Kaliurang Motor: 1 menunggu konfirmasi pengembalian (alur tahap 2A).
        $returning = $this->booking($others[0], $vehicles['AB 2934 TY'], today()->subDays(3), today(), BookingStatus::MenungguKonfirmasiKembali, [
            'confirmed_at' => now()->subDays(4), 'handed_over_at' => now()->subDays(3), 'return_requested_at' => now()->subHours(2),
        ]);
        GpsPosition::create([
            'vehicle_id' => $returning->vehicle_id, 'booking_id' => $returning->id,
            'lat' => -7.7085, 'lng' => 110.4128, 'speed_kmh' => 0, 'recorded_at' => now()->subMinutes(5),
        ]);
```

- [ ] **Step 4: README**

Di `README.md`:

1. Di bagian "Menjalankan di komputer", baris komentar `php artisan schedule:work`, ubah keterangannya menjadi `# pesanan kedaluwarsa, deteksi sinyal hilang, konfirmasi pengembalian otomatis — tiap menit`.

2. Tambahkan bagian baru setelah bagian "Mencoba pelacakan":

```markdown
## Mencoba alur pengembalian

- Pelanggan menekan **Kendaraan sudah saya kembalikan**. Status menjadi "Menunggu konfirmasi pengembalian", dan dana serta deposit belum dicairkan.
- Mitra mengonfirmasi lewat tombol **Konfirmasi kendaraan kembali** di dashboard. Tombol yang sama juga tersedia untuk sewa yang masih berjalan bila pelanggan lupa menekan tombolnya.
- Bila mitra tidak merespons dalam 24 jam, `schedule:work` mengonfirmasi otomatis. Batas jam bisa diubah lewat `RODALOKAL_RETURN_AUTO_CONFIRM_HOURS` di `.env`.
- Data demo sudah berisi satu pesanan Kaliurang Motor (Yamaha Fazzio) yang menunggu konfirmasi pengembalian.
- GPS tetap melacak sampai pengembalian dikonfirmasi. Simulator memarkir kendaraan itu di garasi.

## Profil rental

Mitra mengatur nama, kontak, waktu balas, dan **titik lokasi** (geser pin atau "Pakai lokasi saya") di menu **Profil** (`/mitra/profil`). Titik wajib berada di dalam wilayah kota rental. Form daftar mitra juga memakai pemilih lokasi yang sama.
```

3. Di bagian "Keamanan & privasi (sudah diterapkan)", tambahkan butir:

```markdown
- Checkout mengunci kendaraan selama pesanan dibuat, jadi dua orang tidak bisa memesan tanggal yang sama di detik yang sama.
```

4. Di bagian "Catatan untuk tahap 2", hapus butir yang diawali "Pengembalian kendaraan sebaiknya dikonfirmasi mitra" dan butir yang diawali "Kunci baris kendaraan (lockForUpdate)". Keduanya sudah selesai. Tambahkan butir:

```markdown
- Klaim kerusakan dan potongan deposit saat konfirmasi pengembalian.
```

- [ ] **Step 5: Verifikasi akhir**

```bash
php artisan migrate:fresh --seed --no-interaction
npm run build
php artisan test
```

Expected: seed sukses, build sukses, dan semua test PASS (sekitar 190 test).

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "feat: data demo pengembalian & README tahap 2A"
```
