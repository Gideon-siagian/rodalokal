<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CustomerBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_only_own_bookings(): void
    {
        $mine = Booking::factory()->create();
        $other = Booking::factory()->create();

        $this->actingAs($mine->user)->get(route('bookings.index'))
            ->assertOk()
            ->assertSee(route('bookings.show', $mine))
            ->assertDontSee(route('bookings.show', $other));
    }

    public function test_cannot_open_someone_elses_booking(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('bookings.show', $booking))->assertForbidden();
    }

    public function test_contact_is_hidden_until_confirmed(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($booking->user)->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Menunggu konfirmasi')
            ->assertDontSee('0812 3000 4101');

        $booking->update(['status' => BookingStatus::Dikonfirmasi]);

        $this->get(route('bookings.show', $booking))
            ->assertSee('0812 3000 4101')
            ->assertSee('Jl. Kaliurang Km 9');
    }

    public function test_cancel_pending_booking(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($booking->user)
            ->post(route('bookings.action', [$booking, 'batal']))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(BookingStatus::Dibatalkan, $booking->fresh()->status);
        $this->get(route('bookings.show', $booking))->assertSee('Rp260.000 (100%) dikembalikan');
    }

    public function test_handover_return_and_rate(): void
    {
        $booking = Booking::factory()->confirmed()->create(['start_date' => today(), 'end_date' => today()->addDays(2)]);
        $this->actingAs($booking->user);

        $this->post(route('bookings.action', [$booking, 'serah-terima']));
        $this->assertSame(BookingStatus::Berjalan, $booking->fresh()->status);
        $this->get(route('bookings.show', $booking))->assertSee('Pelacakan GPS aktif');

        $this->post(route('bookings.action', [$booking, 'kembali']))
            ->assertSessionHas('success', 'Pengembalian dicatat. Menunggu rental mengonfirmasi.');
        $this->assertSame(BookingStatus::MenungguKonfirmasiKembali, $booking->fresh()->status);

        app(\App\Services\BookingService::class)->confirmReturn($booking->fresh(), 'mitra');
        $this->assertSame(BookingStatus::Selesai, $booking->fresh()->status);

        $this->post(route('bookings.action', [$booking, 'nilai']), ['rating' => 5, 'review' => 'Mantap']);
        $this->assertSame(5, $booking->fresh()->rating);
    }

    public function test_invalid_transition_shows_error(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($booking->user)
            ->post(route('bookings.action', [$booking, 'kembali']))
            ->assertSessionHas('error', 'Pesanan berstatus "Menunggu konfirmasi" tidak bisa diubah dengan cara ini.');
    }

    public function test_late_cancel_shows_no_refund_text(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');

        $booking = Booking::factory()->confirmed()->create(['start_date' => '2026-12-02', 'end_date' => '2026-12-04']);

        $this->actingAs($booking->user)->post(route('bookings.action', [$booking, 'batal']));
        $this->get(route('bookings.show', $booking));
        $this->get(route('bookings.show', $booking))
            ->assertSee('Tidak ada pengembalian dana')
            ->assertDontSee('Rp0 (0%)');

        Carbon::setTestNow();
    }

    public function test_confirmed_booking_hides_directions_when_partner_has_no_precise_location(): void
    {
        $city = \App\Models\City::factory()->create();
        $partner = \App\Models\Partner::factory()->for($city)->create([
            'lat' => $city->center_lat,
            'lng' => $city->center_lng,
        ]);
        $booking = Booking::factory()->create([
            'vehicle_id' => \App\Models\Vehicle::factory()->for($partner)->create()->id,
            'status' => BookingStatus::Dikonfirmasi,
        ]);

        $this->actingAs($booking->user)->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Jl. Kaliurang Km 9')
            ->assertDontSee('Petunjuk arah');
    }

    public function test_waiting_return_page_shows_auto_confirm_deadline(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');

        try {
            $booking = Booking::factory()->returnRequested()->create(['return_requested_at' => '2026-12-01 08:00:00']);

            $this->actingAs($booking->user)->get(route('bookings.show', $booking))
                ->assertOk()
                ->assertSee('Menunggu rental mengonfirmasi pengembalian')
                ->assertSee('2 Des 08.00')
                ->assertSee('0812 3000 4101')
                ->assertDontSee('Kendaraan sudah saya kembalikan')
                ->assertDontSee('Pesanan dibatalkan');
        } finally {
            Carbon::setTestNow();
        }
    }
}
