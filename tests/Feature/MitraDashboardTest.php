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
            ->assertSee('Kamu terima Rp224.400');

        $this->get('/mitra/pendapatan')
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

    public function test_partner_confirms_return_from_dashboard(): void
    {
        $partner = Partner::factory()->create();
        $booking = Booking::factory()->for(Vehicle::factory()->for($partner))->returnRequested()->create();

        $this->actingAs($partner, 'partner')->get('/mitra')
            ->assertOk()
            ->assertSee('Menunggu konfirmasi pengembalian')
            ->assertSee('Konfirmasi kendaraan kembali');

        $this->post("/mitra/pesanan/{$booking->id}/kembali")
            ->assertRedirect('/mitra')
            ->assertSessionHas('success', 'Pengembalian dikonfirmasi. Dana dicairkan 1×24 jam.');

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::Selesai, $fresh->status);
        $this->assertSame('mitra', $fresh->return_confirmed_by);
    }

    public function test_partner_can_confirm_running_rental_returned_without_customer_button(): void
    {
        $partner = Partner::factory()->create();
        $booking = Booking::factory()->for(Vehicle::factory()->for($partner))->active()->create();

        $this->actingAs($partner, 'partner')->post("/mitra/pesanan/{$booking->id}/kembali");

        $this->assertSame(BookingStatus::Selesai, $booking->fresh()->status);
    }

    public function test_other_partner_cannot_confirm_return(): void
    {
        $booking = Booking::factory()->returnRequested()->create();

        $this->actingAs(Partner::factory()->create(), 'partner')
            ->post("/mitra/pesanan/{$booking->id}/kembali")
            ->assertForbidden();
    }

    public function test_new_order_card_and_tabs_on_orders_page(): void
    {
        $partner = Partner::factory()->create();
        $vehicle = Vehicle::factory()->for($partner)->create();
        $waiting = Booking::factory()->for($vehicle)->for(User::factory()->kycVerified())->create();
        Booking::factory()->for($vehicle)->returnRequested()->create(['start_date' => today()->subDays(3), 'end_date' => today()->subDay()]);

        $this->actingAs($partner, 'partner')->get('/mitra')
            ->assertOk()
            ->assertSee('data-incoming-card', false)
            ->assertSee($waiting->code)
            ->assertSee('Terima pesanan')
            ->assertSeeInOrder(['Berjalan', 'Kembali', 'Klaim'])
            ->assertDontSee('Riwayat &amp; pencairan', false);
    }

    public function test_location_banner_only_when_location_not_set(): void
    {
        $atCenter = Partner::factory()->create();
        $atCenter->update(['lat' => $atCenter->city->center_lat, 'lng' => $atCenter->city->center_lng]);
        $precise = Partner::factory()->create();

        $this->actingAs($atCenter, 'partner')->get('/mitra')->assertSee('Lokasi rentalmu belum diatur');
        $this->actingAs($precise, 'partner')->get('/mitra')->assertDontSee('Lokasi rentalmu belum diatur');
    }
}
