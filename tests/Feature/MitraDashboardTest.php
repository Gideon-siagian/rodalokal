<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Partner;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_pending_order_and_monthly_stats(): void
    {
        $partner = Partner::factory()->create();
        $vehicle = Vehicle::factory()->for($partner)->create();
        Booking::factory()->for($vehicle)->for(User::factory()->kycVerified()->create(['name' => 'Rina Anggraini']))->create();
        Booking::factory()->for($vehicle)->completed()->create();

        $this->actingAs($partner, 'partner')->get('/mitra')
            ->assertOk()
            ->assertSee('Rina Anggraini')
            ->assertSee('Jawab dalam')
            ->assertSee('Kamu terima Rp224.400')
            ->assertSee('Rp255.000')
            ->assertSee('Dicairkan');
    }

    public function test_accept_and_reject(): void
    {
        $partner = Partner::factory()->create();
        $vehicle = Vehicle::factory()->for($partner)->create();
        $toAccept = Booking::factory()->for($vehicle)->create();
        $toReject = Booking::factory()->for($vehicle)->create(['start_date' => today()->addDays(10), 'end_date' => today()->addDays(12)]);

        $this->actingAs($partner, 'partner')
            ->post("/mitra/pesanan/{$toAccept->id}/terima")
            ->assertRedirect('/mitra')
            ->assertSessionHas('success');
        $this->post("/mitra/pesanan/{$toReject->id}/tolak");

        $this->assertSame(BookingStatus::Dikonfirmasi, $toAccept->fresh()->status);
        $this->assertSame(BookingStatus::Ditolak, $toReject->fresh()->status);
        $this->assertSame(100, $toReject->fresh()->refund_percent);
    }

    public function test_late_accept_shows_error(): void
    {
        $booking = Booking::factory()->create(['confirm_deadline' => now()->subMinute()]);

        $this->actingAs($booking->partner, 'partner')
            ->post("/mitra/pesanan/{$booking->id}/terima")
            ->assertSessionHas('error');
    }

    public function test_cannot_touch_other_partners_booking(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs(Partner::factory()->create(), 'partner')
            ->post("/mitra/pesanan/{$booking->id}/terima")
            ->assertForbidden();
    }
}
