<?php

namespace Tests\Unit;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\DamageClaim;
use App\Models\Partner;
use App\Models\Vehicle;
use App\Services\DamageClaimService;
use App\Services\PartnerClaims;
use App\Services\PartnerEarnings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerEarningsTest extends TestCase
{
    use RefreshDatabase;

    public function test_stats_count_only_accepted_bookings_of_this_month(): void
    {
        $partner = Partner::factory()->create();
        $vehicle = Vehicle::factory()->for($partner)->create();
        Booking::factory()->for($vehicle)->completed()->create(['subtotal' => 200000, 'delivery_fee' => 20000, 'partner_payout' => 193600, 'deposit_deduction' => 50000]);
        Booking::factory()->for($vehicle)->completed()->create(['created_at' => now()->subMonthNoOverflow()->startOfMonth()]);
        Booking::factory()->for($vehicle)->create(['status' => BookingStatus::Ditolak]);
        Booking::factory()->for($vehicle)->create(); // masih menunggu: tidak dihitung

        $stats = app(PartnerEarnings::class)->stats($partner);

        $this->assertSame(1, $stats['count']);
        $this->assertSame(220000, $stats['gmv']);
        $this->assertSame(243600, $stats['net']);
        $this->assertSame('67%', $stats['acceptance']); // 2 diterima dari 3 yang sudah dijawab
        $this->assertSame(Partner::query()->withRatingStats()->find($partner->id)->ratingLabel(), $stats['rating']);
    }

    public function test_history_lists_accepted_bookings_newest_first(): void
    {
        $partner = Partner::factory()->create();
        $vehicle = Vehicle::factory()->for($partner)->create();
        $old = Booking::factory()->for($vehicle)->completed()->create(['created_at' => now()->subDays(3)]);
        $new = Booking::factory()->for($vehicle)->active()->create();
        Booking::factory()->for($vehicle)->create(['status' => BookingStatus::Dibatalkan]);

        $this->assertSame([$new->id, $old->id], app(PartnerEarnings::class)->history($partner)->pluck('id')->all());
    }

    public function test_claims_are_scoped_to_partner_and_open_first(): void
    {
        $open = DamageClaim::factory()->create();
        $partner = $open->booking->partner;
        $vehicle = $open->booking->vehicle;
        DamageClaim::factory()->create(); // mitra lain

        $decided = function () use ($vehicle): DamageClaim {
            return DamageClaim::factory()->disputed()
                ->for(Booking::factory()->for($vehicle)->completed()->state(['deposit' => 300000, 'deposit_settled_at' => null]))
                ->create();
        };
        $recent = $decided();
        $old = $decided();
        app(DamageClaimService::class)->decide($recent, 50000, 'Hanya bemper yang terbukti rusak.');
        app(DamageClaimService::class)->decide($old, 50000, 'Hanya bemper yang terbukti rusak.');

        // Klaim terbuka dibuat paling awal, jadi tanpa pengurutan "terbuka dulu" ia akan jatuh ke bawah.
        $open->forceFill(['created_at' => now()->subDays(5)])->saveQuietly();
        $old->forceFill(['updated_at' => now()->subDays(31)])->saveQuietly();

        $claims = app(PartnerClaims::class)->forPartner($partner);

        $this->assertSame([$open->id, $recent->id], $claims->pluck('id')->all());
        $this->assertNotContains($old->id, $claims->pluck('id')->all());
        $this->assertTrue($claims->first()->relationLoaded('booking'));
    }
}
