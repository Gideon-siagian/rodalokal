# Rodalokal tahap 2C: rencana implementasi klaim kerusakan & potongan deposit

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mitra mengajukan potongan deposit dengan bukti foto saat konfirmasi pengembalian. Pelanggan menerima atau membantah dalam 48 jam, dan admin memutuskan sengketa. Spec: `docs/superpowers/specs/2026-11-30-rodalokal-tahap2c-klaim-design.md`.

**Architecture:**
- Tabel `damage_claims`, satu klaim per pesanan, dengan enum `DamageClaimStatus`.
- Semua transisi ada di `DamageClaimService`, yang memakai `BookingService::confirmReturn`.
- Foto disimpan di disk privat `local` dan dilayani lewat `ClaimPhotoController` yang memeriksa hak akses pelanggan, mitra, dan admin.
- Halaman disediakan untuk ketiga peran.
- Perintah terjadwal `claims:auto-accept` menerima klaim otomatis setelah 48 jam.

**Tech Stack:** Laravel 12, Blade, Alpine, Tailwind (token yang ada), PHPUnit, SQLite, GD (data demo).

## Aturan pelaksana

- Kerja di `D:\rodalokal`, branch `tahap-2c-klaim`.
- **Tulis file hanya dengan tool Write/Edit.** Jangan memakai Python, PowerShell, atau `sed -i`.
- Cek setiap file yang diubah:
  ```bash
  iconv -f UTF-8 -t UTF-8 <file> >/dev/null && echo OK
  ```
  Bash adalah Git Bash; gunakan path `/d/rodalokal`.
- Ikuti TDD: tes gagal, implementasi, lalu tes lulus.
- Baca dulu setiap file sebelum mengubahnya. Pertahankan apa pun yang tidak disebut task, termasuk teks yang dicari tes.
- Jalankan:
  ```bash
  cd /d/rodalokal && npm run build && php artisan test
  ```
  Awalnya 249 tes, dan semuanya harus lulus.
- Commit di setiap akhir task. Pesan commit diakhiri baris `Co-Authored-By` dari system reminder agen.
- Kelas yang tersedia: `.btn`, `.btn-out`, `.btn-ghost`, `.btn-danger`, `.btn-sm`, `.panel`, `.chip`, `.chip-ok`, `.chip-warn`, `.chip-bad`, `.chip-brand`, `.tog`, `.tog-on`, `.input`, `.field-label`, `.link`, `.count`, `.section-head`. Token warna: `brand`, `brand-deep`, `brand-soft`, `brand-tint`, `mint`, `ink`, `muted`, `line`, `accent`.
- Helper global `rupiah(int)` sudah ada.

---

### Task 1: Data — tabel klaim, enum, model, factory, config

**Files:**
- Create:
  - `database/migrations/2026_11_30_000003_create_damage_claims_table.php`
  - `app/Enums/DamageClaimStatus.php`
  - `app/Models/DamageClaim.php`
  - `database/factories/DamageClaimFactory.php`
- Modify: `app/Models/Booking.php`, `config/rodalokal.php`, `database/factories/BookingFactory.php`
- Test: `tests/Feature/DamageClaimModelTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/DamageClaimModelTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Enums\DamageClaimStatus;
use App\Models\Booking;
use App\Models\DamageClaim;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DamageClaimModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_claim_belongs_to_booking_and_casts(): void
    {
        $claim = DamageClaim::factory()->create(['photos' => ['claims/1/a.jpg', 'claims/1/b.jpg']]);

        $this->assertSame(DamageClaimStatus::Diajukan, $claim->fresh()->status);
        $this->assertSame(['claims/1/a.jpg', 'claims/1/b.jpg'], $claim->fresh()->photos);
        $this->assertTrue($claim->booking->claim->is($claim));
        $this->assertEqualsWithDelta(48, $claim->created_at->diffInHours($claim->responseDeadline()), 0.01);
        $this->assertTrue($claim->status->isOpen());
        $this->assertFalse(DamageClaimStatus::Diputuskan->isOpen());
        $this->assertSame('Menunggu tanggapan pelanggan', DamageClaimStatus::Diajukan->label());
    }

    public function test_booking_deposit_helpers(): void
    {
        $booking = Booking::factory()->completed()->create(['deposit' => 300000]);
        $this->assertFalse($booking->depositHeld());
        $this->assertSame(300000, $booking->depositRefund());

        $claim = DamageClaim::factory()->for($booking)->create();
        $this->assertTrue($booking->fresh()->depositHeld());

        $claim->update(['status' => DamageClaimStatus::Diputuskan]);
        $booking->update(['deposit_deduction' => 100000]);
        $this->assertFalse($booking->fresh()->depositHeld());
        $this->assertSame(200000, $booking->fresh()->depositRefund());
    }
}
```

Run:
```bash
php artisan test --filter=DamageClaimModelTest
```
Expected: FAIL.

- [ ] **Step 2: Migrasi `database/migrations/2026_11_30_000003_create_damage_claims_table.php`**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('damage_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->unsignedInteger('approved_amount')->nullable();
            $table->string('description', 500);
            $table->json('photos');
            $table->string('status')->index();
            $table->string('customer_note', 500)->nullable();
            $table->string('admin_note', 500)->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('deposit_deduction')->default(0);
            $table->timestamp('deposit_settled_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['deposit_deduction', 'deposit_settled_at']));
        Schema::dropIfExists('damage_claims');
    }
};
```

- [ ] **Step 3: `app/Enums/DamageClaimStatus.php`**

```php
<?php

namespace App\Enums;

enum DamageClaimStatus: string
{
    case Diajukan = 'diajukan';
    case DiterimaPelanggan = 'diterima_pelanggan';
    case DiterimaOtomatis = 'diterima_otomatis';
    case Dibantah = 'dibantah';
    case Diputuskan = 'diputuskan';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Menunggu tanggapan pelanggan',
            self::DiterimaPelanggan => 'Diterima pelanggan',
            self::DiterimaOtomatis => 'Diterima otomatis',
            self::Dibantah => 'Dibantah, menunggu admin',
            self::Diputuskan => 'Diputuskan admin',
        };
    }

    public function chipClass(): string
    {
        return match ($this) {
            self::Diajukan => 'chip-warn',
            self::DiterimaPelanggan, self::DiterimaOtomatis => 'chip-ok',
            self::Dibantah => 'chip-bad',
            self::Diputuskan => 'chip-brand',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Diajukan, self::Dibantah], true);
    }
}
```

- [ ] **Step 4: `app/Models/DamageClaim.php`**

```php
<?php

namespace App\Models;

use App\Enums\DamageClaimStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class DamageClaim extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id', 'amount', 'approved_amount', 'description', 'photos', 'status',
        'customer_note', 'admin_note', 'responded_at', 'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'status' => DamageClaimStatus::class,
            'amount' => 'integer',
            'approved_amount' => 'integer',
            'responded_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function responseDeadline(): Carbon
    {
        return $this->created_at->copy()->addHours((int) config('rodalokal.claim_response_hours'));
    }
}
```

- [ ] **Step 5: `database/factories/DamageClaimFactory.php`**

```php
<?php

namespace Database\Factories;

use App\Enums\DamageClaimStatus;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\DamageClaim> */
class DamageClaimFactory extends Factory
{
    public function definition(): array
    {
        return [
            // Klaim terbuka: deposit pesanan belum diselesaikan.
            'booking_id' => Booking::factory()->completed()->state(['deposit' => 300000, 'deposit_settled_at' => null]),
            'amount' => 150000,
            'description' => 'Lecet di bodi samping kiri.',
            'photos' => ['claims/contoh/1.jpg'],
            'status' => DamageClaimStatus::Diajukan,
        ];
    }

