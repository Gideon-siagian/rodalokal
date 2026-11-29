<?php

namespace Tests\Feature;

use App\Enums\AlertType;
use App\Enums\ImmobilizeStatus;
use App\Exceptions\NoActiveRental;
use App\Models\Booking;
use App\Models\GpsPosition;
use App\Models\TrackingAlert;
use App\Models\Vehicle;
use App\Services\TrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TrackingServiceTest extends TestCase
{
    use RefreshDatabase;

    private TrackingService $tracking;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tracking = app(TrackingService::class);
    }

    public function test_position_without_active_rental_is_rejected_and_not_stored(): void
    {
        $vehicle = Vehicle::factory()->create();
        Booking::factory()->for($vehicle)->confirmed()->create();

        try {
            $this->tracking->ingest($vehicle, -7.79, 110.36, 30, now());
            $this->fail('NoActiveRental tidak dilempar');
        } catch (NoActiveRental) {
            $this->assertSame(0, GpsPosition::count());
        }
    }

    public function test_position_inside_zone_is_stored_without_alert(): void
    {
        $booking = Booking::factory()->active()->create();

        $this->tracking->ingest($booking->vehicle, -7.79, 110.36, 30, now());

        $this->assertSame(1, GpsPosition::where('booking_id', $booking->id)->count());
        $this->assertSame(0, TrackingAlert::count());
    }

    public function test_leaving_zone_creates_exactly_one_open_alert(): void
    {
        $booking = Booking::factory()->active()->create();

        $this->tracking->ingest($booking->vehicle, -7.40, 110.36, 70, now());
        $this->tracking->ingest($booking->vehicle, -7.35, 110.36, 72, now());

        $alerts = TrackingAlert::all();
        $this->assertCount(1, $alerts);
        $this->assertSame(AlertType::KeluarZona, $alerts[0]->type);
        $this->assertSame(70, $alerts[0]->speed_kmh);
    }

    public function test_pending_immobilize_locks_when_vehicle_stops(): void
    {
        $booking = Booking::factory()->active()->create();
        $this->tracking->ingest($booking->vehicle, -7.40, 110.36, 70, now());
        $alert = TrackingAlert::first();

        $this->tracking->requestImmobilize($alert);
        $this->assertSame(ImmobilizeStatus::Pending, $alert->fresh()->immobilize_status);

        $this->tracking->ingest($booking->vehicle, -7.39, 110.36, 40, now());
        $this->assertSame(ImmobilizeStatus::Pending, $alert->fresh()->immobilize_status);

        $this->tracking->ingest($booking->vehicle, -7.39, 110.36, 0, now());
        $this->assertSame(ImmobilizeStatus::Locked, $alert->fresh()->immobilize_status);
    }

    public function test_immobilize_is_only_for_open_zone_alerts(): void
    {
        $booking = Booking::factory()->active()->create();
        $alert = TrackingAlert::create([
            'vehicle_id' => $booking->vehicle_id, 'booking_id' => $booking->id,
            'type' => AlertType::SinyalHilang, 'lat' => -7.79, 'lng' => 110.36,
        ]);

        $this->expectException(\DomainException::class);
        $this->tracking->requestImmobilize($alert);
    }

    public function test_signal_loss_detected_once_after_threshold(): void
    {
        $booking = Booking::factory()->active()->create(['handed_over_at' => now()->subMinutes(30)]);
        GpsPosition::create([
            'vehicle_id' => $booking->vehicle_id, 'booking_id' => $booking->id,
            'lat' => -7.79, 'lng' => 110.36, 'speed_kmh' => 20, 'recorded_at' => now()->subMinutes(12),
        ]);

        $this->assertSame(1, $this->tracking->detectSignalLoss());
        $this->assertSame(0, $this->tracking->detectSignalLoss());

        $alert = TrackingAlert::first();
        $this->assertSame(AlertType::SinyalHilang, $alert->type);
        $this->assertEqualsWithDelta(-7.79, $alert->lat, 0.0001);
    }

    public function test_recent_position_means_no_signal_loss(): void
    {
        $booking = Booking::factory()->active()->create(['handed_over_at' => now()->subMinutes(30)]);
        GpsPosition::create([
            'vehicle_id' => $booking->vehicle_id, 'booking_id' => $booking->id,
            'lat' => -7.79, 'lng' => 110.36, 'speed_kmh' => 20, 'recorded_at' => now()->subMinutes(2),
        ]);

        $this->assertSame(0, $this->tracking->detectSignalLoss());
    }

    public function test_resolved_signal_loss_does_not_realert_until_signal_returns(): void
    {
        $booking = Booking::factory()->active()->create(['handed_over_at' => now()->subMinutes(30)]);
        GpsPosition::create([
            'vehicle_id' => $booking->vehicle_id, 'booking_id' => $booking->id,
            'lat' => -7.79, 'lng' => 110.36, 'speed_kmh' => 20, 'recorded_at' => now()->subMinutes(12),
        ]);

        try {
            $this->assertSame(1, $this->tracking->detectSignalLoss());
            $this->tracking->resolve(TrackingAlert::first());
            $this->assertSame(0, $this->tracking->detectSignalLoss());

            Carbon::setTestNow(now()->addMinutes(5));
            GpsPosition::create([
                'vehicle_id' => $booking->vehicle_id, 'booking_id' => $booking->id,
                'lat' => -7.79, 'lng' => 110.36, 'speed_kmh' => 20, 'recorded_at' => now(),
            ]);

            Carbon::setTestNow(now()->addMinutes(15));
            $this->assertSame(1, $this->tracking->detectSignalLoss());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_signal_loss_without_any_position_uses_handover_time(): void
    {
        Booking::factory()->active()->create(['handed_over_at' => now()->subMinutes(30)]);

        $this->assertSame(1, $this->tracking->detectSignalLoss());
    }

    public function test_resolve_and_reveal_contact(): void
    {
        $booking = Booking::factory()->active()->create();
        $this->tracking->ingest($booking->vehicle, -7.40, 110.36, 70, now());
        $alert = TrackingAlert::first();

        $this->tracking->revealContact($alert);
        $this->tracking->resolve($alert);

        $fresh = $alert->fresh();
        $this->assertNotNull($fresh->contact_revealed_at);
        $this->assertSame('resolved', $fresh->status);
    }

    public function test_position_accepted_while_return_awaits_confirmation(): void
    {
        $booking = Booking::factory()->returnRequested()->create();

        $this->tracking->ingest($booking->vehicle, -7.79, 110.36, 0, now());

        $this->assertSame(1, GpsPosition::where('booking_id', $booking->id)->count());
    }

    public function test_position_rejected_after_return_confirmed(): void
    {
        $booking = Booking::factory()->returnRequested()->create();
        app(\App\Services\BookingService::class)->confirmReturn($booking, 'mitra');

        $this->expectException(NoActiveRental::class);
        $this->tracking->ingest($booking->vehicle->fresh(), -7.79, 110.36, 0, now());
    }

    public function test_signal_loss_also_watches_rentals_awaiting_return_confirmation(): void
    {
        Booking::factory()->returnRequested()->create(['handed_over_at' => now()->subMinutes(30)]);

        $this->assertSame(1, $this->tracking->detectSignalLoss());
    }
}
