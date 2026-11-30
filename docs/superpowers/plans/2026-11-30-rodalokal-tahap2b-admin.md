# Rodalokal tahap 2B: rencana implementasi panel admin

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Admin memverifikasi KTP pelanggan dan menyetujui, menolak, atau menangguhkan mitra. Spesifikasinya ada di `docs/superpowers/specs/2026-11-30-rodalokal-tahap2b-admin-design.md`.

**Architecture:**
- Kolom baru di `users`, `partners`, dan `bookings`, ditambah enum `PartnerStatus`.
- Aturan transisi ada di dua service kecil: `KycReview` dan `PartnerReview`. Keduanya memakai `BookingService` yang sudah ada untuk membatalkan pesanan.
- Panel admin `/admin` dijaga middleware `admin` (`users.is_admin`), dengan layout sidebar hijau tua.
- Middleware `partner.not-suspended` mengeluarkan mitra yang ditangguhkan.

**Tech Stack:** Laravel 12, Blade, Alpine 3, Tailwind 3.4 (token yang sudah ada), Leaflet (komponen `areaMap`), PHPUnit, SQLite, GD.

## Aturan untuk setiap pelaksana

- Kerja di `D:\rodalokal`, branch `tahap-2b`.
- **Tulis file hanya dengan tool Write/Edit.** Jangan memakai Python, PowerShell, atau `sed -i`, karena ini pernah merusak karakter UTF-8 (× ± – · ★ • −). Setelah selesai, cek setiap file yang diubah:
  ```bash
  iconv -f UTF-8 -t UTF-8 <file> >/dev/null && echo OK
  ```
  Bash adalah Git Bash; gunakan path `/d/rodalokal`.
- Tes:
  ```bash
  cd /d/rodalokal && php artisan test
  ```
  Ada 207 tes di awal rencana, dan semuanya harus tetap lulus.
- Bila ada perubahan Blade, jalankan juga `npm run build`.
- Ikuti TDD: tulis tes yang gagal, lihat gagal, implementasi, lalu lihat lulus.
- Baca dulu file yang akan diubah. Pertahankan semua yang tidak disebut task: form, rute, atribut Alpine, `@csrf`, dan teks yang dicari tes.
- Commit di akhir setiap task. Pesan diakhiri baris `Co-Authored-By` dari system reminder agen masing-masing.
- Kelas yang tersedia:
  - **Tombol:** `.btn`, `.btn-out`, `.btn-ghost`, `.btn-danger`, `.btn-sm`
  - **Wadah dan judul:** `.panel`, `.badge`, `.section-head`, `.band`
  - **Label:** `.chip`, `.chip-ok`, `.chip-warn`, `.chip-bad`, `.chip-brand`
  - **Pilihan:** `.tog`, `.tog-on`
  - **Form:** `.input`, `.field-label`, `.link`, `.count`, `.count-bad`
  - **Token warna:** `brand`, `brand-dark`, `brand-deep`, `brand-soft`, `brand-tint`, `mint`, `ink`, `muted`, `line`, `accent`

## Peta file

| File | Tanggung jawab | Task |
|---|---|---|
| `database/migrations/2026_11_30_000002_add_review_columns.php` | kolom `is_admin`, alasan, dan waktu pemeriksaan | 1 |
| `app/Enums/PartnerStatus.php` | status mitra + label/chip | 1 |
| `app/Models/User.php`, `Partner.php`, `Booking.php` | cast, helper KTP, `cancel_reason` | 1 |
| `app/Exceptions/InvalidReviewAction.php` | galat transisi pemeriksaan | 2 |
| `app/Services/KycReview.php` | setujui/tolak KTP | 2 |
| `app/Services/BookingService.php` | izinkan KTP pending, kunci terima, `cancelForRejectedKyc` | 2 |
| `app/Http/Controllers/CheckoutController.php`, `app/Http/Requests/StoreBookingRequest.php` | unggah KTP → pending | 2 |
| `resources/views/checkout/create.blade.php`, `bookings/show.blade.php`, `mitra/partials/order-card.blade.php`, `profile/partials/kyc-status.blade.php`, `profile/edit.blade.php` | tampilan status KTP | 2 |
| `app/Services/PartnerReview.php` | transisi status mitra | 3 |
| `app/Http/Middleware/EnsurePartnerNotSuspended.php` | keluarkan mitra ditangguhkan | 3 |
| `app/Http/Controllers/Mitra/AuthController.php` | daftar = pending, login izinkan non-suspended | 3 |
| `resources/views/mitra/dashboard.blade.php` | banner pending/ditolak | 3 |
| `app/Http/Middleware/EnsureUserIsAdmin.php`, `bootstrap/app.php` | akses admin | 4 |
| `routes/web.php`, `routes/console.php` | rute admin, perintah `jadikan-admin` | 4, 5 |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | admin diarahkan ke `/admin` | 4 |
| `app/Http/Controllers/KycFileController.php` | admin boleh membuka KTP | 4 |
| `app/Http/Controllers/Admin/{DashboardController,KycController,PartnerController}.php` | panel admin | 4, 5 |
| `resources/views/components/{admin-layout,admin-nav-link}.blade.php`, `resources/views/admin/**` | tampilan admin | 4, 5 |
| `app/Providers/AppServiceProvider.php` | penghitung menu admin | 4, 5 |
| `resources/views/components/site-layout.blade.php` | tautan "Admin" di navbar | 4 |
| `database/seeders/DemoSeeder.php`, `README.md`, `tests/Feature/DemoSeederTest.php` | data demo & dokumentasi | 6 |

---

### Task 1: Data — migrasi, enum `PartnerStatus`, helper model

**Files:**
- Create: `database/migrations/2026_11_30_000002_add_review_columns.php`
- Create: `app/Enums/PartnerStatus.php`
- Modify: `app/Models/User.php`, `app/Models/Partner.php`, `app/Models/Booking.php`
- Modify: `database/factories/UserFactory.php`
- Test: `tests/Feature/ReviewModelTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/ReviewModelTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Enums\PartnerStatus;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_kyc_helpers(): void
    {
        $this->assertTrue(User::factory()->create()->fresh()->needsKycUpload());

        $pending = User::factory()->kycPending()->create();
        $this->assertTrue($pending->isKycPending());
        $this->assertFalse($pending->needsKycUpload());
        $this->assertSame('Menunggu pemeriksaan', $pending->kycLabel());

        $rejected = User::factory()->create(['kyc_status' => 'rejected', 'kyc_rejection_reason' => 'Foto buram']);
        $this->assertTrue($rejected->isKycRejected());
        $this->assertTrue($rejected->needsKycUpload());

        $this->assertSame('Terverifikasi', User::factory()->kycVerified()->create()->kycLabel());
    }

    public function test_is_admin_is_not_mass_assignable(): void
    {
        $user = User::create(['name' => 'A', 'email' => 'a@contoh.test', 'password' => 'password', 'is_admin' => true]);

        $this->assertFalse($user->fresh()->is_admin);
    }

    public function test_partner_status_is_an_enum_with_labels(): void
    {
        $partner = Partner::factory()->create(['status' => 'pending']);

        $this->assertSame(PartnerStatus::Pending, $partner->fresh()->status);
        $this->assertSame('Menunggu verifikasi', PartnerStatus::Pending->label());
        $this->assertSame('Ditangguhkan', PartnerStatus::Suspended->label());
        $this->assertSame('chip-ok', PartnerStatus::Active->chipClass());
    }

    public function test_booking_cancel_reason_is_fillable(): void
    {
        $booking = \App\Models\Booking::factory()->create();
        $booking->update(['cancel_reason' => 'Uji']);

        $this->assertSame('Uji', $booking->fresh()->cancel_reason);
    }
}
```

Run:
```bash
php artisan test --filter=ReviewModelTest
```
Expected: FAIL.

- [ ] **Step 2: Migrasi `database/migrations/2026_11_30_000002_add_review_columns.php`**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
            $table->string('kyc_rejection_reason', 300)->nullable();
            $table->timestamp('kyc_reviewed_at')->nullable();
        });

        Schema::table('partners', function (Blueprint $table) {
            $table->string('status_reason', 300)->nullable()->after('status');
            $table->timestamp('reviewed_at')->nullable();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('cancel_reason', 300)->nullable()->after('cancelled_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_admin', 'kyc_rejection_reason', 'kyc_reviewed_at']));
        Schema::table('partners', fn (Blueprint $table) => $table->dropColumn(['status_reason', 'reviewed_at']));
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('cancel_reason'));
    }
};
```

- [ ] **Step 3: `app/Enums/PartnerStatus.php`**

```php
<?php

namespace App\Enums;

enum PartnerStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu verifikasi',
            self::Active => 'Aktif',
            self::Rejected => 'Ditolak',
            self::Suspended => 'Ditangguhkan',
        };
    }

    public function chipClass(): string
    {
        return match ($this) {
            self::Pending => 'chip-warn',
            self::Active => 'chip-ok',
            self::Rejected, self::Suspended => 'chip-bad',
        };
    }
}
```

- [ ] **Step 4: `app/Models/User.php`**

Ubah tiga bagian:

1. **`$fillable`:** tambah `kyc_rejection_reason` dan `kyc_reviewed_at`. Jangan tambah `is_admin`.
   ```php
   protected $fillable = [
       'name', 'email', 'password', 'phone', 'kyc_status', 'ktp_path', 'selfie_path', 'kyc_verified_at',
       'kyc_rejection_reason', 'kyc_reviewed_at',
   ];
   ```
2. **`casts()`:** tambah dua cast.
   ```php
   'is_admin' => 'boolean',
   'kyc_reviewed_at' => 'datetime',
   ```
3. **Method:** setelah `isKycVerified()`, tambahkan:
   ```php
   public function isKycPending(): bool
   {
       return $this->kyc_status === 'pending';
   }

   public function isKycRejected(): bool
   {
       return $this->kyc_status === 'rejected';
   }

   /** Belum pernah unggah, atau unggahan sebelumnya ditolak. */
   public function needsKycUpload(): bool
   {
       return in_array($this->kyc_status ?? 'none', ['none', 'rejected'], true);
   }

   public function kycLabel(): string
   {
       return match ($this->kyc_status ?? 'none') {
           'pending' => 'Menunggu pemeriksaan',
           'verified' => 'Terverifikasi',
           'rejected' => 'Ditolak',
           default => 'Belum unggah',
       };
   }

   public function kycChipClass(): string
   {
       return match ($this->kyc_status ?? 'none') {
           'pending' => 'chip-warn',
           'verified' => 'chip-ok',
           'rejected' => 'chip-bad',
           default => 'chip',
       };
   }
   ```

- [ ] **Step 5: `app/Models/Partner.php`**

1. **Impor:** `use App\Enums\PartnerStatus;`
2. **`casts()`:** tambah dua cast.
   ```php
   'status' => PartnerStatus::class,
   'reviewed_at' => 'datetime',
   ```
3. **`$fillable`:** jangan tambah `status_reason` atau `reviewed_at`. Keduanya diisi lewat `forceFill` di service.

- [ ] **Step 6: `app/Models/Booking.php`**

Tambahkan `'cancel_reason'` ke `$fillable`, tepat setelah `'cancelled_at'`.

- [ ] **Step 7: `database/factories/UserFactory.php`**

Tambahkan state berikut setelah `kycVerified()`:
```php
    public function kycPending(): static
    {
        return $this->state(fn (array $attributes) => [
            'phone' => '081234567890',
            'kyc_status' => 'pending',
            'ktp_path' => 'kyc/contoh/ktp.jpg',
            'selfie_path' => 'kyc/contoh/selfie.jpg',
        ]);
    }
