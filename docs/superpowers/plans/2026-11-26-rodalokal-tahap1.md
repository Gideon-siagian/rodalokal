# Rodalokal Tahap 1 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun Rodalokal tahap 1 (marketplace sewa motor & mobil lokal) sebagai aplikasi Laravel 12 yang bisa dijalankan dan diuji, sesuai `docs/superpowers/specs/2026-11-26-rodalokal-tahap1-design.md`.

**Architecture:**
- Aplikasi Laravel monolit dengan Blade + Alpine.js + Tailwind (Breeze).
- Logika bisnis ada di service kecil di `app/Services` (harga, sensor kontak, siklus pesanan, pelacakan) yang diuji langsung. Controller tipis.
- Dua guard: `web` untuk pelanggan dan `partner` untuk mitra.
- Peta memakai Leaflet + OpenStreetMap lewat komponen Alpine di `resources/js/maps.js`.

**Tech Stack:** PHP 8.2 (XAMPP), Laravel 12, Laravel Breeze 2 (Blade), Tailwind CSS 3, Alpine.js 3, Leaflet 1.9.4, PHPUnit 11, SQLite.

**Rencana dibagi tiga file:**
- File ini: Task 1–9 (fondasi, data, service inti, API GPS)
- `2026-11-26-rodalokal-tahap1-bagian-2.md`: Task 10–15 (login mitra, tampilan dasar, halaman pelanggan)
- `2026-11-26-rodalokal-tahap1-bagian-3.md`: Task 16–22 (halaman mitra, pelacakan, perintah terjadwal, seeder, README)

**Aturan umum untuk semua task:**
- Jalankan semua perintah dari `D:\rodalokal` di Git Bash, kecuali disebut lain.
- Setelah setiap task, `php artisan test` harus hijau seluruhnya sebelum commit.
- Pesan commit memakai format `feat: …` / `test: …` / `chore: …` dan diakhiri baris `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- Teks UI dan pesan error berbahasa Indonesia.
- Uang selalu integer rupiah.

---

## Peta file

```
app/
  helpers.php                         rupiah(), rupiah_singkat(), km()
  Enums/BookingStatus.php             status pesanan + label + chip + blocking()
  Enums/AlertType.php                 keluar_zona | sinyal_hilang
  Enums/ImmobilizeStatus.php          none | pending | locked
  Exceptions/BookingNotAllowed.php    gagal membuat pesanan (pesan untuk pengguna)
  Exceptions/InvalidBookingTransition.php
  Exceptions/NoActiveRental.php       posisi GPS di luar masa sewa
  Support/Geo.php                     jarak haversine
  Support/SearchFilters.php           filter pencarian dari query string + session
  Models/{City,Partner,Vehicle,Booking,Message,GpsPosition,TrackingAlert,User}.php
  Services/PriceQuote.php             hasil hitungan harga (value object)
  Services/PricingService.php
  Services/MaskResult.php
  Services/ContactMasker.php
  Services/BookingService.php
  Services/TrackingService.php
  Services/TrackingBoard.php          data peta lacak untuk mitra (HTML awal + JSON)
  Services/VehicleSearch.php          query pencarian + jarak + ketersediaan
  Services/CompareList.php            daftar perbandingan di session
  Http/Controllers/{Search,Vehicle,Chat,Compare,Checkout,Booking,KycFile}Controller.php
  Http/Controllers/Api/GpsPositionController.php
  Http/Controllers/Mitra/{Mitra,Auth,Dashboard,Booking,Vehicle,Chat,Tracking,Alert}Controller.php
  Http/Requests/StoreBookingRequest.php
  Http/Requests/Mitra/{RegisterPartnerRequest,VehicleRequest}.php
  Console/Commands/SimulateGps.php
