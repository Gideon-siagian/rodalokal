# Batas jawab ditunda selama KTP diperiksa — rencana implementasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Pesanan dari pelanggan yang KTP-nya masih diperiksa tidak kedaluwarsa karena batas jawab 60 menit. Hitung mundur dimulai setelah KTP disetujui, dan ada pengaman 24 jam atau sampai tanggal ambil. Spec: `docs/superpowers/specs/2026-11-30-rodalokal-batas-jawab-ktp-design.md`.

**Architecture:**
- `confirm_deadline` bernilai null untuk pesanan yang tertahan KTP.
- `KycReview::approve` mengisi batas jawab.
- `BookingService::expireStaleKycHolds` menutup pesanan tertahan yang terlalu lama. Method ini dipanggil dari perintah terjadwal `bookings:expire`.

**Tech Stack:** Laravel 12, Blade, PHPUnit, SQLite.

## Aturan pelaksana

- Kerja di `D:\rodalokal`, branch `tahap-2b-batas-jawab`.
- **Tulis file hanya dengan tool Write/Edit.** Jangan memakai Python, PowerShell, atau `sed -i`.
- Cek setiap file yang diubah:
  ```bash
  iconv -f UTF-8 -t UTF-8 <file> >/dev/null && echo OK
  ```
- Ikuti TDD.
- Baca dulu setiap file sebelum mengubahnya.
- Jalankan `cd /d/rodalokal && npm run build && php artisan test`. Awalnya 243 tes, dan semuanya harus lulus.
- Commit diakhiri baris `Co-Authored-By` dari system reminder agen.

---

### Task 1: Tunda batas jawab, pengaman, tampilan, data demo

**Files:**
- Modify:
  - `config/rodalokal.php`
  - `app/Models/Booking.php`
  - `app/Services/BookingService.php`
  - `app/Services/KycReview.php`
  - `routes/console.php`
  - `resources/views/mitra/partials/order-card.blade.php`
  - `resources/views/bookings/show.blade.php`
  - `resources/views/admin/kyc/show.blade.php`
  - `database/seeders/DemoSeeder.php`
- Test: `tests/Feature/KycHoldTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/KycHoldTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\BookingService;
use App\Services\KycReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KycHoldTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        return [
            'start_date' => today()->addDays(3)->toDateString(), 'end_date' => today()->addDays(5)->toDateString(),
            'deliver' => false, 'delivery_address' => null, 'note' => null, 'payment_method' => 'qris', 'gps_consent' => true,
        ];
    }

    private function heldBooking(array $attributes = []): Booking
    {
        return Booking::factory()->create([
            'user_id' => User::factory()->kycPending(),
            'confirm_deadline' => null,
            ...$attributes,
        ]);
    }

    public function test_pending_kyc_booking_has_no_deadline_and_verified_one_does(): void
    {
        $service = app(BookingService::class);

        $held = $service->create(User::factory()->kycPending()->create(), Vehicle::factory()->create(), $this->data());
        $this->assertNull($held->confirm_deadline);
        $this->assertTrue($held->isAwaitingKyc());
        $this->assertNull($held->minutesLeftToConfirm());

        $normal = $service->create(User::factory()->kycVerified()->create(), Vehicle::factory()->create(), $this->data());
        $this->assertEqualsWithDelta(60, now()->diffInMinutes($normal->confirm_deadline), 1);
        $this->assertFalse($normal->isAwaitingKyc());
    }

    public function test_approval_starts_the_countdown_and_partner_can_accept(): void
    {
        $booking = $this->heldBooking(['created_at' => now()->subHours(5)]);

        app(KycReview::class)->approve($booking->user);

        $booking->refresh();
        $this->assertNotNull($booking->confirm_deadline);
        $this->assertEqualsWithDelta(60, now()->diffInMinutes($booking->confirm_deadline), 1);

        app(BookingService::class)->accept($booking->fresh());
        $this->assertSame(BookingStatus::Dikonfirmasi, $booking->fresh()->status);
    }

    public function test_regular_expiry_ignores_held_bookings(): void
    {
        $booking = $this->heldBooking(['created_at' => now()->subHours(3)]);

        app(BookingService::class)->expireOverdue();

        $this->assertSame(BookingStatus::MenungguKonfirmasi, $booking->fresh()->status);
    }

    public function test_stale_holds_expire_after_24_hours_or_on_pickup_day(): void
    {
        $fresh = $this->heldBooking(['created_at' => now()->subHours(2)]);
        $old = $this->heldBooking(['created_at' => now()->subHours(25)]);
        $pickupToday = $this->heldBooking(['created_at' => now()->subHour(), 'start_date' => today(), 'end_date' => today()->addDays(2)]);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame(BookingStatus::MenungguKonfirmasi, $fresh->fresh()->status);
        foreach ([$old, $pickupToday] as $b) {
            $b->refresh();
            $this->assertSame(BookingStatus::Kedaluwarsa, $b->status);
            $this->assertSame(100, $b->refund_percent);
            $this->assertSame('Verifikasi KTP belum selesai sebelum batas waktu', $b->cancel_reason);
        }
    }

    public function test_views_show_waiting_for_kyc_texts(): void
    {
        $booking = $this->heldBooking();
        $admin = User::factory()->kycVerified()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($booking->partner, 'partner')->get('/mitra')->assertSee('Menunggu verifikasi KTP penyewa')->assertDontSee('Jawab dalam');
        $this->actingAs($booking->user)->get(route('bookings.show', $booking))->assertSee('Batas jawab rental mulai setelah KTP disetujui');
        $this->actingAs($admin)->get(route('admin.kyc.show', $booking->user))->assertSee('batal otomatis');
    }
}
```

