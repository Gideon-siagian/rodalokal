# Rodalokal Tahap 1: Rencana Implementasi, Bagian 3 (Task 16–22)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

Lanjutan dari `2026-11-26-rodalokal-tahap1-bagian-2.md`. Aturan umum di file pertama tetap berlaku.

---

### Task 16: Dashboard mitra (pesanan masuk, statistik, pencairan) + route final

**Files:**
- Create: `app/Http/Controllers/Mitra/DashboardController.php`, `app/Http/Controllers/Mitra/BookingController.php`
- Create: `resources/views/mitra/dashboard.blade.php`, `resources/views/mitra/partials/order-card.blade.php`
- Modify: `routes/web.php` (ganti seluruh isi dengan versi final; semua route "SEMENTARA" hilang)
- Test: `tests/Feature/MitraDashboardTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/MitraDashboardTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Partner;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_pending_order_and_monthly_stats(): void
    {
        $partner = Partner::factory()->create();
        $vehicle = Vehicle::factory()->for($partner)->create();
        Booking::factory()->for($vehicle)->for(User::factory()->kycVerified()->create(['name' => 'Rina Anggraini']))->create();
        Booking::factory()->for($vehicle)->completed()->create();

        $this->actingAs($partner, 'partner')->get('/mitra')
            ->assertOk()
            ->assertSee('Rina Anggraini')
            ->assertSee('Jawab dalam')
            ->assertSee('Kamu terima Rp224.400')
            ->assertSee('Rp255.000')
            ->assertSee('Dicairkan');
    }

    public function test_accept_and_reject(): void
    {
        $partner = Partner::factory()->create();
        $vehicle = Vehicle::factory()->for($partner)->create();
        $toAccept = Booking::factory()->for($vehicle)->create();
        $toReject = Booking::factory()->for($vehicle)->create(['start_date' => today()->addDays(10), 'end_date' => today()->addDays(12)]);

        $this->actingAs($partner, 'partner')
            ->post("/mitra/pesanan/{$toAccept->id}/terima")
            ->assertRedirect('/mitra')
            ->assertSessionHas('success');
        $this->post("/mitra/pesanan/{$toReject->id}/tolak");

        $this->assertSame(BookingStatus::Dikonfirmasi, $toAccept->fresh()->status);
        $this->assertSame(BookingStatus::Ditolak, $toReject->fresh()->status);
        $this->assertSame(100, $toReject->fresh()->refund_percent);
    }

    public function test_late_accept_shows_error(): void
    {
        $booking = Booking::factory()->create(['confirm_deadline' => now()->subMinute()]);

        $this->actingAs($booking->partner, 'partner')
            ->post("/mitra/pesanan/{$booking->id}/terima")
            ->assertSessionHas('error');
    }

    public function test_cannot_touch_other_partners_booking(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs(Partner::factory()->create(), 'partner')
            ->post("/mitra/pesanan/{$booking->id}/terima")
            ->assertForbidden();
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=MitraDashboardTest`
Expected: FAIL (`/mitra` masih mengembalikan teks sementara; route `/mitra/pesanan/...` belum ada).

- [ ] **Step 3: Route final**

`routes/web.php` (ganti seluruh isi). Beberapa controller mitra baru dibuat di Task 17–19. Route yang menunjuk ke sana belum dipanggil test sampai task-nya dikerjakan.

```php
<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\KycFileController;
use App\Http\Controllers\Mitra\AlertController as MitraAlertController;
use App\Http\Controllers\Mitra\AuthController as MitraAuthController;
use App\Http\Controllers\Mitra\BookingController as MitraBookingController;
use App\Http\Controllers\Mitra\ChatController as MitraChatController;
use App\Http\Controllers\Mitra\DashboardController as MitraDashboardController;
use App\Http\Controllers\Mitra\TrackingController as MitraTrackingController;
use App\Http\Controllers\Mitra\VehicleController as MitraVehicleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

// Pelanggan & tamu
Route::get('/', [SearchController::class, 'home'])->name('home');
Route::get('/cari', [SearchController::class, 'go'])->name('search.go');
Route::get('/sewa/{city:slug}', [SearchController::class, 'index'])->name('search');
Route::get('/kendaraan/{vehicle}', [VehicleController::class, 'show'])->name('vehicles.show');
Route::get('/bandingkan', [CompareController::class, 'index'])->name('compare.index');
Route::post('/bandingkan/{vehicle}', [CompareController::class, 'store'])->name('compare.add');
Route::delete('/bandingkan/{vehicle}', [CompareController::class, 'destroy'])->name('compare.remove');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('bookings.index'))->name('dashboard');
    Route::post('/kendaraan/{vehicle}/chat', [ChatController::class, 'store'])->name('chat.store');
    Route::get('/pesan/{vehicle}', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/pesan/{vehicle}', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/pesanan', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/pesanan/{booking:code}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/pesanan/{booking:code}/{aksi}', [BookingController::class, 'action'])
        ->whereIn('aksi', ['batal', 'serah-terima', 'kembali', 'nilai'])
        ->name('bookings.action');
    Route::get('/kyc/{user}/{jenis}', KycFileController::class)->whereIn('jenis', ['ktp', 'selfie'])->name('kyc.file');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Mitra rental
Route::prefix('mitra')->name('mitra.')->group(function () {
    Route::middleware('guest:partner')->group(function () {
        Route::get('/login', [MitraAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [MitraAuthController::class, 'login']);
        Route::get('/register', [MitraAuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [MitraAuthController::class, 'register']);
    });

    Route::middleware('auth:partner')->group(function () {
        Route::post('/logout', [MitraAuthController::class, 'logout'])->name('logout');
        Route::get('/', [MitraDashboardController::class, 'index'])->name('dashboard');
        Route::post('/pesanan/{booking}/{aksi}', [MitraBookingController::class, 'update'])->whereIn('aksi', ['terima', 'tolak'])->name('bookings.update');

        Route::get('/armada', [MitraVehicleController::class, 'index'])->name('vehicles.index');
        Route::get('/armada/baru', [MitraVehicleController::class, 'create'])->name('vehicles.create');
        Route::post('/armada', [MitraVehicleController::class, 'store'])->name('vehicles.store');
        Route::get('/armada/{vehicle}/ubah', [MitraVehicleController::class, 'edit'])->name('vehicles.edit');
        Route::put('/armada/{vehicle}', [MitraVehicleController::class, 'update'])->name('vehicles.update');
        Route::patch('/armada/{vehicle}/tersedia', [MitraVehicleController::class, 'toggle'])->name('vehicles.toggle');
        Route::post('/armada/{vehicle}/gps', [MitraVehicleController::class, 'issueGpsToken'])->name('vehicles.gps');

        Route::get('/chat', [MitraChatController::class, 'index'])->name('chat.index');
        Route::post('/chat/{vehicle}/{user}', [MitraChatController::class, 'store'])->name('chat.store');

        Route::get('/lacak', [MitraTrackingController::class, 'index'])->name('tracking.index');
        Route::get('/lacak/data', [MitraTrackingController::class, 'data'])->name('tracking.data');
        Route::post('/peringatan/{alert}/{aksi}', [MitraAlertController::class, 'update'])->whereIn('aksi', ['hubungi', 'kunci', 'aman'])->name('alerts.update');
    });
});

require __DIR__.'/auth.php';
```

Pastikan tidak ada lagi kata `SEMENTARA` di file ini: `grep -c SEMENTARA routes/web.php` harus mencetak `0`.

- [ ] **Step 4: Controller**

`app/Http/Controllers/Mitra/DashboardController.php`:

```php
<?php

namespace App\Http\Controllers\Mitra;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Partner;
use Illuminate\View\View;

class DashboardController extends MitraController
{
    public function index(): View
    {
        $partner = $this->partner();
        $bookings = $partner->bookings()->with(['vehicle', 'user'])->latest()->get();

        $pending = $bookings->where('status', BookingStatus::MenungguKonfirmasi)->sortBy('confirm_deadline');
        $running = $bookings->whereIn('status', [BookingStatus::Dikonfirmasi, BookingStatus::Berjalan]);
        $history = $bookings->whereIn('status', [BookingStatus::Dikonfirmasi, BookingStatus::Berjalan, BookingStatus::Selesai]);
        $thisMonth = $history->filter(fn (Booking $b) => $b->created_at->isCurrentMonth());

        $decided = $bookings->whereIn('status', [BookingStatus::Dikonfirmasi, BookingStatus::Berjalan, BookingStatus::Selesai, BookingStatus::Ditolak, BookingStatus::Kedaluwarsa]);
        $accepted = $decided->whereIn('status', [BookingStatus::Dikonfirmasi, BookingStatus::Berjalan, BookingStatus::Selesai])->count();

        return view('mitra.dashboard', [
            'partner' => $partner,
            'pending' => $pending,
            'running' => $running,
            'history' => $history,
            'stats' => [
                'count' => $thisMonth->count(),
                'gmv' => $thisMonth->sum(fn (Booking $b) => $b->subtotal + $b->delivery_fee),
                'net' => $thisMonth->sum('partner_payout'),
                'rating' => Partner::query()->withRatingStats()->find($partner->id)->ratingLabel(),
                'acceptance' => $decided->count() ? round($accepted / $decided->count() * 100).'%' : '–',
            ],
        ]);
    }
}
```

`app/Http/Controllers/Mitra/BookingController.php`:

```php
<?php

namespace App\Http\Controllers\Mitra;

use App\Exceptions\InvalidBookingTransition;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;

class BookingController extends MitraController
{
    public function update(Booking $booking, string $aksi, BookingService $service): RedirectResponse
    {
        $this->ensureOwns($booking->partner_id);

        try {
            $aksi === 'terima' ? $service->accept($booking) : $service->reject($booking);
        } catch (InvalidBookingTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('mitra.dashboard')->with('success', $aksi === 'terima'
            ? 'Pesanan diterima. Kontak dan alamatmu kini terlihat oleh penyewa.'
            : 'Pesanan ditolak. Penyewa mendapat uang kembali 100%.');
    }
}
```

- [ ] **Step 5: View**

`resources/views/mitra/partials/order-card.blade.php`:

