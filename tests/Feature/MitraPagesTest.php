<?php

namespace Tests\Feature;

use App\Enums\AlertType;
use App\Models\Booking;
use App\Models\Partner;
use App\Models\TrackingAlert;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_bottom_bar_badge_counts_waiting_orders(): void
    {
        $partner = Partner::factory()->create();
        $vehicle = Vehicle::factory()->for($partner)->create();
        Booking::factory()->for($vehicle)->count(2)->sequence(
            ['start_date' => today()->addDays(3), 'end_date' => today()->addDays(4)],
            ['start_date' => today()->addDays(8), 'end_date' => today()->addDays(9)],
        )->create();
        Booking::factory()->for($vehicle)->active()->create(['start_date' => today(), 'end_date' => today()->addDay()]);

        $this->actingAs($partner, 'partner')->get('/mitra/armada')
            ->assertOk()
            ->assertSee('data-incoming-count="2"', false)
            ->assertSee('data-mitra-tabbar', false);
    }

    public function test_tracking_tab_shows_alert_dot_only_with_open_alert(): void
    {
        $partner = Partner::factory()->create();
        $this->actingAs($partner, 'partner')->get('/mitra/armada')->assertDontSee('data-alert-dot', false);

        $booking = Booking::factory()->for(Vehicle::factory()->for($partner))->active()->create();
        TrackingAlert::create([
            'vehicle_id' => $booking->vehicle_id, 'booking_id' => $booking->id,
            'type' => AlertType::KeluarZona, 'status' => 'open', 'lat' => -7.7, 'lng' => 110.4,
        ]);

        $this->get('/mitra/armada')->assertSee('data-alert-dot', false);
    }
}