config/rodalokal.php                  komisi, biaya layanan, batas waktu
database/migrations/2026_11_26_0000{01..08}_*.php
database/factories/{City,Partner,Vehicle,Booking}Factory.php (+ UserFactory diubah)
database/seeders/{DatabaseSeeder,DemoSeeder}.php
resources/css/app.css                 komponen Tailwind (btn, chip, plate, panel, pin peta)
resources/js/app.js, resources/js/maps.js
resources/views/components/{site-layout,mitra-layout,flash,icon,logo,nav-pill,vehicle-icon,vehicle-card,price-summary,status-chip}.blade.php
resources/views/partials/compare-tray.blade.php
resources/views/{search,vehicles,compare,checkout,bookings}/*.blade.php
resources/views/mitra/{auth,fleet,chat,tracking}/*.blade.php, mitra/dashboard.blade.php
routes/web.php, routes/api.php, routes/console.php
tests/Unit/{PricingServiceTest,ContactMaskerTest,GeoAndPlateTest}.php
tests/Feature/{ModelsTest,BookingServiceTest,TrackingServiceTest,GpsApiTest,MitraAuthTest,CompareListTest,SearchTest,VehiclePageTest,CompareTest,CheckoutTest,CustomerBookingTest,MitraDashboardTest,MitraFleetTest,MitraChatTest,MitraTrackingTest,ScheduledCommandsTest,DemoSeederTest}.php
(tests/Feature/ExampleTest.php bawaan Laravel dihapus di Task 11 karena "/" berubah menjadi redirect)
```

---

### Task 1: Buat proyek Laravel 12 + Breeze

**Files:**
- Create: seluruh skeleton Laravel di `D:\rodalokal` (folder ini sudah berisi `.git` dan `docs/`)
- Modify: `.env`, `config/app.php`, `phpunit.xml`

- [ ] **Step 0: Aktifkan ekstensi PHP `gd` dan `zip` di XAMPP**

Test upload KTP memakai `UploadedFile::fake()->image()`, yang butuh GD. Ekstensi `zip` mempercepat Composer. Keduanya sudah ada di XAMPP, hanya dimatikan di `php.ini`. Perubahan ini berlaku untuk semua proyek PHP di XAMPP dan tidak berbahaya.

```bash
cp /c/xampp/php/php.ini /c/xampp/php/php.ini.bak-rodalokal
sed -i 's/^;extension=gd$/extension=gd/; s/^;extension=zip$/extension=zip/' /c/xampp/php/php.ini
php -m | grep -E '^(gd|zip)$'
```
Expected: tercetak `gd` dan `zip`. Bila baris di `php.ini` berbeda (misalnya `;extension=php_gd.dll`), hapus titik koma di baris itu secara manual.

- [ ] **Step 1: Buat proyek di folder sementara lalu pindahkan**

`composer create-project` butuh folder kosong, sedangkan `D:\rodalokal` sudah berisi `.git` dan `docs`.

```bash
cd /d
composer create-project "laravel/laravel:^12.0" rodalokal-tmp --prefer-dist --no-interaction
cp -a rodalokal-tmp/. rodalokal/
rm -rf rodalokal-tmp
cd /d/rodalokal
ls artisan composer.json docs
```
Expected: ketiga nama tercetak tanpa error.

- [ ] **Step 2: Pasang Breeze (Blade, PHPUnit)**

```bash
composer require laravel/breeze:^2.3 --dev --no-interaction
php artisan breeze:install blade --no-interaction
npm install
npm install leaflet@1.9.4
```
Expected: `Breeze scaffolding installed successfully.` Bila Breeze menanyakan framework test, pilih PHPUnit.

- [ ] **Step 3: Atur zona waktu, bahasa, dan nama aplikasi**

Di `config/app.php`, ganti baris `'timezone' => …` menjadi:

```php
    'timezone' => 'Asia/Jakarta',
```

Di `.env` (dan `.env.example`), set:

```
APP_NAME=Rodalokal
APP_URL=http://127.0.0.1:8000
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID
DB_CONNECTION=sqlite
```

- [ ] **Step 4: Pastikan test memakai SQLite in-memory**

Buka `phpunit.xml`. Di dalam `<php>`, pastikan dua baris ini ada dan **tidak** berada di dalam komentar `<!-- -->`:

```xml
        <env name="DB_CONNECTION" value="sqlite"/>
        <env name="DB_DATABASE" value=":memory:"/>
```

- [ ] **Step 5: Jalankan migrasi dan test bawaan**

```bash
touch database/database.sqlite
php artisan migrate --no-interaction
npm run build
php artisan test
```
Expected: semua test Breeze `PASS` (sekitar 25 test).

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "chore: skeleton Laravel 12 + Breeze Blade

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 2: Konfigurasi, helper, dan pesan validasi Bahasa Indonesia

**Files:**
- Create: `config/rodalokal.php`, `app/helpers.php`, `app/Support/Geo.php`, `lang/id/validation.php`, `lang/id/auth.php`, `lang/id/passwords.php`, `lang/id/pagination.php`
- Modify: `composer.json` (autoload files), `app/Providers/AppServiceProvider.php`
- Test: `tests/Unit/GeoAndPlateTest.php` (bagian helper; bagian plat ditambah di Task 3)

- [ ] **Step 1: Tulis test helper yang gagal**

`tests/Unit/GeoAndPlateTest.php`:

```php
<?php

namespace Tests\Unit;

use App\Support\Geo;
use Tests\TestCase;

class GeoAndPlateTest extends TestCase
{
    public function test_rupiah_formats_with_dots(): void
    {
        $this->assertSame('Rp85.000', rupiah(85000));
        $this->assertSame('Rp1.300.000', rupiah(1300000));
        $this->assertSame('Rp0', rupiah(null));
    }

    public function test_rupiah_singkat_for_map_pins(): void
    {
        $this->assertSame('85rb', rupiah_singkat(85000));
        $this->assertSame('1,3jt', rupiah_singkat(1300000));
        $this->assertSame('1jt', rupiah_singkat(1000000));
    }

    public function test_km_formats_one_decimal(): void
    {
        $this->assertSame('8,4 km', km(8.42));
    }

    public function test_haversine_distance_malioboro_to_kaliurang_km9(): void
    {
        $d = Geo::distanceKm(-7.7926, 110.3658, -7.7080, 110.4130);

        $this->assertEqualsWithDelta(10.7, $d, 0.3);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=GeoAndPlateTest`
Expected: FAIL dengan `Call to undefined function Tests\Unit\rupiah()` atau `Class "App\Support\Geo" not found`.

- [ ] **Step 3: Tulis helper, Geo, dan config**

`app/helpers.php`:

```php
<?php

if (! function_exists('rupiah')) {
    function rupiah(int|float|null $amount): string
    {
        return 'Rp'.number_format((int) round($amount ?? 0), 0, ',', '.');
    }
}

if (! function_exists('rupiah_singkat')) {
    function rupiah_singkat(int $amount): string
    {
        if ($amount >= 1_000_000) {
            $value = rtrim(rtrim(number_format($amount / 1_000_000, 1, ',', ''), '0'), ',');

            return $value.'jt';
        }

        return intdiv($amount, 1000).'rb';
    }
}

if (! function_exists('km')) {
    function km(float $value): string
    {
        return number_format($value, 1, ',', '.').' km';
    }
}
```

`app/Support/Geo.php`:

```php
<?php

namespace App\Support;

class Geo
{
    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
```

`config/rodalokal.php`:

```php
<?php

return [
    // Komisi platform dari nilai sewa (sewa + antar), dipotong dari pendapatan mitra.
    'commission_rate' => 0.12,

    // Biaya layanan yang dibayar pelanggan per pesanan.
    'service_fee' => [
        'motor' => 5000,
        'mobil' => 15000,
    ],

    // Batas waktu mitra menjawab pesanan baru.
    'confirm_minutes' => 60,

    // Sewa berjalan tanpa posisi GPS selama ini dianggap "sinyal hilang".
    'signal_loss_minutes' => (int) env('RODALOKAL_SIGNAL_LOSS_MINUTES', 10),
];
```

Di `composer.json`, tambahkan `files` ke blok `autoload`:

```json
    "autoload": {
        "files": [
            "app/helpers.php"
        ],
        "psr-4": {
            "App\\": "app/",
            "Database\\Factories\\": "database/factories/",
            "Database\\Seeders\\": "database/seeders/"
        }
    },
```

Lalu: `composer dump-autoload`

- [ ] **Step 4: Set locale Carbon**

`app/Providers/AppServiceProvider.php` (ganti seluruh isi):

```php
<?php

namespace App\Providers;

use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));
    }
}
```

- [ ] **Step 5: Tambah file bahasa Indonesia**

`lang/id/validation.php` (aturan yang dipakai aplikasi ini; aturan lain jatuh ke bahasa Inggris bawaan):

```php
<?php

return [
    'accepted' => ':attribute wajib dicentang.',
    'after' => ':attribute harus setelah :date.',
    'after_or_equal' => ':attribute paling cepat :date.',
    'boolean' => ':attribute harus ya atau tidak.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Kata sandi salah.',
    'date' => ':attribute bukan tanggal yang benar.',
    'email' => ':attribute harus alamat email yang benar.',
    'exists' => ':attribute yang dipilih tidak ada.',
    'image' => ':attribute harus berupa gambar.',
    'in' => ':attribute yang dipilih tidak valid.',
    'integer' => ':attribute harus bilangan bulat.',
    'lowercase' => ':attribute harus huruf kecil.',
    'max' => [
        'file' => ':attribute maksimal :max kilobyte.',
        'numeric' => ':attribute maksimal :max.',
        'string' => ':attribute maksimal :max karakter.',
    ],
    'min' => [
        'numeric' => ':attribute minimal :min.',
        'string' => ':attribute minimal :min karakter.',
    ],
    'numeric' => ':attribute harus berupa angka.',
    'regex' => 'Format :attribute tidak valid.',
    'required' => ':attribute wajib diisi.',
    'required_if' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah dipakai.',
    'between' => [
        'numeric' => ':attribute harus antara :min dan :max.',
    ],
    'password' => [
        'letters' => ':attribute harus mengandung huruf.',
        'mixed' => ':attribute harus mengandung huruf besar dan kecil.',
        'numbers' => ':attribute harus mengandung angka.',
        'symbols' => ':attribute harus mengandung simbol.',
        'uncompromised' => ':attribute pernah bocor di internet. Pilih yang lain.',
    ],

    'attributes' => [
        'name' => 'nama',
        'email' => 'email',
        'password' => 'kata sandi',
        'phone' => 'nomor HP',
        'address' => 'alamat',
        'area' => 'area',
        'city_id' => 'kota',
        'start_date' => 'tanggal ambil',
        'end_date' => 'tanggal kembali',
        'delivery_address' => 'alamat antar',
        'note' => 'catatan',
        'payment_method' => 'metode pembayaran',
        'gps_consent' => 'persetujuan pelacakan GPS',
        'ktp' => 'foto KTP',
        'selfie' => 'foto selfie',
        'body' => 'pesan',
        'rating' => 'nilai',
        'review' => 'ulasan',
        'model' => 'model',
        'year' => 'tahun',
        'transmission' => 'transmisi',
        'capacity_label' => 'kapasitas',
        'price_per_day' => 'harga per hari',
        'deposit' => 'deposit',
        'delivery_fee' => 'biaya antar',
        'plate' => 'plat nomor',
        'gps_device_id' => 'ID perangkat GPS',
    ],
];
```

`lang/id/auth.php`:

```php
<?php

return [
    'failed' => 'Email atau kata sandi salah.',
    'password' => 'Kata sandi salah.',
    'throttle' => 'Terlalu banyak percobaan masuk. Coba lagi dalam :seconds detik.',
];
```

`lang/id/passwords.php`:

```php
<?php

return [
    'reset' => 'Kata sandi sudah diubah.',
    'sent' => 'Tautan ubah kata sandi sudah dikirim ke email kamu.',
    'throttled' => 'Tunggu sebentar sebelum mencoba lagi.',
    'token' => 'Tautan ubah kata sandi tidak berlaku.',
    'user' => 'Tidak ada akun dengan email itu.',
];
```

`lang/id/pagination.php`:

```php
<?php

return [
    'previous' => '&laquo; Sebelumnya',
    'next' => 'Berikutnya &raquo;',
];
```

- [ ] **Step 6: Jalankan test, pastikan lolos**

Run: `php artisan test`
Expected: `GeoAndPlateTest` 4 test PASS. Test Breeze tetap PASS. Breeze memeriksa redirect dan status, bukan teks bahasa Inggris. Kalau ada test Breeze yang mencocokkan teks bahasa Inggris dan gagal, ubah assertion di test itu ke teks Indonesia dari file `lang/id` di atas.

- [ ] **Step 7: Commit**

```bash
git add -A
git commit -m "feat: config rodalokal, helper rupiah/km, Geo, bahasa Indonesia

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 3: Migrasi, enum, model, dan factory

**Files:**
- Create: `app/Enums/BookingStatus.php`, `app/Enums/AlertType.php`, `app/Enums/ImmobilizeStatus.php`
- Create: `database/migrations/2026_11_26_000001_create_cities_table.php` s.d. `…000008_create_tracking_alerts_table.php`
- Create: `app/Models/City.php`, `Partner.php`, `Vehicle.php`, `Booking.php`, `Message.php`, `GpsPosition.php`, `TrackingAlert.php`
- Modify: `app/Models/User.php`, `database/factories/UserFactory.php`
- Create: `database/factories/CityFactory.php`, `PartnerFactory.php`, `VehicleFactory.php`, `BookingFactory.php`
- Test: `tests/Unit/GeoAndPlateTest.php` (tambah test plat), `tests/Feature/ModelsTest.php`

- [ ] **Step 1: Tulis test yang gagal**

Tambahkan ke `tests/Unit/GeoAndPlateTest.php`, di dalam class (dan `use App\Models\Vehicle;` di atas):

```php
    public function test_plate_is_masked_on_last_two_digits(): void
    {
        $this->assertSame('AB 48•• KJ', (new Vehicle(['plate' => 'AB 4821 KJ']))->maskedPlate());
        $this->assertSame('N 77•• BT', (new Vehicle(['plate' => 'N 7730 BT']))->maskedPlate());
    }

    public function test_rent_label(): void
    {
        $this->assertSame('Motor', (new Vehicle(['type' => 'motor']))->rentLabel());
        $this->assertSame('Mobil + sopir', (new Vehicle(['type' => 'mobil', 'with_driver' => true]))->rentLabel());
        $this->assertSame('Mobil lepas kunci', (new Vehicle(['type' => 'mobil', 'with_driver' => false]))->rentLabel());
    }
```

`tests/Feature/ModelsTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\City;
use App\Models\Partner;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_factories_build_a_consistent_booking_graph(): void
    {
        $booking = Booking::factory()->create();

        $this->assertSame($booking->vehicle->partner_id, $booking->partner_id);
        $this->assertSame($booking->vehicle->city_id, $booking->partner->city_id);
        $this->assertSame(BookingStatus::MenungguKonfirmasi, $booking->status);
        $this->assertTrue($booking->user->isKycVerified());
    }

    public function test_city_contains_point_uses_zone_box(): void
    {
        $city = City::factory()->create();

        $this->assertTrue($city->containsPoint(-7.79, 110.36));
        $this->assertFalse($city->containsPoint(-7.40, 110.36));
    }

    public function test_partner_rating_stats_count_completed_bookings(): void
    {
        $partner = Partner::factory()->create();
        $vehicle = Vehicle::factory()->for($partner)->create();
        Booking::factory()->for($vehicle)->completed()->create(['rating' => 5]);
        Booking::factory()->for($vehicle)->completed()->create(['rating' => 4]);
        Booking::factory()->for($vehicle)->create();

        $loaded = Partner::query()->withRatingStats()->find($partner->id);

        $this->assertSame(2, $loaded->trips_count);
        $this->assertSame('4,5', $loaded->ratingLabel());
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter="GeoAndPlateTest|ModelsTest"`
Expected: FAIL, `Class "App\Models\Vehicle" not found`.

- [ ] **Step 3: Tulis enum**

`app/Enums/BookingStatus.php`:

```php
<?php

namespace App\Enums;

enum BookingStatus: string
{
    case MenungguKonfirmasi = 'menunggu_konfirmasi';
    case Dikonfirmasi = 'dikonfirmasi';
    case Berjalan = 'berjalan';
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
            self::Selesai => 'Selesai',
            self::Ditolak => 'Ditolak rental',
            self::Kedaluwarsa => 'Kedaluwarsa',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function chipClass(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi => 'chip-warn',
            self::Dikonfirmasi => 'chip-brand',
            self::Berjalan, self::Selesai => 'chip-ok',
            default => 'chip-bad',
        };
    }

    /** Status yang membuat tanggal kendaraan terpakai. */
    public static function blocking(): array
    {
        return [self::MenungguKonfirmasi, self::Dikonfirmasi, self::Berjalan];
    }

    /** Status yang membuka kontak & alamat rental untuk pelanggan. */
    public static function contactUnlocked(): array
    {
        return [self::Dikonfirmasi, self::Berjalan, self::Selesai];
    }
}
```

`app/Enums/AlertType.php`:

```php
<?php

