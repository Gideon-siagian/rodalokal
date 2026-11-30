<?php

namespace Tests\Feature;

use App\Exceptions\BookingNotAllowed;
use App\Models\Booking;
use App\Models\Message;
use App\Models\Partner;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InactivePartnerTest extends TestCase
{
    use RefreshDatabase;

    private function pendingVehicle(): Vehicle
    {
        return Vehicle::factory()->for(Partner::factory()->create(['name' => 'Rental Belum Aktif', 'status' => 'pending']))->create();
    }

    private function payload(): array
    {
        return [
            'name' => 'Budi Santoso',
            'phone' => '0812 1111 2222',
            'start_date' => today()->addDays(3)->toDateString(),
            'end_date' => today()->addDays(6)->toDateString(),
            'payment_method' => 'qris',
            'gps_consent' => '1',
        ];
    }

    public function test_vehicle_page_is_404(): void
    {
        $this->get(route('vehicles.show', $this->pendingVehicle()))->assertNotFound();
    }

    public function test_checkout_page_is_404(): void
    {
        $this->actingAs(User::factory()->kycVerified()->create())
            ->get(route('checkout.create', $this->pendingVehicle()))->assertNotFound();
    }

    public function test_checkout_store_is_404_and_creates_no_booking(): void
    {
        $this->actingAs(User::factory()->kycVerified()->create())
            ->post(route('checkout.store', $this->pendingVehicle()), $this->payload())->assertNotFound();

        $this->assertSame(0, Booking::count());
    }

    public function test_compare_does_not_list_it(): void
    {
        $pending = $this->pendingVehicle();
        $active = Vehicle::factory()->for(Partner::factory()->create(['city_id' => $pending->city_id, 'name' => 'Rental Aktif']))->create(['city_id' => $pending->city_id]);

        $this->post(route('compare.add', $pending));
        $this->post(route('compare.add', $active));

        $this->get('/bandingkan')->assertOk()->assertDontSee('Rental Belum Aktif');
    }

    public function test_compare_hides_vehicle_whose_partner_became_inactive(): void
    {
        $vehicle = Vehicle::factory()->for(Partner::factory()->create(['name' => 'Rental Nanti Nonaktif']))->create();
        $this->post(route('compare.add', $vehicle));
        $vehicle->partner->forceFill(['status' => 'suspended'])->save();

        $this->get('/bandingkan')->assertOk()->assertDontSee('Rental Nanti Nonaktif');
    }

    public function test_chat_is_404(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('chat.store', $this->pendingVehicle()), ['body' => 'Halo'])->assertNotFound();

        $this->assertSame(0, Message::count());
    }

    public function test_booking_service_refuses(): void
    {
        $this->expectException(BookingNotAllowed::class);
        $this->expectExceptionMessage('Rental ini sedang tidak menerima pesanan.');

        app(BookingService::class)->create(User::factory()->kycVerified()->create(), $this->pendingVehicle(), $this->payload());
    }

    public function test_pending_partner_cannot_accept_a_booking(): void
    {
        $partner = Partner::factory()->create(['status' => 'pending']);
        $booking = Booking::factory()->create(['partner_id' => $partner->id, 'user_id' => User::factory()->kycVerified()]);

        $this->actingAs($partner, 'partner')->post("/mitra/pesanan/{$booking->id}/terima")
            ->assertSessionHas('error', 'Rentalmu belum aktif. Pesanan bisa diterima setelah diverifikasi admin.');
    }
}