    public function disputed(): static
    {
        return $this->state(fn () => [
            'status' => DamageClaimStatus::Dibantah,
            'customer_note' => 'Lecet itu sudah ada saat serah terima.',
            'responded_at' => now(),
        ]);
    }
}
```

- [ ] **Step 6: `app/Models/Booking.php`**

1. Tambahkan `'deposit_deduction', 'deposit_settled_at'` ke `$fillable`.
2. Tambahkan cast `'deposit_deduction' => 'integer'` dan `'deposit_settled_at' => 'datetime'`.
3. Tambahkan import `use Illuminate\Database\Eloquent\Relations\HasOne;` bila belum ada.
4. Tambahkan method:
   ```php
   public function claim(): HasOne
   {
       return $this->hasOne(DamageClaim::class);
   }

   /** Deposit yang kembali ke pelanggan setelah potongan klaim. */
   public function depositRefund(): int
   {
       return max(0, $this->deposit - $this->deposit_deduction);
   }

   /** Deposit masih ditahan karena ada klaim kerusakan yang belum selesai. */
   public function depositHeld(): bool
   {
       return (bool) $this->claim?->status->isOpen();
   }
   ```

- [ ] **Step 7: `config/rodalokal.php`**

```php
    // Pelanggan punya waktu sekian jam untuk menanggapi klaim kerusakan; bila diam, klaim dianggap diterima.
    'claim_response_hours' => (int) env('RODALOKAL_CLAIM_RESPONSE_HOURS', 48),
```

- [ ] **Step 8: `database/factories/BookingFactory.php`**

Baca state `completed()`. Tambahkan `'deposit_settled_at' => now()` ke array state-nya, supaya pesanan selesai dari factory sudah dianggap tuntas urusan depositnya.

- [ ] **Step 9: Tes + commit**

```bash
php artisan test
git add database app config tests
git commit -m "feat(2c): tabel klaim kerusakan, enum status, helper deposit pesanan"
```

---

### Task 2: `DamageClaimService`, penyelesaian deposit, terima otomatis

**Files:**
- Create: `app/Exceptions/InvalidClaimAction.php`, `app/Services/DamageClaimService.php`
- Modify: `app/Services/BookingService.php`, `routes/console.php`
- Test: `tests/Feature/DamageClaimServiceTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/DamageClaimServiceTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\DamageClaimStatus;
use App\Exceptions\InvalidClaimAction;
use App\Models\Booking;
use App\Models\DamageClaim;
use App\Services\BookingService;
use App\Services\DamageClaimService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DamageClaimServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): DamageClaimService
    {
        return app(DamageClaimService::class);
    }

    public function test_return_without_claim_settles_deposit(): void
    {
        $booking = Booking::factory()->returnRequested()->create(['deposit' => 300000]);

        app(BookingService::class)->confirmReturn($booking, 'mitra');

        $booking->refresh();
        $this->assertNotNull($booking->deposit_settled_at);
        $this->assertSame(0, $booking->deposit_deduction);
        $this->assertSame(300000, $booking->depositRefund());
    }

    public function test_filing_a_claim_completes_return_releases_rent_and_holds_deposit(): void
    {
        $booking = Booking::factory()->returnRequested()->create(['deposit' => 300000]);

        $claim = $this->service()->fileClaim($booking, 150000, 'Lecet di bodi samping kiri.', ['claims/x/1.jpg']);

        $booking->refresh();
        $this->assertSame(BookingStatus::Selesai, $booking->status);
        $this->assertSame('released', $booking->payout_status);
        $this->assertNull($booking->deposit_settled_at);
        $this->assertTrue($booking->depositHeld());
        $this->assertSame(DamageClaimStatus::Diajukan, $claim->status);
        $this->assertSame(['claims/x/1.jpg'], $claim->photos);
    }

    public function test_filing_rules(): void
    {
        $noDeposit = Booking::factory()->returnRequested()->create(['deposit' => 0]);
        $this->assertThrows(fn () => $this->service()->fileClaim($noDeposit, 1000, 'Lecet di bodi.', ['a.jpg']), InvalidClaimAction::class);

        $booking = Booking::factory()->returnRequested()->create(['deposit' => 300000]);
        $this->assertThrows(fn () => $this->service()->fileClaim($booking, 300001, 'Lecet di bodi.', ['a.jpg']), InvalidClaimAction::class);
        $this->assertThrows(fn () => $this->service()->fileClaim($booking, 999, 'Lecet di bodi.', ['a.jpg']), InvalidClaimAction::class);

        $this->service()->fileClaim($booking, 300000, 'Lecet di bodi.', ['a.jpg']);
        $this->assertThrows(fn () => $this->service()->fileClaim($booking->fresh(), 1000, 'Lagi.', ['a.jpg']), InvalidClaimAction::class);
        $this->assertSame(BookingStatus::MenungguKonfirmasiKembali, $noDeposit->fresh()->status);
    }

    public function test_customer_accepts(): void
    {
        $claim = DamageClaim::factory()->create(['amount' => 120000]);

        $this->service()->accept($claim);

        $claim->refresh();
        $this->assertSame(DamageClaimStatus::DiterimaPelanggan, $claim->status);
        $this->assertSame(120000, $claim->approved_amount);
        $this->assertNotNull($claim->responded_at);
        $this->assertSame(120000, $claim->booking->deposit_deduction);
        $this->assertNotNull($claim->booking->deposit_settled_at);
        $this->assertSame(180000, $claim->booking->depositRefund());
    }

    public function test_customer_disputes_then_admin_decides_partially_or_rejects(): void
    {
        $claim = DamageClaim::factory()->create(['amount' => 200000]);

        $this->service()->dispute($claim, 'Kerusakan itu sudah ada sebelumnya.');
        $this->assertSame(DamageClaimStatus::Dibantah, $claim->fresh()->status);
        $this->assertNull($claim->booking->fresh()->deposit_settled_at);

        $this->assertThrows(fn () => $this->service()->decide($claim->fresh(), 200001, 'Melebihi nilai klaim.'), InvalidClaimAction::class);

        $this->service()->decide($claim->fresh(), 80000, 'Hanya spion yang terbukti rusak baru.');
        $claim->refresh();
        $this->assertSame(DamageClaimStatus::Diputuskan, $claim->status);
        $this->assertSame(80000, $claim->approved_amount);
        $this->assertSame(80000, $claim->booking->deposit_deduction);
        $this->assertNotNull($claim->decided_at);

        $other = DamageClaim::factory()->disputed()->create();
        $this->service()->decide($other, 0, 'Foto awal menunjukkan kerusakan sudah ada.');
        $this->assertSame(0, $other->booking->fresh()->deposit_deduction);
        $this->assertNotNull($other->booking->fresh()->deposit_settled_at);
    }

    public function test_invalid_transitions(): void
    {
        $claim = DamageClaim::factory()->disputed()->create();

        $this->assertThrows(fn () => $this->service()->accept($claim), InvalidClaimAction::class);
        $this->assertThrows(fn () => $this->service()->dispute($claim, 'Bantah lagi ya.'), InvalidClaimAction::class);
        $this->assertThrows(fn () => $this->service()->decide(DamageClaim::factory()->create(), 1000, 'Belum dibantah.'), InvalidClaimAction::class);
    }

    public function test_auto_accept_after_48_hours_via_command(): void
    {
        $old = DamageClaim::factory()->create(['created_at' => now()->subHours(49)]);
        $new = DamageClaim::factory()->create(['created_at' => now()->subHours(10)]);
        $disputed = DamageClaim::factory()->disputed()->create(['created_at' => now()->subHours(60)]);

        $this->artisan('claims:auto-accept')->assertSuccessful();

        $this->assertSame(DamageClaimStatus::DiterimaOtomatis, $old->fresh()->status);
        $this->assertSame($old->amount, $old->booking->fresh()->deposit_deduction);
        $this->assertSame(DamageClaimStatus::Diajukan, $new->fresh()->status);
        $this->assertSame(DamageClaimStatus::Dibantah, $disputed->fresh()->status);
    }
}
```

Catatan untuk pelaksana: `assertThrows` tersedia di `Illuminate\Foundation\Testing\TestCase` (Laravel 10+).

Run:
```bash
php artisan test --filter=DamageClaimServiceTest
```
Expected: FAIL.

- [ ] **Step 2: `app/Exceptions/InvalidClaimAction.php`**

```php
<?php

namespace App\Exceptions;

use RuntimeException;