namespace App\Enums;

enum AlertType: string
{
    case KeluarZona = 'keluar_zona';
    case SinyalHilang = 'sinyal_hilang';
}
```

`app/Enums/ImmobilizeStatus.php`:

```php
<?php

namespace App\Enums;

enum ImmobilizeStatus: string
{
    case None = 'none';
    case Pending = 'pending';
    case Locked = 'locked';
}
```

- [ ] **Step 4: Tulis migrasi**

`database/migrations/2026_11_26_000001_create_cities_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('center_lat', 10, 7);
            $table->decimal('center_lng', 10, 7);
            $table->string('center_label');
            $table->decimal('zone_min_lat', 10, 7);
            $table->decimal('zone_max_lat', 10, 7);
            $table->decimal('zone_min_lng', 10, 7);
            $table->decimal('zone_max_lng', 10, 7);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cities');
    }
};
```

`database/migrations/2026_11_26_000002_add_kyc_columns_to_users_table.php`:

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
            $table->string('phone')->nullable();
            $table->string('kyc_status')->default('none');
            $table->string('ktp_path')->nullable();
            $table->string('selfie_path')->nullable();
            $table->timestamp('kyc_verified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'kyc_status', 'ktp_path', 'selfie_path', 'kyc_verified_at']);
        });
    }
};
```

`database/migrations/2026_11_26_000003_create_partners_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('phone');
            $table->string('address');
            $table->string('area');
            $table->foreignId('city_id')->constrained();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->unsignedSmallInteger('since_year');
            $table->string('response_label')->default('± 15 menit');
            $table->string('status')->default('active');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
    }
};
```

`database/migrations/2026_11_26_000004_create_vehicles_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('city_id')->constrained();
            $table->string('type');
            $table->string('model');
            $table->unsignedSmallInteger('year');
            $table->string('transmission');
            $table->string('capacity_label');
            $table->unsignedInteger('price_per_day');
            $table->unsignedInteger('deposit')->default(0);
            $table->unsignedInteger('delivery_fee')->nullable();
            $table->boolean('with_driver')->default(false);
            $table->string('plate');
            $table->json('features')->nullable();
            $table->boolean('is_available')->default(true);
            $table->string('gps_device_id')->nullable()->unique();
            $table->string('gps_device_token', 64)->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
```

`database/migrations/2026_11_26_000005_create_bookings_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('vehicle_id')->constrained();
            $table->foreignId('partner_id')->constrained();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('days');
            $table->boolean('deliver')->default(false);
            $table->string('delivery_address')->nullable();
            $table->string('note')->nullable();
            $table->unsignedInteger('price_per_day');
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('delivery_fee')->default(0);
            $table->unsignedInteger('service_fee');
            $table->unsignedInteger('total');
            $table->unsignedInteger('deposit')->default(0);
            $table->decimal('commission_rate', 4, 3);
            $table->unsignedInteger('commission_amount');
            $table->unsignedInteger('partner_payout');
            $table->string('status')->index();
            $table->string('payment_method');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('confirm_deadline')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('handed_over_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedTinyInteger('refund_percent')->nullable();
            $table->unsignedInteger('refund_amount')->nullable();
            $table->string('payout_status')->default('held');
            $table->timestamp('gps_consent_at')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('review')->nullable();
            $table->timestamps();
            $table->index(['vehicle_id', 'start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
```

`database/migrations/2026_11_26_000006_create_messages_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('sender');
            $table->text('body');
            $table->boolean('was_masked')->default(false);
            $table->timestamps();
            $table->index(['vehicle_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
```

`database/migrations/2026_11_26_000007_create_gps_positions_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gps_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->unsignedSmallInteger('speed_kmh')->default(0);
            $table->timestamp('recorded_at');
            $table->timestamps();
            $table->index(['vehicle_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gps_positions');
    }
};
```

`database/migrations/2026_11_26_000008_create_tracking_alerts_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracking_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('status')->default('open');
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->unsignedSmallInteger('speed_kmh')->default(0);
            $table->string('immobilize_status')->default('none');
            $table->timestamp('contact_revealed_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['booking_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracking_alerts');
    }
};
```

- [ ] **Step 5: Tulis model**

`app/Models/City.php`:

```php
<?php

namespace App\Models;

use App\Support\Geo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'center_lat', 'center_lng', 'center_label',
        'zone_min_lat', 'zone_max_lat', 'zone_min_lng', 'zone_max_lng',
    ];

    protected function casts(): array
    {
        return [
            'center_lat' => 'float', 'center_lng' => 'float',
            'zone_min_lat' => 'float', 'zone_max_lat' => 'float',
            'zone_min_lng' => 'float', 'zone_max_lng' => 'float',
        ];
    }

    public function partners(): HasMany
    {
        return $this->hasMany(Partner::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function containsPoint(float $lat, float $lng): bool
    {
        return $lat >= $this->zone_min_lat && $lat <= $this->zone_max_lat
            && $lng >= $this->zone_min_lng && $lng <= $this->zone_max_lng;
    }

    public function distanceKmTo(float $lat, float $lng): float
    {
        return Geo::distanceKm($this->center_lat, $this->center_lng, $lat, $lng);
    }

    /** Data untuk komponen peta Alpine. */
    public function mapConfig(): array
    {
        return [
            'center' => ['lat' => $this->center_lat, 'lng' => $this->center_lng, 'label' => $this->center_label],
            'zone' => [[$this->zone_min_lat, $this->zone_min_lng], [$this->zone_max_lat, $this->zone_max_lng]],
        ];
    }
}
```

`app/Models/Partner.php`:

```php
<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Partner extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'address', 'area', 'city_id',
        'lat', 'lng', 'since_year', 'response_label', 'status',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'lat' => 'float',
            'lng' => 'float',
            'since_year' => 'integer',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** Menambah rating_avg dan trips_count (jumlah sewa selesai). */
    public function scopeWithRatingStats(Builder $query): Builder
    {
        return $query
            ->withAvg(['bookings as rating_avg' => fn ($q) => $q->whereNotNull('rating')], 'rating')
            ->withCount(['bookings as trips_count' => fn ($q) => $q->where('status', BookingStatus::Selesai)]);
    }

    public function ratingLabel(): string
    {
        $avg = $this->getAttribute('rating_avg');

        return $avg ? number_format((float) $avg, 1, ',', '.') : 'Baru';
    }

    /** Titik perkiraan (± 400 m dari lokasi asli) agar alamat persis tidak terbaca sebelum bayar. */
    public function approxPoint(): array
    {
        $angle = deg2rad(($this->id * 137) % 360);

        return [
            round($this->lat + 0.0035 * sin($angle), 6),
            round($this->lng + 0.0035 * cos($angle), 6),
        ];
    }
}
```

`app/Models/Vehicle.php`:

```php
<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'partner_id', 'city_id', 'type', 'model', 'year', 'transmission', 'capacity_label',
        'price_per_day', 'deposit', 'delivery_fee', 'with_driver', 'plate', 'features', 'is_available',
    ];

    protected $hidden = ['gps_device_token'];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'with_driver' => 'boolean',
            'is_available' => 'boolean',
            'price_per_day' => 'integer',
            'deposit' => 'integer',
            'delivery_fee' => 'integer',
            'year' => 'integer',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(GpsPosition::class);
    }

    public function maskedPlate(): string
    {
        return preg_replace_callback(
            '/\d+/',
            fn (array $m) => strlen($m[0]) > 2 ? substr($m[0], 0, -2).'••' : '••',
            (string) $this->plate,
            1
        );
    }

    public function rentLabel(): string
    {
        if ($this->type === 'motor') {
            return 'Motor';
        }

        return $this->with_driver ? 'Mobil + sopir' : 'Mobil lepas kunci';
    }

    public function deliveryLabel(): string
    {
        return match (true) {
            $this->delivery_fee === null => 'Ambil di lokasi',
            $this->delivery_fee === 0 => 'Gratis',
            default => rupiah($this->delivery_fee),
        };
    }

    public function isLarge(): bool
    {
        return (int) $this->capacity_label >= 10;
    }

    public function isBookedBetween(\DateTimeInterface $start, \DateTimeInterface $end, ?int $ignoreBookingId = null): bool
    {
        // whereDate: SQLite menyimpan kolom date sebagai "Y-m-d H:i:s", jadi perbandingan string biasa salah.
        return $this->bookings()
            ->whereIn('status', BookingStatus::blocking())
            ->whereDate('start_date', '<', $end->format('Y-m-d'))
            ->whereDate('end_date', '>', $start->format('Y-m-d'))
            ->when($ignoreBookingId, fn ($q) => $q->whereKeyNot($ignoreBookingId))
            ->exists();
    }

    /** Membuat token perangkat baru. Token asli hanya dikembalikan sekali; yang disimpan hash-nya. */
    public function issueGpsToken(string $deviceId): string
    {
        $plain = Str::random(40);
        $this->forceFill([
            'gps_device_id' => $deviceId,
            'gps_device_token' => hash('sha256', $plain),
        ])->save();

        return $plain;
    }
}
```

`app/Models/Booking.php`:

