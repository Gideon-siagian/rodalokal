<?php

namespace Tests\Feature;

use App\Enums\AlertType;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\GpsPosition;
use App\Models\TrackingAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduledCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_expire_command(): void
    {
        $late = Booking::factory()->create(['confirm_deadline' => now()->subMinutes(3)]);

        $this->artisan('bookings:expire')->expectsOutput('1 pesanan kedaluwarsa.')->assertSuccessful();
        $this->assertSame(BookingStatus::Kedaluwarsa, $late->fresh()->status);
    }

    public function test_signal_loss_command(): void
    {
        Booking::factory()->active()->create(['handed_over_at' => now()->subMinutes(30)]);

        $this->artisan('tracking:detect-signal-loss')->expectsOutput('1 peringatan sinyal hilang dibuat.')->assertSuccessful();
        $this->assertSame(AlertType::SinyalHilang, TrackingAlert::firstOrFail()->type);
    }

    public function test_auto_confirm_returns_command(): void
    {
        $late = Booking::factory()->returnRequested()->create(['return_requested_at' => now()->subHours(30)]);

        $this->artisan('bookings:auto-confirm-returns')
            ->expectsOutput('1 pengembalian dikonfirmasi otomatis.')
            ->assertSuccessful();

        $this->assertSame(BookingStatus::Selesai, $late->fresh()->status);
    }

    public function test_simulator_sends_one_position_per_active_rental(): void
    {
        Booking::factory()->active()->count(2)->create();
        Booking::factory()->create();

        $this->artisan('gps:simulate', ['--sekali' => true])->assertSuccessful();

        $this->assertSame(2, GpsPosition::count());
    }

    public function test_simulator_can_drive_a_vehicle_out_of_zone(): void
    {
        $booking = Booking::factory()->active()->create();

        for ($i = 0; $i < 10; $i++) {
            $this->artisan('gps:simulate', ['--sekali' => true, '--keluar-zona' => $booking->code])->assertSuccessful();
        }

        $this->assertSame(1, TrackingAlert::where('type', AlertType::KeluarZona)->count());
    }

    public function test_simulator_skips_cut_off_rental(): void
    {
        $booking = Booking::factory()->active()->create();

        $this->artisan('gps:simulate', ['--sekali' => true, '--putus' => $booking->code])->assertSuccessful();

        $this->assertSame(0, GpsPosition::count());
    }

    public function test_unknown_code_warns(): void
    {
        Booking::factory()->active()->create();

        $this->artisan('gps:simulate', ['--sekali' => true, '--putus' => 'RL-TIDAKADA'])
            ->expectsOutputToContain('tidak ada sewa berjalan dengan kode RL-TIDAKADA')
            ->assertSuccessful();
    }

    public function test_simulator_parks_vehicle_awaiting_return_at_garage(): void
    {
        $booking = Booking::factory()->returnRequested()->create();

        $this->artisan('gps:simulate', ['--sekali' => true])->assertSuccessful();

        $position = GpsPosition::where('booking_id', $booking->id)->firstOrFail();
        $this->assertEqualsWithDelta($booking->partner->lat, $position->lat, 0.00001);
        $this->assertSame(0, $position->speed_kmh);
    }
}
