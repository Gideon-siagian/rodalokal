<?php

namespace Tests\Feature;

use App\Enums\ImmobilizeStatus;
use App\Models\Booking;
use App\Models\Partner;
use App\Models\TrackingAlert;
use App\Models\User;
use App\Services\TrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function activeBooking(): Booking
    {
        return Booking::factory()->active()->create([
            'user_id' => User::factory()->kycVerified()->create(['name' => 'Agus Wibowo', 'phone' => '0813 5555 0192'])->id,
        ]);
    }

    public function test_page_lists_fleet_and_safe_state(): void
    {
        $booking = $this->activeBooking();

        $this->actingAs($booking->partner, 'partner')->get('/mitra/lacak')
            ->assertOk()
            ->assertSee('Agus Wibowo')
            ->assertSee('Semua kendaraan aman di dalam zona sewa.')
            ->assertSee('bukan dari HP penyewa');
    }

    public function test_data_endpoint_returns_last_position_for_moving_vehicle(): void
    {
        $booking = $this->activeBooking();
        app(TrackingService::class)->ingest($booking->vehicle, -7.79, 110.36, 33, now());

        $this->actingAs($booking->partner, 'partner')->getJson('/mitra/lacak/data')
            ->assertOk()
            ->assertJsonPath('vehicles.0.moving', true)
            ->assertJsonPath('vehicles.0.state', 'active')
            ->assertJsonPath('vehicles.0.lat', -7.79)
            ->assertJsonPath('vehicles.0.speed', 33)
            ->assertJsonPath('alertsSignature', '');
    }

    public function test_zone_alert_actions(): void
    {
        $booking = $this->activeBooking();
        app(TrackingService::class)->ingest($booking->vehicle, -7.40, 110.36, 70, now());
        $alert = TrackingAlert::firstOrFail();
        $this->actingAs($booking->partner, 'partner');

        $this->get('/mitra/lacak')->assertSee('keluar zona sewa')->assertSee('Hubungi penyewa')->assertDontSee('0813 5555 0192');

        $this->post("/mitra/peringatan/{$alert->id}/hubungi")->assertRedirect('/mitra/lacak');
        $this->get('/mitra/lacak')->assertSee('0813 5555 0192');

        $this->post("/mitra/peringatan/{$alert->id}/kunci");
        $this->assertSame(ImmobilizeStatus::Pending, $alert->fresh()->immobilize_status);
        $this->get('/mitra/lacak')->assertSee('Perintah kunci mesin terkirim');

        $this->post("/mitra/peringatan/{$alert->id}/aman");
        $this->assertSame('resolved', $alert->fresh()->status);
        $this->get('/mitra/lacak')->assertSee('Semua kendaraan aman');
    }

    public function test_other_partner_cannot_see_or_act(): void
    {
        $booking = $this->activeBooking();
        app(TrackingService::class)->ingest($booking->vehicle, -7.40, 110.36, 70, now());
        $alert = TrackingAlert::firstOrFail();
        $other = Partner::factory()->create();

        $this->actingAs($other, 'partner')->getJson('/mitra/lacak/data')->assertJsonCount(0, 'vehicles');
        $this->post("/mitra/peringatan/{$alert->id}/aman")->assertForbidden();
    }

    public function test_resolved_alert_cannot_be_acted_on(): void
    {
        $booking = $this->activeBooking();
        app(TrackingService::class)->ingest($booking->vehicle, -7.40, 110.36, 70, now());
        $alert = TrackingAlert::firstOrFail();
        app(TrackingService::class)->resolve($alert);

        $this->actingAs($booking->partner, 'partner')->post("/mitra/peringatan/{$alert->id}/hubungi")->assertNotFound();
    }

    public function test_vehicle_awaiting_return_confirmation_is_still_tracked(): void
    {
        $booking = Booking::factory()->returnRequested()->create();
        app(TrackingService::class)->ingest($booking->vehicle, -7.79, 110.36, 0, now());

        $this->actingAs($booking->partner, 'partner')->getJson('/mitra/lacak/data')
            ->assertJsonPath('vehicles.0.moving', true)
            ->assertJsonPath('vehicles.0.lat', -7.79);
    }
}
