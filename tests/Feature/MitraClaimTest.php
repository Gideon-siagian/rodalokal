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

    public function test_duplicate_claim_is_rejected_and_photos_removed(): void
    {
        Storage::fake('local');
        $claim = DamageClaim::factory()->create();
        $booking = $claim->booking;
        $this->actingAs($booking->partner, 'partner');

        $this->post(route('mitra.claims.store', $booking), [
            'amount' => 1000,
            'description' => 'Klaim kedua yang seharusnya ditolak.',
            'photos' => [UploadedFile::fake()->image('a.jpg')],
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame(1, DamageClaim::count());
        $this->assertSame([], Storage::disk('local')->allFiles("claims/{$booking->id}"));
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