```blade
@use('App\Enums\BookingStatus')
<div @class([
    'grid gap-2 rounded-2xl border border-line bg-white p-4 shadow-soft',
    'border-l-4 border-l-accent' => $booking->status === BookingStatus::MenungguKonfirmasi,
])>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <b>{{ $booking->vehicle->model }} <span class="plate">{{ $booking->vehicle->maskedPlate() }}</span></b>
        @if ($booking->status === BookingStatus::MenungguKonfirmasi)
            <span class="chip chip-warn">Jawab dalam {{ $booking->minutesLeftToConfirm() }} menit</span>
        @elseif ($booking->status === BookingStatus::Dikonfirmasi)
            <span class="chip chip-brand">Siap diambil</span>
        @else
            <x-status-chip :status="$booking->status" />
        @endif
    </div>
    <p class="text-sm">{{ $booking->user->name }} <span class="chip chip-ok">KTP terverifikasi</span> <span class="text-muted">· {{ $booking->code }}</span></p>
    <p class="text-sm text-muted">
        {{ $booking->start_date->translatedFormat('D, j M') }} – {{ $booking->end_date->translatedFormat('D, j M') }} · {{ $booking->days }} hari ·
        {{ $booking->deliver ? 'Diantar ke '.$booking->delivery_address : 'Ambil di lokasi' }}
    </p>
    @if ($booking->note)
        <p class="text-sm">Catatan: {{ $booking->note }}</p>
    @endif
    <p class="text-sm tabular-nums">
        Nilai sewa {{ rupiah($booking->subtotal + $booking->delivery_fee) }} · Komisi 12% −{{ rupiah($booking->commission_amount) }} ·
        <b>Kamu terima {{ rupiah($booking->partner_payout) }}</b>
    </p>
    @if ($booking->status === BookingStatus::MenungguKonfirmasi)
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'terima']) }}">@csrf<button class="btn btn-sm">Terima pesanan</button></form>
            <form method="POST" action="{{ route('mitra.bookings.update', [$booking, 'tolak']) }}" onsubmit="return confirm('Tolak pesanan ini? Penyewa mendapat uang kembali 100%.')">@csrf<button class="btn-danger btn-sm">Tolak</button></form>
        </div>
    @elseif ($booking->status === BookingStatus::Berjalan)
        <a class="btn-ghost btn-sm w-fit" href="{{ route('mitra.tracking.index') }}"><x-icon name="gps" /> Lacak di peta</a>
    @endif
</div>
```

`resources/views/mitra/dashboard.blade.php`:

```blade
<x-mitra-layout title="Pesanan">
    <div class="mb-5 grid gap-1">
        <span class="text-sm text-muted">Dashboard mitra</span>
        <h1 class="text-2xl">{{ $partner->name }}</h1>
        <p class="text-sm text-muted">{{ $partner->area }} · mitra sejak {{ $partner->since_year }} · komisi platform 12% dari nilai sewa</p>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            'Pesanan bulan ini' => $stats['count'],
            'Nilai sewa (GMV)' => rupiah($stats['gmv']),
            'Pendapatan bersih' => rupiah($stats['net']),
            'Rating · tingkat terima' => $stats['rating'].' · '.$stats['acceptance'],
        ] as $label => $value)
            <div class="panel grid gap-0.5 p-4">
                <span class="text-xs font-medium text-muted">{{ $label }}</span>
                <span class="text-xl font-bold tabular-nums">{{ $value }}</span>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1.2fr_1fr]">
        <section class="grid content-start gap-3">
            <h2 class="text-lg">Pesanan masuk <span class="font-medium text-muted">({{ $pending->count() }})</span></h2>
            @forelse ($pending as $booking)
                @include('mitra.partials.order-card', ['booking' => $booking])
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-muted">
                    Tidak ada pesanan yang menunggu. Pesanan baru muncul di sini dan harus dijawab dalam 60 menit.
                </div>
            @endforelse

            <h2 class="mt-3 text-lg">Sedang berjalan</h2>
            @forelse ($running as $booking)
                @include('mitra.partials.order-card', ['booking' => $booking])
            @empty
                <p class="text-sm text-muted">Belum ada sewa yang berjalan.</p>
            @endforelse
        </section>

        <section class="grid content-start gap-3">
            <h2 class="text-lg">Riwayat &amp; pencairan</h2>
            <div class="overflow-x-auto rounded-2xl border border-line bg-white shadow-soft">
                <table class="w-full text-sm tabular-nums">
                    <thead class="text-left text-xs text-muted">
                        <tr class="[&_th]:px-3 [&_th]:py-2.5">
                            <th>Kode</th><th>Unit</th><th class="text-right">Nilai sewa</th><th class="text-right">Komisi</th><th class="text-right">Diterima</th><th>Status</th>
                        </tr>
                    </thead>
                    <tbody class="[&_td]:whitespace-nowrap [&_td]:border-t [&_td]:border-line [&_td]:px-3 [&_td]:py-2.5">
                        @forelse ($history as $booking)
                            <tr>
                                <td>{{ $booking->code }}</td>
                                <td>{{ $booking->vehicle->model }}</td>
                                <td class="text-right">{{ rupiah($booking->subtotal + $booking->delivery_fee) }}</td>
                                <td class="text-right">−{{ rupiah($booking->commission_amount) }}</td>
                                <td class="text-right font-semibold">{{ rupiah($booking->partner_payout) }}</td>
                                <td>
                                    @if ($booking->payout_status === 'released')
                                        <span class="chip chip-ok">Dicairkan</span>
                                    @else
                                        <span class="chip chip-warn">Ditahan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">Belum ada transaksi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-muted">Biaya layanan pelanggan (Rp5.000 motor / Rp15.000 mobil) masuk ke platform dan tidak mengurangi pendapatanmu. Dana dicairkan 1×24 jam setelah sewa selesai.</p>
        </section>
    </div>
</x-mitra-layout>
```

- [ ] **Step 6: Jalankan test, pastikan lolos**

Run: `php artisan test --filter="MitraDashboardTest|MitraAuthTest"`
Expected: PASS (4 + 5 test). Lalu `php artisan test` seluruhnya hijau.

- [ ] **Step 7: Commit**

