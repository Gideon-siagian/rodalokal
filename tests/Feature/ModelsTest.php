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