```php
<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'user_id', 'vehicle_id', 'partner_id', 'start_date', 'end_date', 'days', 'deliver',
        'delivery_address', 'note', 'price_per_day', 'subtotal', 'delivery_fee', 'service_fee', 'total',
        'deposit', 'commission_rate', 'commission_amount', 'partner_payout', 'status', 'payment_method',
        'paid_at', 'confirm_deadline', 'confirmed_at', 'handed_over_at', 'returned_at', 'cancelled_at',
        'refund_percent', 'refund_amount', 'payout_status', 'gps_consent_at', 'rating', 'review',
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'deliver' => 'boolean',
            'rating' => 'integer',
            'commission_rate' => 'float',
            'paid_at' => 'datetime',
            'confirm_deadline' => 'datetime',
            'confirmed_at' => 'datetime',
            'handed_over_at' => 'datetime',
            'returned_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'gps_consent_at' => 'datetime',
        ];
    }

    public static function newCode(): string
    {
        do {
            $code = 'RL-'.strtoupper(Str::random(6));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(GpsPosition::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(TrackingAlert::class);
    }

    public function contactUnlocked(): bool
    {
        return in_array($this->status, BookingStatus::contactUnlocked(), true);
    }

    public function minutesLeftToConfirm(): int
    {
        return max(0, (int) floor(now()->diffInMinutes($this->confirm_deadline, false)));
    }

    public function paymentLabel(): string
    {
        return ['qris' => 'QRIS', 'va' => 'Virtual Account', 'ewallet' => 'E-wallet'][$this->payment_method] ?? $this->payment_method;
    }

    /** Rincian harga yang tersimpan, dalam bentuk yang sama dengan hasil PricingService (dipakai komponen ringkasan harga). */
    public function asQuote(): \App\Services\PriceQuote
    {
        return new \App\Services\PriceQuote(
            days: $this->days,
            pricePerDay: $this->price_per_day,
            subtotal: $this->subtotal,
            deliveryFee: $this->delivery_fee,
            serviceFee: $this->service_fee,
            total: $this->total,
            deposit: $this->deposit,
            commissionRate: $this->commission_rate,
            commissionAmount: $this->commission_amount,
            partnerPayout: $this->partner_payout,
        );
    }
}
```

`app/Models/Message.php`:

```php
<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Services\ContactMasker;
use App\Services\MaskResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $fillable = ['vehicle_id', 'user_id', 'sender', 'body', 'was_masked'];

    protected function casts(): array
    {
        return ['was_masked' => 'boolean'];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Sensor berhenti setelah ada pesanan yang dikonfirmasi antara pelanggan dan kendaraan ini. */
    public static function unlocked(int $vehicleId, int $userId): bool
    {
        return Booking::where('vehicle_id', $vehicleId)
            ->where('user_id', $userId)
            ->whereIn('status', BookingStatus::contactUnlocked())
            ->exists();
    }

    public static function post(Vehicle $vehicle, User $user, string $sender, string $body, ContactMasker $masker): self
    {
        $result = self::unlocked($vehicle->id, $user->id) ? new MaskResult($body, false) : $masker->mask($body);

        return self::create([
            'vehicle_id' => $vehicle->id,
            'user_id' => $user->id,
            'sender' => $sender,
            'body' => $result->text,
            'was_masked' => $result->masked,
        ]);
    }
}
```

`app/Models/GpsPosition.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GpsPosition extends Model
{
    protected $fillable = ['vehicle_id', 'booking_id', 'lat', 'lng', 'speed_kmh', 'recorded_at'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float', 'speed_kmh' => 'integer', 'recorded_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
```

`app/Models/TrackingAlert.php`:

```php
<?php

namespace App\Models;

use App\Enums\AlertType;
use App\Enums\ImmobilizeStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingAlert extends Model
{
    protected $fillable = [
        'vehicle_id', 'booking_id', 'type', 'status', 'lat', 'lng', 'speed_kmh',
        'immobilize_status', 'contact_revealed_at', 'resolved_at',
    ];

    // Nilai awal di memori, sama dengan default kolom, supaya model yang baru dibuat langsung punya status.
    protected $attributes = [
        'status' => 'open',
        'immobilize_status' => 'none',
    ];

    protected function casts(): array
    {
        return [
            'type' => AlertType::class,
            'immobilize_status' => ImmobilizeStatus::class,
            'lat' => 'float',
            'lng' => 'float',
            'contact_revealed_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', 'open');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
```

`app/Models/User.php` (ganti seluruh isi):

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'kyc_status', 'ktp_path', 'selfie_path', 'kyc_verified_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'kyc_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function isKycVerified(): bool
    {
        return $this->kyc_status === 'verified';
    }
}
```

- [ ] **Step 6: Tulis factory**

`database/factories/UserFactory.php` (ganti seluruh isi):

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<\App\Models\User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => ['email_verified_at' => null]);
    }

    public function kycVerified(): static
    {
        return $this->state(fn (array $attributes) => [
            'phone' => '081234567890',
            'kyc_status' => 'verified',
            'kyc_verified_at' => now(),
        ]);
    }
}
```

`database/factories/CityFactory.php`:

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\City> */
class CityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Yogyakarta',
            'slug' => 'yogyakarta-'.fake()->unique()->numberBetween(1, 99999),
            'center_lat' => -7.7926,
            'center_lng' => 110.3658,
            'center_label' => 'Malioboro',
            'zone_min_lat' => -8.21,
            'zone_max_lat' => -7.54,
            'zone_min_lng' => 110.00,
            'zone_max_lng' => 110.84,
        ];
    }
}
```

`database/factories/PartnerFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Models\City;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Partner> */
class PartnerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Rental '.fake()->unique()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'phone' => '0812 3000 4101',
            'address' => 'Jl. Kaliurang Km 9, Ngaglik, Sleman',
            'area' => 'Ngaglik, Sleman',
            'city_id' => City::factory(),
            'lat' => -7.7080,
            'lng' => 110.4130,
            'since_year' => 2019,
            'response_label' => '± 8 menit',
            'status' => 'active',
        ];
    }
}
```

`database/factories/VehicleFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Models\Partner;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Vehicle> */
class VehicleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'partner_id' => Partner::factory(),
            'city_id' => fn (array $attributes) => Partner::find($attributes['partner_id'])->city_id,
            'type' => 'motor',
            'model' => 'Honda Vario 125',
            'year' => 2024,
            'transmission' => 'Matic',
            'capacity_label' => '2 orang',
            'price_per_day' => 85000,
            'deposit' => 0,
            'delivery_fee' => 15000,
            'with_driver' => false,
            'plate' => 'AB 4821 KJ',
            'features' => ['2 helm', 'Jas hujan'],
            'is_available' => true,
        ];
    }

    public function mobil(bool $withDriver = false): static
    {
        return $this->state(fn () => [
            'type' => 'mobil',
            'model' => 'Toyota Avanza',
            'transmission' => 'Manual',
            'capacity_label' => '7 kursi',
            'price_per_day' => 350000,
            'deposit' => 500000,
            'delivery_fee' => 50000,
            'with_driver' => $withDriver,
            'plate' => 'AB 1749 UD',
        ]);
    }
}
```

`database/factories/BookingFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Booking> */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'RL-'.strtoupper(fake()->unique()->bothify('??####')),
            'user_id' => User::factory()->kycVerified(),
            'vehicle_id' => Vehicle::factory(),
            'partner_id' => fn (array $a) => Vehicle::find($a['vehicle_id'])->partner_id,
            'start_date' => today()->addDays(3),
            'end_date' => today()->addDays(6),
            'days' => 3,
            'deliver' => false,
            'price_per_day' => 85000,
            'subtotal' => 255000,
            'delivery_fee' => 0,
            'service_fee' => 5000,
            'total' => 260000,
            'deposit' => 0,
            'commission_rate' => 0.12,
            'commission_amount' => 30600,
            'partner_payout' => 224400,
            'status' => BookingStatus::MenungguKonfirmasi,
            'payment_method' => 'qris',
            'paid_at' => now(),
            'confirm_deadline' => now()->addMinutes(60),
            'gps_consent_at' => now(),
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Dikonfirmasi, 'confirmed_at' => now()]);
    }

    public function active(): static
    {
        return $this->state(fn () => [
            'status' => BookingStatus::Berjalan,
            'start_date' => today()->subDay(),
            'end_date' => today()->addDay(),
            'confirmed_at' => now()->subDay(),
            'handed_over_at' => now()->subHours(2),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => BookingStatus::Selesai,
            'start_date' => today()->subDays(10),
            'end_date' => today()->subDays(7),
            'confirmed_at' => now()->subDays(11),
            'handed_over_at' => now()->subDays(10),
            'returned_at' => now()->subDays(7),
            'payout_status' => 'released',
        ]);
    }
}
```

- [ ] **Step 7: Jalankan test, pastikan lolos**

Run: `php artisan test --filter="GeoAndPlateTest|ModelsTest"`
Expected: PASS (6 + 3 test). Lalu `php artisan test` seluruhnya hijau, dan `php artisan migrate:fresh --no-interaction` berhasil.

- [ ] **Step 8: Commit**

```bash
git add -A
git commit -m "feat: skema data, enum, model, dan factory

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 4: PricingService

**Files:**
- Create: `app/Services/PriceQuote.php`, `app/Services/PricingService.php`
- Test: `tests/Unit/PricingServiceTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Unit/PricingServiceTest.php`:

```php
<?php

namespace Tests\Unit;

use App\Models\Vehicle;
use App\Services\PricingService;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    private function motor(array $attrs = []): Vehicle
    {
        return new Vehicle(array_merge(['type' => 'motor', 'price_per_day' => 85000, 'deposit' => 0, 'delivery_fee' => 15000], $attrs));
    }

    public function test_motor_three_days_with_delivery(): void
    {
        $q = (new PricingService)->quote($this->motor(), '2026-12-03', '2026-12-06', true);

        $this->assertSame(3, $q->days);
        $this->assertSame(255000, $q->subtotal);
        $this->assertSame(15000, $q->deliveryFee);
        $this->assertSame(5000, $q->serviceFee);
        $this->assertSame(275000, $q->total);
        $this->assertSame(32400, $q->commissionAmount);   // 12% × 270.000
        $this->assertSame(237600, $q->partnerPayout);     // 270.000 − 32.400
    }

    public function test_minimum_one_day(): void
    {
        $q = (new PricingService)->quote($this->motor(), '2026-12-03', '2026-12-03', false);

        $this->assertSame(1, $q->days);
        $this->assertSame(85000, $q->subtotal);
        $this->assertSame(0, $q->deliveryFee);
    }

    public function test_no_delivery_fee_when_vehicle_cannot_deliver(): void
    {
        $q = (new PricingService)->quote($this->motor(['delivery_fee' => null]), '2026-12-03', '2026-12-04', true);

        $this->assertSame(0, $q->deliveryFee);
    }

    public function test_car_service_fee_and_deposit(): void
    {
        $car = new Vehicle(['type' => 'mobil', 'price_per_day' => 350000, 'deposit' => 500000, 'delivery_fee' => 50000]);

        $q = (new PricingService)->quote($car, '2026-12-03', '2026-12-05', false);

        $this->assertSame(15000, $q->serviceFee);
        $this->assertSame(715000, $q->total);
        $this->assertSame(500000, $q->deposit);
    }

    public function test_to_booking_attributes_has_all_money_columns(): void
    {
        $attrs = (new PricingService)->quote($this->motor(), '2026-12-03', '2026-12-04', false)->toBookingAttributes();

        $this->assertSame(
            ['days', 'price_per_day', 'subtotal', 'delivery_fee', 'service_fee', 'total', 'deposit', 'commission_rate', 'commission_amount', 'partner_payout'],
            array_keys($attrs)
        );
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=PricingServiceTest`
Expected: FAIL, `Class "App\Services\PricingService" not found`.