```bash
git add -A
git commit -m "feat: dashboard mitra (pesanan masuk, terima/tolak, statistik, pencairan) dan route final

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 17: Armada mitra (tambah/ubah, saklar tersedia, token GPS)

**Files:**
- Create: `app/Http/Requests/Mitra/VehicleRequest.php`, `app/Http/Controllers/Mitra/VehicleController.php`
- Create: `resources/views/mitra/fleet/index.blade.php`, `resources/views/mitra/fleet/form.blade.php`
- Test: `tests/Feature/MitraFleetTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/MitraFleetTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraFleetTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $override = []): array
    {
        return array_merge([
            'type' => 'motor', 'model' => 'Honda Genio', 'year' => 2024, 'transmission' => 'Matic',
            'capacity_label' => '2 orang', 'price_per_day' => 70000, 'deposit' => '',
            'delivery_mode' => 'gratis', 'delivery_fee' => '', 'plate' => 'ab  1234 cd', 'features' => '2 helm, Jas hujan',
        ], $override);
    }

    public function test_add_vehicle(): void
    {
        $partner = Partner::factory()->create();

        $this->actingAs($partner, 'partner')->post('/mitra/armada', $this->form())->assertRedirect('/mitra/armada');

        $vehicle = Vehicle::firstOrFail();
        $this->assertSame($partner->id, $vehicle->partner_id);
        $this->assertSame($partner->city_id, $vehicle->city_id);
        $this->assertSame(0, $vehicle->delivery_fee);
        $this->assertSame(0, $vehicle->deposit);
        $this->assertSame('AB 1234 CD', $vehicle->plate);
        $this->assertSame(['2 helm', 'Jas hujan'], $vehicle->features);
        $this->assertFalse($vehicle->with_driver);
    }

    public function test_paid_delivery_needs_fee_and_plate_must_be_valid(): void
    {
        $this->actingAs(Partner::factory()->create(), 'partner')
            ->post('/mitra/armada', $this->form(['delivery_mode' => 'bayar', 'plate' => 'ABC']))
            ->assertSessionHasErrors(['delivery_fee', 'plate']);
    }

    public function test_update_and_toggle_own_vehicle(): void
    {
        $vehicle = Vehicle::factory()->create();
        $this->actingAs($vehicle->partner, 'partner');

        $this->put("/mitra/armada/{$vehicle->id}", $this->form(['price_per_day' => 99000, 'delivery_mode' => 'tidak']))->assertRedirect('/mitra/armada');
        $this->assertSame(99000, $vehicle->fresh()->price_per_day);
        $this->assertNull($vehicle->fresh()->delivery_fee);

        $this->patch("/mitra/armada/{$vehicle->id}/tersedia");
        $this->assertFalse($vehicle->fresh()->is_available);
    }

    public function test_other_partner_cannot_edit(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->actingAs(Partner::factory()->create(), 'partner')->get("/mitra/armada/{$vehicle->id}/ubah")->assertForbidden();
    }

    public function test_issue_gps_token_is_shown_once_and_stored_hashed(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->actingAs($vehicle->partner, 'partner')
            ->post("/mitra/armada/{$vehicle->id}/gps", ['gps_device_id' => 'GT06-9999'])
            ->assertRedirect('/mitra/armada')
            ->assertSessionHas('gps_token');

        $token = session('gps_token')['token'];
        $this->assertSame(hash('sha256', $token), $vehicle->fresh()->gps_device_token);
        $this->assertSame('GT06-9999', $vehicle->fresh()->gps_device_id);

        $this->get('/mitra/armada')->assertSee('GT06-9999');
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=MitraFleetTest`
Expected: FAIL, `Target class [App\Http\Controllers\Mitra\VehicleController] does not exist.`

- [ ] **Step 3: Request dan controller**

`app/Http/Requests/Mitra/VehicleRequest.php`:

```php
<?php

namespace App\Http\Requests\Mitra;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'plate' => strtoupper(preg_replace('/\s+/', ' ', trim((string) $this->input('plate')))),
        ]);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['motor', 'mobil'])],
            'model' => ['required', 'string', 'max:100'],
            'year' => ['required', 'integer', 'between:2000,'.(now()->year + 1)],
            'transmission' => ['required', Rule::in(['Matic', 'Manual'])],
            'capacity_label' => ['required', 'string', 'max:30'],
            'price_per_day' => ['required', 'integer', 'min:10000', 'max:10000000'],
            'deposit' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'delivery_mode' => ['required', Rule::in(['tidak', 'gratis', 'bayar'])],
            'delivery_fee' => ['nullable', 'required_if:delivery_mode,bayar', 'integer', 'min:1000', 'max:1000000'],
            'with_driver' => ['nullable', 'boolean'],
            'plate' => ['required', 'string', 'max:15', 'regex:/^[A-Z]{1,2} \d{1,4} [A-Z]{1,3}$/'],
            'features' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'plate.regex' => 'Format plat seperti AB 1234 CD.',
            'delivery_fee.required_if' => 'Isi biaya antar, atau pilih "Gratis" / "Tidak antar".',
        ];
    }

    /** Atribut siap simpan ke model Vehicle. */
    public function toAttributes(): array
    {
        $data = $this->validated();

        return [
            'type' => $data['type'],
            'model' => $data['model'],
            'year' => (int) $data['year'],
            'transmission' => $data['transmission'],
            'capacity_label' => $data['capacity_label'],
            'price_per_day' => (int) $data['price_per_day'],
            'deposit' => (int) ($data['deposit'] ?? 0),
            'delivery_fee' => match ($data['delivery_mode']) {
                'tidak' => null,
                'gratis' => 0,
                'bayar' => (int) $data['delivery_fee'],
            },
            'with_driver' => $data['type'] === 'mobil' && (bool) ($data['with_driver'] ?? false),
            'plate' => $data['plate'],
            'features' => array_values(array_filter(array_map('trim', explode(',', $data['features'] ?? '')))),
        ];
    }
}
```

`app/Http/Controllers/Mitra/VehicleController.php`:

```php
<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Requests\Mitra\VehicleRequest;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VehicleController extends MitraController
{
    public function index(): View
    {
        return view('mitra.fleet.index', [
            'vehicles' => $this->partner()->vehicles()->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('mitra.fleet.form', ['vehicle' => new Vehicle([
            'type' => 'motor', 'transmission' => 'Matic', 'capacity_label' => '2 orang',
            'deposit' => 0, 'delivery_fee' => 0, 'year' => now()->year, 'features' => ['2 helm'],
        ])]);
    }

    public function store(VehicleRequest $request): RedirectResponse
    {
        $partner = $this->partner();
        $partner->vehicles()->create([...$request->toAttributes(), 'city_id' => $partner->city_id]);

        return redirect()->route('mitra.vehicles.index')->with('success', 'Kendaraan ditambahkan dan langsung tampil di pencarian.');
    }

    public function edit(Vehicle $vehicle): View
    {
        $this->ensureOwns($vehicle->partner_id);

        return view('mitra.fleet.form', ['vehicle' => $vehicle]);
    }

    public function update(VehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $this->ensureOwns($vehicle->partner_id);
        $vehicle->update($request->toAttributes());

        return redirect()->route('mitra.vehicles.index')->with('success', 'Perubahan disimpan.');
    }

    public function toggle(Vehicle $vehicle): RedirectResponse
    {
        $this->ensureOwns($vehicle->partner_id);
        $vehicle->update(['is_available' => ! $vehicle->is_available]);

        return back()->with('success', $vehicle->is_available ? 'Kendaraan ditandai tersedia.' : 'Kendaraan ditandai tidak tersedia.');
    }

    public function issueGpsToken(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $this->ensureOwns($vehicle->partner_id);
        $data = $request->validate([
            'gps_device_id' => ['required', 'string', 'max:50', Rule::unique('vehicles', 'gps_device_id')->ignore($vehicle->id)],
        ]);

        $token = $vehicle->issueGpsToken($data['gps_device_id']);

        return redirect()->route('mitra.vehicles.index')
            ->with('gps_token', ['vehicle' => $vehicle->model.' '.$vehicle->maskedPlate(), 'token' => $token])
            ->with('success', 'Token perangkat dibuat. Salin sekarang, token tidak akan ditampilkan lagi.');
    }
}
```

- [ ] **Step 4: View**

`resources/views/mitra/fleet/index.blade.php`:

```blade
<x-mitra-layout title="Armada">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl">Armada</h1>
            <p class="text-sm text-muted">Kendaraan yang tersedia langsung tampil di pencarian pelanggan.</p>
        </div>
        <a class="btn" href="{{ route('mitra.vehicles.create') }}">+ Tambah kendaraan</a>
    </div>

    @if (session('gps_token'))
        <div class="mb-5 grid gap-2 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm" x-data="{ copied: false }">
            <b>Token perangkat untuk {{ session('gps_token')['vehicle'] }}</b>
            <code class="break-all rounded-lg bg-white px-3 py-2 font-mono">{{ session('gps_token')['token'] }}</code>
            <span>Masukkan token ini di pengaturan alat GPS atau server Traccar sebagai header <code>X-Device-Token</code> untuk <code>POST {{ url('/api/gps/posisi') }}</code>. Token tidak akan ditampilkan lagi.</span>
            <button type="button" class="btn-ghost btn-sm w-fit" @click="navigator.clipboard.writeText(@js(session('gps_token')['token'])).then(() => copied = true)" x-text="copied ? 'Tersalin' : 'Salin token'">Salin token</button>
        </div>
    @endif

    <div class="grid gap-3">
        @forelse ($vehicles as $vehicle)
            <div class="grid gap-3 rounded-2xl border border-line bg-white p-4 shadow-soft md:grid-cols-[1fr_auto] md:items-center">
                <div class="flex items-center gap-3">
                    <div class="grid aspect-[4/3] w-20 shrink-0 place-items-center rounded-xl bg-brand-soft/60 text-brand"><x-vehicle-icon :vehicle="$vehicle" class="w-3/4" /></div>
                    <div class="min-w-0">
                        <b>{{ $vehicle->model }}</b> <span class="text-sm text-muted">{{ $vehicle->year }}</span> <span class="plate">{{ $vehicle->plate }}</span>
                        <div class="text-sm text-muted">{{ $vehicle->rentLabel() }} · {{ rupiah($vehicle->price_per_day) }}/hari · antar: {{ $vehicle->deliveryLabel() }}</div>
                        <div class="text-sm">
                            @if ($vehicle->gps_device_id)
                                <span class="inline-flex items-center gap-1 text-emerald-700"><x-icon name="gps" /> GPS: {{ $vehicle->gps_device_id }}</span>
                            @else
                                <span class="text-amber-700">Belum ada perangkat GPS</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('mitra.vehicles.toggle', $vehicle) }}">
                        @csrf @method('PATCH')
                        <button class="{{ $vehicle->is_available ? 'chip chip-ok' : 'chip chip-bad' }}" title="Ubah ketersediaan">{{ $vehicle->is_available ? 'Tersedia' : 'Tidak tersedia' }}</button>
                    </form>
                    <a class="btn-ghost btn-sm" href="{{ route('mitra.vehicles.edit', $vehicle) }}">Ubah</a>
                    <form method="POST" action="{{ route('mitra.vehicles.gps', $vehicle) }}" class="flex items-center gap-1.5">
                        @csrf
                        <input name="gps_device_id" class="input w-36 py-1.5 text-xs" placeholder="ID perangkat GPS" value="{{ $vehicle->gps_device_id }}" required aria-label="ID perangkat GPS {{ $vehicle->model }}">
                        <button class="btn-ghost btn-sm">{{ $vehicle->gps_device_id ? 'Buat token baru' : 'Pasang GPS' }}</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-muted">Belum ada kendaraan. Tambahkan kendaraan pertamamu.</div>
        @endforelse
        <x-input-error :messages="$errors->get('gps_device_id')" />
    </div>
</x-mitra-layout>
```

`resources/views/mitra/fleet/form.blade.php`:

```blade
@php
    $editing = $vehicle->exists;
    $deliveryMode = old('delivery_mode', $vehicle->delivery_fee === null ? 'tidak' : ($vehicle->delivery_fee === 0 ? 'gratis' : 'bayar'));
