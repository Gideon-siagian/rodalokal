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