```

- [ ] **Step 8: Jalankan tes**

```bash
php artisan test
```
Expected: semua lulus.

`tests/Feature/SearchTest.php` dan `MitraAuthTest.php` membuat mitra dengan `'status' => 'suspended'` dalam bentuk string. Cast enum menerimanya. Login mitra masih memakai `attempt([... 'status' => 'active'])`, dan query string tetap jalan.

- [ ] **Step 9: Commit**

```bash
git add database/migrations app/Enums/PartnerStatus.php app/Models database/factories/UserFactory.php tests/Feature/ReviewModelTest.php
git commit -m "feat(2b): kolom pemeriksaan admin, enum PartnerStatus, helper status KTP"
```

---

### Task 2: Alur KTP pelanggan — pending, kunci terima, penolakan membatalkan pesanan

**Files:**
- Create: `app/Exceptions/InvalidReviewAction.php`, `app/Services/KycReview.php`, `resources/views/profile/partials/kyc-status.blade.php`
- Modify:
  - `app/Services/BookingService.php`
  - `app/Http/Controllers/CheckoutController.php`
  - `app/Http/Requests/StoreBookingRequest.php`
  - `resources/views/checkout/create.blade.php`
  - `resources/views/bookings/show.blade.php`
  - `resources/views/mitra/partials/order-card.blade.php`
  - `resources/views/profile/edit.blade.php`
  - `tests/Feature/CheckoutTest.php`
- Test: `tests/Feature/KycFlowTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/KycFlowTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidReviewAction;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\KycReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KycFlowTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Pelanggan Baru', 'phone' => '081211112222',
            'start_date' => today()->addDays(3)->toDateString(), 'end_date' => today()->addDays(5)->toDateString(),
            'payment_method' => 'qris', 'gps_consent' => '1',
        ], $override);
    }

    public function test_checkout_upload_sets_kyc_pending_and_booking_is_still_created(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $vehicle = Vehicle::factory()->create();

        $this->actingAs($user)->post(route('checkout.store', $vehicle), $this->payload([
            'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ]))->assertRedirect()->assertSessionHas('success');

        $this->assertSame('pending', $user->fresh()->kyc_status);
        $this->assertSame(BookingStatus::MenungguKonfirmasi, Booking::firstOrFail()->status);
    }

    public function test_pending_user_can_book_again_without_uploading(): void
    {
        $user = User::factory()->kycPending()->create();

        $this->actingAs($user)->get(route('checkout.create', Vehicle::factory()->create()))
            ->assertOk()->assertSee('KTP-mu sedang diperiksa admin');

        $this->actingAs($user)->post(route('checkout.store', Vehicle::factory()->create()), $this->payload())
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Booking::count());
    }

    public function test_partner_cannot_accept_until_kyc_is_verified(): void
    {
        $booking = Booking::factory()->create(['user_id' => User::factory()->kycPending()]);
        $partner = $booking->partner;

        $this->actingAs($partner, 'partner')->get('/mitra')
            ->assertSee('KTP sedang diperiksa')
            ->assertSee('Bisa diterima setelah admin menyetujui KTP penyewa');

        $this->actingAs($partner, 'partner')->post("/mitra/pesanan/{$booking->id}/terima")
            ->assertSessionHas('error', 'KTP penyewa masih diperiksa admin. Pesanan bisa diterima setelah KTP disetujui.');
        $this->assertSame(BookingStatus::MenungguKonfirmasi, $booking->fresh()->status);

        app(KycReview::class)->approve($booking->user);

        $this->actingAs($partner, 'partner')->post("/mitra/pesanan/{$booking->id}/terima")->assertSessionHas('success');
        $this->assertSame(BookingStatus::Dikonfirmasi, $booking->fresh()->status);
        $this->assertTrue($booking->user->fresh()->isKycVerified());
    }

    public function test_rejecting_kyc_cancels_waiting_bookings_with_full_refund_and_reason(): void
    {
        $user = User::factory()->kycPending()->create();
        $waiting = Booking::factory()->create(['user_id' => $user->id]);

        $cancelled = app(KycReview::class)->reject($user, 'Foto KTP buram');

        $this->assertSame(1, $cancelled);
        $waiting->refresh();
        $this->assertSame(BookingStatus::Dibatalkan, $waiting->status);
        $this->assertSame(100, $waiting->refund_percent);
        $this->assertSame($waiting->total, $waiting->refund_amount);
        $this->assertSame('Verifikasi KTP ditolak: Foto KTP buram', $waiting->cancel_reason);

        $user->refresh();
        $this->assertTrue($user->isKycRejected());
        $this->assertTrue($user->needsKycUpload());

        $this->actingAs($user)->get(route('bookings.show', $waiting))->assertSee('Verifikasi KTP ditolak: Foto KTP buram');
        $this->actingAs($user)->get(route('checkout.create', Vehicle::factory()->create()))->assertSee('Foto KTP buram');
        $this->actingAs($user)->get(route('profile.edit'))->assertSee('Ditolak')->assertSee('Foto KTP buram');
    }

    public function test_review_actions_require_pending_status(): void
    {
        $this->expectException(InvalidReviewAction::class);

        app(KycReview::class)->approve(User::factory()->kycVerified()->create());
    }
}
```

Run:
```bash
php artisan test --filter=KycFlowTest
```
Expected: FAIL.

- [ ] **Step 2: `app/Exceptions/InvalidReviewAction.php`**

```php
<?php

namespace App\Exceptions;

use RuntimeException;

/** Aksi pemeriksaan admin yang tidak sah untuk status saat ini. */
class InvalidReviewAction extends RuntimeException {}
```

- [ ] **Step 3: `app/Services/BookingService.php`**

1. **`create()`:** ganti
   ```php
   if (! $user->isKycVerified()) {
   ```
   menjadi
   ```php
   if ($user->needsKycUpload()) {
   ```
   Pesan galatnya tetap.
2. **`accept()`:** sisipkan pengecekan berikut setelah `$this->guard(...)` dan sebelum pengecekan `confirm_deadline`:
   ```php
   if (! $booking->user->isKycVerified()) {
       throw new InvalidBookingTransition('KTP penyewa masih diperiksa admin. Pesanan bisa diterima setelah KTP disetujui.');
   }
   ```
3. **Method baru:** tambahkan setelah `cancelByCustomer()`.
   ```php
   /** Dipakai KycReview saat admin menolak KTP penyewa. */
   public function cancelForRejectedKyc(Booking $booking, string $reason): void
   {
       $this->guard($booking, [BookingStatus::MenungguKonfirmasi]);
       $this->closeWithRefund($booking, BookingStatus::Dibatalkan, 100, 'Verifikasi KTP ditolak: '.$reason);
   }
   ```
4. **`closeWithRefund()`:** tambah parameter opsional `?string $reason = null`, lalu isi `'cancel_reason' => $reason` pada `update`.
   ```php
   private function closeWithRefund(Booking $booking, BookingStatus $status, int $percent, ?string $reason = null): void
   {
       $booking->update([
           'status' => $status,
           'cancelled_at' => now(),
           'cancel_reason' => $reason,
           'refund_percent' => $percent,
           'refund_amount' => (int) round($booking->total * $percent / 100),
       ]);
   }
   ```

- [ ] **Step 4: `app/Services/KycReview.php`**

```php
<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidReviewAction;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class KycReview
{
    public function __construct(private BookingService $bookings) {}

    public function approve(User $user): void
    {
        $this->ensurePending($user);

        $user->forceFill([
            'kyc_status' => 'verified',
            'kyc_verified_at' => now(),
            'kyc_reviewed_at' => now(),
            'kyc_rejection_reason' => null,
        ])->save();
    }

    /** @return int jumlah pesanan menunggu yang dibatalkan */
    public function reject(User $user, string $reason): int
    {
        $this->ensurePending($user);

        return DB::transaction(function () use ($user, $reason) {
            $user->forceFill([
                'kyc_status' => 'rejected',
                'kyc_rejection_reason' => $reason,
                'kyc_reviewed_at' => now(),
            ])->save();

            $waiting = $user->bookings()->where('status', BookingStatus::MenungguKonfirmasi)->get();
            $waiting->each(fn (Booking $booking) => $this->bookings->cancelForRejectedKyc($booking, $reason));

            return $waiting->count();
        });
    }

    private function ensurePending(User $user): void
    {
        if (! $user->isKycPending()) {
            throw new InvalidReviewAction('KTP ini tidak sedang menunggu pemeriksaan.');
        }
    }
}
```

- [ ] **Step 5: `app/Http/Requests/StoreBookingRequest.php`**

Ganti
```php
$needsKyc = ! $this->user()->isKycVerified();
```
menjadi
```php
$needsKyc = $this->user()->needsKycUpload();
```

- [ ] **Step 6: `app/Http/Controllers/CheckoutController.php`**

1. Di `store()`, ganti blok unggah KTP menjadi:
   ```php
   if ($user->needsKycUpload() && $request->hasFile('ktp') && $request->hasFile('selfie')) {
       $user->fill([
           'ktp_path' => $request->file('ktp')->store("kyc/{$user->id}", 'local'),
           'selfie_path' => $request->file('selfie')->store("kyc/{$user->id}", 'local'),
           'kyc_status' => 'pending',
           'kyc_rejection_reason' => null,
           'kyc_reviewed_at' => null,
       ]);
   }
   ```
2. Ganti redirect akhir dengan:
   ```php
   return redirect()->route('bookings.show', $booking)->with('success', $user->isKycPending()
       ? 'Pembayaran diterima (simulasi). KTP-mu sedang diperiksa admin; rental bisa menerima pesanan setelah KTP disetujui.'
       : 'Pembayaran diterima (simulasi). Menunggu konfirmasi rental, paling lama 60 menit.');
   ```

- [ ] **Step 7: `tests/Feature/CheckoutTest.php`**

Pada tes unggah KTP, ganti
```php
$this->assertTrue($user->isKycVerified());
```
menjadi
```php
$this->assertSame('pending', $user->kyc_status);
```

- [ ] **Step 8: `resources/views/checkout/create.blade.php`, bagian "Verifikasi identitas"**

Ganti `<h2 …>` dan blok `@if ($user->isKycVerified()) … @endif` di bagian itu dengan:
```blade
                    <h2 class="flex items-center gap-2.5 text-lg font-bold"><span @class(['step-n', 'is-done' => ! $user->needsKycUpload()])>2</span> Verifikasi identitas</h2>
                    @if ($user->isKycVerified())
                        <div class="flex gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm"><x-icon name="check" class="mt-0.5 text-emerald-700" /> Identitasmu sudah terverifikasi.</div>
                    @elseif ($user->isKycPending())
                        <div class="flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm"><x-icon name="id" class="mt-0.5 text-amber-700" /> <span><b>KTP-mu sedang diperiksa admin.</b> Kamu tetap bisa memesan; rental bisa menerima pesanan setelah KTP disetujui.</span></div>
                    @else
                        @if ($user->isKycRejected())
                            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800"><b>Verifikasi KTP sebelumnya ditolak:</b> {{ $user->kyc_rejection_reason }}. Unggah ulang foto yang jelas.</div>
                        @endif
                        <p class="text-sm text-muted">Cukup sekali untuk semua sewa berikutnya. Rental hanya melihat nama dan status terverifikasi, bukan foto KTP-mu.</p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="grid gap-1 rounded-xl border-2 border-dashed border-line p-3 text-sm">
                                <b>Foto KTP</b>
                                <input type="file" name="ktp" accept="image/*" required class="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                                <x-input-error :messages="$errors->get('ktp')" />
                            </label>
                            <label class="grid gap-1 rounded-xl border-2 border-dashed border-line p-3 text-sm">
                                <b>Selfie dengan KTP</b>
                                <input type="file" name="selfie" accept="image/*" required class="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                                <x-input-error :messages="$errors->get('selfie')" />
                            </label>
                        </div>
                    @endif
```

- [ ] **Step 9: `resources/views/bookings/show.blade.php`**

1. **`@case (BookingStatus::MenungguKonfirmasi)`:** tepat setelah kotak kuning "Kontak dan alamat lengkap rental dibuka…", tambahkan:
   ```blade
   @if ($booking->user->isKycPending())
       <div class="flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm"><x-icon name="id" class="mt-0.5 text-amber-700" /> <span><b>KTP-mu sedang diperiksa admin.</b> Rental bisa menerima pesanan ini setelah KTP disetujui.</span></div>
   @endif
   ```
2. **`@default`:** ganti ekspresi pesan
   ```blade
   {{ $booking->status === BookingStatus::Ditolak ? 'Rental tidak bisa melayani tanggal ini.' : ($booking->status === BookingStatus::Kedaluwarsa ? 'Rental tidak menjawab dalam 60 menit.' : 'Pesanan dibatalkan.') }}
   ```
   menjadi
   ```blade
   {{ $booking->cancel_reason ? $booking->cancel_reason.'.' : ($booking->status === BookingStatus::Ditolak ? 'Rental tidak bisa melayani tanggal ini.' : ($booking->status === BookingStatus::Kedaluwarsa ? 'Rental tidak menjawab dalam 60 menit.' : 'Pesanan dibatalkan.')) }}
   ```

- [ ] **Step 10: `resources/views/mitra/partials/order-card.blade.php`**

1. **Variabel:** di bawah baris `@php($pending = …)`, tambahkan:
   ```blade
   @php($kycOk = $booking->user->isKycVerified())
   ```
2. **Status KTP:** ganti
   ```blade
   <span class="font-semibold text-emerald-700">KTP terverifikasi</span>
   ```
   menjadi
   ```blade
   @if ($kycOk)<span class="font-semibold text-emerald-700">KTP terverifikasi</span>@else<span class="font-semibold text-amber-700">KTP sedang diperiksa</span>@endif
   ```
3. **Tombol terima:** di form terima, ganti
   ```blade
   <button class="btn btn-sm">Terima pesanan</button>
   ```
   menjadi
   ```blade
   <button class="btn btn-sm disabled:cursor-not-allowed disabled:opacity-50" @disabled(! $kycOk)>Terima pesanan</button>
   ```
4. **Keterangan:** di dalam `div` aksi yang sama (yang berisi form terima dan tolak), setelah form tolak, tambahkan:
   ```blade
   @unless ($kycOk)<p class="w-full text-xs text-amber-800">Bisa diterima setelah admin menyetujui KTP penyewa.</p>@endunless
   ```

- [ ] **Step 11: `resources/views/profile/partials/kyc-status.blade.php`**

Buat file berikut:
```blade
<section>
    <header class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-bold text-ink">Verifikasi identitas</h2>
        <span class="chip {{ $user->kycChipClass() }}">{{ $user->kycLabel() }}</span>
    </header>
    <p class="mt-1 text-sm text-muted">
        @switch ($user->kyc_status)
            @case ('verified') KTP-mu sudah disetujui. Kamu bisa memesan tanpa unggah ulang. @break
            @case ('pending') KTP-mu sedang diperiksa admin. Pesananmu tetap dibuat; rental bisa menerimanya setelah KTP disetujui. @break
            @case ('rejected') Verifikasi KTP ditolak: {{ $user->kyc_rejection_reason }}. Unggah ulang foto yang jelas saat memesan berikutnya. @break
            @default Kamu akan diminta mengunggah foto KTP dan selfie saat pertama kali memesan.
        @endswitch
    </p>
</section>
```

Lalu di `resources/views/profile/edit.blade.php`, tambahkan panel ini sebagai panel pertama dalam kisi panel, sebelum panel informasi profil:
```blade
        <div class="panel sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.kyc-status')
            </div>
        </div>
```

- [ ] **Step 12: Tes + build + commit**

```bash
npm run build && php artisan test
git add app tests resources
git commit -m "feat(2b): KTP pelanggan diperiksa admin — pesanan tetap dibuat, mitra terima setelah disetujui, penolakan membatalkan pesanan"
```

---

### Task 3: Alur mitra — daftar pending, login non-suspended, middleware, banner

**Files:**
- Create: `app/Services/PartnerReview.php`, `app/Http/Middleware/EnsurePartnerNotSuspended.php`
- Modify:
  - `bootstrap/app.php`
  - `routes/web.php`
  - `app/Http/Controllers/Mitra/AuthController.php`
  - `resources/views/mitra/dashboard.blade.php`
  - `tests/Feature/MitraAuthTest.php`
- Test: `tests/Feature/PartnerReviewTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/PartnerReviewTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Enums\PartnerStatus;
use App\Exceptions\InvalidReviewAction;
use App\Models\City;
use App\Models\Partner;
use App\Models\Vehicle;
use App\Services\PartnerReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_partner_is_pending_can_log_in_sees_banner_and_is_hidden_from_search(): void
    {
        $city = City::factory()->create();

        $this->post('/mitra/register', [
            'name' => 'Rental Baru', 'email' => 'baru@rodalokal.test', 'phone' => '081200001111',
            'address' => 'Jl. Magelang Km 5', 'area' => 'Mlati, Sleman', 'city_id' => $city->id,
            'lat' => $city->center_lat, 'lng' => $city->center_lng,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('mitra.dashboard'));

        $partner = Partner::where('email', 'baru@rodalokal.test')->firstOrFail();
        $this->assertSame(PartnerStatus::Pending, $partner->status);

        $this->get('/mitra')->assertOk()->assertSee('Rentalmu sedang diverifikasi admin');

        Vehicle::factory()->for($partner)->for($city)->create(['model' => 'Motor Rahasia']);
        $this->get(route('search', $city))->assertDontSee('Motor Rahasia');
    }

    public function test_valid_transitions(): void
    {
        $review = app(PartnerReview::class);
        $partner = Partner::factory()->create(['status' => 'pending']);

        $review->reject($partner, 'Dokumen usaha tidak lengkap');
        $this->assertSame(PartnerStatus::Rejected, $partner->fresh()->status);
        $this->assertSame('Dokumen usaha tidak lengkap', $partner->fresh()->status_reason);

        $review->approve($partner->fresh());
        $this->assertSame(PartnerStatus::Active, $partner->fresh()->status);
        $this->assertNull($partner->fresh()->status_reason);
        $this->assertNotNull($partner->fresh()->reviewed_at);

        $review->suspend($partner->fresh(), 'Banyak keluhan pelanggan');
        $this->assertSame(PartnerStatus::Suspended, $partner->fresh()->status);

        $review->reactivate($partner->fresh());
        $this->assertSame(PartnerStatus::Active, $partner->fresh()->status);
    }

    public function test_invalid_transition_is_rejected(): void
    {
        $this->expectException(InvalidReviewAction::class);

        app(PartnerReview::class)->suspend(Partner::factory()->create(['status' => 'pending']), 'Alasan uji');
    }

    public function test_suspended_partner_cannot_log_in_and_sees_reason(): void
    {
        Partner::factory()->create(['email' => 'tangguh@rodalokal.test', 'status' => 'suspended', 'status_reason' => 'Banyak keluhan']);

        $this->post('/mitra/login', ['email' => 'tangguh@rodalokal.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Akun rental ditangguhkan: Banyak keluhan']);
        $this->assertGuest('partner');
    }

    public function test_active_session_is_logged_out_after_suspension(): void
    {
        $partner = Partner::factory()->create();
        $this->actingAs($partner, 'partner')->get('/mitra')->assertOk();

        app(PartnerReview::class)->suspend($partner, 'Pelanggaran aturan');

        $this->get('/mitra')->assertRedirect(route('mitra.login'));
        $this->assertGuest('partner');
    }

    public function test_rejected_partner_can_log_in_and_sees_reason(): void
    {
        Partner::factory()->create(['email' => 'tolak@rodalokal.test', 'status' => 'rejected', 'status_reason' => 'Alamat tidak ditemukan']);

        $this->post('/mitra/login', ['email' => 'tolak@rodalokal.test', 'password' => 'password'])->assertRedirect('/mitra');
        $this->get('/mitra')->assertSee('Pendaftaran rental ditolak')->assertSee('Alamat tidak ditemukan');
    }
}
```

`PartnerFactory` menerima `status_reason` lewat `create()` karena factory memakai `forceFill`.

Run:
```bash
php artisan test --filter=PartnerReviewTest
```
Expected: FAIL.

- [ ] **Step 2: `app/Services/PartnerReview.php`**

```php
<?php

namespace App\Services;

use App\Enums\PartnerStatus;
use App\Exceptions\InvalidReviewAction;
use App\Models\Partner;

class PartnerReview
{
    public function approve(Partner $partner): void
    {
        $this->move($partner, [PartnerStatus::Pending, PartnerStatus::Rejected], PartnerStatus::Active, null);
    }

    public function reject(Partner $partner, string $reason): void
    {
        $this->move($partner, [PartnerStatus::Pending], PartnerStatus::Rejected, $reason);
    }

    public function suspend(Partner $partner, string $reason): void
    {
        $this->move($partner, [PartnerStatus::Active], PartnerStatus::Suspended, $reason);
    }

    public function reactivate(Partner $partner): void
    {
        $this->move($partner, [PartnerStatus::Suspended], PartnerStatus::Active, null);
    }

    /** @param PartnerStatus[] $from */
    private function move(Partner $partner, array $from, PartnerStatus $to, ?string $reason): void
    {
        if (! in_array($partner->status, $from, true)) {
            throw new InvalidReviewAction("Mitra berstatus \"{$partner->status->label()}\" tidak bisa diubah dengan cara ini.");
        }

        $partner->forceFill(['status' => $to, 'status_reason' => $reason, 'reviewed_at' => now()])->save();
    }
}
```

- [ ] **Step 3: `app/Http/Middleware/EnsurePartnerNotSuspended.php`**

```php
<?php

namespace App\Http\Middleware;

use App\Enums\PartnerStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePartnerNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $partner = Auth::guard('partner')->user();

        if ($partner && $partner->status === PartnerStatus::Suspended) {
            $reason = $partner->status_reason;
            Auth::guard('partner')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('mitra.login')
                ->withErrors(['email' => 'Akun rental ditangguhkan'.($reason ? ': '.$reason : '.')]);
        }

        return $next($request);
    }
}
```

- [ ] **Step 4: Daftarkan alias middleware di `bootstrap/app.php`**

Di dalam `->withMiddleware(function (Middleware $middleware): void { … })`, tambahkan:
```php
        $middleware->alias([
            'partner.not-suspended' => \App\Http\Middleware\EnsurePartnerNotSuspended::class,
        ]);
```

- [ ] **Step 5: Pasang middleware di `routes/web.php`**

Di grup mitra, ganti
```php
Route::middleware('auth:partner')->group(function () {
```
menjadi
```php
Route::middleware(['auth:partner', 'partner.not-suspended'])->group(function () {
```

- [ ] **Step 6: `app/Http/Controllers/Mitra/AuthController.php`**

1. **Impor:** `use App\Enums\PartnerStatus;`
2. **`login()`:** ganti blok `if (! Auth::guard('partner')->attempt([...$credentials, 'status' => 'active'], …)) { … }` sampai `$request->session()->regenerate();` dengan:
   ```php
   $guard = Auth::guard('partner');

   if (! $guard->validate($credentials)) {
       RateLimiter::hit($key);

       return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
   }

   $partner = $guard->getLastAttempted();

   if ($partner->status === PartnerStatus::Suspended) {
       return back()->withErrors(['email' => 'Akun rental ditangguhkan'.($partner->status_reason ? ': '.$partner->status_reason : '.')])->onlyInput('email');
   }

   RateLimiter::clear($key);
   $guard->login($partner, $request->boolean('remember'));
   $request->session()->regenerate();
   ```
   Kode setelahnya (pengalihan `intended`) tetap.
3. **`register()`:** buat mitra dengan status pending, lalu ganti pesan sukses.
   ```php
   $partner = Partner::create([
       ...$request->validated(),
       'since_year' => now()->year,
       'status' => PartnerStatus::Pending,
   ]);
   ```
   ```php
   ->with('success', 'Pendaftaran diterima. Lengkapi profil dan armada; rentalmu tampil di pencarian setelah diverifikasi admin.');
   ```

- [ ] **Step 7: Banner di `resources/views/mitra/dashboard.blade.php`**

Tambahkan `@use('App\Enums\PartnerStatus')` di baris pertama file. Lalu sisipkan blok berikut tepat sebelum `@unless ($partner->hasPreciseLocation())`:
```blade
    @if ($partner->status === PartnerStatus::Pending)
        <div class="mb-6 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm" role="status">
            <b>Rentalmu sedang diverifikasi admin.</b> Kendaraan belum tampil di pencarian. Sambil menunggu, lengkapi profil, lokasi, dan armada.
        </div>
    @elseif ($partner->status === PartnerStatus::Rejected)
        <div class="mb-6 rounded-2xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <b>Pendaftaran rental ditolak:</b> {{ $partner->status_reason }}. Hubungi admin untuk informasi lebih lanjut.
        </div>
    @endif
```

- [ ] **Step 8: Sesuaikan `tests/Feature/MitraAuthTest.php`**

Di `test_suspended_partner_cannot_log_in`, factory tidak mengisi alasan. Ganti harapan galatnya dari
```php
['email' => 'Email atau kata sandi salah.']
```
menjadi
```php
['email' => 'Akun rental ditangguhkan.']
```

- [ ] **Step 9: Tes + build + commit**

```bash
npm run build && php artisan test
git add app bootstrap routes resources tests
git commit -m "feat(2b): mitra baru menunggu verifikasi, mitra ditangguhkan tidak bisa masuk, banner status di dashboard"
```

---

### Task 4: Akses admin, layout, ringkasan, dan halaman verifikasi KTP

**Files:**
- Create:
  - `app/Http/Middleware/EnsureUserIsAdmin.php`
  - `app/Http/Controllers/Admin/DashboardController.php`
  - `app/Http/Controllers/Admin/KycController.php`
  - `resources/views/components/admin-layout.blade.php`
  - `resources/views/components/admin-nav-link.blade.php`
  - `resources/views/admin/dashboard.blade.php`
  - `resources/views/admin/kyc/index.blade.php`
  - `resources/views/admin/kyc/show.blade.php`
- Modify:
  - `bootstrap/app.php`
  - `routes/web.php`
  - `routes/console.php`
  - `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
  - `app/Http/Controllers/KycFileController.php`
  - `app/Providers/AppServiceProvider.php`
  - `resources/views/components/site-layout.blade.php`
- Test: `tests/Feature/AdminKycTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/AdminKycTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminKycTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->kycVerified()->create(['email' => 'admin@rodalokal.test']);
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_access_control(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/kyc')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertSee('data-admin-sidebar', false);
    }

    public function test_admin_login_redirects_to_admin_and_navbar_shows_link(): void
    {
        $this->admin();

        $this->post('/login', ['email' => 'admin@rodalokal.test', 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
        $this->get(route('bookings.index'))->assertSee(route('admin.dashboard'));

        $this->post('/logout');
        $customer = User::factory()->create();
        $this->actingAs($customer)->get(route('bookings.index'))->assertDontSee(route('admin.dashboard'));
    }

    public function test_make_admin_command(): void
    {
        $user = User::factory()->create(['email' => 'calon@rodalokal.test']);

        $this->artisan('rodalokal:jadikan-admin', ['email' => 'calon@rodalokal.test'])->assertSuccessful();
        $this->assertTrue($user->fresh()->is_admin);

        $this->artisan('rodalokal:jadikan-admin', ['email' => 'tidakada@rodalokal.test'])->assertFailed();
    }

    public function test_registration_cannot_set_admin_flag(): void
    {
        $this->post('/register', [
            'name' => 'Penyusup', 'email' => 'penyusup@contoh.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'is_admin' => '1',
        ]);

        $this->assertFalse(User::where('email', 'penyusup@contoh.test')->firstOrFail()->is_admin);
    }

    public function test_queue_and_detail_pages(): void
    {
        $pending = User::factory()->kycPending()->create(['name' => 'Sari Antre']);
        Booking::factory()->create(['user_id' => $pending->id]);

        $this->actingAs($this->admin())->get('/admin/kyc')->assertOk()->assertSee('Sari Antre')->assertSee('1 pesanan');
        $this->get('/admin')->assertSee('Sari Antre');
        $this->get(route('admin.kyc.show', $pending))->assertOk()
            ->assertSee(route('kyc.file', [$pending, 'ktp']))
            ->assertSee('Setujui KTP')->assertSee('Tolak KTP');
    }

    public function test_admin_can_open_kyc_file_but_other_customers_cannot(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('kyc/contoh/ktp.jpg', 'gambar');
        $owner = User::factory()->kycPending()->create();

        $this->actingAs($this->admin())->get(route('kyc.file', [$owner, 'ktp']))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('kyc.file', [$owner, 'ktp']))->assertForbidden();
    }

    public function test_approve_and_reject_actions(): void
    {
        $admin = $this->admin();
        $a = User::factory()->kycPending()->create(['name' => 'Ani']);
        $b = User::factory()->kycPending()->create(['name' => 'Beni']);
        $waiting = Booking::factory()->create(['user_id' => $b->id]);

        $this->actingAs($admin)->post(route('admin.kyc.update', [$a, 'setujui']))
            ->assertRedirect(route('admin.kyc.index'))->assertSessionHas('success', 'KTP Ani disetujui.');
        $this->assertTrue($a->fresh()->isKycVerified());

        $this->post(route('admin.kyc.update', [$b, 'tolak']), ['reason' => ''])->assertSessionHasErrors('reason');

        $this->post(route('admin.kyc.update', [$b, 'tolak']), ['reason' => 'Selfie tidak cocok dengan KTP'])
            ->assertSessionHas('success', 'KTP Beni ditolak. 1 pesanan menunggu dibatalkan dengan uang kembali 100%.');
        $this->assertTrue($b->fresh()->isKycRejected());
        $this->assertSame(BookingStatus::Dibatalkan, $waiting->fresh()->status);

        $this->post(route('admin.kyc.update', [$a, 'setujui']))->assertSessionHas('error', 'KTP ini tidak sedang menunggu pemeriksaan.');
    }
}
```

Run:
```bash
php artisan test --filter=AdminKycTest
```
Expected: FAIL.

- [ ] **Step 2: `app/Http/Middleware/EnsureUserIsAdmin.php`**

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_admin, 403);

        return $next($request);
    }
}
```

Di `bootstrap/app.php`, tambahkan `'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,` ke array `$middleware->alias([...])` yang dibuat di Task 3.

- [ ] **Step 3: Rute admin di `routes/web.php`**

1. **Impor** (di bagian `use`):
   ```php
   use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
   use App\Http\Controllers\Admin\KycController as AdminKycController;
   ```
2. **Grup rute:** tambahkan sebelum `require __DIR__.'/auth.php';`.
   ```php
   // Admin
   Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
       Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
       Route::get('/kyc', [AdminKycController::class, 'index'])->name('kyc.index');
       Route::get('/kyc/{user}', [AdminKycController::class, 'show'])->name('kyc.show');
       Route::post('/kyc/{user}/{aksi}', [AdminKycController::class, 'update'])->whereIn('aksi', ['setujui', 'tolak'])->name('kyc.update');
   });
   ```

- [ ] **Step 4: Perintah artisan di `routes/console.php`**

1. **Impor** di atas file, bila belum ada:
   ```php
   use App\Models\User;
   use Illuminate\Support\Facades\Artisan;
   use Illuminate\Support\Str;
   ```
2. **Perintah:**
   ```php
   Artisan::command('rodalokal:jadikan-admin {email}', function (string $email) {
       $user = User::where('email', Str::lower($email))->first();

       if (! $user) {
           $this->error("Pengguna {$email} tidak ditemukan. Daftarkan akun pelanggan dulu.");

           return 1;
       }

       $user->forceFill(['is_admin' => true])->save();
       $this->info("{$user->name} ({$user->email}) sekarang admin.");

       return 0;
   })->purpose('Jadikan akun pelanggan sebagai admin Rodalokal');
   ```

- [ ] **Step 5: `app/Http/Controllers/Auth/AuthenticatedSessionController.php`**

Di `store()`, tepat sebelum `return redirect()->intended(...)`, tambahkan:
```php
        if ($request->user()->is_admin) {
            return redirect()->route('admin.dashboard');
        }
```

- [ ] **Step 6: `app/Http/Controllers/KycFileController.php`**

Ganti
```php
abort_unless($request->user()->is($user), 403);
```
menjadi
```php
abort_unless($request->user()->is($user) || $request->user()->is_admin, 403);
```

- [ ] **Step 7: Penghitung menu di `app/Providers/AppServiceProvider.php`**

Di `boot()`, tambahkan:
```php
        View::composer('components.admin-layout', function ($view) {
            $view->with('pendingKycCount', \App\Models\User::where('kyc_status', 'pending')->count());
        });
```

- [ ] **Step 8: `resources/views/components/admin-nav-link.blade.php`**

```blade
@props(['href', 'active' => false])
<a href="{{ $href }}" @if ($active) aria-current="page" @endif @class([
    'flex items-center justify-between gap-3 whitespace-nowrap rounded-[10px] px-3 py-2.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/60',
    'bg-white text-brand-deep shadow-sm' => $active,
    'text-brand-tint hover:bg-white/10' => ! $active,
])>{{ $slot }}</a>
```

- [ ] **Step 9: `resources/views/components/admin-layout.blade.php`**

```blade
@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}Admin Rodalokal</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <aside data-admin-sidebar class="z-[1100] bg-brand-deep text-brand-soft lg:fixed lg:inset-y-0 lg:left-0 lg:w-64 lg:overflow-y-auto">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 lg:block lg:px-3.5 lg:py-5">
            <a href="{{ route('admin.dashboard') }}" class="lg:mx-2 lg:block"><x-logo light /></a>
            <span class="text-xs font-semibold uppercase tracking-wider text-brand-tint/70 lg:mx-2 lg:mb-6 lg:mt-1 lg:block">Panel admin</span>
            <nav class="order-last -mx-4 flex w-full gap-1 overflow-x-auto px-4 lg:order-none lg:mx-0 lg:grid lg:w-auto lg:px-0" aria-label="Menu admin">
                <x-admin-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">Ringkasan</x-admin-nav-link>
                <x-admin-nav-link :href="route('admin.kyc.index')" :active="request()->routeIs('admin.kyc.*')">
                    <span>Verifikasi KTP</span>
                    @if ($pendingKycCount)<span class="count bg-accent text-amber-950">{{ $pendingKycCount }}</span>@endif
                </x-admin-nav-link>
                <x-admin-nav-link :href="route('home')">Ke situs</x-admin-nav-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="w-full whitespace-nowrap rounded-[10px] px-3 py-2.5 text-left text-sm font-semibold text-brand-tint/80 hover:bg-white/10">Keluar</button>
                </form>
            </nav>
        </div>
    </aside>

    <div class="lg:pl-64">
        <x-flash />
        <main class="px-4 py-7 sm:px-8 lg:px-10"><div class="mx-auto max-w-[1400px]">{{ $slot }}</div></main>
    </div>
</body>
</html>
```

- [ ] **Step 10: `app/Http/Controllers/Admin/DashboardController.php`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'kyc_pending' => User::where('kyc_status', 'pending')->count(),
                'held_bookings' => Booking::where('status', BookingStatus::MenungguKonfirmasi)
                    ->whereHas('user', fn ($q) => $q->where('kyc_status', 'pending'))->count(),
            ],
            'kycQueue' => User::where('kyc_status', 'pending')->oldest('updated_at')->limit(5)->get(),
        ]);
    }
}
```

- [ ] **Step 11: `resources/views/admin/dashboard.blade.php`**

```blade
<x-admin-layout title="Ringkasan">
    <h1 class="text-[26px] text-brand-deep">Ringkasan</h1>
    <p class="text-sm text-muted">Antrean pemeriksaan yang perlu ditindaklanjuti.</p>

    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['KTP menunggu', $stats['kyc_pending'], route('admin.kyc.index')],
            ['Pesanan tertahan KTP', $stats['held_bookings'], route('admin.kyc.index')],
        ] as [$label, $value, $href])
            <a href="{{ $href }}" class="rounded-2xl bg-mint px-5 py-4 transition hover:ring-2 hover:ring-brand/30">
                <span class="text-[13px] font-medium text-muted">{{ $label }}</span>
                <span class="mt-0.5 block text-[26px] font-bold tabular-nums text-ink">{{ $value }}</span>
            </a>
        @endforeach
    </div>

    <section class="mt-8">
        <div class="section-head"><div><h2>KTP menunggu pemeriksaan</h2><p>Lima antrean terlama</p></div><a class="btn-out btn-sm" href="{{ route('admin.kyc.index') }}">Lihat semua</a></div>
        <div class="mt-3 grid gap-2">
            @forelse ($kycQueue as $u)
                <a href="{{ route('admin.kyc.show', $u) }}" class="flex items-center justify-between gap-3 rounded-2xl border border-line bg-white px-4 py-3 text-sm hover:border-brand">
                    <span><b>{{ $u->name }}</b> <span class="text-muted">· {{ $u->email }}</span></span>
                    <span class="text-muted">{{ $u->updated_at->diffForHumans() }}</span>
                </a>
            @empty
                <p class="rounded-2xl bg-mint px-4 py-6 text-center text-sm text-muted">Tidak ada KTP yang menunggu.</p>
            @endforelse
        </div>
    </section>