@endphp
<x-mitra-layout :title="$editing ? 'Ubah kendaraan' : 'Tambah kendaraan'">
    <a href="{{ route('mitra.vehicles.index') }}" class="link text-sm">← Armada</a>
    <h1 class="mb-5 mt-2 text-2xl">{{ $editing ? 'Ubah '.$vehicle->model : 'Tambah kendaraan' }}</h1>

    <form method="POST" action="{{ $editing ? route('mitra.vehicles.update', $vehicle) : route('mitra.vehicles.store') }}"
        class="panel grid max-w-3xl gap-4 sm:grid-cols-2"
        x-data="{ type: @js(old('type', $vehicle->type)), delivery: @js($deliveryMode) }">
        @csrf
        @if ($editing) @method('PUT') @endif

        <fieldset class="sm:col-span-2">
            <legend class="field-label">Jenis kendaraan</legend>
            <div class="flex gap-2">
                @foreach (['motor' => 'Motor', 'mobil' => 'Mobil'] as $value => $label)
                    <label class="tog cursor-pointer has-[:checked]:border-brand has-[:checked]:bg-brand-soft has-[:checked]:text-brand">
                        <input type="radio" name="type" value="{{ $value }}" x-model="type" class="sr-only"> {{ $label }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <label><span class="field-label">Model</span><input name="model" class="input" value="{{ old('model', $vehicle->model) }}" placeholder="Honda Vario 125" required><x-input-error :messages="$errors->get('model')" class="mt-1" /></label>
        <label><span class="field-label">Tahun</span><input name="year" type="number" class="input" value="{{ old('year', $vehicle->year) }}" required><x-input-error :messages="$errors->get('year')" class="mt-1" /></label>
        <label><span class="field-label">Transmisi</span>
            <select name="transmission" class="input">
                @foreach (['Matic', 'Manual'] as $t)<option @selected(old('transmission', $vehicle->transmission) === $t)>{{ $t }}</option>@endforeach
            </select>
        </label>
        <label><span class="field-label">Kapasitas</span><input name="capacity_label" class="input" value="{{ old('capacity_label', $vehicle->capacity_label) }}" placeholder="2 orang / 7 kursi" required><x-input-error :messages="$errors->get('capacity_label')" class="mt-1" /></label>
        <label><span class="field-label">Plat nomor</span><input name="plate" class="input uppercase" value="{{ old('plate', $vehicle->plate) }}" placeholder="AB 1234 CD" required><x-input-error :messages="$errors->get('plate')" class="mt-1" /></label>
        <label><span class="field-label">Harga per hari (Rp)</span><input name="price_per_day" type="number" min="10000" step="1000" class="input" value="{{ old('price_per_day', $vehicle->price_per_day) }}" required><x-input-error :messages="$errors->get('price_per_day')" class="mt-1" /></label>
        <label><span class="field-label">Deposit (Rp, kosongkan bila tanpa deposit)</span><input name="deposit" type="number" min="0" step="50000" class="input" value="{{ old('deposit', $vehicle->deposit ?: '') }}"><x-input-error :messages="$errors->get('deposit')" class="mt-1" /></label>

        <fieldset class="sm:col-span-2">
            <legend class="field-label">Antar-jemput</legend>
            <div class="flex flex-wrap gap-2">
                @foreach (['tidak' => 'Tidak antar', 'gratis' => 'Gratis', 'bayar' => 'Berbayar'] as $value => $label)
                    <label class="tog cursor-pointer has-[:checked]:border-brand has-[:checked]:bg-brand-soft has-[:checked]:text-brand">
                        <input type="radio" name="delivery_mode" value="{{ $value }}" x-model="delivery" class="sr-only"> {{ $label }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <label x-show="delivery === 'bayar'" x-cloak><span class="field-label">Biaya antar (Rp)</span><input name="delivery_fee" type="number" min="1000" step="1000" class="input" value="{{ old('delivery_fee', $vehicle->delivery_fee ?: '') }}"></label>
        <x-input-error :messages="$errors->get('delivery_fee')" class="sm:col-span-2" />

        <label class="flex items-center gap-2 text-sm sm:col-span-2" x-show="type === 'mobil'" x-cloak>
            <input type="hidden" name="with_driver" value="0">
            <input type="checkbox" name="with_driver" value="1" @checked(old('with_driver', $vehicle->with_driver)) class="rounded border-slate-300 text-brand focus:ring-brand"> Disewakan dengan sopir
        </label>

        <label class="sm:col-span-2"><span class="field-label">Perlengkapan (pisahkan dengan koma)</span><input name="features" class="input" value="{{ old('features', implode(', ', $vehicle->features ?? [])) }}" placeholder="2 helm, Jas hujan, Holder HP"></label>

        <div class="flex gap-2 sm:col-span-2">
            <button class="btn">{{ $editing ? 'Simpan perubahan' : 'Tambah kendaraan' }}</button>
            <a class="btn-ghost" href="{{ route('mitra.vehicles.index') }}">Batal</a>
        </div>
    </form>
</x-mitra-layout>
```

- [ ] **Step 5: Jalankan test, pastikan lolos**

Run: `npm run build && php artisan test --filter=MitraFleetTest`
Expected: PASS (5 test). Lalu `php artisan test` seluruhnya hijau.

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "feat: armada mitra (tambah/ubah, saklar tersedia, token perangkat GPS)

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 18: Chat mitra

**Files:**
- Create: `app/Http/Controllers/Mitra/ChatController.php`, `resources/views/mitra/chat/index.blade.php`
- Test: `tests/Feature/MitraChatTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/MitraChatTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Partner;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\ContactMasker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_partner_sees_thread_and_reply_is_masked(): void
    {
        $vehicle = Vehicle::factory()->create();
        $user = User::factory()->create(['name' => 'Sinta Maharani']);
        Message::post($vehicle, $user, 'user', 'Boleh dibawa ke Gunungkidul?', new ContactMasker);

        $this->actingAs($vehicle->partner, 'partner')->get('/mitra/chat')
            ->assertOk()
            ->assertSee('Sinta Maharani')
            ->assertSee('Boleh dibawa ke Gunungkidul?');

        $this->post("/mitra/chat/{$vehicle->id}/{$user->id}", ['body' => 'Boleh kak, WA saya 0812 3000 4101'])
            ->assertRedirect("/mitra/chat?v={$vehicle->id}&u={$user->id}");

        $reply = Message::latest('id')->first();
        $this->assertSame('partner', $reply->sender);
        $this->assertSame('Boleh kak, •••• saya ••••', $reply->body);
    }

    public function test_other_partner_is_forbidden(): void
    {
        $vehicle = Vehicle::factory()->create();
        $user = User::factory()->create();
        Message::post($vehicle, $user, 'user', 'Halo', new ContactMasker);
        $this->actingAs(Partner::factory()->create(), 'partner');

        $this->get("/mitra/chat?v={$vehicle->id}&u={$user->id}")->assertForbidden();
        $this->post("/mitra/chat/{$vehicle->id}/{$user->id}", ['body' => 'Halo'])->assertForbidden();
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=MitraChatTest`
Expected: FAIL, `Target class [App\Http\Controllers\Mitra\ChatController] does not exist.`

- [ ] **Step 3: Controller**

`app/Http/Controllers/Mitra/ChatController.php`:

```php
<?php

namespace App\Http\Controllers\Mitra;

use App\Models\Message;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\ContactMasker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends MitraController
{
    public function index(Request $request): View
    {
        $vehicleIds = $this->partner()->vehicles()->pluck('id');

        $threads = Message::whereIn('vehicle_id', $vehicleIds)
            ->selectRaw('vehicle_id, user_id, max(created_at) as last_at, count(*) as total')
            ->groupBy('vehicle_id', 'user_id')
            ->orderByDesc('last_at')
            ->get();
        $vehicles = Vehicle::whereIn('id', $threads->pluck('vehicle_id'))->get()->keyBy('id');
        $users = User::whereIn('id', $threads->pluck('user_id'))->get()->keyBy('id');

        $vehicleId = (int) $request->query('v');
        $userId = (int) $request->query('u');
        if (! $vehicleId && $threads->isNotEmpty()) {
            $vehicleId = (int) $threads[0]->vehicle_id;
            $userId = (int) $threads[0]->user_id;
        }

        $current = null;
        $messages = collect();
        if ($vehicleId) {
            abort_unless($vehicleIds->contains($vehicleId), 403);
            $current = ['vehicle' => Vehicle::findOrFail($vehicleId), 'user' => User::findOrFail($userId)];
            $messages = Message::where('vehicle_id', $vehicleId)->where('user_id', $userId)->oldest()->get();
        }

        return view('mitra.chat.index', compact('threads', 'vehicles', 'users', 'current', 'messages'));
    }

    public function store(Request $request, Vehicle $vehicle, User $user, ContactMasker $masker): RedirectResponse
    {
        $this->ensureOwns($vehicle->partner_id);
        $data = $request->validate(['body' => ['required', 'string', 'max:500']]);

        $message = Message::post($vehicle, $user, 'partner', $data['body'], $masker);

        return redirect()->route('mitra.chat.index', ['v' => $vehicle->id, 'u' => $user->id])
            ->with($message->was_masked ? 'info' : 'success', $message->was_masked
                ? 'Nomor dan ajakan di luar platform disensor sampai pesanan dikonfirmasi.'
                : 'Balasan terkirim.');
    }
}
```

- [ ] **Step 4: View**

`resources/views/mitra/chat/index.blade.php`:

```blade
<x-mitra-layout title="Chat">
    <h1 class="mb-5 text-2xl">Chat pelanggan</h1>
    <div class="grid gap-5 lg:grid-cols-[320px_minmax(0,1fr)]">
        <nav class="grid content-start gap-2" aria-label="Daftar percakapan">
            @forelse ($threads as $thread)
                @php
                    $active = $current && $current['vehicle']->id === (int) $thread->vehicle_id && $current['user']->id === (int) $thread->user_id;
                @endphp
                <a href="{{ route('mitra.chat.index', ['v' => $thread->vehicle_id, 'u' => $thread->user_id]) }}" @class([
                    'grid gap-0.5 rounded-xl border p-3 text-sm',
                    'border-brand bg-brand-soft' => $active,
                    'border-line bg-white hover:border-brand' => ! $active,
                ])>
                    <b>{{ $users[$thread->user_id]->name }}</b>
                    <span class="text-muted">{{ $vehicles[$thread->vehicle_id]->model }} · {{ $thread->total }} pesan</span>
                </a>
            @empty
                <p class="text-sm text-muted">Belum ada pertanyaan dari pelanggan.</p>
            @endforelse
        </nav>

        @if ($current)
            <section class="panel grid gap-3">
                <div>
                    <h2 class="text-lg">{{ $current['user']->name }}</h2>
                    <p class="text-sm text-muted">Tentang {{ $current['vehicle']->model }} ({{ $current['vehicle']->maskedPlate() }})</p>
                </div>
                <div class="flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm">
                    <x-icon name="lock" class="mt-0.5 text-amber-700" />
                    <span>Nomor HP dan ajakan transaksi di luar Rodalokal disensor sampai pesanan dikonfirmasi. Transaksi di luar platform tidak mendapat perlindungan dan bisa membuat akunmu dibekukan.</span>
                </div>
                <div class="grid max-h-96 gap-2 overflow-y-auto p-1">
                    @foreach ($messages as $message)
                        <div @class([
                            'max-w-[80%] rounded-2xl px-3 py-2 text-sm',
                            'justify-self-end rounded-br-sm bg-brand text-white' => $message->sender === 'partner',
                            'justify-self-start rounded-bl-sm bg-slate-100' => $message->sender !== 'partner',
                        ])>{{ $message->body }}</div>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('mitra.chat.store', [$current['vehicle'], $current['user']]) }}" class="flex gap-2">
                    @csrf
                    <input name="body" class="input" placeholder="Tulis balasan" maxlength="500" required aria-label="Balasan">
                    <button class="btn">Kirim</button>
                </form>
                <x-input-error :messages="$errors->get('body')" />
            </section>
        @endif
    </div>
</x-mitra-layout>
```

- [ ] **Step 5: Jalankan test, pastikan lolos**

Run: `php artisan test --filter=MitraChatTest`
Expected: PASS (2 test). Lalu `php artisan test` seluruhnya hijau.

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "feat: chat mitra dengan sensor kontak

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 19: Lacak armada (peta langsung, peringatan, aksi)

**Files:**
- Create: `app/Services/TrackingBoard.php`, `app/Http/Controllers/Mitra/TrackingController.php`, `app/Http/Controllers/Mitra/AlertController.php`
- Create: `resources/views/mitra/tracking/index.blade.php`
- Test: `tests/Feature/MitraTrackingTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/MitraTrackingTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\ImmobilizeStatus;
use App\Models\Booking;
use App\Models\Partner;
use App\Models\TrackingAlert;
use App\Models\User;
use App\Services\TrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function activeBooking(): Booking
    {
        return Booking::factory()->active()->create([
            'user_id' => User::factory()->kycVerified()->create(['name' => 'Agus Wibowo', 'phone' => '0813 5555 0192'])->id,
        ]);
    }

    public function test_page_lists_fleet_and_safe_state(): void
    {
        $booking = $this->activeBooking();

        $this->actingAs($booking->partner, 'partner')->get('/mitra/lacak')
            ->assertOk()
            ->assertSee('Agus Wibowo')
            ->assertSee('Semua kendaraan aman di dalam zona sewa.')
            ->assertSee('bukan dari HP penyewa');
    }

    public function test_data_endpoint_returns_last_position_for_moving_vehicle(): void
    {
        $booking = $this->activeBooking();
        app(TrackingService::class)->ingest($booking->vehicle, -7.79, 110.36, 33, now());

        $this->actingAs($booking->partner, 'partner')->getJson('/mitra/lacak/data')
            ->assertOk()
            ->assertJsonPath('vehicles.0.moving', true)
            ->assertJsonPath('vehicles.0.state', 'active')
            ->assertJsonPath('vehicles.0.lat', -7.79)
            ->assertJsonPath('vehicles.0.speed', 33)
            ->assertJsonPath('alertsSignature', '');
    }

    public function test_zone_alert_actions(): void
    {
        $booking = $this->activeBooking();
        app(TrackingService::class)->ingest($booking->vehicle, -7.40, 110.36, 70, now());
        $alert = TrackingAlert::firstOrFail();
        $this->actingAs($booking->partner, 'partner');

        $this->get('/mitra/lacak')->assertSee('keluar zona sewa')->assertSee('Hubungi penyewa')->assertDontSee('0813 5555 0192');

        $this->post("/mitra/peringatan/{$alert->id}/hubungi")->assertRedirect('/mitra/lacak');
        $this->get('/mitra/lacak')->assertSee('0813 5555 0192');

        $this->post("/mitra/peringatan/{$alert->id}/kunci");
        $this->assertSame(ImmobilizeStatus::Pending, $alert->fresh()->immobilize_status);
        $this->get('/mitra/lacak')->assertSee('Perintah kunci mesin terkirim');

        $this->post("/mitra/peringatan/{$alert->id}/aman");
        $this->assertSame('resolved', $alert->fresh()->status);
        $this->get('/mitra/lacak')->assertSee('Semua kendaraan aman');
    }

    public function test_other_partner_cannot_see_or_act(): void
    {
        $booking = $this->activeBooking();
        app(TrackingService::class)->ingest($booking->vehicle, -7.40, 110.36, 70, now());
        $alert = TrackingAlert::firstOrFail();
        $other = Partner::factory()->create();

        $this->actingAs($other, 'partner')->getJson('/mitra/lacak/data')->assertJsonCount(0, 'vehicles');
        $this->post("/mitra/peringatan/{$alert->id}/aman")->assertForbidden();
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=MitraTrackingTest`
Expected: FAIL, `Target class [App\Http\Controllers\Mitra\TrackingController] does not exist.`

- [ ] **Step 3: TrackingBoard dan controller**

`app/Services/TrackingBoard.php`:

```php
<?php

namespace App\Services;

use App\Enums\AlertType;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Partner;
use App\Models\TrackingAlert;
use App\Models\Vehicle;

/** Data peta lacak untuk satu mitra: dipakai untuk render awal dan endpoint JSON. */
class TrackingBoard
{
    /** @return array{vehicles: array<int, array>, alerts: \Illuminate\Support\Collection, alertsSignature: string} */
    public function forPartner(Partner $partner): array
    {
        $vehicles = $partner->vehicles()->orderBy('id')->get();
        $ids = $vehicles->modelKeys();

        $bookings = Booking::whereIn('vehicle_id', $ids)
            ->whereIn('status', [BookingStatus::Berjalan, BookingStatus::Dikonfirmasi])
            ->with('user')
            ->get()
            ->sortBy(fn (Booking $b) => $b->status === BookingStatus::Berjalan ? 1 : 0)
            ->keyBy('vehicle_id');

        $alerts = TrackingAlert::open()->whereIn('vehicle_id', $ids)->with(['vehicle', 'booking.user'])->latest()->get();
        $count = $vehicles->count();

        $list = $vehicles->values()->map(function (Vehicle $vehicle, int $i) use ($partner, $bookings, $alerts, $count) {
            $booking = $bookings->get($vehicle->id);
            $active = $booking?->status === BookingStatus::Berjalan;
            $trail = $active
                ? $booking->positions()->latest('recorded_at')->limit(20)->get()->reverse()->values()
                : collect();
            $last = $trail->last();
            $vehicleAlerts = $alerts->where('vehicle_id', $vehicle->id);

            $state = match (true) {
                $vehicleAlerts->contains(fn (TrackingAlert $a) => $a->type === AlertType::SinyalHilang) => 'lost',
                $vehicleAlerts->isNotEmpty() => 'alert',
                $active => 'active',
                $booking !== null => 'ready',
                default => 'idle',
            };

            return [
                'id' => $vehicle->id,
                'model' => $vehicle->model,
                'plate' => $vehicle->maskedPlate(),
                'state' => $state,
                'moving' => $active,
                // Kendaraan tanpa posisi diletakkan berjajar di dekat garasi.
                'lat' => $last?->lat ?? round($partner->lat - 0.0012, 7),
                'lng' => $last?->lng ?? round($partner->lng + ($i - ($count - 1) / 2) * 0.0012, 7),
                'speed' => $last?->speed_kmh ?? 0,
                'updated' => match (true) {
                    $active && $last !== null => 'diperbarui '.$last->recorded_at->diffForHumans(),
                    $active => 'belum ada sinyal',
                    $booking !== null => 'siap diambil '.$booking->start_date->translatedFormat('j M'),
                    default => 'di garasi',
                },
                'customer' => $booking?->user->name,
                'until' => $booking?->end_date->translatedFormat('j M'),
                'trail' => $trail->map(fn ($p) => [$p->lat, $p->lng])->all(),
            ];
        });

        return [
            'vehicles' => $list->all(),
            'alerts' => $alerts,
            'alertsSignature' => $alerts->map(fn (TrackingAlert $a) => $a->id.':'.$a->immobilize_status->value.':'.($a->contact_revealed_at ? 1 : 0))->implode(','),
        ];
    }
}
```

`app/Http/Controllers/Mitra/TrackingController.php`:

```php
<?php

namespace App\Http\Controllers\Mitra;

use App\Services\TrackingBoard;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class TrackingController extends MitraController
{
    public function index(TrackingBoard $board): View
    {
        $partner = $this->partner()->load('city');
        $data = $board->forPartner($partner);

        return view('mitra.tracking.index', [
            'partner' => $partner,
            'board' => $data,
            'mapConfig' => [
                'garage' => ['lat' => $partner->lat, 'lng' => $partner->lng],
                'zone' => $partner->city->mapConfig()['zone'],
                'zoneLabel' => 'Zona sewa: '.$partner->city->name,
                'dataUrl' => route('mitra.tracking.data'),
                'initial' => ['vehicles' => $data['vehicles'], 'alertsSignature' => $data['alertsSignature']],
            ],
        ]);
    }

    public function data(TrackingBoard $board): JsonResponse
    {
        $data = $board->forPartner($this->partner());

        return response()->json(['vehicles' => $data['vehicles'], 'alertsSignature' => $data['alertsSignature']]);
    }
}
```

`app/Http/Controllers/Mitra/AlertController.php`:

```php
<?php

namespace App\Http\Controllers\Mitra;

use App\Models\TrackingAlert;
use App\Services\TrackingService;
use DomainException;
use Illuminate\Http\RedirectResponse;

class AlertController extends MitraController
{
    private const MESSAGES = [
        'hubungi' => 'Nomor penyewa ditampilkan di peringatan.',
        'kunci' => 'Perintah kunci mesin dikirim. Mesin mati saat kendaraan berhenti.',
        'aman' => 'Peringatan ditandai aman.',
    ];

    public function update(TrackingAlert $alert, string $aksi, TrackingService $tracking): RedirectResponse
    {
        $this->ensureOwns($alert->vehicle->partner_id);

        try {
            match ($aksi) {
                'hubungi' => $tracking->revealContact($alert),
                'kunci' => $tracking->requestImmobilize($alert),
                'aman' => $tracking->resolve($alert),
            };
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('mitra.tracking.index')->with('success', self::MESSAGES[$aksi]);
    }
}
```

- [ ] **Step 4: View**

`resources/views/mitra/tracking/index.blade.php`:

```blade
@use('App\Enums\AlertType')
@use('App\Enums\ImmobilizeStatus')
<x-mitra-layout title="Lacak armada">
    <div class="mb-4 grid gap-1">
        <h1 class="text-2xl">Lacak armada</h1>
        <p class="text-sm text-muted">{{ $partner->name }} · posisi diperbarui otomatis tiap 5 detik</p>
    </div>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_380px] lg:items-start" x-data="trackMap(@js($mapConfig))">
        <div class="grid gap-3">
            <div class="rounded-2xl border border-line bg-white p-2 shadow-soft">
                <div x-ref="map" class="h-[480px] rounded-xl" role="region" aria-label="Peta posisi armada {{ $partner->name }}"></div>
                <div class="flex flex-wrap gap-4 px-2 pt-2 text-xs text-muted">
                    <span class="inline-flex items-center gap-1.5"><i class="inline-block h-2.5 w-2.5 rounded-full bg-brand"></i> Disewa</span>
                    <span class="inline-flex items-center gap-1.5"><i class="inline-block h-2.5 w-2.5 rounded-full bg-accent"></i> Siap diambil</span>
                    <span class="inline-flex items-center gap-1.5"><i class="inline-block h-2.5 w-2.5 rounded-full bg-slate-400"></i> Di garasi</span>
                    <span class="inline-flex items-center gap-1.5"><i class="inline-block h-2.5 w-2.5 rounded-full bg-red-600"></i> Perlu dicek</span>
                    <span>Garis putus-putus: batas zona sewa</span>
                </div>
            </div>
            <div class="flex gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm">
                <x-icon name="gps" class="mt-0.5 text-emerald-700" />
                <span>Posisi berasal dari <b>GPS tracker yang terpasang di kendaraan</b>, bukan dari HP penyewa. Penyewa menyetujui pelacakan saat memesan, dan posisi hanya tampil selama masa sewa.</span>
            </div>
        </div>

        <div class="grid content-start gap-3">
            @if ($board['alerts']->isNotEmpty())
                <h2 class="flex items-center gap-2 text-lg">Peringatan <span class="count count-bad">{{ $board['alerts']->count() }}</span></h2>
                @foreach ($board['alerts'] as $alert)
                    @php
                        $customer = $alert->booking->user;
                        $plate = $alert->vehicle->maskedPlate();
                    @endphp
                    <div class="grid gap-2 rounded-xl border border-red-300 bg-red-50 p-4 text-sm" role="alert">
                        <div class="flex gap-2.5">
                            <x-icon name="alert" class="mt-0.5 h-5 w-5 text-red-700" />
                            <div>
                                @if ($alert->type === AlertType::KeluarZona)
                                    <b class="text-red-800">{{ $plate }} keluar zona sewa</b>
                                    <p>{{ $alert->vehicle->model }} · penyewa {{ $customer->name }} · {{ $alert->created_at->format('H.i') }} · {{ $alert->speed_kmh }} km/j menjauh dari zona.</p>
                                @else
                                    <b class="text-red-800">Sinyal GPS {{ $plate }} hilang</b>
                                    <p>{{ $alert->vehicle->model }} · penyewa {{ $customer->name }} · sejak {{ $alert->created_at->format('H.i') }}. Tracker mungkin dicabut atau kendaraan di area tanpa sinyal. Posisi terakhir ditandai di peta.</p>
                                @endif
                            </div>
                        </div>
                        @if ($alert->contact_revealed_at)
                            <p class="tabular-nums">Telepon penyewa: <b>{{ $customer->phone ?? '–' }}</b></p>
                        @endif
                        @if ($alert->immobilize_status === ImmobilizeStatus::Pending)
                            <p>Perintah kunci mesin terkirim. Mesin akan mati saat kendaraan berhenti.</p>
                        @elseif ($alert->immobilize_status === ImmobilizeStatus::Locked)
                            <p><b>Mesin terkunci.</b> Kendaraan berhenti di posisi terakhir.</p>
                        @endif
                        <div class="flex flex-wrap gap-2">
                            @unless ($alert->contact_revealed_at)
                                <form method="POST" action="{{ route('mitra.alerts.update', [$alert, 'hubungi']) }}">@csrf<button class="btn btn-sm">Hubungi penyewa</button></form>
                            @endunless
                            @if ($alert->type === AlertType::KeluarZona && $alert->immobilize_status === ImmobilizeStatus::None)
                                <form method="POST" action="{{ route('mitra.alerts.update', [$alert, 'kunci']) }}" onsubmit="return confirm('Kirim perintah kunci mesin? Demi keselamatan, mesin baru mati saat kendaraan berhenti.')">@csrf<button class="btn-danger btn-sm">Kunci mesin saat berhenti</button></form>
                            @endif
                            <form method="POST" action="{{ route('mitra.alerts.update', [$alert, 'aman']) }}">@csrf<button class="btn-ghost btn-sm">Tandai aman</button></form>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="flex gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm"><x-icon name="check" class="mt-0.5 text-emerald-700" /> Semua kendaraan aman di dalam zona sewa.</div>
            @endif

            <h2 class="mt-2 text-lg">Armada ({{ count($board['vehicles']) }})</h2>
            @foreach ($board['vehicles'] as $v)
                <div class="grid gap-1 rounded-xl border border-line bg-white p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span><b>{{ $v['model'] }}</b> <span class="plate">{{ $v['plate'] }}</span></span>
                        @switch ($v['state'])
                            @case ('alert') <span class="chip chip-bad">Perlu dicek</span> @break
                            @case ('lost') <span class="chip chip-bad">Sinyal hilang</span> @break
                            @case ('active') <span class="chip chip-ok">Disewa · bergerak</span> @break
                            @case ('ready') <span class="chip chip-warn">Siap diambil</span> @break
                            @default <span class="chip">Di garasi</span>
                        @endswitch
                    </div>
                    @if ($v['customer'])
                        <p class="text-sm text-muted">Penyewa: {{ $v['customer'] }} · s/d {{ $v['until'] }}</p>
                    @endif
                    <p class="text-sm text-muted" x-text="info({{ $v['id'] }})">{{ $v['updated'] }}</p>
                </div>
            @endforeach

            <details class="rounded-xl border border-line bg-white p-3 text-sm">
                <summary class="cursor-pointer font-semibold">Mencoba tanpa alat GPS?</summary>
                <p class="mt-2 text-muted">Jalankan simulator di terminal proyek:</p>
                <code class="mt-1 block rounded bg-slate-100 px-2 py-1 font-mono text-xs">php artisan gps:simulate</code>
                <p class="mt-2 text-muted">Tambahkan <code>--keluar-zona=KODE</code> untuk membuat kendaraan keluar zona, atau <code>--putus=KODE</code> untuk menghentikan sinyal satu pesanan.</p>
            </details>
        </div>
    </div>
</x-mitra-layout>
```

- [ ] **Step 5: Jalankan test, pastikan lolos**

Run: `npm run build && php artisan test --filter=MitraTrackingTest`
Expected: PASS (4 test). Lalu `php artisan test` seluruhnya hijau.

Bila `assertJsonPath('vehicles.0.lat', -7.79)` gagal karena tipe (string vs float), pastikan `GpsPosition` memakai cast `'lat' => 'float'` (Task 3).

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "feat: lacak armada mitra (peta langsung, zona, peringatan, hubungi/kunci/aman)

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 20: Perintah terjadwal dan simulator GPS

**Files:**
- Modify: `routes/console.php` (ganti seluruh isi)
- Create: `app/Console/Commands/SimulateGps.php`
- Test: `tests/Feature/ScheduledCommandsTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/ScheduledCommandsTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\AlertType;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\GpsPosition;
use App\Models\TrackingAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduledCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_expire_command(): void
    {
        $late = Booking::factory()->create(['confirm_deadline' => now()->subMinutes(3)]);

        $this->artisan('bookings:expire')->expectsOutput('1 pesanan kedaluwarsa.')->assertSuccessful();
        $this->assertSame(BookingStatus::Kedaluwarsa, $late->fresh()->status);
    }

    public function test_signal_loss_command(): void
    {
        Booking::factory()->active()->create(['handed_over_at' => now()->subMinutes(30)]);

        $this->artisan('tracking:detect-signal-loss')->expectsOutput('1 peringatan sinyal hilang dibuat.')->assertSuccessful();
        $this->assertSame(AlertType::SinyalHilang, TrackingAlert::firstOrFail()->type);
    }

    public function test_simulator_sends_one_position_per_active_rental(): void
    {
        Booking::factory()->active()->count(2)->create();
        Booking::factory()->create();

        $this->artisan('gps:simulate', ['--sekali' => true])->assertSuccessful();

        $this->assertSame(2, GpsPosition::count());
    }

    public function test_simulator_can_drive_a_vehicle_out_of_zone(): void
    {
        $booking = Booking::factory()->active()->create();

        for ($i = 0; $i < 10; $i++) {
            $this->artisan('gps:simulate', ['--sekali' => true, '--keluar-zona' => $booking->code])->assertSuccessful();
        }

        $this->assertSame(1, TrackingAlert::where('type', AlertType::KeluarZona)->count());
    }

    public function test_simulator_skips_cut_off_rental(): void
    {
        $booking = Booking::factory()->active()->create();

        $this->artisan('gps:simulate', ['--sekali' => true, '--putus' => $booking->code])->assertSuccessful();

        $this->assertSame(0, GpsPosition::count());
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=ScheduledCommandsTest`
Expected: FAIL, `The command "bookings:expire" does not exist.`

- [ ] **Step 3: Implementasi**

`routes/console.php` (ganti seluruh isi):

```php
<?php

use App\Services\BookingService;
use App\Services\TrackingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('bookings:expire', function (BookingService $bookings) {
    $this->info($bookings->expireOverdue().' pesanan kedaluwarsa.');
})->purpose('Tandai pesanan yang tidak dijawab rental dalam 60 menit sebagai kedaluwarsa (refund 100%).');

Artisan::command('tracking:detect-signal-loss', function (TrackingService $tracking) {
    $this->info($tracking->detectSignalLoss().' peringatan sinyal hilang dibuat.');
})->purpose('Buat peringatan untuk sewa berjalan yang tidak mengirim posisi GPS.');

Schedule::command('bookings:expire')->everyMinute()->withoutOverlapping();
Schedule::command('tracking:detect-signal-loss')->everyMinute()->withoutOverlapping();
```

`app/Console/Commands/SimulateGps.php`:

```php
<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\TrackingService;
use Illuminate\Console\Command;

class SimulateGps extends Command
{
    protected $signature = 'gps:simulate
        {--sekali : Kirim satu putaran posisi lalu berhenti}
        {--keluar-zona= : Kode pesanan yang kendaraannya dibuat bergerak keluar zona}
        {--putus= : Kode pesanan yang berhenti mengirim posisi (simulasi tracker dicabut)}';

    protected $description = 'Kirim posisi GPS palsu untuk semua sewa berjalan, lewat logika yang sama dengan API.';

    public function handle(TrackingService $tracking): int
    {
        $step = 0;

        do {
            $bookings = Booking::where('status', BookingStatus::Berjalan)->with(['vehicle.city', 'partner'])->get();
            if ($bookings->isEmpty()) {
                $this->warn('Tidak ada sewa berjalan. Terima pesanan dan tandai serah terima dulu.');

                return self::SUCCESS;
            }

            foreach ($bookings as $booking) {
                if ($this->option('putus') === $booking->code) {
                    continue;
                }

                [$lat, $lng, $speed] = $this->option('keluar-zona') === $booking->code
                    ? $this->escapePoint($booking)
                    : $this->routePoint($booking, $step);

                $tracking->ingest($booking->vehicle, $lat, $lng, $speed, now());
                $this->line(sprintf('%s  %s  %.5f, %.5f  %d km/j', $booking->code, $booking->vehicle->maskedPlate(), $lat, $lng, $speed));
            }

            $step++;
            if (! $this->option('sekali')) {
                sleep(3);
            }
        } while (! $this->option('sekali'));

        return self::SUCCESS;
    }

    /** Berputar ± 2 km di antara garasi dan pusat kota. */
    private function routePoint(Booking $booking, int $step): array
    {
        $city = $booking->vehicle->city;
        $midLat = ($city->center_lat + $booking->partner->lat) / 2;
        $midLng = ($city->center_lng + $booking->partner->lng) / 2;
        $angle = deg2rad(($step * 12 + $booking->id * 47) % 360);

        return [$midLat + 0.018 * sin($angle), $midLng + 0.018 * cos($angle), random_int(20, 45)];
    }

    /** Bergerak ke utara ± 4 km per putaran dari posisi terakhir, lalu berhenti di luar zona. */
    private function escapePoint(Booking $booking): array
    {
        $city = $booking->vehicle->city;
        $last = $booking->positions()->latest('recorded_at')->latest('id')->first();
        $lat = ($last?->lat ?? $city->center_lat) + 0.04;
        $limit = $city->zone_max_lat + 0.05;

        if ($lat >= $limit) {
            return [$limit, $last?->lng ?? $city->center_lng, 0];
        }

        return [$lat, $last?->lng ?? $city->center_lng, random_int(55, 75)];
    }
}
```

- [ ] **Step 4: Jalankan test, pastikan lolos**

Run: `php artisan test --filter=ScheduledCommandsTest`
Expected: PASS (5 test). `php artisan schedule:list` menampilkan dua jadwal tiap menit.

- [ ] **Step 5: Commit**

```bash
git add -A
git commit -m "feat: jadwal kedaluwarsa & sinyal hilang, simulator GPS

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 21: Data contoh (seeder)

**Files:**
- Create: `database/seeders/DemoSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php` (ganti seluruh isi)
- Test: `tests/Feature/DemoSeederTest.php`

- [ ] **Step 1: Tulis test yang gagal**

`tests/Feature/DemoSeederTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\City;
use App\Models\Partner;
use App\Models\Vehicle;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_is_complete_and_usable(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(5, City::count());
        $this->assertSame(7, Partner::count());
        $this->assertSame(18, Vehicle::count());
        $this->assertSame(2, Booking::where('status', BookingStatus::Berjalan)->count());
        $this->assertSame(1, Booking::where('status', BookingStatus::MenungguKonfirmasi)->count());

        foreach (City::all() as $city) {
            $this->get(route('search', $city))->assertOk();
        }

        $this->post('/login', ['email' => 'pelanggan@rodalokal.test', 'password' => 'password'])->assertRedirect();
        $this->get('/pesanan')->assertOk()->assertSee('Prawirotaman Rent');
        $this->post('/logout');

        $this->post('/mitra/login', ['email' => 'mitra@rodalokal.test', 'password' => 'password'])->assertRedirect('/mitra');
        $this->get('/mitra')->assertOk()->assertSee('Rina Anggraini');
        $this->get('/mitra/lacak')->assertOk()->assertSee('Agus Wibowo')->assertSee('Dewi Rahma');

        $this->postJson('/api/gps/posisi', ['lat' => -7.75, 'lng' => 110.40, 'speed' => 30], ['X-Device-Token' => 'demo-token-vario'])->assertCreated();
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=DemoSeederTest`
Expected: FAIL, `Target class [Database\Seeders\DemoSeeder] does not exist.`

- [ ] **Step 3: Implementasi**

`database/seeders/DemoSeeder.php`:

```php
<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\City;
use App\Models\GpsPosition;
use App\Models\Partner;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\PricingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/** Data contoh. Semua nama rental, orang, dan nomor telepon adalah fiktif. */
class DemoSeeder extends Seeder
{
    private const CITIES = [
        'yogyakarta' => ['Yogyakarta', -7.7926, 110.3658, 'Malioboro', [-8.21, -7.54, 110.00, 110.84]],
        'lombok' => ['Lombok', -8.5833, 116.1167, 'Mataram', [-8.95, -8.20, 115.82, 116.75]],
        'malang' => ['Malang–Batu', -7.9826, 112.6308, 'Alun-alun Malang', [-8.45, -7.70, 112.40, 112.95]],
        'bali' => ['Bali', -8.7180, 115.1686, 'Kuta', [-8.85, -8.06, 114.43, 115.71]],
        'labuan-bajo' => ['Labuan Bajo', -8.4964, 119.8877, 'Pelabuhan Labuan Bajo', [-8.90, -8.25, 119.75, 120.35]],
    ];

    // key => [nama, email, telepon, alamat, area, kota, lat, lng, sejak, waktu balas, jumlah sewa selesai contoh]
    private const PARTNERS = [
        'kaliurang' => ['Kaliurang Motor', 'mitra@rodalokal.test', '0812 3000 4101', 'Jl. Kaliurang Km 9, Ngaglik, Sleman', 'Ngaglik, Sleman', 'yogyakarta', -7.7080, 110.4130, 2019, '± 8 menit', 9],
        'prawirotaman' => ['Prawirotaman Rent', 'prawirotaman@rodalokal.test', '0812 3000 4102', 'Jl. Prawirotaman II, Mergangsan', 'Mergangsan, Kota Yogyakarta', 'yogyakarta', -7.8186, 110.3684, 2017, '± 15 menit', 6],
        'senggigi' => ['Senggigi Ride', 'senggigi@rodalokal.test', '0812 3000 4103', 'Jl. Raya Senggigi, Batu Layar', 'Batu Layar, Lombok Barat', 'lombok', -8.4917, 116.0450, 2020, '± 20 menit', 4],
        'mandalika' => ['Kuta Mandalika Trans', 'mandalika@rodalokal.test', '0812 3000 4104', 'Jl. Pariwisata Kuta, Pujut', 'Pujut, Lombok Tengah', 'lombok', -8.8935, 116.2810, 2021, '± 12 menit', 5],
        'batu' => ['Batu Trans Wisata', 'batu@rodalokal.test', '0812 3000 4105', 'Jl. Diponegoro, Kota Batu', 'Kota Batu', 'malang', -7.8706, 112.5271, 2016, '± 10 menit', 8],
        'sanur' => ['Sanur Scoot', 'sanur@rodalokal.test', '0812 3000 4106', 'Jl. Danau Tamblingan, Sanur', 'Sanur, Denpasar Selatan', 'bali', -8.6886, 115.2610, 2018, '± 9 menit', 7],
        'bajo' => ['Bajo Wheels', 'bajo@rodalokal.test', '0812 3000 4107', 'Jl. Soekarno Hatta, Labuan Bajo', 'Komodo, Manggarai Barat', 'labuan-bajo', -8.4880, 119.8960, 2022, '± 25 menit', 3],
    ];

    // [mitra, jenis, model, tahun, transmisi, kapasitas, harga, deposit, antar (null/0/angka), sopir, plat, perlengkapan, tersedia]
    private const VEHICLES = [
        ['kaliurang', 'motor', 'Honda Vario 125', 2024, 'Matic', '2 orang', 85000, 0, 15000, false, 'AB 4821 KJ', ['2 helm', 'Jas hujan'], true],
        ['kaliurang', 'motor', 'Honda Scoopy', 2023, 'Matic', '2 orang', 80000, 0, 15000, false, 'AB 3175 XA', ['2 helm'], true],
        ['kaliurang', 'motor', 'Honda BeAT Street', 2023, 'Matic', '2 orang', 65000, 0, 15000, false, 'AB 5702 RA', ['2 helm'], true],
        ['kaliurang', 'motor', 'Yamaha Fazzio', 2024, 'Matic', '2 orang', 95000, 0, 15000, false, 'AB 2934 TY', ['2 helm', 'Jas hujan'], true],
        ['prawirotaman', 'motor', 'Yamaha NMAX 155', 2024, 'Matic', '2 orang', 150000, 300000, 0, false, 'AB 2260 HN', ['2 helm', 'Holder HP'], true],
        ['prawirotaman', 'motor', 'Honda Vario 125', 2023, 'Matic', '2 orang', 90000, 0, 0, false, 'AB 6618 PW', ['2 helm', 'Holder HP'], true],
        ['prawirotaman', 'mobil', 'Toyota Avanza', 2023, 'Manual', '7 kursi', 350000, 500000, 50000, false, 'AB 1749 UD', ['Lepas kunci'], true],
        ['prawirotaman', 'mobil', 'Toyota Innova Reborn', 2022, 'Matic', '7 kursi', 750000, 0, 0, true, 'AB 1583 PL', ['Dengan sopir', '12 jam', 'BBM termasuk'], true],
        ['senggigi', 'motor', 'Honda ADV 160', 2024, 'Matic', '2 orang', 180000, 500000, 0, false, 'DR 5241 KB', ['2 helm', 'Box belakang'], true],
        ['mandalika', 'motor', 'Honda BeAT', 2022, 'Matic', '2 orang', 70000, 0, 20000, false, 'DR 6107 LT', ['2 helm'], true],
        ['mandalika', 'mobil', 'Mitsubishi Xpander', 2023, 'Matic', '7 kursi', 450000, 1000000, 75000, false, 'DR 1872 AM', ['Lepas kunci'], true],
        ['batu', 'mobil', 'Toyota Hiace Premio', 2022, 'Manual', '14 kursi', 1300000, 0, 0, true, 'N 7730 BT', ['Dengan sopir', 'Rombongan', 'BBM termasuk'], true],
        ['batu', 'mobil', 'Honda Brio', 2023, 'Matic', '5 kursi', 300000, 500000, null, false, 'N 1456 AR', ['Lepas kunci'], false],
        ['batu', 'motor', 'Yamaha Aerox 155', 2023, 'Matic', '2 orang', 120000, 0, 25000, false, 'N 6319 EF', ['2 helm'], true],
        ['sanur', 'motor', 'Honda PCX 160', 2024, 'Matic', '2 orang', 170000, 0, 0, false, 'DK 3864 FA', ['2 helm', 'Holder HP'], true],
        ['sanur', 'motor', 'Honda Scoopy', 2024, 'Matic', '2 orang', 90000, 0, 0, false, 'DK 4127 GE', ['2 helm', 'Jas hujan'], true],
        ['bajo', 'motor', 'Kawasaki KLX 150', 2022, 'Manual', '2 orang', 250000, 500000, 30000, false, 'EB 2955 MB', ['Trail', '2 helm'], true],
        ['bajo', 'mobil', 'Toyota Rush', 2021, 'Manual', '7 kursi', 650000, 0, 0, true, 'EB 1068 KD', ['Dengan sopir', 'BBM termasuk'], true],
    ];

    // Token perangkat GPS demo untuk armada Kaliurang Motor (dipakai simulator/curl di README).
    private const GPS = [
        'AB 4821 KJ' => ['GT06-0001', 'demo-token-vario'],
        'AB 3175 XA' => ['GT06-0002', 'demo-token-scoopy'],
        'AB 5702 RA' => ['GT06-0003', 'demo-token-beat'],
        'AB 2934 TY' => ['GT06-0004', 'demo-token-fazzio'],
    ];

    public function __construct(private PricingService $pricing) {}

    public function run(): void
    {
        $cities = [];
        foreach (self::CITIES as $slug => [$name, $lat, $lng, $label, [$minLat, $maxLat, $minLng, $maxLng]]) {
            $cities[$slug] = City::create([
                'name' => $name, 'slug' => $slug, 'center_lat' => $lat, 'center_lng' => $lng, 'center_label' => $label,
                'zone_min_lat' => $minLat, 'zone_max_lat' => $maxLat, 'zone_min_lng' => $minLng, 'zone_max_lng' => $maxLng,
            ]);
        }

        $partners = [];
        foreach (self::PARTNERS as $key => [$name, $email, $phone, $address, $area, $city, $lat, $lng, $since, $resp]) {
            $partners[$key] = Partner::create([
                'name' => $name, 'email' => $email, 'password' => 'password', 'phone' => $phone, 'address' => $address,
                'area' => $area, 'city_id' => $cities[$city]->id, 'lat' => $lat, 'lng' => $lng,
                'since_year' => $since, 'response_label' => $resp,
            ]);
        }

        $vehicles = [];
        foreach (self::VEHICLES as [$partner, $type, $model, $year, $trans, $cap, $price, $deposit, $delivery, $driver, $plate, $features, $available]) {
            $vehicle = Vehicle::create([
                'partner_id' => $partners[$partner]->id, 'city_id' => $partners[$partner]->city_id, 'type' => $type,
                'model' => $model, 'year' => $year, 'transmission' => $trans, 'capacity_label' => $cap,
                'price_per_day' => $price, 'deposit' => $deposit, 'delivery_fee' => $delivery, 'with_driver' => $driver,
                'plate' => $plate, 'features' => $features, 'is_available' => $available,
            ]);
            if (isset(self::GPS[$plate])) {
                $vehicle->forceFill(['gps_device_id' => self::GPS[$plate][0], 'gps_device_token' => hash('sha256', self::GPS[$plate][1])])->save();
            }
            $vehicles[$plate] = $vehicle;
        }

        $customer = fn (string $name, string $email, string $phone) => User::create([
            'name' => $name, 'email' => $email, 'password' => 'password', 'email_verified_at' => now(),
            'phone' => $phone, 'kyc_status' => 'verified', 'kyc_verified_at' => now(),
        ]);

        $budi = $customer('Budi Santoso', 'pelanggan@rodalokal.test', '0812 1111 2222');
        $rina = $customer('Rina Anggraini', 'rina@contoh.test', '0813 5555 0101');
        $agus = $customer('Agus Wibowo', 'agus@contoh.test', '0813 5555 0192');
        $dewi = $customer('Dewi Rahma', 'dewi@contoh.test', '0813 5555 0247');
        $others = collect(range(1, 6))->map(fn ($n) => $customer("Pelanggan Contoh {$n}", "contoh{$n}@contoh.test", '0813 5555 03'.str_pad((string) $n, 2, '0', STR_PAD_LEFT)));

        // Riwayat sewa selesai + rating, supaya statistik dan peringkat terisi.
        $ratings = [5, 5, 4, 5, 4, 5, 5, 3, 5];
        foreach (self::PARTNERS as $key => $row) {
            $fleet = collect($vehicles)->where('partner_id', $partners[$key]->id)->values();
            for ($k = 0; $k < $row[10]; $k++) {
                $start = today()->subDays(8 + $k * 3);
                $this->booking($others[$k % 6], $fleet[$k % $fleet->count()], $start, $start->copy()->addDays(2), BookingStatus::Selesai, [
                    'rating' => $ratings[$k % count($ratings)],
                ]);
            }
        }

        // Pesanan milik akun pelanggan demo.
        $this->booking($budi, $vehicles['AB 6618 PW'], today()->subDays(12), today()->subDays(10), BookingStatus::Selesai, [
            'rating' => 5, 'review' => 'Motor bersih, serah terima cepat.',
        ]);

        // Kaliurang Motor: 1 menunggu konfirmasi, 2 sedang disewa.
        $this->booking($rina, $vehicles['AB 3175 XA'], today()->addDay(), today()->addDays(3), BookingStatus::MenungguKonfirmasi, [
            'deliver' => true, 'delivery_address' => 'Hotel Tentrem, kamar 210',
            'paid_at' => now()->subMinutes(14), 'confirm_deadline' => now()->addMinutes(46), 'created_at' => now()->subMinutes(14),
        ]);
        $active = [
            $this->booking($agus, $vehicles['AB 4821 KJ'], today()->subDay(), today()->addDay(), BookingStatus::Berjalan, [
                'confirmed_at' => now()->subDay(), 'handed_over_at' => now()->subHours(20),
            ]),
            $this->booking($dewi, $vehicles['AB 5702 RA'], today(), today()->addDays(2), BookingStatus::Berjalan, [
                'confirmed_at' => now()->subHours(5), 'handed_over_at' => now()->subHours(3),
            ]),
        ];
        foreach ($active as $i => $booking) {
            GpsPosition::create([
                'vehicle_id' => $booking->vehicle_id, 'booking_id' => $booking->id,
                'lat' => -7.7500 - $i * 0.02, 'lng' => 110.3900 + $i * 0.01, 'speed_kmh' => 28, 'recorded_at' => now(),
            ]);
        }
    }

    private function booking(User $user, Vehicle $vehicle, Carbon $start, Carbon $end, BookingStatus $status, array $extra = []): Booking
    {
        $deliver = (bool) ($extra['deliver'] ?? false);
        $quote = $this->pricing->quote($vehicle, $start, $end, $deliver);
        $paidAt = $start->copy()->subDay()->setTime(10, 0);

        $booking = new Booking;
        $booking->forceFill([
            'code' => Booking::newCode(),
            'user_id' => $user->id,
            'vehicle_id' => $vehicle->id,
            'partner_id' => $vehicle->partner_id,
            'start_date' => $start,
            'end_date' => $end,
            'deliver' => $deliver,
            ...$quote->toBookingAttributes(),
            'status' => $status,
            'payment_method' => 'qris',
            'paid_at' => $paidAt,
            'confirm_deadline' => $paidAt->copy()->addHour(),
            'confirmed_at' => $status === BookingStatus::Selesai ? $paidAt->copy()->addMinutes(10) : null,
            'handed_over_at' => $status === BookingStatus::Selesai ? $start->copy()->setTime(9, 0) : null,
            'returned_at' => $status === BookingStatus::Selesai ? $end->copy()->setTime(9, 0) : null,
            'payout_status' => $status === BookingStatus::Selesai ? 'released' : 'held',
            'gps_consent_at' => $paidAt,
            'created_at' => $paidAt,
            ...$extra,
        ])->save();

        return $booking;
    }
}
```

`database/seeders/DatabaseSeeder.php` (ganti seluruh isi):

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DemoSeeder::class);
    }
}
```

- [ ] **Step 4: Jalankan test, pastikan lolos**

Run: `php artisan test --filter=DemoSeederTest`
Expected: PASS. Lalu `php artisan migrate:fresh --seed --no-interaction` berhasil tanpa error.

- [ ] **Step 5: Commit**

```bash
git add -A
git commit -m "feat: data contoh 5 kota, 7 rental, 18 kendaraan, akun demo

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 22: README dan verifikasi akhir