- [ ] **Step 3: Implementasi**

`app/Services/PriceQuote.php`:

```php
<?php

namespace App\Services;

final class PriceQuote
{
    public function __construct(
        public readonly int $days,
        public readonly int $pricePerDay,
        public readonly int $subtotal,
        public readonly int $deliveryFee,
        public readonly int $serviceFee,
        public readonly int $total,
        public readonly int $deposit,
        public readonly float $commissionRate,
        public readonly int $commissionAmount,
        public readonly int $partnerPayout,
    ) {}

    public function toBookingAttributes(): array
    {
        return [
            'days' => $this->days,
            'price_per_day' => $this->pricePerDay,
            'subtotal' => $this->subtotal,
            'delivery_fee' => $this->deliveryFee,
            'service_fee' => $this->serviceFee,
            'total' => $this->total,
            'deposit' => $this->deposit,
            'commission_rate' => $this->commissionRate,
            'commission_amount' => $this->commissionAmount,
            'partner_payout' => $this->partnerPayout,
        ];
    }
}
```

`app/Services/PricingService.php`:

```php
<?php

namespace App\Services;

use App\Models\Vehicle;
use DateTimeInterface;
use Illuminate\Support\Carbon;

class PricingService
{
    public function quote(Vehicle $vehicle, DateTimeInterface|string $start, DateTimeInterface|string $end, bool $deliver): PriceQuote
    {
        $start = Carbon::parse($start)->startOfDay();
        $end = Carbon::parse($end)->startOfDay();
        $days = max(1, (int) round($start->diffInDays($end, false)));

        $subtotal = $vehicle->price_per_day * $days;
        $delivery = $deliver && $vehicle->delivery_fee !== null ? (int) $vehicle->delivery_fee : 0;
        $service = (int) config("rodalokal.service_fee.{$vehicle->type}");
        $rate = (float) config('rodalokal.commission_rate');
        $commission = (int) round(($subtotal + $delivery) * $rate);

        return new PriceQuote(
            days: $days,
            pricePerDay: $vehicle->price_per_day,
            subtotal: $subtotal,
            deliveryFee: $delivery,
            serviceFee: $service,
            total: $subtotal + $delivery + $service,
            deposit: (int) $vehicle->deposit,
            commissionRate: $rate,
            commissionAmount: $commission,
            partnerPayout: $subtotal + $delivery - $commission,
        );
    }
}
```

- [ ] **Step 4: Jalankan test, pastikan lolos**

Run: `php artisan test --filter=PricingServiceTest`
Expected: PASS (5 test).

- [ ] **Step 5: Commit**

```bash
git add -A
git commit -m "feat: PricingService (hari, biaya layanan, komisi 12%)

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 5: ContactMasker

**Files:**
- Create: `app/Services/MaskResult.php`, `app/Services/ContactMasker.php`
- Test: `tests/Unit/ContactMaskerTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Unit/ContactMaskerTest.php`:

```php
<?php

namespace Tests\Unit;