</x-admin-layout>
```

- [ ] **Step 12: `app/Http/Controllers/Admin/KycController.php`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidReviewAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\KycReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KycController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'riwayat' ? 'riwayat' : 'menunggu';

        $users = $tab === 'menunggu'
            ? User::where('kyc_status', 'pending')
                ->withCount(['bookings as held_count' => fn ($q) => $q->where('status', BookingStatus::MenungguKonfirmasi)])
                ->oldest('updated_at')->get()
            : User::whereIn('kyc_status', ['verified', 'rejected'])->whereNotNull('ktp_path')
                ->latest('kyc_reviewed_at')->paginate(20)->withQueryString();

        return view('admin.kyc.index', ['tab' => $tab, 'users' => $users]);
    }

    public function show(User $user): View
    {
        abort_if($user->ktp_path === null, 404);

        return view('admin.kyc.show', [
            'user' => $user,
            'held' => $user->bookings()->where('status', BookingStatus::MenungguKonfirmasi)->with('vehicle.partner')->get(),
        ]);
    }

    public function update(Request $request, User $user, string $aksi, KycReview $review): RedirectResponse
    {
        $reason = $aksi === 'tolak'
            ? $request->validate(
                ['reason' => ['required', 'string', 'min:5', 'max:300']],
                ['reason.required' => 'Tulis alasan penolakan.', 'reason.min' => 'Alasan minimal 5 karakter.']
            )['reason']
            : null;

        try {
            if ($aksi === 'setujui') {
                $review->approve($user);
                $message = "KTP {$user->name} disetujui.";
            } else {
                $cancelled = $review->reject($user, $reason);
                $message = "KTP {$user->name} ditolak.".($cancelled ? " {$cancelled} pesanan menunggu dibatalkan dengan uang kembali 100%." : '');
            }
        } catch (InvalidReviewAction $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.kyc.index')->with('success', $message);
    }
}
```