/** Aksi klaim kerusakan yang tidak sah untuk status saat ini. */
class InvalidClaimAction extends RuntimeException {}
```

- [ ] **Step 3: `app/Services/BookingService.php`**

Di `confirmReturn()`, tambahkan dua kunci ke array `update`:
```php
            'deposit_deduction' => 0,
            'deposit_settled_at' => now(),
```

- [ ] **Step 4: `app/Services/DamageClaimService.php`**

```php
<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\DamageClaimStatus;
use App\Exceptions\InvalidClaimAction;
use App\Models\Booking;
use App\Models\DamageClaim;
use Illuminate\Support\Facades\DB;

class DamageClaimService
{
    public function __construct(private BookingService $bookings) {}

    /** @param string[] $photos path foto di disk "local" */
    public function fileClaim(Booking $booking, int $amount, string $description, array $photos): DamageClaim
    {
        if (! in_array($booking->status, BookingStatus::inRental(), true)) {
            throw new InvalidClaimAction('Klaim hanya bisa diajukan saat mengonfirmasi pengembalian kendaraan.');
        }
        if ($booking->deposit <= 0) {
            throw new InvalidClaimAction('Pesanan ini tanpa deposit, jadi kerusakan tidak bisa diklaim lewat aplikasi. Hubungi admin Rodalokal.');
        }
        if ($amount < 1000 || $amount > $booking->deposit) {
            throw new InvalidClaimAction('Nilai klaim harus antara Rp1.000 dan deposit '.rupiah($booking->deposit).'.');
        }
        if ($booking->claim()->exists()) {
            throw new InvalidClaimAction('Pesanan ini sudah punya klaim kerusakan.');
        }

        return DB::transaction(function () use ($booking, $amount, $description, $photos) {
            $this->bookings->confirmReturn($booking, 'mitra');
            $booking->update(['deposit_deduction' => 0, 'deposit_settled_at' => null]);

            return $booking->claim()->create([
                'amount' => $amount,
                'description' => $description,
                'photos' => array_values($photos),
                'status' => DamageClaimStatus::Diajukan,
            ]);
        });
    }

    public function accept(DamageClaim $claim): void
    {
        $this->ensure($claim, DamageClaimStatus::Diajukan);
        $this->approve($claim, DamageClaimStatus::DiterimaPelanggan);
    }

    public function dispute(DamageClaim $claim, string $note): void
    {
        $this->ensure($claim, DamageClaimStatus::Diajukan);
        $claim->update(['status' => DamageClaimStatus::Dibantah, 'customer_note' => $note, 'responded_at' => now()]);
    }

    public function decide(DamageClaim $claim, int $approvedAmount, string $note): void
    {
        $this->ensure($claim, DamageClaimStatus::Dibantah);
        if ($approvedAmount < 0 || $approvedAmount > $claim->amount) {
            throw new InvalidClaimAction('Potongan harus antara Rp0 dan nilai klaim '.rupiah($claim->amount).'.');
        }

        DB::transaction(function () use ($claim, $approvedAmount, $note) {
            $claim->update([
                'status' => DamageClaimStatus::Diputuskan,
                'approved_amount' => $approvedAmount,
                'admin_note' => $note,
                'decided_at' => now(),
            ]);
            $this->settle($claim);
        });
    }

    public function autoAcceptExpired(): int
    {
        $accepted = 0;

        DamageClaim::where('status', DamageClaimStatus::Diajukan)
            ->where('created_at', '<=', now()->subHours((int) config('rodalokal.claim_response_hours')))
            ->get()
            ->each(function (DamageClaim $claim) use (&$accepted) {
                $claim->refresh();
                if ($claim->status !== DamageClaimStatus::Diajukan) {
                    return;
                }

                $this->approve($claim, DamageClaimStatus::DiterimaOtomatis);
                $accepted++;
            });

        return $accepted;
    }

    private function approve(DamageClaim $claim, DamageClaimStatus $status): void
    {
        DB::transaction(function () use ($claim, $status) {
            $claim->update(['status' => $status, 'approved_amount' => $claim->amount, 'responded_at' => now()]);
            $this->settle($claim);
        });
    }

    private function settle(DamageClaim $claim): void
    {
        $claim->booking->update(['deposit_deduction' => $claim->approved_amount, 'deposit_settled_at' => now()]);
    }

    private function ensure(DamageClaim $claim, DamageClaimStatus $expected): void
    {
        if ($claim->status !== $expected) {
            throw new InvalidClaimAction("Klaim berstatus \"{$claim->status->label()}\" tidak bisa diubah dengan cara ini.");
        }
    }
}
```

- [ ] **Step 5: Perintah terjadwal di `routes/console.php`**

Tambahkan impor `use App\Services\DamageClaimService;` bila belum ada. Lalu tambahkan:
```php
Artisan::command('claims:auto-accept', function (DamageClaimService $claims) {
    $this->info($claims->autoAcceptExpired().' klaim kerusakan diterima otomatis.');
})->purpose('Terima otomatis klaim kerusakan yang tidak ditanggapi pelanggan dalam batas waktu.');
```
Di bagian jadwal, tambahkan:
```php
Schedule::command('claims:auto-accept')->everyMinute()->withoutOverlapping();
```

- [ ] **Step 6: Tes + commit**

```bash
php artisan test
git add app routes tests
git commit -m "feat(2c): layanan klaim kerusakan — ajukan, terima, bantah, putuskan, terima otomatis"
```

---

### Task 3: Sisi mitra — form klaim, tombol "Ada kerusakan", foto bukti, dashboard

**Files:**
- Create:
  - `app/Http/Requests/Mitra/FileClaimRequest.php`
  - `app/Http/Controllers/Mitra/ClaimController.php`
  - `app/Http/Controllers/ClaimPhotoController.php`
  - `resources/views/mitra/claims/create.blade.php`
- Modify:
  - `routes/web.php`
  - `resources/views/mitra/partials/order-card.blade.php`
  - `app/Http/Controllers/Mitra/DashboardController.php`
  - `resources/views/mitra/dashboard.blade.php`
- Test: `tests/Feature/MitraClaimTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/MitraClaimTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\DamageClaim;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MitraClaimTest extends TestCase
{
    use RefreshDatabase;

    public function test_partner_files_claim_with_photos(): void
    {
        Storage::fake('local');
        $booking = Booking::factory()->returnRequested()->create(['deposit' => 300000]);
        $this->actingAs($booking->partner, 'partner');

        $this->get('/mitra')->assertSee(route('mitra.claims.create', $booking));
        $this->get(route('mitra.claims.create', $booking))->assertOk()->assertSee('Ajukan klaim kerusakan');

        $this->post(route('mitra.claims.store', $booking), [
            'amount' => 150000,
            'description' => 'Lecet di bodi samping kiri.',
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ])->assertRedirect('/mitra')->assertSessionHas('success');

        $claim = DamageClaim::firstOrFail();
        $this->assertCount(2, $claim->photos);
        Storage::disk('local')->assertExists($claim->photos[0]);
        $this->assertSame(BookingStatus::Selesai, $booking->fresh()->status);
        $this->get('/mitra')->assertSee('Klaim kerusakan')->assertSee('Menunggu tanggapan pelanggan');
    }

    public function test_validation(): void
    {
        Storage::fake('local');
        $booking = Booking::factory()->returnRequested()->create(['deposit' => 300000]);
        $this->actingAs($booking->partner, 'partner');

        $this->post(route('mitra.claims.store', $booking), [
            'amount' => 400000, 'description' => 'Pendek', 'photos' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors(['amount', 'description', 'photos.0']);
        $this->assertSame(0, DamageClaim::count());
    }

    public function test_no_claim_button_or_form_without_deposit_and_other_partner_forbidden(): void
    {
        $booking = Booking::factory()->returnRequested()->create(['deposit' => 0]);

        $this->actingAs($booking->partner, 'partner')->get('/mitra')->assertDontSee(route('mitra.claims.create', $booking));
        $this->get(route('mitra.claims.create', $booking))->assertRedirect('/mitra');

        $other = Booking::factory()->returnRequested()->create(['deposit' => 300000]);
        $this->actingAs(Partner::factory()->create(), 'partner')->get(route('mitra.claims.create', $other))->assertForbidden();
    }

    public function test_photo_access(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('claims/contoh/1.jpg', 'gambar');
        $claim = DamageClaim::factory()->create();
        $booking = $claim->booking;
        $admin = User::factory()->kycVerified()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $url = route('claims.photo', [$claim, 0]);

        $this->actingAs($booking->user)->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($admin)->get($url)->assertOk();
        $this->actingAs($admin)->get(route('claims.photo', [$claim, 5]))->assertNotFound();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    }

    public function test_partner_photo_access(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('claims/contoh/1.jpg', 'gambar');
        $claim = DamageClaim::factory()->create();

        $this->actingAs($claim->booking->partner, 'partner')->get(route('claims.photo', [$claim, 0]))->assertOk();
        $this->actingAs(Partner::factory()->create(), 'partner')->get(route('claims.photo', [$claim, 0]))->assertForbidden();
    }
}
```

Catatan untuk pelaksana:
- `ClaimPhotoController` memeriksa hak akses dulu, baru keberadaan foto. Karena itu, permintaan index yang tidak ada (5) di tes dikirim oleh admin.
- Symfony menormalisasi header `Cache-Control` menjadi `no-store, private`. Bila nilainya berbeda, sesuaikan string harapan dengan nilai yang benar-benar dikirim.

Run:
```bash
php artisan test --filter=MitraClaimTest
```
Expected: FAIL.

- [ ] **Step 2: `app/Http/Requests/Mitra/FileClaimRequest.php`**

```php
<?php

namespace App\Http\Requests\Mitra;

use Illuminate\Foundation\Http\FormRequest;

class FileClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1000', 'max:'.(int) $this->route('booking')->deposit],
            'description' => ['required', 'string', 'min:10', 'max:500'],
            'photos' => ['required', 'array', 'min:1', 'max:4'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.max' => 'Nilai klaim tidak boleh melebihi deposit.',
            'amount.min' => 'Nilai klaim minimal Rp1.000.',
            'description.min' => 'Jelaskan kerusakannya minimal 10 karakter.',
            'photos.required' => 'Lampirkan minimal satu foto bukti.',
            'photos.max' => 'Maksimal 4 foto.',
            'photos.*.image' => 'Foto bukti harus berupa gambar (JPG, PNG, atau WebP).',
            'photos.*.mimes' => 'Foto bukti harus berupa gambar (JPG, PNG, atau WebP).',
            'photos.*.max' => 'Ukuran setiap foto paling besar 4 MB.',
        ];
    }
}
```

- [ ] **Step 3: `app/Http/Controllers/Mitra/ClaimController.php`**

```php
<?php