use App\Services\ContactMasker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ContactMaskerTest extends TestCase
{
    public static function maskedCases(): array
    {
        return [
            'nomor 08 dengan spasi' => ['hubungi 0812 3456 7890 ya', 'hubungi •••• ya'],
            'nomor +62 dengan strip' => ['+62 812-3456-7890', '••••'],
            'nomor 62 rapat' => ['62812345678 kak', '•••• kak'],
            'kata WA' => ['minta WA dong', 'minta •••• dong'],
            'kata whatsapp' => ['chat whatsapp aja', 'chat •••• aja'],
            'kata IG' => ['Kirim ke IG saya', 'Kirim ke •••• saya'],
            'transfer langsung' => ['bisa transfer langsung?', 'bisa ••••?'],
        ];
    }

    #[DataProvider('maskedCases')]
    public function test_masks_contact_attempts(string $input, string $expected): void
    {
        $result = (new ContactMasker)->mask($input);

        $this->assertSame($expected, $result->text);
        $this->assertTrue($result->masked);
    }

    public static function cleanCases(): array
    {
        return [
            'harga' => ['Harga Rp1.500.000 untuk 3 hari'],
            'jam' => ['jam ambil 09.00 sampai 17.00'],
            'kata yang mengandung wa' => ['wajib bawa helm dan jas hujan'],
            'tahun' => ['motornya keluaran 2024 kan?'],
        ];
    }

    #[DataProvider('cleanCases')]
    public function test_leaves_normal_text_alone(string $input): void
    {
        $result = (new ContactMasker)->mask($input);

        $this->assertSame($input, $result->text);
        $this->assertFalse($result->masked);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=ContactMaskerTest`
Expected: FAIL, `Class "App\Services\ContactMasker" not found`.

- [ ] **Step 3: Implementasi**

`app/Services/MaskResult.php`:

```php
<?php

namespace App\Services;

final class MaskResult
{
    public function __construct(
        public readonly string $text,
        public readonly bool $masked,
    ) {}
}
```

`app/Services/ContactMasker.php`:

```php
<?php

namespace App\Services;

class ContactMasker
{
    private const MASK = '••••';

    // Nomor diawali 0 / 62 / +62, minimal 8 karakter angka/pemisah lagi, tidak didahului angka atau titik
    // (supaya nominal seperti 1.500.000 tidak ikut tersensor).
    private const PHONE = '/(?<![\d.])(?:\+?62|0)[\d\s.\-]{7,}\d/u';

    private const WORDS = [
        'transfer langsung', 'tf langsung', 'alamat lengkap',
        'whatsapp', 'w\.a', 'wa', 'telepon', 'telp', 'instagram', 'ig', 'dm',
    ];

    public function mask(string $text): MaskResult
    {
        $masked = false;
        $replace = function () use (&$masked) {
            $masked = true;

            return self::MASK;
        };

        $out = preg_replace_callback(self::PHONE, $replace, $text);
        $words = '/(?<![\p{L}\d])(?:'.implode('|', self::WORDS).')(?![\p{L}\d])/iu';
        $out = preg_replace_callback($words, $replace, $out);

        return new MaskResult($out, $masked);
    }
}
```

- [ ] **Step 4: Jalankan test, pastikan lolos**

Run: `php artisan test --filter=ContactMaskerTest`
Expected: PASS (11 test).

- [ ] **Step 5: Commit**

```bash
git add -A
git commit -m "feat: ContactMasker untuk sensor nomor & ajakan di luar platform

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 6: BookingService (buat pesanan, transisi status, refund)

**Files:**
- Create: `app/Exceptions/BookingNotAllowed.php`, `app/Exceptions/InvalidBookingTransition.php`, `app/Services/BookingService.php`
- Test: `tests/Feature/BookingServiceTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/BookingServiceTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Exceptions\BookingNotAllowed;
use App\Exceptions\InvalidBookingTransition;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BookingServiceTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(BookingService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function input(array $override = []): array
    {
        return array_merge([
            'start_date' => today()->addDays(3)->toDateString(),
            'end_date' => today()->addDays(6)->toDateString(),
            'deliver' => true,
            'delivery_address' => 'Hotel Tugu, Kamar 12',
            'note' => null,
            'payment_method' => 'qris',
            'gps_consent' => true,
        ], $override);
    }

    public function test_create_stores_pending_booking_with_prices(): void
    {
        $user = User::factory()->kycVerified()->create();
        $vehicle = Vehicle::factory()->create();

        $booking = $this->service->create($user, $vehicle, $this->input());

        $this->assertSame(BookingStatus::MenungguKonfirmasi, $booking->status);
        $this->assertSame($vehicle->partner_id, $booking->partner_id);
        $this->assertSame(275000, $booking->total);
        $this->assertSame(237600, $booking->partner_payout);
        $this->assertNotNull($booking->gps_consent_at);
        $this->assertEqualsWithDelta(60, now()->diffInMinutes($booking->confirm_deadline), 1);
        $this->assertStringStartsWith('RL-', $booking->code);
    }

    public function test_create_rejects_overlapping_dates(): void
    {
        $vehicle = Vehicle::factory()->create();
        Booking::factory()->for($vehicle)->create([
            'start_date' => today()->addDays(3), 'end_date' => today()->addDays(6),
        ]);

        $this->expectException(BookingNotAllowed::class);
        $this->expectExceptionMessage('Kendaraan sudah dipesan di tanggal itu');

        $this->service->create(User::factory()->kycVerified()->create(), $vehicle, $this->input([
            'start_date' => today()->addDays(5)->toDateString(),
            'end_date' => today()->addDays(7)->toDateString(),
        ]));
    }

    public function test_back_to_back_dates_are_allowed(): void
    {
        $vehicle = Vehicle::factory()->create();
        Booking::factory()->for($vehicle)->create([
            'start_date' => today()->addDays(3), 'end_date' => today()->addDays(6),
        ]);

        $booking = $this->service->create(User::factory()->kycVerified()->create(), $vehicle, $this->input([
            'start_date' => today()->addDays(6)->toDateString(),
            'end_date' => today()->addDays(8)->toDateString(),
        ]));

        $this->assertSame(BookingStatus::MenungguKonfirmasi, $booking->status);
    }

    public function test_create_rejects_unavailable_vehicle(): void
    {
        $this->expectExceptionMessage('Kendaraan ini sedang tidak tersedia.');

        $this->service->create(User::factory()->kycVerified()->create(), Vehicle::factory()->create(['is_available' => false]), $this->input());
    }

    public function test_create_rejects_user_without_kyc(): void
    {
        $this->expectExceptionMessage('Verifikasi identitas');

        $this->service->create(User::factory()->create(), Vehicle::factory()->create(), $this->input());
    }

    public function test_create_requires_gps_consent(): void
    {
        $this->expectExceptionMessage('Setujui pelacakan GPS');

        $this->service->create(User::factory()->kycVerified()->create(), Vehicle::factory()->create(), $this->input(['gps_consent' => false]));
    }

    public function test_full_happy_path(): void
    {
        $booking = Booking::factory()->create();

        $this->service->accept($booking);
        $this->assertSame(BookingStatus::Dikonfirmasi, $booking->fresh()->status);

        $this->service->handOver($booking);
        $this->assertSame(BookingStatus::Berjalan, $booking->fresh()->status);

        $this->service->complete($booking);
        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::Selesai, $fresh->status);
        $this->assertSame('released', $fresh->payout_status);

        $this->service->rate($booking, 5, 'Motor bersih');
        $this->assertSame(5, $booking->fresh()->rating);
    }

    public function test_cannot_rate_twice(): void
    {
        $booking = Booking::factory()->completed()->create(['rating' => 4]);

        $this->expectException(InvalidBookingTransition::class);
        $this->service->rate($booking, 5, null);
    }

    public function test_invalid_transition_throws(): void
    {
        $booking = Booking::factory()->create();

        $this->expectException(InvalidBookingTransition::class);
        $this->service->complete($booking);
    }

    public function test_accept_after_deadline_throws(): void
    {
        $booking = Booking::factory()->create(['confirm_deadline' => now()->subMinute()]);

        $this->expectExceptionMessage('Batas waktu konfirmasi sudah lewat');
        $this->service->accept($booking);
    }

    public function test_reject_refunds_everything(): void
    {
        $booking = Booking::factory()->create();

        $this->service->reject($booking);

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::Ditolak, $fresh->status);
        $this->assertSame(100, $fresh->refund_percent);
        $this->assertSame(260000, $fresh->refund_amount);
    }

    public function test_cancel_before_confirmation_refunds_everything(): void
    {
        $booking = Booking::factory()->create(['start_date' => today()->addDay()]);

        $this->service->cancelByCustomer($booking);

        $this->assertSame(100, $booking->fresh()->refund_percent);
    }

    public function test_cancel_after_confirmation_follows_time_rules(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');

        $cases = ['2026-12-04' => 100, '2026-12-03' => 50, '2026-12-02' => 0];
        foreach ($cases as $start => $percent) {
            $booking = Booking::factory()->confirmed()->create(['start_date' => $start, 'end_date' => '2026-12-06']);

            $this->service->cancelByCustomer($booking);

            $fresh = $booking->fresh();
            $this->assertSame(BookingStatus::Dibatalkan, $fresh->status);
            $this->assertSame($percent, $fresh->refund_percent, "mulai $start");
            $this->assertSame((int) round(260000 * $percent / 100), $fresh->refund_amount);
        }
    }

    public function test_expire_overdue_only_touches_late_pending_bookings(): void
    {
        $late = Booking::factory()->create(['confirm_deadline' => now()->subMinutes(5)]);
        $fresh = Booking::factory()->create(['confirm_deadline' => now()->addMinutes(30)]);
        $confirmed = Booking::factory()->confirmed()->create(['confirm_deadline' => now()->subMinutes(5)]);

        $this->assertSame(1, $this->service->expireOverdue());

        $this->assertSame(BookingStatus::Kedaluwarsa, $late->fresh()->status);
        $this->assertSame(100, $late->fresh()->refund_percent);
        $this->assertSame(BookingStatus::MenungguKonfirmasi, $fresh->fresh()->status);
        $this->assertSame(BookingStatus::Dikonfirmasi, $confirmed->fresh()->status);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=BookingServiceTest`
Expected: FAIL, `Class "App\Services\BookingService" not found`.

- [ ] **Step 3: Implementasi**

`app/Exceptions/BookingNotAllowed.php`:

```php
<?php

namespace App\Exceptions;

use RuntimeException;

/** Pesanan tidak bisa dibuat. Pesannya ditampilkan langsung ke pengguna. */
class BookingNotAllowed extends RuntimeException {}
```

`app/Exceptions/InvalidBookingTransition.php`:

```php
<?php

namespace App\Exceptions;

use RuntimeException;

/** Perubahan status pesanan tidak sah. Pesannya ditampilkan langsung ke pengguna. */
class InvalidBookingTransition extends RuntimeException {}
```

`app/Services/BookingService.php`:

```php
<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BookingNotAllowed;
use App\Exceptions\InvalidBookingTransition;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(private PricingService $pricing) {}

    /**
     * @param  array{start_date:string,end_date:string,deliver:bool,delivery_address:?string,note:?string,payment_method:string,gps_consent:bool}  $data
     */
    public function create(User $user, Vehicle $vehicle, array $data): Booking
    {
        if (! $vehicle->is_available) {
            throw new BookingNotAllowed('Kendaraan ini sedang tidak tersedia.');
        }
        if (! $user->isKycVerified()) {
            throw new BookingNotAllowed('Verifikasi identitas (foto KTP dan selfie) dulu sebelum memesan.');
        }
        if (empty($data['gps_consent'])) {
            throw new BookingNotAllowed('Setujui pelacakan GPS selama masa sewa untuk melanjutkan.');
        }

        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->startOfDay();
        $deliver = (bool) ($data['deliver'] ?? false) && $vehicle->delivery_fee !== null;

        return DB::transaction(function () use ($user, $vehicle, $data, $start, $end, $deliver) {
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
        });
    }

    public function accept(Booking $booking): void
    {
        $this->guard($booking, [BookingStatus::MenungguKonfirmasi]);
        if ($booking->confirm_deadline->isPast()) {
            throw new InvalidBookingTransition('Batas waktu konfirmasi sudah lewat. Pesanan akan kedaluwarsa otomatis.');
        }
        $booking->update(['status' => BookingStatus::Dikonfirmasi, 'confirmed_at' => now()]);
    }

    public function reject(Booking $booking): void
    {
        $this->guard($booking, [BookingStatus::MenungguKonfirmasi]);
        $this->closeWithRefund($booking, BookingStatus::Ditolak, 100);
    }

    public function expire(Booking $booking): void
    {
        $this->guard($booking, [BookingStatus::MenungguKonfirmasi]);
        $this->closeWithRefund($booking, BookingStatus::Kedaluwarsa, 100);
    }

    public function cancelByCustomer(Booking $booking): void
    {
        $this->guard($booking, [BookingStatus::MenungguKonfirmasi, BookingStatus::Dikonfirmasi]);
        $percent = $booking->status === BookingStatus::MenungguKonfirmasi ? 100 : $this->refundPercent($booking, now());
        $this->closeWithRefund($booking, BookingStatus::Dibatalkan, $percent);
    }

    public function handOver(Booking $booking): void
    {
        $this->guard($booking, [BookingStatus::Dikonfirmasi]);
        $booking->update(['status' => BookingStatus::Berjalan, 'handed_over_at' => now()]);
    }

    public function complete(Booking $booking): void
    {
        $this->guard($booking, [BookingStatus::Berjalan]);
        $booking->update(['status' => BookingStatus::Selesai, 'returned_at' => now(), 'payout_status' => 'released']);
    }

    public function rate(Booking $booking, int $rating, ?string $review): void
    {
        $this->guard($booking, [BookingStatus::Selesai]);
        if ($booking->rating !== null) {
            throw new InvalidBookingTransition('Pesanan ini sudah diberi nilai.');
        }
        $booking->update(['rating' => $rating, 'review' => $review]);
    }

    /** 100% bila > 48 jam sebelum ambil (09.00), 50% bila > 24 jam, selain itu 0%. */
    public function refundPercent(Booking $booking, DateTimeInterface $now): int
    {
        $pickup = $booking->start_date->copy()->setTime(9, 0);
        $hours = Carbon::instance($now)->diffInHours($pickup, false);

        return $hours > 48 ? 100 : ($hours > 24 ? 50 : 0);
    }

    public function expireOverdue(): int
    {
        $overdue = Booking::where('status', BookingStatus::MenungguKonfirmasi)
            ->where('confirm_deadline', '<', now())
            ->get();

        $overdue->each(fn (Booking $b) => $this->expire($b));

        return $overdue->count();
    }

    /** @param  BookingStatus[]  $allowed */
    private function guard(Booking $booking, array $allowed): void
    {
        if (! in_array($booking->status, $allowed, true)) {
            throw new InvalidBookingTransition("Pesanan berstatus \"{$booking->status->label()}\" tidak bisa diubah dengan cara ini.");
        }
    }

    private function closeWithRefund(Booking $booking, BookingStatus $status, int $percent): void
    {
        $booking->update([
            'status' => $status,
            'cancelled_at' => now(),
            'refund_percent' => $percent,
            'refund_amount' => (int) round($booking->total * $percent / 100),
        ]);
    }
}
```

- [ ] **Step 4: Jalankan test, pastikan lolos**

Run: `php artisan test --filter=BookingServiceTest`
Expected: PASS (14 test).

- [ ] **Step 5: Commit**

```bash
git add -A
git commit -m "feat: BookingService dengan cek bentrok tanggal, transisi status, dan refund

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 7: TrackingService (ingest, zona, sinyal hilang, aksi peringatan)

**Files:**
- Create: `app/Exceptions/NoActiveRental.php`, `app/Services/TrackingService.php`
- Test: `tests/Feature/TrackingServiceTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/TrackingServiceTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\AlertType;
use App\Enums\ImmobilizeStatus;
use App\Exceptions\NoActiveRental;
use App\Models\Booking;
use App\Models\GpsPosition;
use App\Models\TrackingAlert;
use App\Models\Vehicle;
use App\Services\TrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingServiceTest extends TestCase
{
    use RefreshDatabase;

    private TrackingService $tracking;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tracking = app(TrackingService::class);
    }

    public function test_position_without_active_rental_is_rejected_and_not_stored(): void
    {
        $vehicle = Vehicle::factory()->create();
        Booking::factory()->for($vehicle)->confirmed()->create();

        try {
            $this->tracking->ingest($vehicle, -7.79, 110.36, 30, now());
            $this->fail('NoActiveRental tidak dilempar');
        } catch (NoActiveRental) {
            $this->assertSame(0, GpsPosition::count());
        }
    }

    public function test_position_inside_zone_is_stored_without_alert(): void
    {
        $booking = Booking::factory()->active()->create();

        $this->tracking->ingest($booking->vehicle, -7.79, 110.36, 30, now());

        $this->assertSame(1, GpsPosition::where('booking_id', $booking->id)->count());
        $this->assertSame(0, TrackingAlert::count());
    }

    public function test_leaving_zone_creates_exactly_one_open_alert(): void
    {
        $booking = Booking::factory()->active()->create();

        $this->tracking->ingest($booking->vehicle, -7.40, 110.36, 70, now());
        $this->tracking->ingest($booking->vehicle, -7.35, 110.36, 72, now());

        $alerts = TrackingAlert::all();
        $this->assertCount(1, $alerts);
        $this->assertSame(AlertType::KeluarZona, $alerts[0]->type);
        $this->assertSame(70, $alerts[0]->speed_kmh);
    }

    public function test_pending_immobilize_locks_when_vehicle_stops(): void
    {
        $booking = Booking::factory()->active()->create();
        $this->tracking->ingest($booking->vehicle, -7.40, 110.36, 70, now());
        $alert = TrackingAlert::first();

        $this->tracking->requestImmobilize($alert);
        $this->assertSame(ImmobilizeStatus::Pending, $alert->fresh()->immobilize_status);

        $this->tracking->ingest($booking->vehicle, -7.39, 110.36, 40, now());
        $this->assertSame(ImmobilizeStatus::Pending, $alert->fresh()->immobilize_status);

        $this->tracking->ingest($booking->vehicle, -7.39, 110.36, 0, now());
        $this->assertSame(ImmobilizeStatus::Locked, $alert->fresh()->immobilize_status);
    }

    public function test_immobilize_is_only_for_open_zone_alerts(): void
    {
        $booking = Booking::factory()->active()->create();
        $alert = TrackingAlert::create([
            'vehicle_id' => $booking->vehicle_id, 'booking_id' => $booking->id,
            'type' => AlertType::SinyalHilang, 'lat' => -7.79, 'lng' => 110.36,
        ]);

        $this->expectException(\DomainException::class);
        $this->tracking->requestImmobilize($alert);
    }

    public function test_signal_loss_detected_once_after_threshold(): void
    {
        $booking = Booking::factory()->active()->create(['handed_over_at' => now()->subMinutes(30)]);
        GpsPosition::create([
            'vehicle_id' => $booking->vehicle_id, 'booking_id' => $booking->id,
            'lat' => -7.79, 'lng' => 110.36, 'speed_kmh' => 20, 'recorded_at' => now()->subMinutes(12),
        ]);

        $this->assertSame(1, $this->tracking->detectSignalLoss());
        $this->assertSame(0, $this->tracking->detectSignalLoss());

        $alert = TrackingAlert::first();
        $this->assertSame(AlertType::SinyalHilang, $alert->type);
        $this->assertEqualsWithDelta(-7.79, $alert->lat, 0.0001);
    }

    public function test_recent_position_means_no_signal_loss(): void
    {
        $booking = Booking::factory()->active()->create(['handed_over_at' => now()->subMinutes(30)]);
        GpsPosition::create([
            'vehicle_id' => $booking->vehicle_id, 'booking_id' => $booking->id,
            'lat' => -7.79, 'lng' => 110.36, 'speed_kmh' => 20, 'recorded_at' => now()->subMinutes(2),
        ]);

        $this->assertSame(0, $this->tracking->detectSignalLoss());
    }

    public function test_resolve_and_reveal_contact(): void
    {
        $booking = Booking::factory()->active()->create();
        $this->tracking->ingest($booking->vehicle, -7.40, 110.36, 70, now());
        $alert = TrackingAlert::first();

        $this->tracking->revealContact($alert);
        $this->tracking->resolve($alert);

        $fresh = $alert->fresh();
        $this->assertNotNull($fresh->contact_revealed_at);
        $this->assertSame('resolved', $fresh->status);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=TrackingServiceTest`
Expected: FAIL, `Class "App\Services\TrackingService" not found`.

- [ ] **Step 3: Implementasi**

`app/Exceptions/NoActiveRental.php`:

```php
<?php

namespace App\Exceptions;

use RuntimeException;

/** Posisi GPS dikirim saat kendaraan tidak dalam masa sewa. Posisi tidak disimpan. */
class NoActiveRental extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Kendaraan tidak sedang disewa. Posisi tidak disimpan.');
    }
}
```

`app/Services/TrackingService.php`:

```php
<?php

namespace App\Services;

use App\Enums\AlertType;
use App\Enums\BookingStatus;
use App\Enums\ImmobilizeStatus;
use App\Exceptions\NoActiveRental;
use App\Models\Booking;
use App\Models\GpsPosition;
use App\Models\TrackingAlert;
use App\Models\Vehicle;
use DateTimeInterface;
use DomainException;
use Illuminate\Support\Carbon;

class TrackingService
{
    public function vehicleForToken(?string $token): ?Vehicle
    {
        if (! $token) {
            return null;
        }

        return Vehicle::where('gps_device_token', hash('sha256', $token))->first();
    }

    public function activeBooking(Vehicle $vehicle): ?Booking
    {
        return $vehicle->bookings()
            ->where('status', BookingStatus::Berjalan)
            ->latest('handed_over_at')
            ->first();
    }

    public function ingest(Vehicle $vehicle, float $lat, float $lng, int $speed, DateTimeInterface $recordedAt): GpsPosition
    {
        $booking = $this->activeBooking($vehicle) ?? throw new NoActiveRental;

        $position = GpsPosition::create([
            'vehicle_id' => $vehicle->id,
            'booking_id' => $booking->id,
            'lat' => $lat,
            'lng' => $lng,
            'speed_kmh' => $speed,
            'recorded_at' => $recordedAt,
        ]);

        $outside = ! $vehicle->city->containsPoint($lat, $lng);
        $hasOpenZoneAlert = $booking->alerts()->open()->where('type', AlertType::KeluarZona)->exists();
        if ($outside && ! $hasOpenZoneAlert) {
            TrackingAlert::create([
                'vehicle_id' => $vehicle->id,
                'booking_id' => $booking->id,
                'type' => AlertType::KeluarZona,
                'lat' => $lat,
                'lng' => $lng,
                'speed_kmh' => $speed,
            ]);
        }

        if ($speed === 0) {
            $booking->alerts()->open()
                ->where('immobilize_status', ImmobilizeStatus::Pending)
                ->update(['immobilize_status' => ImmobilizeStatus::Locked]);
        }

        return $position;
    }

    public function detectSignalLoss(?DateTimeInterface $now = null): int
    {
        $cutoff = Carbon::instance($now ?? now())->subMinutes((int) config('rodalokal.signal_loss_minutes'));
        $created = 0;

        Booking::where('status', BookingStatus::Berjalan)->with('partner')->get()
            ->each(function (Booking $booking) use ($cutoff, &$created) {
                $last = $booking->positions()->latest('recorded_at')->first();
                $lastSeen = $last?->recorded_at ?? $booking->handed_over_at;

                if (! $lastSeen || $lastSeen->gt($cutoff)) {
                    return;
                }
                if ($booking->alerts()->open()->where('type', AlertType::SinyalHilang)->exists()) {
                    return;
                }

                TrackingAlert::create([
                    'vehicle_id' => $booking->vehicle_id,
                    'booking_id' => $booking->id,
                    'type' => AlertType::SinyalHilang,
                    'lat' => $last?->lat ?? $booking->partner->lat,
                    'lng' => $last?->lng ?? $booking->partner->lng,
                    'speed_kmh' => 0,
                ]);
                $created++;
            });

        return $created;
    }

    public function revealContact(TrackingAlert $alert): void
    {
        $alert->update(['contact_revealed_at' => now()]);
    }

    public function requestImmobilize(TrackingAlert $alert): void
    {
        if ($alert->type !== AlertType::KeluarZona || $alert->status !== 'open' || $alert->immobilize_status !== ImmobilizeStatus::None) {
            throw new DomainException('Kunci mesin hanya untuk peringatan keluar zona yang masih terbuka.');
        }
        $alert->update(['immobilize_status' => ImmobilizeStatus::Pending]);
    }

    public function resolve(TrackingAlert $alert): void
    {
        $alert->update(['status' => 'resolved', 'resolved_at' => now()]);
    }
}
```

- [ ] **Step 4: Jalankan test, pastikan lolos**

Run: `php artisan test --filter=TrackingServiceTest`
Expected: PASS (8 test).

- [ ] **Step 5: Commit**

```bash
git add -A
git commit -m "feat: TrackingService (posisi hanya saat sewa, zona, sinyal hilang, kunci mesin)

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 8: API penerima posisi GPS

**Files:**
- Create: `routes/api.php`, `app/Http/Controllers/Api/GpsPositionController.php`
- Modify: `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`
- Test: `tests/Feature/GpsApiTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/GpsApiTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\GpsPosition;
use App\Models\TrackingAlert;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GpsApiTest extends TestCase
{
    use RefreshDatabase;

    private function send(string $token, array $body = [])
    {
        return $this->postJson('/api/gps/posisi', array_merge(['lat' => -7.79, 'lng' => 110.36, 'speed' => 25], $body), ['X-Device-Token' => $token]);
    }

    public function test_wrong_token_is_unauthorized(): void
    {
        $this->send('salah')->assertStatus(401);
    }

    public function test_vehicle_not_in_rental_gets_422_and_nothing_stored(): void
    {
        $vehicle = Vehicle::factory()->create();
        $token = $vehicle->issueGpsToken('GT06-0001');

        $this->send($token)->assertStatus(422)->assertJsonPath('message', 'Kendaraan tidak sedang disewa. Posisi tidak disimpan.');
        $this->assertSame(0, GpsPosition::count());
    }

    public function test_active_rental_position_is_stored(): void
    {
        $booking = Booking::factory()->active()->create();
        $token = $booking->vehicle->issueGpsToken('GT06-0002');

        $this->send($token)->assertCreated();
        $this->assertSame(1, GpsPosition::count());
    }

    public function test_out_of_zone_via_api_creates_alert(): void
    {
        $booking = Booking::factory()->active()->create();
        $token = $booking->vehicle->issueGpsToken('GT06-0003');

        $this->send($token, ['lat' => -7.30])->assertCreated();
        $this->assertSame(1, TrackingAlert::count());
    }

    public function test_invalid_payload_is_rejected(): void
    {
        $booking = Booking::factory()->active()->create();
        $token = $booking->vehicle->issueGpsToken('GT06-0004');

        $this->send($token, ['lat' => 200])->assertStatus(422)->assertJsonValidationErrors('lat');
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=GpsApiTest`
Expected: FAIL, status 404 (route belum ada).

- [ ] **Step 3: Implementasi**

`routes/api.php`:

```php
<?php

use App\Http\Controllers\Api\GpsPositionController;
use Illuminate\Support\Facades\Route;

Route::post('/gps/posisi', [GpsPositionController::class, 'store'])
    ->middleware('throttle:gps')
    ->name('api.gps.store');
```

`app/Http/Controllers/Api/GpsPositionController.php`:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\NoActiveRental;
use App\Http\Controllers\Controller;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class GpsPositionController extends Controller
{
    public function store(Request $request, TrackingService $tracking): JsonResponse
    {
        $vehicle = $tracking->vehicleForToken($request->header('X-Device-Token'));
        if (! $vehicle) {
            return response()->json(['message' => 'Token perangkat tidak dikenal.'], 401);
        }

        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'speed' => ['required', 'integer', 'between:0,300'],
            'recorded_at' => ['nullable', 'date'],
        ]);

        try {
            $position = $tracking->ingest(
                $vehicle,
                (float) $data['lat'],
                (float) $data['lng'],
                (int) $data['speed'],
                isset($data['recorded_at']) ? Carbon::parse($data['recorded_at']) : now(),
            );
        } catch (NoActiveRental $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['id' => $position->id], 201);
    }
}
```

`bootstrap/app.php` (ganti seluruh isi; bagian redirect dipakai mulai Task 10):

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('mitra', 'mitra/*') ? route('mitra.login') : route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('mitra', 'mitra/*') ? route('mitra.dashboard') : route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
```