- [ ] **Step 13: `resources/views/admin/kyc/index.blade.php`**

```blade
<x-admin-layout title="Verifikasi KTP">
    <h1 class="text-[26px] text-brand-deep">Verifikasi KTP</h1>
    <p class="text-sm text-muted">Periksa foto KTP dan selfie pelanggan. Pesanan pelanggan baru bisa diterima rental setelah KTP disetujui.</p>

    <div class="mt-5 flex gap-2">
        <a href="{{ route('admin.kyc.index') }}" @class(['tog', 'tog-on' => $tab === 'menunggu'])>Menunggu</a>
        <a href="{{ route('admin.kyc.index', ['tab' => 'riwayat']) }}" @class(['tog', 'tog-on' => $tab === 'riwayat'])>Riwayat</a>
    </div>

    <div class="mt-5 overflow-x-auto rounded-2xl border border-line bg-white shadow-soft">
        <table class="w-full text-sm">
            <thead class="bg-mint text-left text-xs text-muted">
                <tr class="[&_th]:px-4 [&_th]:py-2.5">
                    <th>Pelanggan</th><th>Email</th><th>{{ $tab === 'menunggu' ? 'Diunggah' : 'Diperiksa' }}</th><th>{{ $tab === 'menunggu' ? 'Pesanan tertahan' : 'Hasil' }}</th><th></th>
                </tr>
            </thead>
            <tbody class="[&_td]:border-t [&_td]:border-line [&_td]:px-4 [&_td]:py-3">
                @forelse ($users as $u)
                    <tr>
                        <td class="font-semibold">{{ $u->name }}</td>
                        <td class="text-muted">{{ $u->email }}</td>
                        <td class="whitespace-nowrap text-muted">{{ ($tab === 'menunggu' ? $u->updated_at : $u->kyc_reviewed_at)?->diffForHumans() }}</td>
                        <td>
                            @if ($tab === 'menunggu')
                                {{ $u->held_count ? $u->held_count.' pesanan' : '–' }}
                            @else
                                <span class="chip {{ $u->kycChipClass() }}">{{ $u->kycLabel() }}</span>
                            @endif
                        </td>
                        <td class="text-right"><a class="btn-out btn-sm" href="{{ route('admin.kyc.show', $u) }}">Periksa</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-muted">{{ $tab === 'menunggu' ? 'Tidak ada KTP yang menunggu pemeriksaan.' : 'Belum ada riwayat pemeriksaan.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($tab === 'riwayat')
        <div class="mt-4">{{ $users->links() }}</div>
    @endif
</x-admin-layout>
```