Run:
```bash
php artisan test --filter=KycHoldTest
```
Expected: FAIL.

- [ ] **Step 2: `config/rodalokal.php`**

Tambahkan di samping `confirm_minutes`:
```php
    // Pesanan dari pelanggan yang KTP-nya belum diperiksa batal otomatis setelah sekian jam (atau saat tanggal ambil tiba).
    'kyc_hold_hours' => (int) env('RODALOKAL_KYC_HOLD_HOURS', 24),
```

- [ ] **Step 3: `app/Models/Booking.php`**

1. Ganti `minutesLeftToConfirm()` dengan:
   ```php
   /** Null bila belum ada batas jawab (pesanan masih menunggu verifikasi KTP penyewa). */
   public function minutesLeftToConfirm(): ?int
   {
       return $this->confirm_deadline
           ? max(0, (int) floor(now()->diffInMinutes($this->confirm_deadline, false)))
           : null;
   }

   public function isAwaitingKyc(): bool
   {
       return $this->status === BookingStatus::MenungguKonfirmasi && $this->confirm_deadline === null;
   }

   /** Kapan pesanan tertahan KTP batal otomatis: 24 jam setelah dibuat, atau tanggal ambil bila lebih dulu. */
   public function kycHoldExpiresAt(): ?\Illuminate\Support\Carbon
   {
       if (! $this->isAwaitingKyc()) {
           return null;
       }

       return $this->created_at->copy()->addHours((int) config('rodalokal.kyc_hold_hours'))
           ->min($this->start_date->copy()->startOfDay());
   }
   ```
2. Pastikan `use App\Enums\BookingStatus;` sudah diimpor. Kalau belum, tambahkan.

Catatan: `Carbon::min()` mengembalikan tanggal yang lebih awal.

- [ ] **Step 4: `app/Services/BookingService.php`**

1. **`create()`:** ganti baris `'confirm_deadline' => now()->addMinutes((int) config('rodalokal.confirm_minutes')),` dengan:
   ```php
   // KTP masih diperiksa: batas jawab baru dimulai saat admin menyetujui KTP.
   'confirm_deadline' => $user->isKycVerified() ? now()->addMinutes((int) config('rodalokal.confirm_minutes')) : null,
   ```
2. **`accept()`:** ganti
   ```php
   if ($booking->confirm_deadline->isPast()) {
   ```
   menjadi
   ```php
   if ($booking->confirm_deadline?->isPast()) {
   ```
3. **Method baru:** tambahkan setelah `expireOverdue()`.
   ```php
   /** Tutup pesanan tertahan KTP yang terlalu lama (lewat batas jam, atau tanggal ambil sudah tiba). */
   public function expireStaleKycHolds(): int
   {
       $expired = 0;

       Booking::where('status', BookingStatus::MenungguKonfirmasi)
           ->whereNull('confirm_deadline')
           ->whereHas('user', fn ($q) => $q->where('kyc_status', 'pending'))
           ->where(fn ($q) => $q
               ->where('created_at', '<=', now()->subHours((int) config('rodalokal.kyc_hold_hours')))
               ->orWhereDate('start_date', '<=', today()->toDateString()))
           ->get()
           ->each(function (Booking $b) use (&$expired) {
               $b->refresh();
               if (! $b->isAwaitingKyc()) {
                   return;
               }

               $this->closeWithRefund($b, BookingStatus::Kedaluwarsa, 100, 'Verifikasi KTP belum selesai sebelum batas waktu');
               $expired++;
           });

       return $expired;
   }
   ```