**Files:**
- Modify: `README.md` (ganti seluruh isi)

- [ ] **Step 1: Tulis README**

`README.md`:

````markdown
# Rodalokal

Marketplace sewa motor & mobil dari rental lokal di Indonesia (tahap 1). Pelanggan mencari kendaraan di peta, membandingkan rental, dan membayar lewat platform. Mitra rental menerima pesanan, mengelola armada, dan melacak kendaraan dengan GPS selama masa sewa.

Pembayaran, verifikasi KTP, dan perintah kunci mesin di tahap ini masih **simulasi**.

## Menjalankan di komputer

Butuh PHP 8.2+, Composer, dan Node.js.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm run build
```

Lalu jalankan di tiga terminal terpisah:

```bash
php artisan serve              # http://127.0.0.1:8000
php artisan schedule:work      # pesanan kedaluwarsa & deteksi sinyal hilang tiap menit
php artisan gps:simulate       # posisi GPS palsu untuk sewa berjalan (opsional)
```

## Akun demo

| Peran | Email | Kata sandi |
|---|---|---|
| Pelanggan | pelanggan@rodalokal.test | password |
| Mitra (Kaliurang Motor, Yogyakarta) | mitra@rodalokal.test | password |

Login mitra ada di `/mitra/login`. Semua nama rental, orang, dan nomor telepon di data contoh adalah fiktif.

## Mencoba pelacakan

- Kaliurang Motor punya 2 sewa berjalan (Agus Wibowo, Dewi Rahma). Buka `/mitra/lacak`.
- `php artisan gps:simulate` menggerakkan kendaraan di peta (diperbarui tiap 5 detik).
- `php artisan gps:simulate --keluar-zona=KODE` membuat satu kendaraan keluar zona. Kode pesanan terlihat di dashboard mitra.
- `php artisan gps:simulate --putus=KODE` menghentikan sinyal satu pesanan. Peringatan "sinyal hilang" muncul setelah 10 menit (ubah lewat `RODALOKAL_SIGNAL_LOSS_MINUTES` di `.env`).
- Tanpa simulator, kedua sewa berjalan akan memicu peringatan "sinyal hilang" 10 menit setelah seeding. Itu perilaku yang benar.

### Mengirim posisi dari alat GPS / Traccar

```bash
curl -X POST http://127.0.0.1:8000/api/gps/posisi \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -H "X-Device-Token: demo-token-vario" \
  -d '{"lat": -7.75, "lng": 110.40, "speed": 30}'