- [ ] **Step 14: `resources/views/admin/kyc/show.blade.php`**

```blade
<x-admin-layout :title="'KTP '.$user->name">
    <a href="{{ route('admin.kyc.index') }}" class="link text-sm">← Verifikasi KTP</a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-[26px] text-brand-deep">{{ $user->name }}</h1>
            <p class="text-sm text-muted">{{ $user->email }} · {{ $user->phone ?? 'tanpa nomor HP' }} · daftar {{ $user->created_at->translatedFormat('j M Y') }}</p>
        </div>
        <span class="chip {{ $user->kycChipClass() }}">{{ $user->kycLabel() }}</span>
    </div>

    @if ($user->isKycRejected())
        <div class="mt-4 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-800"><b>Alasan penolakan:</b> {{ $user->kyc_rejection_reason }}</div>
    @endif

    <div class="mt-6 grid gap-5 md:grid-cols-2">
        @foreach (['ktp' => 'Foto KTP', 'selfie' => 'Selfie dengan KTP'] as $jenis => $label)
            <figure class="panel p-3">
                <a href="{{ route('kyc.file', [$user, $jenis]) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl bg-mint">
                    <img src="{{ route('kyc.file', [$user, $jenis]) }}" alt="{{ $label }} {{ $user->name }}" class="h-72 w-full object-contain">
                </a>
                <figcaption class="mt-2 flex justify-between gap-2 text-sm"><b>{{ $label }}</b><span class="text-muted">Klik untuk ukuran penuh</span></figcaption>
            </figure>
        @endforeach
    </div>

    @if ($held->isNotEmpty())
        <section class="mt-6">
            <h2 class="text-base font-bold">Pesanan tertahan ({{ $held->count() }})</h2>
            <ul class="mt-2 grid gap-2 text-sm">
                @foreach ($held as $booking)
                    <li class="rounded-2xl border border-line bg-white px-4 py-3">{{ $booking->code }} · {{ $booking->vehicle->model }} · {{ $booking->vehicle->partner->name }} · {{ $booking->start_date->translatedFormat('j M') }} – {{ $booking->end_date->translatedFormat('j M') }} · {{ rupiah($booking->total) }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($user->isKycPending())
        <div class="mt-6 grid gap-4 md:grid-cols-2">
            <form method="POST" action="{{ route('admin.kyc.update', [$user, 'setujui']) }}" class="panel grid content-start gap-3">
                @csrf
                <b>Setujui</b>
                <p class="text-sm text-muted">Foto jelas, wajah di selfie cocok dengan KTP, dan nama sesuai akun.</p>
                <button class="btn w-fit">Setujui KTP</button>
            </form>
            <form method="POST" action="{{ route('admin.kyc.update', [$user, 'tolak']) }}" class="panel grid content-start gap-3">
                @csrf
                <label for="reason" class="field-label">Alasan penolakan</label>
                <textarea id="reason" name="reason" rows="3" maxlength="300" required class="input" placeholder="mis. Foto KTP buram, data tidak terbaca">{{ old('reason') }}</textarea>
                <x-input-error :messages="$errors->get('reason')" />
                <button class="btn-danger w-fit" onclick="return confirm('Tolak KTP ini? Pesanan pelanggan yang masih menunggu akan dibatalkan dengan uang kembali 100%.')">Tolak KTP</button>
            </form>
        </div>
    @endif
</x-admin-layout>
```