- [ ] **Step 5: `app/Services/KycReview.php`**

Ganti `approve()` dengan versi berikut. Pastikan `DB` dan `BookingStatus` sudah diimpor.
```php
    public function approve(User $user): void
    {
        $this->ensurePending($user);

        DB::transaction(function () use ($user) {
            $user->forceFill([
                'kyc_status' => 'verified',
                'kyc_verified_at' => now(),
                'kyc_reviewed_at' => now(),
                'kyc_rejection_reason' => null,
            ])->save();

            // Batas jawab rental untuk pesanan yang tertahan KTP dimulai sekarang.
            $user->bookings()
                ->where('status', BookingStatus::MenungguKonfirmasi)
                ->whereNull('confirm_deadline')
                ->update(['confirm_deadline' => now()->addMinutes((int) config('rodalokal.confirm_minutes'))]);
        });
    }
```

- [ ] **Step 6: `routes/console.php`**

Ubah perintah `bookings:expire` menjadi:
```php
Artisan::command('bookings:expire', function (BookingService $bookings) {
    $this->info($bookings->expireOverdue().' pesanan kedaluwarsa.');
    $this->info($bookings->expireStaleKycHolds().' pesanan tertahan KTP dibatalkan.');
})->purpose('Tandai pesanan yang tidak dijawab rental dalam 60 menit, atau yang KTP penyewanya tidak selesai diperiksa, sebagai kedaluwarsa (refund 100%).');
```

- [ ] **Step 7: `resources/views/mitra/partials/order-card.blade.php`**

Di cabang `@if ($pending)`, ganti label "Jawab dalam" menjadi:
```blade
@if ($booking->isAwaitingKyc())
    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">Menunggu verifikasi KTP penyewa</span>
@else
    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">Jawab dalam {{ $booking->minutesLeftToConfirm() }} menit</span>
@endif
```

- [ ] **Step 8: `resources/views/bookings/show.blade.php`**

Di `$steps`, teks langkah "Dikonfirmasi rental" untuk status `MenungguKonfirmasi` saat ini berbunyi `"Menunggu {$partner->name}. Batas jawab {$booking->minutesLeftToConfirm()} menit lagi."`. Ubah menjadi:
```php
$booking->isAwaitingKyc()
    ? 'Menunggu verifikasi KTP oleh admin. Batas jawab rental mulai setelah KTP disetujui.'
    : "Menunggu {$partner->name}. Batas jawab {$booking->minutesLeftToConfirm()} menit lagi."
```
Susun ulang ternary yang ada supaya cabang `MenungguKonfirmasi` memakai ekspresi di atas, sedangkan cabang lain tetap "Kontak dan alamat rental dibuka."

- [ ] **Step 9: `resources/views/admin/kyc/show.blade.php`**

Di daftar "Pesanan tertahan", tambahkan teks berikut di akhir setiap `<li>`:
```blade
@if ($booking->kycHoldExpiresAt()) · <span class="font-semibold text-amber-700">batal otomatis {{ $booking->kycHoldExpiresAt()->translatedFormat('j M H.i') }}</span>@endif
```

- [ ] **Step 10: `database/seeders/DemoSeeder.php`**

Pada pesanan Sari, ganti `'confirm_deadline' => now()->addMinutes(50)` dengan `'confirm_deadline' => null`. Pastikan helper `booking()` menerapkan `$extra` setelah nilai bawaan `confirm_deadline`, sehingga null benar-benar tersimpan. Bila urutannya terbalik, sesuaikan supaya `$extra` menang.

- [ ] **Step 11: Tes, build, seed, commit**

```bash
npm run build && php artisan test && php artisan migrate:fresh --seed --force
git add app config routes resources database tests
git commit -m "feat(2b): batas jawab rental ditunda sampai KTP disetujui, pesanan tertahan batal otomatis setelah 24 jam atau saat tanggal ambil"
```
Expected: semua tes lulus dan seed berhasil.
