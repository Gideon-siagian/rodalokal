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

    public function test_reupload_after_rejection_deletes_old_files(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('kyc/old/ktp.jpg', 'x');
        Storage::disk('local')->put('kyc/old/selfie.jpg', 'x');
        $user = User::factory()->create([
            'kyc_status' => 'rejected', 'kyc_rejection_reason' => 'Foto buram',
            'ktp_path' => 'kyc/old/ktp.jpg', 'selfie_path' => 'kyc/old/selfie.jpg',
        ]);

        $this->actingAs($user)->post(route('checkout.store', Vehicle::factory()->create()), $this->payload([
            'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ]))->assertSessionHasNoErrors();

        $user->refresh();
        Storage::disk('local')->assertMissing('kyc/old/ktp.jpg');
        Storage::disk('local')->assertMissing('kyc/old/selfie.jpg');
        Storage::disk('local')->assertExists($user->ktp_path);
        Storage::disk('local')->assertExists($user->selfie_path);
        $this->assertNotSame('kyc/old/ktp.jpg', $user->ktp_path);
        $this->assertSame('pending', $user->kyc_status);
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
