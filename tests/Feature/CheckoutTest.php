<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'phone' => '0812 1111 2222',
            'start_date' => today()->addDays(3)->toDateString(),
            'end_date' => today()->addDays(6)->toDateString(),
            'deliver' => '1',
            'delivery_address' => 'Hotel Tugu, kamar 12',
            'note' => 'Ambil jam 09.00',
            'payment_method' => 'qris',
            'gps_consent' => '1',
        ], $override);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('checkout.create', Vehicle::factory()->create()))->assertRedirect(route('login'));
    }

    public function test_form_shows_kyc_upload_for_unverified_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('checkout.create', Vehicle::factory()->create()))
            ->assertOk()
            ->assertSee('Foto KTP')
            ->assertSee('setuju kendaraan dilacak GPS')
            ->assertSee('Aturan batal')
            ->assertSee('Bayar');
    }

    public function test_form_shows_partner_rating_from_rated_bookings(): void
    {
        $vehicle = Vehicle::factory()->create();
        Booking::factory()->for($vehicle)->create(['rating' => 5]);
        Booking::factory()->for($vehicle)->create(['rating' => 4]);

        $this->actingAs(User::factory()->create())->get(route('checkout.create', $vehicle))
            ->assertOk()
            ->assertSee('★ 4,5', false)
            ->assertDontSee('★ Baru', false);
    }

    public function test_first_booking_uploads_kyc_privately_and_creates_booking(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $vehicle = Vehicle::factory()->create();

        $response = $this->actingAs($user)->post(route('checkout.store', $vehicle), $this->payload([
            'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ]));

        $booking = Booking::firstOrFail();
        $response->assertRedirect(route('bookings.show', $booking));
        $this->assertSame(BookingStatus::MenungguKonfirmasi, $booking->status);
        $this->assertSame(275000, $booking->total);
        $this->assertSame('Hotel Tugu, kamar 12', $booking->delivery_address);

        $user->refresh();
        $this->assertSame('pending', $user->kyc_status);
        $this->assertSame('0812 1111 2222', $user->phone);
        Storage::disk('local')->assertExists($user->ktp_path);
        Storage::disk('local')->assertExists($user->selfie_path);
    }

    public function test_unverified_user_must_upload_kyc(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('checkout.store', Vehicle::factory()->create()), $this->payload())
            ->assertSessionHasErrors(['ktp', 'selfie']);
    }

    public function test_gps_consent_is_required(): void
    {
        $this->actingAs(User::factory()->kycVerified()->create())
            ->post(route('checkout.store', Vehicle::factory()->create()), $this->payload(['gps_consent' => null]))
            ->assertSessionHasErrors(['gps_consent' => 'Centang persetujuan pelacakan GPS selama masa sewa untuk melanjutkan.']);
    }

    public function test_overlapping_dates_show_booking_error(): void
    {
        $vehicle = Vehicle::factory()->create();
        Booking::factory()->for($vehicle)->create(['start_date' => today()->addDays(4), 'end_date' => today()->addDays(8)]);

        $this->actingAs(User::factory()->kycVerified()->create())
            ->post(route('checkout.store', $vehicle), $this->payload())
            ->assertSessionHasErrors(['booking' => 'Kendaraan sudah dipesan di tanggal itu. Pilih tanggal lain.']);
    }

    public function test_kyc_file_is_only_visible_to_owner(): void
    {
        Storage::fake('local');
        $owner = User::factory()->kycVerified()->create(['ktp_path' => UploadedFile::fake()->image('ktp.jpg')->store('kyc/1', 'local')]);

        $this->actingAs($owner)->get(route('kyc.file', [$owner, 'ktp']))->assertOk()->assertHeader('Cache-Control');
        $this->assertStringContainsString('no-store', $this->actingAs($owner)->get(route('kyc.file', [$owner, 'ktp']))->headers->get('Cache-Control'));
        $this->actingAs(User::factory()->create())->get(route('kyc.file', [$owner, 'ktp']))->assertForbidden();
    }

    public function test_verified_user_kyc_is_not_overwritten(): void
    {
        Storage::fake('local');
        $user = User::factory()->kycVerified()->create(['ktp_path' => 'kyc/old/ktp.jpg']);

        $this->actingAs($user)->post(route('checkout.store', Vehicle::factory()->create()), $this->payload([
            'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ]));

        $this->assertSame('kyc/old/ktp.jpg', $user->fresh()->ktp_path);
    }

    public function test_rental_longer_than_30_days_is_rejected(): void
    {
        $this->actingAs(User::factory()->kycVerified()->create())
            ->post(route('checkout.store', Vehicle::factory()->create()), $this->payload([
                'start_date' => today()->addDays(3)->toDateString(),
                'end_date' => today()->addDays(40)->toDateString(),
            ]))
            ->assertSessionHasErrors(['end_date' => 'Lama sewa maksimal 30 hari.']);
    }
}
