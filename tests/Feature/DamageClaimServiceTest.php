<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\DamageClaimStatus;
use App\Exceptions\InvalidBookingTransition;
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

    public function test_stale_claim_cannot_be_accepted_after_dispute(): void
    {
        $claim = DamageClaim::factory()->create();
        $stale = DamageClaim::find($claim->id);
        $this->service()->dispute($claim, 'Kerusakan sudah ada sebelumnya.');

        $this->assertThrows(fn () => $this->service()->accept($stale), InvalidClaimAction::class);
        $this->assertSame(DamageClaimStatus::Dibantah, $claim->fresh()->status);
        $this->assertNull($claim->booking->fresh()->deposit_settled_at);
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

    public function test_stale_confirm_return_cannot_settle_deposit_after_claim_filed(): void
    {
        $booking = Booking::factory()->returnRequested()->create(['deposit' => 300000]);
        $stale = Booking::find($booking->id);

        $claim = $this->service()->fileClaim($booking, 150000, 'Lecet di bodi samping kiri.', ['claims/x/1.jpg']);

        $this->assertThrows(fn () => app(BookingService::class)->confirmReturn($stale, 'otomatis'), InvalidBookingTransition::class);
        $this->assertNull($booking->fresh()->deposit_settled_at);
        $this->assertSame(DamageClaimStatus::Diajukan, $claim->fresh()->status);
    }

    public function test_cannot_dispute_after_response_deadline_but_can_accept(): void
    {
        $late = DamageClaim::factory()->create(['created_at' => now()->subHours(49)]);
        $this->assertThrows(fn () => $this->service()->dispute($late, 'Kerusakan sudah ada sebelumnya.'), InvalidClaimAction::class);
        $this->assertSame(DamageClaimStatus::Diajukan, $late->fresh()->status);

        $this->service()->accept($late);
        $this->assertSame(DamageClaimStatus::DiterimaPelanggan, $late->fresh()->status);
    }
}
