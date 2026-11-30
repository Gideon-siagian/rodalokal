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

    public function test_kyc_and_partner_status_are_not_mass_assignable(): void
    {
        $user = User::create(['name' => 'B', 'email' => 'b@contoh.test', 'password' => 'password', 'kyc_status' => 'verified']);
        $this->assertNotSame('verified', $user->fresh()->kyc_status);
        $this->assertTrue($user->fresh()->needsKycUpload());

        $partner = (new Partner)->fill(['name' => 'Rental Uji', 'status' => 'active']);
        $this->assertNull($partner->status);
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