- [ ] **Step 15: Tautan "Admin" di navbar `resources/views/components/site-layout.blade.php`**

Di dalam `@auth … @endauth` pada `<nav>`, setelah nav-pill "Pesanan saya", tambahkan:
```blade
                    @if (auth()->user()->is_admin)
                        <x-nav-pill :href="route('admin.dashboard')" :active="request()->routeIs('admin.*')">Admin</x-nav-pill>
                    @endif
```

- [ ] **Step 16: Tes + build + commit**

```bash
npm run build && php artisan test
git add app bootstrap routes resources tests
git commit -m "feat(2b): panel admin — akses, layout, ringkasan, verifikasi KTP, perintah jadikan-admin"
```

---

### Task 5: Admin mitra dan ringkasan lengkap

**Files:**
- Create:
  - `app/Http/Controllers/Admin/PartnerController.php`
  - `resources/views/admin/partners/index.blade.php`
  - `resources/views/admin/partners/show.blade.php`
- Modify:
  - `routes/web.php`
  - `app/Providers/AppServiceProvider.php`
  - `resources/views/components/admin-layout.blade.php`
  - `app/Http/Controllers/Admin/DashboardController.php`
  - `resources/views/admin/dashboard.blade.php`
- Test: `tests/Feature/AdminPartnerTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/AdminPartnerTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Enums\PartnerStatus;
use App\Models\Partner;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPartnerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->kycVerified()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_list_by_status_and_detail(): void
    {
        $pending = Partner::factory()->create(['name' => 'Gili Uji', 'status' => 'pending']);
        Partner::factory()->create(['name' => 'Aktif Uji']);
        Vehicle::factory()->for($pending)->create(['model' => 'Honda Uji']);

        $this->actingAs($this->admin())->get('/admin/mitra')->assertOk()->assertSee('Gili Uji')->assertDontSee('Aktif Uji');
        $this->get('/admin/mitra?status=active')->assertSee('Aktif Uji')->assertDontSee('Gili Uji');
        $this->get(route('admin.partners.show', $pending))->assertOk()
            ->assertSee('Honda Uji')->assertSee('Setujui mitra')->assertSee('Tolak pendaftaran')->assertDontSee('Tangguhkan mitra');
        $this->get('/admin')->assertSee('Gili Uji');
    }

    public function test_actions_follow_status_rules(): void
    {
        $admin = $this->admin();
        $partner = Partner::factory()->create(['name' => 'Rental Uji', 'status' => 'pending']);

        $this->actingAs($admin)->post(route('admin.partners.update', [$partner, 'tangguhkan']), ['reason' => 'Coba dulu'])
            ->assertSessionHas('error');

        $this->post(route('admin.partners.update', [$partner, 'tolak']), ['reason' => ''])->assertSessionHasErrors('reason');

        $this->post(route('admin.partners.update', [$partner, 'setujui']))
            ->assertRedirect(route('admin.partners.show', $partner))
            ->assertSessionHas('success', 'Rental Uji disetujui dan kini tampil di pencarian.');
        $this->assertSame(PartnerStatus::Active, $partner->fresh()->status);

        $this->post(route('admin.partners.update', [$partner, 'tangguhkan']), ['reason' => 'Banyak keluhan pelanggan']);
        $this->assertSame(PartnerStatus::Suspended, $partner->fresh()->status);
        $this->get(route('admin.partners.show', $partner))->assertSee('Banyak keluhan pelanggan')->assertSee('Aktifkan lagi');

        $this->post(route('admin.partners.update', [$partner, 'aktifkan']));
        $this->assertSame(PartnerStatus::Active, $partner->fresh()->status);
    }

    public function test_non_admin_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/mitra')->assertForbidden();
    }
}
```

Run:
```bash
php artisan test --filter=AdminPartnerTest
```
Expected: FAIL.

- [ ] **Step 2: Rute**

Tambahkan impor `use App\Http\Controllers\Admin\PartnerController as AdminPartnerController;` di `routes/web.php`. Lalu, di grup admin setelah rute KTP, tambahkan:
```php
    Route::get('/mitra', [AdminPartnerController::class, 'index'])->name('partners.index');
    Route::get('/mitra/{partner}', [AdminPartnerController::class, 'show'])->name('partners.show');
    Route::post('/mitra/{partner}/{aksi}', [AdminPartnerController::class, 'update'])
        ->whereIn('aksi', ['setujui', 'tolak', 'tangguhkan', 'aktifkan'])->name('partners.update');
```