namespace App\Http\Controllers\Mitra;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingTransition;
use App\Exceptions\InvalidClaimAction;
use App\Http\Requests\Mitra\FileClaimRequest;
use App\Models\Booking;
use App\Services\DamageClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ClaimController extends MitraController
{
    public function create(Booking $booking): View|RedirectResponse
    {
        $this->ensureOwns($booking->partner_id);

        if (! in_array($booking->status, BookingStatus::inRental(), true) || $booking->deposit <= 0 || $booking->claim()->exists()) {
            return redirect()->route('mitra.dashboard')->with('error', 'Klaim kerusakan tidak bisa diajukan untuk pesanan ini.');
        }

        return view('mitra.claims.create', ['booking' => $booking->load(['vehicle', 'user'])]);
    }

    public function store(FileClaimRequest $request, Booking $booking, DamageClaimService $claims): RedirectResponse
    {
        $this->ensureOwns($booking->partner_id);

        $paths = collect($request->file('photos'))->map(fn ($file) => $file->store("claims/{$booking->id}", 'local'))->all();

        try {
            $claims->fileClaim($booking, (int) $request->input('amount'), $request->input('description'), $paths);
        } catch (InvalidClaimAction|InvalidBookingTransition $e) {
            Storage::disk('local')->delete($paths);

            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('mitra.dashboard')->with('success', 'Pengembalian dikonfirmasi dan klaim kerusakan dikirim. Dana sewa dicairkan; deposit ditahan sampai pelanggan menanggapi (paling lama '.(int) config('rodalokal.claim_response_hours').' jam).');
    }
}
```

- [ ] **Step 4: `app/Http/Controllers/ClaimPhotoController.php`**

```php
<?php

namespace App\Http\Controllers;

use App\Models\DamageClaim;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClaimPhotoController extends Controller
{
    public function __invoke(DamageClaim $claim, int $index): StreamedResponse
    {
        $booking = $claim->booking;
        $user = Auth::guard('web')->user();
        $partner = Auth::guard('partner')->user();

        $allowed = ($user && ($user->id === $booking->user_id || $user->is_admin))
            || ($partner && $partner->id === $booking->partner_id);
        abort_unless($allowed, 403);

        $path = $claim->photos[$index] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
```

- [ ] **Step 5: Rute di `routes/web.php`**

1. Tambahkan impor:
   ```php
   use App\Http\Controllers\ClaimPhotoController;
   use App\Http\Controllers\Mitra\ClaimController as MitraClaimController;
   ```
2. Di area publik (dekat rute `photo-credits`, di luar grup auth), tambahkan:
   ```php
   Route::get('/klaim/{claim}/foto/{index}', ClaimPhotoController::class)->whereNumber('index')->name('claims.photo');
   ```
3. Di grup mitra yang sudah login (`['auth:partner', 'partner.not-suspended']`), tambahkan:
   ```php
   Route::get('/pesanan/{booking}/klaim', [MitraClaimController::class, 'create'])->name('claims.create');
   Route::post('/pesanan/{booking}/klaim', [MitraClaimController::class, 'store'])->name('claims.store');
   ```
   Nama lengkapnya menjadi `mitra.claims.create` dan `mitra.claims.store`. Pastikan rute GET ini tidak bentrok dengan rute POST `/pesanan/{booking}/{aksi}`. Rute POST itu memakai `whereIn` aksi `terima|tolak|kembali`, jadi `klaim` tidak cocok dengannya.

- [ ] **Step 6: `resources/views/mitra/claims/create.blade.php`**

```blade
<x-mitra-layout title="Klaim kerusakan">
    <a href="{{ route('mitra.dashboard') }}" class="link text-sm">← Pesanan</a>
    <h1 class="mt-2 text-[26px] text-brand">Ajukan klaim kerusakan</h1>
    <p class="text-sm text-muted">{{ $booking->vehicle->model }} · {{ $booking->vehicle->plate }} · {{ $booking->user->name }} · {{ $booking->code }}</p>

    <div class="mt-5 max-w-2xl rounded-2xl bg-mint px-4 py-3 text-sm">
        Mengirim klaim sekaligus <b>mengonfirmasi kendaraan sudah kembali</b>. Dana sewa langsung dicairkan; deposit {{ rupiah($booking->deposit) }} ditahan sampai pelanggan menanggapi (paling lama {{ (int) config('rodalokal.claim_response_hours') }} jam). Bila pelanggan membantah, admin Rodalokal yang memutuskan.
    </div>

    <form method="POST" action="{{ route('mitra.claims.store', $booking) }}" enctype="multipart/form-data" class="panel mt-5 grid max-w-2xl gap-4">
        @csrf
        <label>
            <span class="field-label">Nilai potongan deposit (Rp, maksimal {{ rupiah($booking->deposit) }})</span>
            <input type="number" name="amount" min="1000" max="{{ $booking->deposit }}" step="1000" required class="input" value="{{ old('amount') }}">
            <x-input-error :messages="$errors->get('amount')" class="mt-1" />
        </label>
        <label>
            <span class="field-label">Deskripsi kerusakan</span>
            <textarea name="description" rows="3" minlength="10" maxlength="500" required class="input" placeholder="mis. Lecet di bodi samping kiri, spion kanan retak">{{ old('description') }}</textarea>
            <x-input-error :messages="$errors->get('description')" class="mt-1" />
        </label>
        <label>
            <span class="field-label">Foto bukti (1–4 foto, JPG/PNG/WebP, maks. 4 MB per foto)</span>
            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required class="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
            <x-input-error :messages="$errors->get('photos')" class="mt-1" />
            @foreach ($errors->get('photos.*') as $messages)
                <x-input-error :messages="$messages" class="mt-1" />
            @endforeach
        </label>
        <div class="flex flex-wrap gap-2">
            <button class="btn" onclick="return confirm('Kirim klaim dan konfirmasi kendaraan sudah kembali?')">Kirim klaim &amp; konfirmasi kembali</button>
            <a class="btn-ghost" href="{{ route('mitra.dashboard') }}">Batal</a>
        </div>
    </form>
</x-mitra-layout>
```

- [ ] **Step 7: Tombol di `resources/views/mitra/partials/order-card.blade.php`**

Di cabang `@elseif (in_array($booking->status, BookingStatus::inRental(), true))`, setelah form "Konfirmasi kendaraan kembali", tambahkan:
```blade
@if ($booking->deposit > 0)
    <a class="btn-out btn-sm" href="{{ route('mitra.claims.create', $booking) }}">Ada kerusakan</a>
@endif
```

- [ ] **Step 8: `app/Http/Controllers/Mitra/DashboardController.php`**

1. Tambahkan impor `use App\Enums\DamageClaimStatus;` dan `use App\Models\DamageClaim;`.
2. Di array yang dikirim ke view, tambahkan:
   ```php
   'claims' => DamageClaim::whereHas('booking', fn ($q) => $q->where('partner_id', $partner->id))
       ->whereIn('status', [DamageClaimStatus::Diajukan, DamageClaimStatus::Dibantah])
       ->with(['booking.vehicle', 'booking.user'])->latest()->get(),
   ```
3. Di `stats`, ubah `'net' => $thisMonth->sum('partner_payout')` menjadi:
   ```php
   'net' => $thisMonth->sum(fn (Booking $b) => $b->partner_payout + $b->deposit_deduction),
   ```

- [ ] **Step 9: `resources/views/mitra/dashboard.blade.php`**

1. **Bagian klaim.** Di kolom kiri, setelah blok "Sedang berjalan" (`@forelse ($running …) … @endforelse`), tambahkan:
   ```blade
   @if ($claims->isNotEmpty())
       <h2 class="mt-4 text-base font-bold">Klaim kerusakan <span class="font-medium text-muted">({{ $claims->count() }})</span></h2>
       @foreach ($claims as $claim)
           <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-line bg-white px-4 py-3 text-sm">
               <span><b>{{ $claim->booking->vehicle->model }}</b> · {{ $claim->booking->user->name }} · {{ rupiah($claim->amount) }} <span class="text-muted">· {{ $claim->booking->code }}</span></span>
               <span class="chip {{ $claim->status->chipClass() }}">{{ $claim->status->label() }}</span>
           </div>
       @endforeach
   @endif
   ```
2. **Kolom "Diterima" di tabel riwayat.** Ganti
   ```blade
   <td class="text-right font-semibold">{{ rupiah($booking->partner_payout) }}</td>
   ```
   menjadi
   ```blade
   <td class="text-right font-semibold">{{ rupiah($booking->partner_payout + $booking->deposit_deduction) }}@if ($booking->deposit_deduction)<span class="block text-xs font-normal text-muted">termasuk potongan deposit {{ rupiah($booking->deposit_deduction) }}</span>@endif</td>
   ```
   Pertahankan kelas `<td>` yang ada bila berbeda.

- [ ] **Step 10: Tes + build + commit**

```bash
npm run build && php artisan test
git add app routes resources tests
git commit -m "feat(2c): mitra mengajukan klaim kerusakan dengan foto bukti saat konfirmasi pengembalian"
```

---

### Task 4: Sisi pelanggan — panel klaim, terima/bantah, teks deposit

**Files:**
- Create: `app/Http/Controllers/ClaimController.php`, `resources/views/bookings/partials/claim.blade.php`
- Modify: `routes/web.php`, `resources/views/bookings/show.blade.php`
- Test: `tests/Feature/CustomerClaimTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/CustomerClaimTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Enums\DamageClaimStatus;
use App\Models\Booking;
use App\Models\DamageClaim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerClaimTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_sees_claim_and_accepts(): void
    {
        $claim = DamageClaim::factory()->create(['amount' => 150000, 'description' => 'Spion kanan retak parah.']);
        $booking = $claim->booking;
        $this->actingAs($booking->user);

        $this->get(route('bookings.show', $booking))->assertOk()
            ->assertSee('Klaim kerusakan dari '.$booking->partner->name)
            ->assertSee('Spion kanan retak parah.')
            ->assertSee('ditahan sampai klaim selesai')
            ->assertSee(route('claims.photo', [$claim, 0]))
            ->assertSee('Terima potongan');

        $this->post(route('claims.respond', [$booking, 'terima']))->assertRedirect(route('bookings.show', $booking))->assertSessionHas('success');
        $this->assertSame(DamageClaimStatus::DiterimaPelanggan, $claim->fresh()->status);
        $this->get(route('bookings.show', $booking))->assertSee('Deposit '.rupiah(150000).' dikembalikan (dipotong '.rupiah(150000).')');
    }

    public function test_customer_disputes_with_note(): void
    {
        $claim = DamageClaim::factory()->create();
        $booking = $claim->booking;
        $this->actingAs($booking->user);

        $this->post(route('claims.respond', [$booking, 'bantah']), ['note' => 'pendek'])->assertSessionHasErrors('note');
        $this->post(route('claims.respond', [$booking, 'bantah']), ['note' => 'Lecet itu sudah ada sejak serah terima.'])
            ->assertSessionHas('success');

        $this->assertSame(DamageClaimStatus::Dibantah, $claim->fresh()->status);
        $this->get(route('bookings.show', $booking))->assertSee('Lecet itu sudah ada sejak serah terima.')->assertSee('Admin Rodalokal sedang memeriksa');
    }

    public function test_other_customer_cannot_respond_and_completed_booking_without_claim_shows_full_refund(): void
    {
        $claim = DamageClaim::factory()->create();

        $this->actingAs(User::factory()->create())->post(route('claims.respond', [$claim->booking, 'terima']))->assertForbidden();

        $plain = Booking::factory()->completed()->create(['deposit' => 300000]);
        $this->actingAs($plain->user)->get(route('bookings.show', $plain))->assertSee('Deposit '.rupiah(300000).' dikembalikan.');
    }
}
```

Run:
```bash
php artisan test --filter=CustomerClaimTest
```
Expected: FAIL.

- [ ] **Step 2: `app/Http/Controllers/ClaimController.php`**

```php
<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidClaimAction;
use App\Models\Booking;
use App\Services\DamageClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClaimController extends Controller
{
    public function update(Request $request, Booking $booking, string $aksi, DamageClaimService $claims): RedirectResponse
    {
        abort_unless($request->user()->id === $booking->user_id, 403);
        $claim = $booking->claim;
        abort_if($claim === null, 404);

        try {
            if ($aksi === 'terima') {
                $claims->accept($claim);
                $message = 'Potongan diterima. Sisa deposit '.rupiah($booking->fresh()->depositRefund()).' dikembalikan ke metode pembayaranmu dalam 1×24 jam.';
            } else {
                $note = $request->validate(
                    ['note' => ['required', 'string', 'min:10', 'max:500']],
                    ['note.required' => 'Tulis alasan bantahanmu.', 'note.min' => 'Alasan minimal 10 karakter.']
                )['note'];
                $claims->dispute($claim, $note);
                $message = 'Bantahan dikirim. Admin Rodalokal akan memeriksa dan memutuskan.';
            }
        } catch (InvalidClaimAction $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('bookings.show', $booking)->with('success', $message);
    }
}
```

- [ ] **Step 3: Rute pelanggan di `routes/web.php`**

Tambahkan impor `use App\Http\Controllers\ClaimController;`. Lalu, di grup `Route::middleware('auth')`, tambahkan:
```php
    Route::post('/pesanan/{booking:code}/klaim/{aksi}', [ClaimController::class, 'update'])
        ->whereIn('aksi', ['terima', 'bantah'])->name('claims.respond');
```
Pastikan rute ini didaftarkan **sebelum** rute `bookings.action` (`/pesanan/{booking:code}/{aksi}`) supaya tidak tertangkap olehnya. Rute `bookings.action` memakai `whereIn` aksi yang tidak memuat `klaim`, jadi segmen tambahan juga tidak akan cocok. Urutan aman tetap disarankan.

- [ ] **Step 4: `resources/views/bookings/partials/claim.blade.php`**

```blade
@use('App\Enums\DamageClaimStatus')
<section class="grid gap-3 rounded-2xl border border-amber-300 bg-amber-50/60 p-4 text-sm">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <b class="text-base">Klaim kerusakan dari {{ $booking->partner->name }}</b>
        <span class="chip {{ $claim->status->chipClass() }}">{{ $claim->status->label() }}</span>
    </div>
    <p><b>{{ rupiah($claim->amount) }}</b> <span class="text-muted">dari deposit {{ rupiah($booking->deposit) }}</span> · {{ $claim->description }}</p>
    <div class="flex flex-wrap gap-2">
        @foreach ($claim->photos as $i => $path)
            <a href="{{ route('claims.photo', [$claim, $i]) }}" target="_blank" rel="noopener" class="block h-20 w-28 overflow-hidden rounded-lg border border-line bg-white">
                <img src="{{ route('claims.photo', [$claim, $i]) }}" alt="Foto bukti {{ $i + 1 }}" class="h-full w-full object-cover">
            </a>
        @endforeach
    </div>

    @if ($claim->status === DamageClaimStatus::Diajukan)
        <p class="text-amber-800">Tanggapi sebelum {{ $claim->responseDeadline()->translatedFormat('j M H.i') }}. Bila tidak ditanggapi, potongan dianggap diterima.</p>
        <div class="grid gap-3 sm:grid-cols-2">
            <form method="POST" action="{{ route('claims.respond', [$booking, 'terima']) }}" onsubmit="return confirm(@js('Terima potongan deposit '.rupiah($claim->amount).'?'))">
                @csrf
                <button class="btn w-full">Terima potongan</button>
            </form>
            <form method="POST" action="{{ route('claims.respond', [$booking, 'bantah']) }}" class="grid gap-2">
                @csrf
                <label for="claim-note" class="field-label">Alasan bantahan</label>
                <textarea id="claim-note" name="note" rows="3" maxlength="500" required class="input" placeholder="mis. Kerusakan itu sudah ada saat serah terima">{{ old('note') }}</textarea>
                <x-input-error :messages="$errors->get('note')" />
                <button class="btn-danger w-fit">Bantah klaim</button>
            </form>
        </div>
    @else
        @if ($claim->customer_note)
            <p><span class="text-muted">Bantahanmu:</span> {{ $claim->customer_note }}</p>
        @endif
        @if ($claim->status === DamageClaimStatus::Dibantah)
            <p class="text-muted">Admin Rodalokal sedang memeriksa klaim ini.</p>
        @endif
        @if ($claim->admin_note)
            <p><span class="text-muted">Keputusan admin:</span> potongan {{ rupiah($claim->approved_amount) }}. {{ $claim->admin_note }}</p>
        @endif
    @endif
</section>
```

- [ ] **Step 5: `resources/views/bookings/show.blade.php`, `@case (BookingStatus::Selesai)`**

Ganti baris pertama case itu, yaitu `<div class="flex gap-3 rounded-xl bg-emerald-50 …">… Sewa selesai.{{ … dikembalikan … }}</div>`, dengan:
```blade
                        <div class="flex gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm"><x-icon name="check" class="mt-0.5 text-emerald-700" />
                            <span>Sewa selesai.
                                @if ($booking->deposit)
                                    @if ($booking->depositHeld())
                                        Deposit {{ rupiah($booking->deposit) }} ditahan sampai klaim selesai.
                                    @elseif ($booking->deposit_deduction)
                                        Deposit {{ rupiah($booking->depositRefund()) }} dikembalikan (dipotong {{ rupiah($booking->deposit_deduction) }}).
                                    @else
                                        Deposit {{ rupiah($booking->deposit) }} dikembalikan.
                                    @endif
                                @endif
                            </span>
                        </div>
                        @if ($booking->claim)
                            @include('bookings.partials.claim', ['claim' => $booking->claim])
                        @endif
```

Lalu ubah langkah "Selesai" di array `$steps` di atas file. Teksnya saat ini menyebut deposit kembali. Ubah supaya kalimat deposit menjadi `', deposit diproses sesuai kondisi kendaraan'` bila `$booking->deposit`. Kalimat lainnya tetap.

- [ ] **Step 6: Tes + build + commit**

```bash
npm run build && php artisan test
git add app routes resources tests
git commit -m "feat(2c): pelanggan melihat klaim kerusakan, menerima atau membantah, dan status deposit yang jelas"
```

---

### Task 5: Sisi admin — sengketa klaim

**Files:**
- Create:
  - `app/Http/Controllers/Admin/ClaimController.php`
  - `resources/views/admin/claims/index.blade.php`
  - `resources/views/admin/claims/show.blade.php`
- Modify:
  - `routes/web.php`
  - `app/Providers/AppServiceProvider.php`
  - `resources/views/components/admin-layout.blade.php`
  - `app/Http/Controllers/Admin/DashboardController.php`
  - `resources/views/admin/dashboard.blade.php`
- Test: `tests/Feature/AdminClaimTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/AdminClaimTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Enums\DamageClaimStatus;
use App\Models\DamageClaim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminClaimTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->kycVerified()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_queue_detail_and_partial_decision(): void
    {
        $claim = DamageClaim::factory()->disputed()->create(['amount' => 200000, 'description' => 'Bemper depan penyok.']);
        DamageClaim::factory()->create(['description' => 'Belum dibantah.']);

        $this->actingAs($this->admin())->get('/admin/klaim')->assertOk()->assertSee('Bemper depan penyok.')->assertDontSee('Belum dibantah.');
        $this->get('/admin')->assertSee('Sengketa klaim');
        $this->get(route('admin.claims.show', $claim))->assertOk()
            ->assertSee('Lecet itu sudah ada saat serah terima.')
            ->assertSee(route('claims.photo', [$claim, 0]))
            ->assertSee('Putuskan');

        $this->post(route('admin.claims.decide', $claim), ['approved_amount' => 300000, 'note' => 'Terlalu besar.'])->assertSessionHasErrors('approved_amount');
        $this->post(route('admin.claims.decide', $claim), ['approved_amount' => 50000, 'note' => 'pendek'])->assertSessionHasErrors('note');

        $this->post(route('admin.claims.decide', $claim), ['approved_amount' => 50000, 'note' => 'Hanya bemper yang terbukti rusak baru.'])
            ->assertRedirect(route('admin.claims.index'))->assertSessionHas('success');
        $this->assertSame(DamageClaimStatus::Diputuskan, $claim->fresh()->status);
        $this->assertSame(50000, $claim->booking->fresh()->deposit_deduction);

        $this->get('/admin/klaim?tab=riwayat')->assertSee('Bemper depan penyok.');
    }

    public function test_reject_button_sets_zero(): void
    {
        $claim = DamageClaim::factory()->disputed()->create();

        $this->actingAs($this->admin())->post(route('admin.claims.decide', $claim), ['approved_amount' => '', 'tolak' => '1', 'note' => 'Foto serah terima menunjukkan kerusakan lama.'])
            ->assertSessionHas('success');
        $this->assertSame(0, $claim->fresh()->approved_amount);
    }

    public function test_non_admin_forbidden_and_undisputed_claim_cannot_be_decided(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/klaim')->assertForbidden();

        $claim = DamageClaim::factory()->create();
        $this->actingAs($this->admin())->post(route('admin.claims.decide', $claim), ['approved_amount' => 1000, 'note' => 'Coba putuskan saja.'])
            ->assertSessionHas('error');
    }
}
```

Run:
```bash
php artisan test --filter=AdminClaimTest
```
Expected: FAIL.

- [ ] **Step 2: `app/Http/Controllers/Admin/ClaimController.php`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DamageClaimStatus;
use App\Exceptions\InvalidClaimAction;
use App\Http\Controllers\Controller;
use App\Models\DamageClaim;
use App\Services\DamageClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClaimController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'riwayat' ? 'riwayat' : 'menunggu';
        $query = DamageClaim::with(['booking.vehicle', 'booking.partner', 'booking.user']);

        $claims = $tab === 'menunggu'
            ? $query->where('status', DamageClaimStatus::Dibantah)->oldest('responded_at')->get()
            : $query->where('status', DamageClaimStatus::Diputuskan)->latest('decided_at')->paginate(20)->withQueryString();

        return view('admin.claims.index', ['tab' => $tab, 'claims' => $claims]);
    }

    public function show(DamageClaim $claim): View
    {
        return view('admin.claims.show', ['claim' => $claim->load(['booking.vehicle', 'booking.partner', 'booking.user'])]);
    }

    public function decide(Request $request, DamageClaim $claim, DamageClaimService $claims): RedirectResponse
    {
        if ($request->boolean('tolak')) {
            $request->merge(['approved_amount' => 0]);
        }

        $data = $request->validate([
            'approved_amount' => ['required', 'integer', 'min:0', 'max:'.$claim->amount],
            'note' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'approved_amount.max' => 'Potongan tidak boleh melebihi nilai klaim.',
            'note.required' => 'Tulis catatan keputusan.',
            'note.min' => 'Catatan minimal 10 karakter.',
        ]);

        try {
            $claims->decide($claim, (int) $data['approved_amount'], $data['note']);
        } catch (InvalidClaimAction $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.claims.index')
            ->with('success', "Klaim {$claim->booking->code} diputuskan: potongan ".rupiah((int) $data['approved_amount']).'.');
    }
}
```

- [ ] **Step 3: Rute admin di `routes/web.php`**

Tambahkan impor `use App\Http\Controllers\Admin\ClaimController as AdminClaimController;`. Lalu, di grup admin, tambahkan:
```php
    Route::get('/klaim', [AdminClaimController::class, 'index'])->name('claims.index');
    Route::get('/klaim/{claim}', [AdminClaimController::class, 'show'])->name('claims.show');
    Route::post('/klaim/{claim}/putuskan', [AdminClaimController::class, 'decide'])->name('claims.decide');
```

- [ ] **Step 4: `resources/views/admin/claims/index.blade.php`**

```blade
<x-admin-layout title="Sengketa klaim">
    <h1 class="text-[26px] text-brand-deep">Sengketa klaim</h1>
    <p class="text-sm text-muted">Klaim kerusakan yang dibantah pelanggan. Periksa foto bukti dan kedua catatan, lalu tentukan potongan deposit.</p>

    <div class="mt-5 flex gap-2">
        <a href="{{ route('admin.claims.index') }}" @class(['tog', 'tog-on' => $tab === 'menunggu'])>Menunggu</a>
        <a href="{{ route('admin.claims.index', ['tab' => 'riwayat']) }}" @class(['tog', 'tog-on' => $tab === 'riwayat'])>Riwayat</a>
    </div>

    <div class="mt-5 overflow-x-auto rounded-2xl border border-line bg-white shadow-soft">
        <table class="w-full text-sm">
            <thead class="bg-mint text-left text-xs text-muted">
                <tr class="[&_th]:px-4 [&_th]:py-2.5"><th>Pesanan</th><th>Kendaraan · rental</th><th>Pelanggan</th><th>Klaim</th><th>{{ $tab === 'menunggu' ? 'Dibantah' : 'Diputuskan' }}</th><th></th></tr>
            </thead>
            <tbody class="[&_td]:border-t [&_td]:border-line [&_td]:px-4 [&_td]:py-3">
                @forelse ($claims as $claim)
                    <tr>
                        <td class="whitespace-nowrap font-semibold">{{ $claim->booking->code }}</td>
                        <td>{{ $claim->booking->vehicle->model }} <span class="text-muted">· {{ $claim->booking->partner->name }}</span><div class="text-xs text-muted">{{ $claim->description }}</div></td>
                        <td>{{ $claim->booking->user->name }}</td>
                        <td class="whitespace-nowrap tabular-nums">{{ rupiah($claim->amount) }}@if ($tab === 'riwayat')<div class="text-xs text-muted">diputuskan {{ rupiah($claim->approved_amount) }}</div>@endif</td>
                        <td class="whitespace-nowrap text-muted">{{ ($tab === 'menunggu' ? $claim->responded_at : $claim->decided_at)?->diffForHumans() }}</td>
                        <td class="text-right"><a class="btn-out btn-sm" href="{{ route('admin.claims.show', $claim) }}">Periksa</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-muted">{{ $tab === 'menunggu' ? 'Tidak ada klaim yang dibantah.' : 'Belum ada klaim yang diputuskan.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($tab === 'riwayat')
        <div class="mt-4">{{ $claims->links() }}</div>
    @endif
</x-admin-layout>
```

- [ ] **Step 5: `resources/views/admin/claims/show.blade.php`**

```blade
@use('App\Enums\DamageClaimStatus')
<x-admin-layout :title="'Klaim '.$claim->booking->code">
    @php($booking = $claim->booking)
    <a href="{{ route('admin.claims.index') }}" class="link text-sm">← Sengketa klaim</a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-[26px] text-brand-deep">Klaim {{ $booking->code }}</h1>
            <p class="text-sm text-muted">{{ $booking->vehicle->model }} ({{ $booking->vehicle->plate }}) · {{ $booking->partner->name }} · penyewa {{ $booking->user->name }} · {{ $booking->start_date->translatedFormat('j M') }} – {{ $booking->end_date->translatedFormat('j M Y') }}</p>
        </div>
        <span class="chip {{ $claim->status->chipClass() }}">{{ $claim->status->label() }}</span>
    </div>

    <div class="mt-6 grid gap-5 lg:grid-cols-2">
        <section class="panel grid content-start gap-3 text-sm">
            <h2 class="text-base font-bold">Klaim dari mitra</h2>
            <p><b class="text-lg">{{ rupiah($claim->amount) }}</b> <span class="text-muted">dari deposit {{ rupiah($booking->deposit) }}</span></p>
            <p>{{ $claim->description }}</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($claim->photos as $i => $path)
                    <a href="{{ route('claims.photo', [$claim, $i]) }}" target="_blank" rel="noopener" class="block h-28 w-40 overflow-hidden rounded-xl border border-line bg-mint">
                        <img src="{{ route('claims.photo', [$claim, $i]) }}" alt="Foto bukti {{ $i + 1 }}" class="h-full w-full object-cover">
                    </a>
                @endforeach
            </div>
            <p class="text-xs text-muted">Diajukan {{ $claim->created_at->translatedFormat('j M Y H.i') }}</p>
        </section>
        <section class="panel grid content-start gap-3 text-sm">
            <h2 class="text-base font-bold">Bantahan pelanggan</h2>
            <p>{{ $claim->customer_note ?? 'Tidak ada catatan.' }}</p>
            @if ($claim->responded_at)<p class="text-xs text-muted">Dibantah {{ $claim->responded_at->translatedFormat('j M Y H.i') }}</p>@endif
            @if ($claim->admin_note)
                <div class="rounded-xl bg-mint px-3 py-2"><b>Keputusan:</b> potongan {{ rupiah($claim->approved_amount) }}. {{ $claim->admin_note }}</div>
            @endif
        </section>
    </div>

    @if ($claim->status === DamageClaimStatus::Dibantah)
        <form method="POST" action="{{ route('admin.claims.decide', $claim) }}" class="panel mt-6 grid max-w-2xl gap-4">
            @csrf
            <h2 class="text-base font-bold">Keputusan admin</h2>
            <label>
                <span class="field-label">Potongan deposit yang disetujui (Rp0 – {{ rupiah($claim->amount) }})</span>
                <input type="number" name="approved_amount" min="0" max="{{ $claim->amount }}" step="1000" class="input" value="{{ old('approved_amount', $claim->amount) }}">
                <x-input-error :messages="$errors->get('approved_amount')" class="mt-1" />
            </label>
            <label>
                <span class="field-label">Catatan keputusan (dilihat mitra &amp; pelanggan)</span>
                <textarea name="note" rows="3" maxlength="500" required class="input">{{ old('note') }}</textarea>
                <x-input-error :messages="$errors->get('note')" class="mt-1" />
            </label>
            <div class="flex flex-wrap gap-2">
                <button class="btn">Putuskan</button>
                <button class="btn-danger" name="tolak" value="1" onclick="return confirm('Tolak klaim ini? Deposit kembali penuh ke pelanggan.')">Tolak klaim (Rp0)</button>
            </div>
        </form>
    @endif
</x-admin-layout>
```

- [ ] **Step 6: Menu, penghitung, dan ringkasan**

1. **`AppServiceProvider`:** di composer `components.admin-layout`, tambahkan:
   ```php
   $view->with('disputedClaimCount', \App\Models\DamageClaim::where('status', 'dibantah')->count());
   ```
2. **`components/admin-layout.blade.php`:** setelah nav-link "Mitra", tambahkan:
   ```blade
   <x-admin-nav-link :href="route('admin.claims.index')" :active="request()->routeIs('admin.claims.*')">
       <span>Sengketa klaim</span>
       @if ($disputedClaimCount)<span class="count bg-accent text-amber-950">{{ $disputedClaimCount }}</span>@endif
   </x-admin-nav-link>
   ```
3. **`Admin/DashboardController`:** tambahkan ke `stats`:
   ```php
   'claims_disputed' => \App\Models\DamageClaim::where('status', 'dibantah')->count(),
   ```
4. **`admin/dashboard.blade.php`:**
   - tambahkan kotak `['Sengketa klaim', $stats['claims_disputed'], route('admin.claims.index')],` ke array kotak;
   - ubah kelas kisi kotak dari `grid-cols-2 gap-4 lg:grid-cols-4` menjadi `grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-5`.

- [ ] **Step 7: Tes + build + commit**

```bash
npm run build && php artisan test
git add app routes resources tests
git commit -m "feat(2c): admin memutuskan sengketa klaim kerusakan"
```

---

### Task 6: Data demo, README, tes data demo

**Files:**
- Modify: `database/seeders/DemoSeeder.php`, `README.md`, `tests/Feature/DemoSeederTest.php`

- [ ] **Step 1: Tes yang gagal di `tests/Feature/DemoSeederTest.php`**

1. Tambahkan pengecekan berikut setelah `$this->assertSame(1, Booking::where('status', BookingStatus::MenungguKonfirmasiKembali)->count());`:
   ```php
           $this->assertSame(2, \App\Models\DamageClaim::count());
   ```
2. Pada blok login pelanggan (setelah `->assertSee('Prawirotaman Rent');`), tambahkan:
   ```php
           $nmax = Booking::whereHas('claim', fn ($q) => $q->where('status', 'diajukan'))->firstOrFail();
           $this->get(route('bookings.show', $nmax))->assertSee('Klaim kerusakan dari Prawirotaman Rent')->assertSee('Terima potongan');
   ```
3. Pada blok admin (setelah memeriksa `/admin/mitra`), tambahkan:
   ```php
           $this->get('/admin/klaim')->assertOk()->assertSee('Bemper depan penyok.');
   ```

Run:
```bash
php artisan test --filter=DemoSeederTest
```
Expected: FAIL.

- [ ] **Step 2: `database/seeders/DemoSeeder.php`**

Baca seluruh file dulu.

1. **Helper `booking()`:** tambahkan kunci berikut ke `forceFill` (sebelum `...$extra`):
   ```php
   'deposit_settled_at' => $status === BookingStatus::Selesai ? $end->copy()->setTime(9, 0) : null,
   ```
2. **Ganti nama method `sampleKycImage(string $path, string $text)` menjadi `sampleImage`.** Isi method tetap. Ubah juga panggilannya. Isinya umum, jadi namanya tidak lagi khusus KTP.
3. **Blok demo klaim.** Tambahkan di akhir `run()`. Tambahkan juga impor `use App\Enums\DamageClaimStatus;` dan `use App\Models\DamageClaim;`.
   ```php
           // Tahap 2C: klaim kerusakan — satu menunggu tanggapan pelanggan demo, satu dibantah (untuk admin).
           $nmaxBooking = $this->booking($budi, $vehicles['AB 2260 HN'], today()->subDays(3), today(), BookingStatus::Selesai, [
               'returned_at' => now()->subHours(3), 'deposit_settled_at' => null, 'return_confirmed_by' => 'mitra',
           ]);
           DamageClaim::create([
               'booking_id' => $nmaxBooking->id, 'amount' => 150000,
               'description' => 'Lecet di bodi samping kiri dan spion kanan retak.',
               'photos' => [
                   $this->sampleImage("claims/{$nmaxBooking->id}/contoh-1.png", 'CONTOH FOTO KERUSAKAN - DATA DEMO'),
                   $this->sampleImage("claims/{$nmaxBooking->id}/contoh-2.png", 'CONTOH FOTO KERUSAKAN 2 - DATA DEMO'),
               ],
               'status' => DamageClaimStatus::Diajukan,
           ])->forceFill(['created_at' => now()->subHours(3)])->save();

           $avanzaBooking = $this->booking($others[1], $vehicles['AB 1749 UD'], today()->subDays(4), today()->subDay(), BookingStatus::Selesai, [
               'returned_at' => now()->subDay(), 'deposit_settled_at' => null, 'return_confirmed_by' => 'mitra',
           ]);
           DamageClaim::create([
               'booking_id' => $avanzaBooking->id, 'amount' => 400000, 'description' => 'Bemper depan penyok.',
               'photos' => [$this->sampleImage("claims/{$avanzaBooking->id}/contoh-1.png", 'CONTOH FOTO KERUSAKAN - DATA DEMO')],
               'status' => DamageClaimStatus::Dibantah,
               'customer_note' => 'Penyok itu sudah ada saat serah terima, ada di foto kondisi awal.',
               'responded_at' => now()->subHours(20),
           ])->forceFill(['created_at' => now()->subDay()])->save();
   ```
   Catatan untuk pelaksana:
   - Pastikan `$others[1]` ada (koleksi pelanggan contoh 1–6).
   - Pastikan plat `AB 2260 HN` dan `AB 1749 UD` ada di `$vehicles` dan masing-masing punya deposit Rp300.000 dan Rp500.000.
   - Pastikan tanggal tidak bentrok dengan pesanan yang memblokir kendaraan. Pesanan selesai di masa lalu tidak memblokir.

- [ ] **Step 3: `README.md`**

1. Tambahkan bagian berikut setelah bagian "Panel admin":
   ```markdown
   ## Klaim kerusakan & deposit

   Saat mengonfirmasi pengembalian, mitra bisa memilih **Ada kerusakan** (hanya untuk pesanan dengan deposit): isi potongan (maksimal sebesar deposit), deskripsi, dan 1–4 foto bukti. Dana sewa tetap dicairkan; deposit ditahan.

   - Pelanggan menerima atau membantah di halaman pesanannya dalam 48 jam (`RODALOKAL_CLAIM_RESPONSE_HOURS`). Bila diam, klaim diterima otomatis lewat `schedule:work`.
   - Klaim yang dibantah masuk menu admin **Sengketa klaim**; admin menyetujui penuh, sebagian, atau menolak (Rp0) dengan catatan.
   - Potongan masuk ke pendapatan mitra; sisa deposit kembali ke pelanggan.
   - Foto bukti disimpan privat dan hanya bisa dibuka pelanggan pesanan itu, mitra pemiliknya, dan admin.
   - Data demo: akun `pelanggan@rodalokal.test` punya klaim Yamaha NMAX (Rp150.000) yang menunggu tanggapan; ada juga klaim Toyota Avanza yang sudah dibantah untuk dicoba admin. Foto buktinya gambar contoh polos.
   ```
2. Di "## Catatan untuk tahap 2", hapus baris `- Klaim kerusakan dan potongan deposit saat konfirmasi pengembalian.`

- [ ] **Step 4: Tes + seed + commit**

```bash
npm run build && php artisan test && php artisan migrate:fresh --seed --force
git add database/seeders/DemoSeeder.php README.md tests/Feature/DemoSeederTest.php
git commit -m "feat(2c): data demo klaim kerusakan dan README"
```
Expected: semua tes lulus dan seed berhasil.
