<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\GpsPosition;
use App\Models\TrackingAlert;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GpsApiTest extends TestCase
{
    use RefreshDatabase;

    private function send(string $token, array $body = [])
    {
        return $this->postJson('/api/gps/posisi', array_merge(['lat' => -7.79, 'lng' => 110.36, 'speed' => 25], $body), ['X-Device-Token' => $token]);
    }

    public function test_wrong_token_is_unauthorized(): void
    {
        $this->send('salah')->assertStatus(401);
    }

    public function test_vehicle_not_in_rental_gets_422_and_nothing_stored(): void
    {
        $vehicle = Vehicle::factory()->create();
        $token = $vehicle->issueGpsToken('GT06-0001');

        $this->send($token)->assertStatus(422)->assertJsonPath('message', 'Kendaraan tidak sedang disewa. Posisi tidak disimpan.');
        $this->assertSame(0, GpsPosition::count());
    }

    public function test_active_rental_position_is_stored(): void
    {
        $booking = Booking::factory()->active()->create();
        $token = $booking->vehicle->issueGpsToken('GT06-0002');

        $this->send($token)->assertCreated();
        $this->assertSame(1, GpsPosition::count());
    }

    public function test_out_of_zone_via_api_creates_alert(): void
    {
        $booking = Booking::factory()->active()->create();
        $token = $booking->vehicle->issueGpsToken('GT06-0003');

        $this->send($token, ['lat' => -7.30])->assertCreated();
        $this->assertSame(1, TrackingAlert::count());
    }

    public function test_invalid_payload_is_rejected(): void
    {
        $booking = Booking::factory()->active()->create();
        $token = $booking->vehicle->issueGpsToken('GT06-0004');

        $this->send($token, ['lat' => 200])->assertStatus(422)->assertJsonValidationErrors('lat');
    }

    public function test_missing_token_is_unauthorized(): void
    {
        $this->postJson('/api/gps/posisi', ['lat' => -7.79, 'lng' => 110.36, 'speed' => 25])->assertStatus(401);
    }

    public function test_invalid_payload_without_accept_header_still_gets_json_422(): void
    {
        $booking = Booking::factory()->active()->create();
        $token = $booking->vehicle->issueGpsToken('GT06-0005');

        $this->post('/api/gps/posisi', ['lat' => 200, 'lng' => 110.36, 'speed' => 25], ['X-Device-Token' => $token])
            ->assertStatus(422)->assertJsonValidationErrors('lat');
    }

    public function test_future_recorded_at_is_clamped_to_now(): void
    {
        $booking = Booking::factory()->active()->create();
        $token = $booking->vehicle->issueGpsToken('GT06-0006');

        $this->send($token, ['recorded_at' => now()->addDay()->toIso8601String()])->assertCreated();
        $this->assertTrue(GpsPosition::first()->recorded_at->lessThanOrEqualTo(now()->addSecond()));
    }
}
