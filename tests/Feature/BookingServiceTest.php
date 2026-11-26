<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Exceptions\BookingNotAllowed;
use App\Exceptions\InvalidBookingTransition;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BookingServiceTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(BookingService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function input(array $override = []): array
    {
        return array_merge([
            'start_date' => today()->addDays(3)->toDateString(),
            'end_date' => today()->addDays(6)->toDateString(),
            'deliver' => true,
            'delivery_address' => 'Hotel Tugu, Kamar 12',
            'note' => null,
            'payment_method' => 'qris',
            'gps_consent' => true,
        ], $override);
    }

    public function test_create_stores_pending_booking_with_prices(): void
    {
        $user = User::factory()->kycVerified()->create();
        $vehicle = Vehicle::factory()->create();

        $booking = $this->service->create($user, $vehicle, $this->input());

        $this->assertSame(BookingStatus::MenungguKonfirmasi, $booking->status);
        $this->assertSame($vehicle->partner_id, $booking->partner_id);
        $this->assertSame(275000, $booking->total);
        $this->assertSame(237600, $booking->partner_payout);
        $this->assertNotNull($booking->gps_consent_at);
        $this->assertEqualsWithDelta(60, now()->diffInMinutes($booking->confirm_deadline), 1);
        $this->assertStringStartsWith('RL-', $booking->code);
    }

    public function test_create_rejects_overlapping_dates(): void
    {
        $vehicle = Vehicle::factory()->create();
        Booking::factory()->for($vehicle)->create([
            'start_date' => today()->addDays(3), 'end_date' => today()->addDays(6),
        ]);

        $this->expectException(BookingNotAllowed::class);
        $this->expectExceptionMessage('Kendaraan sudah dipesan di tanggal itu');

        $this->service->create(User::factory()->kycVerified()->create(), $vehicle, $this->input([
            'start_date' => today()->addDays(5)->toDateString(),
            'end_date' => today()->addDays(7)->toDateString(),
        ]));
    }

    public function test_back_to_back_dates_are_allowed(): void
    {
        $vehicle = Vehicle::factory()->create();
        Booking::factory()->for($vehicle)->create([
            'start_date' => today()->addDays(3), 'end_date' => today()->addDays(6),
        ]);

        $booking = $this->service->create(User::factory()->kycVerified()->create(), $vehicle, $this->input([
            'start_date' => today()->addDays(6)->toDateString(),
            'end_date' => today()->addDays(8)->toDateString(),
        ]));

        $this->assertSame(BookingStatus::MenungguKonfirmasi, $booking->status);
    }

    public function test_create_rejects_unavailable_vehicle(): void
    {
        $this->expectExceptionMessage('Kendaraan ini sedang tidak tersedia.');

        $this->service->create(User::factory()->kycVerified()->create(), Vehicle::factory()->create(['is_available' => false]), $this->input());
    }

    public function test_create_rejects_user_without_kyc(): void
    {
        $this->expectExceptionMessage('Verifikasi identitas');

        $this->service->create(User::factory()->create(), Vehicle::factory()->create(), $this->input());
    }

    public function test_create_requires_gps_consent(): void
    {
        $this->expectExceptionMessage('Setujui pelacakan GPS');

        $this->service->create(User::factory()->kycVerified()->create(), Vehicle::factory()->create(), $this->input(['gps_consent' => false]));
    }

    public function test_hand_over_before_start_date_is_refused(): void
    {
        $booking = Booking::factory()->confirmed()->create(['start_date' => today()->addDays(3)]);

        $this->expectException(InvalidBookingTransition::class);
        $this->service->handOver($booking);
    }

    public function test_full_happy_path(): void
    {
        $booking = Booking::factory()->create(['start_date' => today(), 'end_date' => today()->addDays(2)]);

        $this->service->accept($booking);
        $this->assertSame(BookingStatus::Dikonfirmasi, $booking->fresh()->status);

        $this->service->handOver($booking);
        $this->assertSame(BookingStatus::Berjalan, $booking->fresh()->status);

        $this->service->complete($booking);
        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::Selesai, $fresh->status);
        $this->assertSame('released', $fresh->payout_status);

        $this->service->rate($booking, 5, 'Motor bersih');
        $this->assertSame(5, $booking->fresh()->rating);
    }

    public function test_cannot_rate_twice(): void
    {
        $booking = Booking::factory()->completed()->create(['rating' => 4]);

        $this->expectException(InvalidBookingTransition::class);
        $this->service->rate($booking, 5, null);
    }

    public function test_invalid_transition_throws(): void
    {
        $booking = Booking::factory()->create();

        $this->expectException(InvalidBookingTransition::class);
        $this->service->complete($booking);
    }

    public function test_accept_after_deadline_throws(): void
    {
        $booking = Booking::factory()->create(['confirm_deadline' => now()->subMinute()]);

        $this->expectExceptionMessage('Batas waktu konfirmasi sudah lewat');
        $this->service->accept($booking);
    }

    public function test_reject_refunds_everything(): void
    {
        $booking = Booking::factory()->create();

        $this->service->reject($booking);

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::Ditolak, $fresh->status);
        $this->assertSame(100, $fresh->refund_percent);
        $this->assertSame(260000, $fresh->refund_amount);
    }

    public function test_cancel_before_confirmation_refunds_everything(): void
    {
        $booking = Booking::factory()->create(['start_date' => today()->addDay()]);

        $this->service->cancelByCustomer($booking);

        $this->assertSame(100, $booking->fresh()->refund_percent);
    }

    public function test_cancel_after_confirmation_follows_time_rules(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');

        $cases = ['2026-12-04' => 100, '2026-12-03' => 50, '2026-12-02' => 0];
        foreach ($cases as $start => $percent) {
            $booking = Booking::factory()->confirmed()->create(['start_date' => $start, 'end_date' => '2026-12-06']);

            $this->service->cancelByCustomer($booking);

            $fresh = $booking->fresh();
            $this->assertSame(BookingStatus::Dibatalkan, $fresh->status);
            $this->assertSame($percent, $fresh->refund_percent, "mulai $start");
            $this->assertSame((int) round(260000 * $percent / 100), $fresh->refund_amount);
        }
    }

    public function test_expire_overdue_only_touches_late_pending_bookings(): void
    {
        $late = Booking::factory()->create(['confirm_deadline' => now()->subMinutes(5)]);
        $fresh = Booking::factory()->create(['confirm_deadline' => now()->addMinutes(30)]);
        $confirmed = Booking::factory()->confirmed()->create(['confirm_deadline' => now()->subMinutes(5)]);

        $this->assertSame(1, $this->service->expireOverdue());

        $this->assertSame(BookingStatus::Kedaluwarsa, $late->fresh()->status);
        $this->assertSame(100, $late->fresh()->refund_percent);
        $this->assertSame(BookingStatus::MenungguKonfirmasi, $fresh->fresh()->status);
        $this->assertSame(BookingStatus::Dikonfirmasi, $confirmed->fresh()->status);
    }

    public function test_completing_rental_resolves_open_alerts(): void
    {
        $booking = Booking::factory()->active()->create();
        $alert = \App\Models\TrackingAlert::create([
            'vehicle_id' => $booking->vehicle_id, 'booking_id' => $booking->id,
            'type' => 'keluar_zona', 'lat' => -7.4, 'lng' => 110.36,
        ]);

        $this->service->complete($booking);

        $this->assertSame('resolved', $alert->fresh()->status);
    }
}
