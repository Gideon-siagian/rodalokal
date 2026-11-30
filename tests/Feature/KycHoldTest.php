<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\BookingService;
use App\Services\KycReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KycHoldTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        return [
            'start_date' => today()->addDays(3)->toDateString(), 'end_date' => today()->addDays(5)->toDateString(),
            'deliver' => false, 'delivery_address' => null, 'note' => null, 'payment_method' => 'qris', 'gps_consent' => true,
        ];
    }

    private function heldBooking(array $attributes = []): Booking
    {
        return Booking::factory()->create([
            'user_id' => User::factory()->kycPending(),
            'confirm_deadline' => null,
            ...$attributes,
        ]);
    }

    public function test_pending_kyc_booking_has_no_deadline_and_verified_one_does(): void
    {
        $service = app(BookingService::class);

        $held = $service->create(User::factory()->kycPending()->create(), Vehicle::factory()->create(), $this->data());
        $this->assertNull($held->confirm_deadline);
        $this->assertTrue($held->isAwaitingKyc());
        $this->assertNull($held->minutesLeftToConfirm());

        $normal = $service->create(User::factory()->kycVerified()->create(), Vehicle::factory()->create(), $this->data());
        $this->assertEqualsWithDelta(60, now()->diffInMinutes($normal->confirm_deadline), 1);
        $this->assertFalse($normal->isAwaitingKyc());
    }

    public function test_approval_starts_the_countdown_and_partner_can_accept(): void
    {
        $booking = $this->heldBooking(['created_at' => now()->subHours(5)]);

        app(KycReview::class)->approve($booking->user);

        $booking->refresh();
        $this->assertNotNull($booking->confirm_deadline);
        $this->assertEqualsWithDelta(60, now()->diffInMinutes($booking->confirm_deadline), 1);

        app(BookingService::class)->accept($booking->fresh());
        $this->assertSame(BookingStatus::Dikonfirmasi, $booking->fresh()->status);
    }

    public function test_regular_expiry_ignores_held_bookings(): void
    {
        $booking = $this->heldBooking(['created_at' => now()->subHours(3)]);

        app(BookingService::class)->expireOverdue();

        $this->assertSame(BookingStatus::MenungguKonfirmasi, $booking->fresh()->status);
    }

    public function test_stale_holds_expire_after_24_hours_or_on_pickup_day(): void
    {
        $fresh = $this->heldBooking(['created_at' => now()->subHours(2)]);
        $old = $this->heldBooking(['created_at' => now()->subHours(25)]);
        $pickupToday = $this->heldBooking(['created_at' => now()->subHour(), 'start_date' => today(), 'end_date' => today()->addDays(2)]);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame(BookingStatus::MenungguKonfirmasi, $fresh->fresh()->status);
        foreach ([$old, $pickupToday] as $b) {
            $b->refresh();
            $this->assertSame(BookingStatus::Kedaluwarsa, $b->status);
            $this->assertSame(100, $b->refund_percent);
            $this->assertSame('Verifikasi KTP belum selesai sebelum batas waktu', $b->cancel_reason);
        }
    }

    public function test_held_bookings_are_listed_after_acceptable_ones(): void
    {
        $vehicle = Vehicle::factory()->create();
        $held = $this->heldBooking(['vehicle_id' => $vehicle->id, 'created_at' => now()->subHours(2)]);
        $normal = Booking::factory()->create(['vehicle_id' => $vehicle->id, 'confirm_deadline' => now()->addMinutes(30)]);

        $this->actingAs($vehicle->partner, 'partner')->get('/mitra')->assertSeeInOrder([$normal->code, $held->code]);
    }

    public function test_views_show_waiting_for_kyc_texts(): void
    {
        $booking = $this->heldBooking();
        $admin = User::factory()->kycVerified()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($booking->partner, 'partner')->get('/mitra')->assertSee('Menunggu verifikasi KTP penyewa')->assertDontSee('Jawab dalam');
        $this->actingAs($booking->user)->get(route('bookings.show', $booking))->assertSee('Batas jawab rental mulai setelah KTP disetujui');
        $this->actingAs($admin)->get(route('admin.kyc.show', $booking->user))->assertSee('batal otomatis');
    }
}