- [ ] **Step 3: `app/Http/Controllers/Admin/PartnerController.php`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PartnerStatus;
use App\Exceptions\InvalidReviewAction;
use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Services\PartnerReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PartnerController extends Controller
{
    private const MESSAGES = [
        'setujui' => 'disetujui dan kini tampil di pencarian.',
        'tolak' => 'ditolak.',
        'tangguhkan' => 'ditangguhkan dan tidak bisa masuk panel mitra.',
        'aktifkan' => 'diaktifkan kembali.',
    ];

    public function index(Request $request): View
    {
        $status = PartnerStatus::tryFrom((string) $request->query('status')) ?? PartnerStatus::Pending;

        return view('admin.partners.index', [
            'status' => $status,
            'counts' => DB::table('partners')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'partners' => Partner::where('status', $status)->with('city')->withCount('vehicles')->oldest()->get(),
        ]);
    }

    public function show(Partner $partner): View
    {
        $partner->load(['city', 'vehicles' => fn ($q) => $q->orderBy('id')]);

        return view('admin.partners.show', ['partner' => $partner, 'actions' => self::actionsFor($partner->status)]);
    }

    public function update(Request $request, Partner $partner, string $aksi, PartnerReview $review): RedirectResponse
    {
        $reason = in_array($aksi, ['tolak', 'tangguhkan'], true)
            ? $request->validate(
                ['reason' => ['required', 'string', 'min:5', 'max:300']],
                ['reason.required' => 'Tulis alasannya.', 'reason.min' => 'Alasan minimal 5 karakter.']
            )['reason']
            : null;

        try {
            match ($aksi) {
                'setujui' => $review->approve($partner),
                'tolak' => $review->reject($partner, $reason),
                'tangguhkan' => $review->suspend($partner, $reason),
                'aktifkan' => $review->reactivate($partner),
            };
        } catch (InvalidReviewAction $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.partners.show', $partner)->with('success', "{$partner->name} ".self::MESSAGES[$aksi]);
    }

    /** @return string[] */
    private static function actionsFor(PartnerStatus $status): array
    {
        return match ($status) {
            PartnerStatus::Pending => ['setujui', 'tolak'],
            PartnerStatus::Active => ['tangguhkan'],
            PartnerStatus::Suspended => ['aktifkan'],
            PartnerStatus::Rejected => ['setujui'],
        };
    }
}
```

- [ ] **Step 4: `resources/views/admin/partners/index.blade.php`**

```blade
<x-admin-layout title="Mitra">
    <h1 class="text-[26px] text-brand-deep">Mitra rental</h1>
    <p class="text-sm text-muted">Setujui rental baru sebelum tampil di pencarian, dan tangguhkan rental yang bermasalah.</p>

    <div class="mt-5 flex flex-wrap gap-2">
        @foreach (\App\Enums\PartnerStatus::cases() as $s)
            <a href="{{ route('admin.partners.index', ['status' => $s->value]) }}" @class(['tog', 'tog-on' => $status === $s])>{{ $s->label() }} ({{ $counts[$s->value] ?? 0 }})</a>
        @endforeach
    </div>

    <div class="mt-5 overflow-x-auto rounded-2xl border border-line bg-white shadow-soft">
        <table class="w-full text-sm">
            <thead class="bg-mint text-left text-xs text-muted">
                <tr class="[&_th]:px-4 [&_th]:py-2.5"><th>Rental</th><th>Kota · area</th><th>Daftar</th><th>Armada</th><th></th></tr>
            </thead>
            <tbody class="[&_td]:border-t [&_td]:border-line [&_td]:px-4 [&_td]:py-3">
                @forelse ($partners as $p)
                    <tr>
                        <td><b>{{ $p->name }}</b><div class="text-xs text-muted">{{ $p->email }}</div></td>
                        <td class="text-muted">{{ $p->city->name }} · {{ $p->area }}</td>
                        <td class="whitespace-nowrap text-muted">{{ $p->created_at->translatedFormat('j M Y') }}</td>
                        <td>{{ $p->vehicles_count }} kendaraan</td>
                        <td class="text-right"><a class="btn-out btn-sm" href="{{ route('admin.partners.show', $p) }}">Periksa</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-muted">Tidak ada mitra berstatus "{{ $status->label() }}".</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
```

- [ ] **Step 5: `resources/views/admin/partners/show.blade.php`**

```blade
<x-admin-layout :title="$partner->name">
    <a href="{{ route('admin.partners.index', ['status' => $partner->status->value]) }}" class="link text-sm">← Mitra rental</a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-[26px] text-brand-deep">{{ $partner->name }}</h1>
            <p class="text-sm text-muted">{{ $partner->email }} · {{ $partner->phone }} · daftar {{ $partner->created_at->translatedFormat('j M Y') }}</p>
        </div>
        <span class="chip {{ $partner->status->chipClass() }}">{{ $partner->status->label() }}</span>
    </div>

    @if ($partner->status_reason)
        <div class="mt-4 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-800"><b>Alasan:</b> {{ $partner->status_reason }}@if ($partner->reviewed_at) <span class="text-red-700/80">· {{ $partner->reviewed_at->translatedFormat('j M Y H.i') }}</span>@endif</div>
    @endif

    <div class="mt-6 grid gap-5 lg:grid-cols-2">
        <section class="panel grid content-start gap-2 text-sm">
            <h2 class="text-base font-bold">Profil rental</h2>
            <p><span class="text-muted">Alamat:</span> {{ $partner->address }}</p>
            <p><span class="text-muted">Area:</span> {{ $partner->area }}, {{ $partner->city->name }}</p>
            <p><span class="text-muted">Waktu balas:</span> {{ $partner->response_label }}</p>
            <p><span class="text-muted">Mitra sejak:</span> {{ $partner->since_year }}</p>
            @unless ($partner->hasPreciseLocation())
                <p class="rounded-xl bg-amber-50 px-3 py-2 text-amber-800">Titik lokasi masih titik pusat kota (belum diatur mitra).</p>
            @endunless
        </section>
        <section class="panel p-2" x-data="areaMap(@js(['lat' => $partner->lat, 'lng' => $partner->lng, 'exact' => true, 'label' => $partner->name]))">
            <div x-ref="map" class="h-64 rounded-xl" role="region" aria-label="Lokasi {{ $partner->name }}"></div>
        </section>
    </div>

    <section class="mt-6">
        <h2 class="text-base font-bold">Armada ({{ $partner->vehicles->count() }})</h2>
        <div class="mt-3 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @forelse ($partner->vehicles as $vehicle)
                <div class="overflow-hidden rounded-2xl border border-line bg-white">
                    <div class="relative grid aspect-[16/10] place-items-center overflow-hidden bg-brand-soft/60 text-brand">
                        <x-vehicle-photo :vehicle="$vehicle" icon-class="w-1/2" />
                    </div>
                    <div class="p-3 text-sm"><b>{{ $vehicle->model }}</b> <span class="text-muted">{{ $vehicle->year }}</span><div class="text-muted">{{ $vehicle->plate }} · {{ rupiah($vehicle->price_per_day) }}/hari</div></div>
                </div>
            @empty
                <p class="rounded-2xl bg-mint px-4 py-6 text-center text-sm text-muted sm:col-span-2 xl:col-span-4">Belum ada kendaraan.</p>
            @endforelse
        </div>
    </section>

    <div class="mt-6 grid gap-4 md:grid-cols-2">
        @foreach ($actions as $aksi)
            <form method="POST" action="{{ route('admin.partners.update', [$partner, $aksi]) }}" class="panel grid content-start gap-3">
                @csrf
                @if (in_array($aksi, ['tolak', 'tangguhkan'], true))
                    <label for="reason-{{ $aksi }}" class="field-label">{{ $aksi === 'tolak' ? 'Alasan penolakan' : 'Alasan penangguhan' }}</label>
                    <textarea id="reason-{{ $aksi }}" name="reason" rows="3" maxlength="300" required class="input">{{ old('reason') }}</textarea>
                    <x-input-error :messages="$errors->get('reason')" />
                    <button class="btn-danger w-fit" onclick="return confirm(@js($aksi === 'tolak' ? 'Tolak pendaftaran rental ini?' : 'Tangguhkan rental ini? Mitra langsung dikeluarkan dari panel dan kendaraannya hilang dari pencarian.'))">{{ $aksi === 'tolak' ? 'Tolak pendaftaran' : 'Tangguhkan mitra' }}</button>
                @else
                    <p class="text-sm text-muted">{{ $aksi === 'setujui' ? 'Data dan lokasi sudah diperiksa. Kendaraan rental ini akan tampil di pencarian.' : 'Rental bisa masuk panel lagi dan kendaraannya kembali tampil di pencarian.' }}</p>
                    <button class="btn w-fit">{{ $aksi === 'setujui' ? 'Setujui mitra' : 'Aktifkan lagi' }}</button>
                @endif
            </form>
        @endforeach
    </div>
</x-admin-layout>
```

- [ ] **Step 6: Penghitung dan menu "Mitra"**

1. Di `AppServiceProvider`, ubah composer `components.admin-layout` menjadi:
   ```php
   View::composer('components.admin-layout', function ($view) {
       $view->with('pendingKycCount', \App\Models\User::where('kyc_status', 'pending')->count());
       $view->with('pendingPartnerCount', \App\Models\Partner::where('status', 'pending')->count());
   });
   ```
2. Di `components/admin-layout.blade.php`, sisipkan baris berikut setelah nav-link "Verifikasi KTP":
   ```blade
   <x-admin-nav-link :href="route('admin.partners.index')" :active="request()->routeIs('admin.partners.*')">
       <span>Mitra</span>
       @if ($pendingPartnerCount)<span class="count bg-accent text-amber-950">{{ $pendingPartnerCount }}</span>@endif
   </x-admin-nav-link>
   ```

- [ ] **Step 7: Ringkasan lengkap**

`app/Http/Controllers/Admin/DashboardController.php`, ganti `index()` dan tambahkan impor `use App\Models\Partner;`:
```php
    public function index(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'kyc_pending' => User::where('kyc_status', 'pending')->count(),
                'partner_pending' => Partner::where('status', 'pending')->count(),
                'partner_suspended' => Partner::where('status', 'suspended')->count(),
                'held_bookings' => Booking::where('status', BookingStatus::MenungguKonfirmasi)
                    ->whereHas('user', fn ($q) => $q->where('kyc_status', 'pending'))->count(),
            ],
            'kycQueue' => User::where('kyc_status', 'pending')->oldest('updated_at')->limit(5)->get(),
            'partnerQueue' => Partner::where('status', 'pending')->with('city')->oldest()->limit(5)->get(),
        ]);
    }