```

- `201`: posisi tersimpan
- `401`: token salah
- `422`: kendaraan tidak sedang disewa (posisi tidak disimpan) atau data tidak valid

Token untuk kendaraan lain dibuat mitra di menu Armada → Pasang GPS.

## Pengujian

```bash
php artisan test
```

## Catatan produksi

- Tile OpenStreetMap hanya untuk pengembangan. Untuk produksi, pakai penyedia tile seperti MapTiler, atau Google Maps.
- Ganti SQLite ke MySQL lewat `DB_CONNECTION` di `.env`.
- Tahap berikutnya: Midtrans Sandbox, panel admin (verifikasi KYC & mitra), notifikasi, dan perintah kunci mesin ke alat sungguhan lewat Traccar.
````

- [ ] **Step 2: Verifikasi akhir**

```bash
grep -rn "SEMENTARA" routes/ || echo "tidak ada route sementara"
php artisan migrate:fresh --seed --no-interaction
npm run build
php artisan test
```
Expected:
- `tidak ada route sementara`
- seluruh test PASS, sekitar 120 test termasuk test Breeze (jumlah pastinya tergantung jumlah test bawaan Breeze)
- build tanpa error

- [ ] **Step 3: Cek manual di browser**

Jalankan `php artisan serve` dan `php artisan gps:simulate` di terminal terpisah, lalu periksa:
1. `/` → diarahkan ke `/sewa/yogyakarta`. Kartu kendaraan dan peta dengan label harga tampil. Klik label harga → kartu rental itu tersorot.
2. Centang "Bandingkan" di dua kartu dari rental berbeda → bilah bawah muncul → "Bandingkan sekarang" menampilkan ringkasan, peta A/B, dan tabel.
3. Masuk sebagai pelanggan → buka satu kendaraan → kirim chat berisi nomor HP (tersensor) → "Lanjut pesan" → bayar (simulasi).
4. Di jendela privat, masuk sebagai mitra → pesanan baru muncul → Terima → di sisi pelanggan, kontak & peta lokasi persis terbuka.
5. `/mitra/lacak` → dua kendaraan bergerak. Jalankan `php artisan gps:simulate --keluar-zona=KODE_AGUS` → dalam ±30 detik muncul peringatan merah → Hubungi / Kunci mesin / Tandai aman bekerja.
6. Ulangi di lebar layar HP (±375 px): tombol Daftar/Peta muncul di halaman cari, tidak ada scroll horizontal kecuali tabel perbandingan.

- [ ] **Step 4: Commit**

```bash
git add -A
git commit -m "docs: README cara menjalankan, akun demo, simulator, dan API GPS

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```