Karena `route('mitra.login')`, `route('mitra.dashboard')`, dan `route('home')` baru ada di Task 9–10, closure di atas hanya dievaluasi saat redirect terjadi. Test di Task 8 tidak memicunya.

`app/Providers/AppServiceProvider.php`: tambahkan rate limiter di `boot()` (ganti seluruh isi):

```php
<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        RateLimiter::for('gps', fn (Request $request) => Limit::perMinute(120)
            ->by($request->header('X-Device-Token') ?: $request->ip()));
    }
}
```

- [ ] **Step 4: Jalankan test, pastikan lolos**

Run: `php artisan test --filter=GpsApiTest`
Expected: PASS (5 test). Lalu `php artisan test` seluruhnya hijau.

- [ ] **Step 5: Commit**

```bash
git add -A
git commit -m "feat: API POST /api/gps/posisi dengan token perangkat dan rate limit

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 9: Login & daftar mitra (guard `partner`)

**Files:**
- Modify: `config/auth.php`
- Create: `app/Http/Controllers/Mitra/MitraController.php`, `app/Http/Controllers/Mitra/AuthController.php`, `app/Http/Requests/Mitra/RegisterPartnerRequest.php`
- Create: `resources/views/mitra/auth/login.blade.php`, `resources/views/mitra/auth/register.blade.php`
- Modify: `routes/web.php` (ganti seluruh isi; route yang controllernya belum ada ditambahkan di task berikutnya)
- Test: `tests/Feature/MitraAuthTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/MitraAuthTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Partner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_mitra_login(): void
    {
        $this->get('/mitra')->assertRedirect(route('mitra.login'));
    }

    public function test_partner_can_log_in_with_partner_guard(): void
    {
        $partner = Partner::factory()->create(['email' => 'mitra@rodalokal.test']);

        $this->post('/mitra/login', ['email' => 'mitra@rodalokal.test', 'password' => 'password'])
            ->assertRedirect(route('mitra.dashboard'));

        $this->assertAuthenticatedAs($partner, 'partner');
        $this->assertGuest('web');
    }

    public function test_wrong_password_shows_indonesian_error(): void
    {
        Partner::factory()->create(['email' => 'mitra@rodalokal.test']);

        $this->post('/mitra/login', ['email' => 'mitra@rodalokal.test', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
    }

    public function test_register_creates_partner_at_city_center(): void
    {
        $city = City::factory()->create();

        $this->post('/mitra/register', [
            'name' => 'Rental Baru', 'email' => 'baru@rodalokal.test', 'phone' => '081200001111',
            'address' => 'Jl. Magelang Km 5', 'area' => 'Mlati, Sleman', 'city_id' => $city->id,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('mitra.dashboard'));

        $partner = Partner::where('email', 'baru@rodalokal.test')->firstOrFail();
        $this->assertSame($city->center_lat, $partner->lat);
        $this->assertSame((int) now()->year, $partner->since_year);
        $this->assertAuthenticatedAs($partner, 'partner');
    }

    public function test_logout(): void
    {
        $partner = Partner::factory()->create();

        $this->actingAs($partner, 'partner')->post('/mitra/logout')->assertRedirect(route('mitra.login'));
        $this->assertGuest('partner');
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=MitraAuthTest`
Expected: FAIL, `Route [mitra.login] not defined.`

- [ ] **Step 3: Tambah guard dan provider**

Di `config/auth.php`, ubah blok `guards` dan `providers` menjadi:

```php
    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
        'partner' => [
            'driver' => 'session',
            'provider' => 'partners',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', App\Models\User::class),
        ],
        'partners' => [
            'driver' => 'eloquent',
            'model' => App\Models\Partner::class,
        ],
    ],
```

- [ ] **Step 4: Controller, request, view, dan route**

`app/Http/Controllers/Mitra/MitraController.php`:

```php
<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use Illuminate\Support\Facades\Auth;

abstract class MitraController extends Controller
{
    protected function partner(): Partner
    {
        return Auth::guard('partner')->user();
    }

    /** 403 bila data bukan milik mitra yang login. */
    protected function ensureOwns(int $partnerId): void
    {
        abort_unless($partnerId === $this->partner()->id, 403);
    }
}
```

`app/Http/Requests/Mitra/RegisterPartnerRequest.php`:

```php
<?php

namespace App\Http\Requests\Mitra;

use Illuminate\Foundation\Http\FormRequest;

class RegisterPartnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama rental'];
    }
}
```

`app/Http/Controllers/Mitra/AuthController.php`:

```php
<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mitra\RegisterPartnerRequest;
use App\Models\City;
use App\Models\Partner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('mitra.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('partner')->attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('mitra.dashboard'));
    }

    public function showRegister(): View
    {
        return view('mitra.auth.register', ['cities' => City::orderBy('id')->get()]);
    }

    public function register(RegisterPartnerRequest $request): RedirectResponse
    {
        $city = City::findOrFail($request->integer('city_id'));

        $partner = Partner::create([
            ...$request->validated(),
            'lat' => $city->center_lat,
            'lng' => $city->center_lng,
            'since_year' => now()->year,
        ]);

        Auth::guard('partner')->login($partner);
        $request->session()->regenerate();

        return redirect()->route('mitra.dashboard')->with('success', 'Selamat bergabung! Tambahkan kendaraan pertamamu di menu Armada.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('partner')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('mitra.login');
    }
}
```

`resources/views/mitra/auth/login.blade.php` (memakai layout `guest` dari Breeze):

```blade
<x-guest-layout>
    <h1 class="mb-1 text-xl font-bold">Masuk sebagai mitra rental</h1>
    <p class="mb-5 text-sm text-gray-600">Kelola pesanan, armada, dan pelacakan kendaraanmu.</p>

    <form method="POST" action="{{ route('mitra.login') }}" class="grid gap-4">
        @csrf
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="current-password" />
        </div>
        <label for="remember" class="inline-flex items-center gap-2 text-sm text-gray-600">
            <input id="remember" type="checkbox" name="remember" class="rounded border-gray-300 text-brand focus:ring-brand"> Ingat saya
        </label>
        <div class="flex items-center justify-between gap-3">
            <a class="text-sm text-gray-600 underline" href="{{ route('mitra.register') }}">Belum jadi mitra? Daftar</a>
            <x-primary-button>Masuk</x-primary-button>
        </div>
    </form>
</x-guest-layout>
```

`resources/views/mitra/auth/register.blade.php`:

```blade
<x-guest-layout>
    <h1 class="mb-1 text-xl font-bold">Daftar mitra rental</h1>
    <p class="mb-5 text-sm text-gray-600">Komisi 12% dari nilai sewa, hanya saat ada pesanan.</p>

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
        <div>
            <x-input-label for="city_id" value="Kota" />
            <select id="city_id" name="city_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand" required>
                @foreach ($cities as $city)
                    <option value="{{ $city->id }}" @selected(old('city_id') == $city->id)>{{ $city->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('city_id')" class="mt-2" />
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
```

`routes/web.php` (ganti seluruh isi; route pelanggan dan mitra lain ditambahkan di task berikutnya):

```php
<?php

use App\Http\Controllers\Mitra\AuthController as MitraAuthController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'))->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('home'))->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('mitra')->name('mitra.')->group(function () {
    Route::middleware('guest:partner')->group(function () {
        Route::get('/login', [MitraAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [MitraAuthController::class, 'login']);
        Route::get('/register', [MitraAuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [MitraAuthController::class, 'register']);
    });

    Route::middleware('auth:partner')->group(function () {
        Route::post('/logout', [MitraAuthController::class, 'logout'])->name('logout');
        Route::get('/', fn () => 'Dashboard mitra')->name('dashboard');
    });
});

require __DIR__.'/auth.php';
```

Breeze sudah membuat view `welcome.blade.php`, jadi route `home` sementara memakainya. Route `/mitra` sementara mengembalikan teks; Task 16 menggantinya dengan controller.

- [ ] **Step 5: Jalankan test, pastikan lolos**

Run: `php artisan test`
Expected: `MitraAuthTest` 5 test PASS, dan semua test Breeze tetap PASS. Test Breeze `/dashboard` mengharapkan redirect ke `route('dashboard')` setelah login, dan route `dashboard` masih ada.

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "feat: guard partner, login/daftar/logout mitra

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

Lanjut ke `2026-11-26-rodalokal-tahap1-bagian-2.md` (Task 10–15).