```

Lalu ubah `resources/views/admin/dashboard.blade.php`:

1. Ganti array kotak angka menjadi:
   ```blade
           @foreach ([
               ['KTP menunggu', $stats['kyc_pending'], route('admin.kyc.index')],
               ['Mitra menunggu', $stats['partner_pending'], route('admin.partners.index')],
               ['Mitra ditangguhkan', $stats['partner_suspended'], route('admin.partners.index', ['status' => 'suspended'])],
               ['Pesanan tertahan KTP', $stats['held_bookings'], route('admin.kyc.index')],
           ] as [$label, $value, $href])
   ```
2. Ganti pembungkus `<section class="mt-8">` milik daftar KTP menjadi `<div class="mt-8 grid gap-8 2xl:grid-cols-2"><section>…</section> … </div>`.
3. Tambahkan section kedua berikut di dalam div tersebut, setelah section KTP:
   ```blade
           <section>
               <div class="section-head"><div><h2>Mitra menunggu verifikasi</h2><p>Lima pendaftar terlama</p></div><a class="btn-out btn-sm" href="{{ route('admin.partners.index') }}">Lihat semua</a></div>
               <div class="mt-3 grid gap-2">
                   @forelse ($partnerQueue as $p)
                       <a href="{{ route('admin.partners.show', $p) }}" class="flex items-center justify-between gap-3 rounded-2xl border border-line bg-white px-4 py-3 text-sm hover:border-brand">
                           <span><b>{{ $p->name }}</b> <span class="text-muted">· {{ $p->city->name }}</span></span>
                           <span class="text-muted">{{ $p->created_at->diffForHumans() }}</span>
                       </a>
                   @empty
                       <p class="rounded-2xl bg-mint px-4 py-6 text-center text-sm text-muted">Tidak ada mitra yang menunggu.</p>
                   @endforelse
               </div>
           </section>
   ```

- [ ] **Step 8: Tes + build + commit**

```bash
npm run build && php artisan test
git add app routes resources tests
git commit -m "feat(2b): admin memeriksa mitra (setujui/tolak/tangguhkan/aktifkan) dan ringkasan lengkap"
```

---

### Task 6: Data demo, README, tes data demo

**Files:**
- Modify: `database/seeders/DemoSeeder.php`, `README.md`, `tests/Feature/DemoSeederTest.php`

- [ ] **Step 1: Ubah tes yang gagal di `tests/Feature/DemoSeederTest.php`**

1. Ganti tiga baris hitungan berikut.

   | Yang dihitung | Lama | Baru |
   |---|---|---|
   | `Partner::count()` | `7` | `8` |
   | `Vehicle::count()` | `18` | `20` |
   | `Booking::where('status', BookingStatus::MenungguKonfirmasi)->count()` | `1` | `2` |

2. Tambahkan pengecekan berikut sebelum baris `postJson` GPS:
   ```php
           $this->post('/mitra/logout');
           $this->get(route('search', City::where('slug', 'lombok')->firstOrFail()))->assertDontSee('Gili Scooter');

           $this->post('/login', ['email' => 'admin@rodalokal.test', 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
           $this->get('/admin/kyc')->assertOk()->assertSee('Sari Pelanggan Baru');
           $this->get('/admin/mitra')->assertOk()->assertSee('Gili Scooter');
           $this->post('/logout');
   ```

Run:
```bash
php artisan test --filter=DemoSeederTest
```
Expected: FAIL.

- [ ] **Step 2: `database/seeders/DemoSeeder.php`**

Baca file ini dulu. Tambahkan impor `use App\Enums\PartnerStatus;` dan `use Illuminate\Support\Facades\Storage;` bila belum ada. Lalu sisipkan blok berikut di akhir `run()`, setelah blok "menunggu konfirmasi pengembalian":
```php
        // Tahap 2B: admin, pelanggan dengan KTP menunggu pemeriksaan, dan mitra baru menunggu verifikasi.
        $admin = $customer('Admin Rodalokal', 'admin@rodalokal.test', '0812 0000 0001');
        $admin->forceFill(['is_admin' => true])->save();

        $sari = User::create([
            'name' => 'Sari Pelanggan Baru', 'email' => 'sari@rodalokal.test', 'password' => 'password',
            'email_verified_at' => now(), 'phone' => '0813 5555 0400', 'kyc_status' => 'pending',
        ]);
        $sari->forceFill([
            'ktp_path' => $this->sampleKycImage("kyc/{$sari->id}/ktp-contoh.png", 'CONTOH KTP - DATA PALSU'),
            'selfie_path' => $this->sampleKycImage("kyc/{$sari->id}/selfie-contoh.png", 'CONTOH SELFIE - DATA PALSU'),
        ])->save();
        $this->booking($sari, $vehicles['AB 4821 KJ'], today()->addDays(4), today()->addDays(6), BookingStatus::MenungguKonfirmasi, [
            'paid_at' => now()->subMinutes(10), 'confirm_deadline' => now()->addMinutes(50), 'created_at' => now()->subMinutes(10),
        ]);

        $gili = Partner::create([
            'name' => 'Gili Scooter', 'email' => 'gili@rodalokal.test', 'password' => 'password', 'phone' => '0812 3000 4108',
            'address' => 'Jl. Raya Senggigi Km 8, Batu Layar', 'area' => 'Batu Layar, Lombok Barat', 'city_id' => $cities['lombok']->id,
            'lat' => -8.4700, 'lng' => 116.0430, 'since_year' => (int) now()->year, 'response_label' => '± 15 menit',
            'status' => PartnerStatus::Pending,
        ]);
        foreach ([['Honda Scoopy', 'DR 7711 GS', 'honda-scoopy'], ['Honda BeAT', 'DR 7712 GS', 'honda-beat']] as [$model, $plate, $slug]) {
            Vehicle::create([
                'partner_id' => $gili->id, 'city_id' => $gili->city_id, 'type' => 'motor', 'model' => $model, 'year' => 2024,
                'transmission' => 'Matic', 'capacity_label' => '2 orang', 'price_per_day' => 90000, 'deposit' => 0, 'delivery_fee' => 20000,
                'with_driver' => false, 'plate' => $plate, 'features' => ['2 helm'], 'is_available' => true,
                'photo_path' => "images/kendaraan/{$slug}.jpg",
            ]);
        }
```

Tambahkan method privat berikut di kelas `DemoSeeder`:
```php
    /** Gambar contoh polos (bukan KTP sungguhan) untuk mencoba panel admin. */
    private function sampleKycImage(string $path, string $text): string
    {
        $img = imagecreatetruecolor(640, 400);
        imagefill($img, 0, 0, imagecolorallocate($img, 226, 243, 237));
        $ink = imagecolorallocate($img, 8, 64, 47);
        imagerectangle($img, 12, 12, 627, 387, $ink);
        imagestring($img, 5, 40, 180, $text, $ink);
        imagestring($img, 3, 40, 210, 'Data demo Rodalokal untuk mencoba panel admin.', $ink);

        ob_start();
        imagepng($img);
        Storage::disk('local')->put($path, ob_get_clean());
        imagedestroy($img);

        return $path;
    }
```

Catatan untuk pelaksana:
- Periksa dulu nama variabel di file: `$cities` (diindeks slug), `$vehicles` (diindeks plat), closure `$customer`, dan method `booking()`. Semuanya sudah ada.
- Plat `AB 4821 KJ` milik Kaliurang Motor dan bebas pada tanggal +4 sampai +6.

- [ ] **Step 3: `README.md`**

1. Di bagian akun demo, tambahkan admin `admin@rodalokal.test / password`.
2. Tambahkan bagian baru sebelum "## Keamanan & privasi":
   ```markdown
   ## Panel admin

   Masuk sebagai `admin@rodalokal.test` / `password` lewat halaman **Masuk** biasa; admin langsung diarahkan ke `/admin`.

   - **Verifikasi KTP**: periksa foto KTP + selfie pelanggan. Pelanggan yang KTP-nya masih diperiksa tetap bisa memesan, tetapi rental baru bisa menerima pesanan setelah KTP disetujui. Bila ditolak (wajib dengan alasan), pesanan yang masih menunggu dibatalkan dengan uang kembali 100%. Data demo: "Sari Pelanggan Baru" (`sari@rodalokal.test`), dengan foto contoh, bukan KTP sungguhan.
   - **Mitra**: rental yang baru mendaftar berstatus *menunggu verifikasi*. Mereka bisa masuk dan menyiapkan armada, tetapi belum tampil di pencarian. Admin bisa menyetujui, menolak, menangguhkan (mitra langsung dikeluarkan dari panel), dan mengaktifkan lagi. Data demo: "Gili Scooter" (`gili@rodalokal.test`).
   - Akun admin tidak bisa dibuat dari web. Jadikan akun pelanggan sebagai admin dengan:

   ```bash
   php artisan rodalokal:jadikan-admin email@contoh.com
   ```
   ```
3. Di "## Catatan untuk tahap 2", hapus baris `- Panel admin: verifikasi KYC dan mitra (sekarang otomatis/simulasi).`

- [ ] **Step 4: Tes + seed nyata + commit**

```bash
npm run build && php artisan test && php artisan migrate:fresh --seed --force
git add database/seeders/DemoSeeder.php README.md tests/Feature/DemoSeederTest.php
git commit -m "feat(2b): data demo admin, KTP menunggu, mitra menunggu; README panel admin"
```
Expected: tes lulus, dan seed berjalan tanpa galat.
