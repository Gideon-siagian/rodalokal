<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\KendaraanDikembalikan;
use App\Notifications\PesananBaru;
use App\Notifications\PesananDibatalkanPelanggan;
use App\Notifications\PesananDiterima;
use App\Notifications\PesananDitutup;
use App\Notifications\SewaSelesai;
use App\Services\BookingService;
use App\Services\DamageClaimService;
use App\Services\KycReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BookingNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        return [
            'start_date' => today()->addDays(3)->toDateString(), 'end_date' => today()->addDays(5)->toDateString(),
            'deliver' => false, 'delivery_address' => null, 'note' => null, 'payment_method' => 'qris', 'gps_consent' => true,
        ];
    }

    private function service(): BookingService
    {
        return app(BookingService::class);
    }

    public function test_new_booking_notifies_partner_only_when_kyc_verified(): void
    {
        Notification::fake();

        $verified = $this->service()->create(User::factory()->kycVerified()->create(), Vehicle::factory()->create(), $this->data());
        Notification::assertSentTo($verified->partner, PesananBaru::class);

        $held = $this->service()->create(User::factory()->kycPending()->create(), Vehicle::factory()->create(), $this->data());
        Notification::assertNotSentTo($held->partner, PesananBaru::class);

        app(KycReview::class)->approve($held->user);
        Notification::assertSentTo($held->partner, PesananBaru::class);
    }

    public function test_accept_reject_expire_notify_customer(): void
    {
        Notification::fake();

        $a = Booking::factory()->create();
        $this->service()->accept($a);
        Notification::assertSentTo($a->user, PesananDiterima::class, fn ($n) => $n->toArray($a->user)['url'] === route('bookings.show', $a));

        $b = Booking::factory()->create();
        $this->service()->reject($b);
        Notification::assertSentTo($b->user, PesananDitutup::class, fn ($n) => str_contains($n->toArray($b->user)['title'], 'ditolak'));

        $c = Booking::factory()->create(['confirm_deadline' => now()->subMinute()]);
        $this->service()->expireOverdue();
        Notification::assertSentTo($c->user, PesananDitutup::class, fn ($n) => str_contains($n->toArray($c->user)['title'], 'kedaluwarsa'));
    }

    public function test_customer_cancel_and_return_flow_notifications(): void
    {
        Notification::fake();

        $cancel = Booking::factory()->create();
        $this->service()->cancelByCustomer($cancel);
        Notification::assertSentTo($cancel->partner, PesananDibatalkanPelanggan::class);

        $running = Booking::factory()->active()->create();
        $this->service()->requestReturn($running);
        Notification::assertSentTo($running->partner, KendaraanDikembalikan::class);

        $this->service()->confirmReturn($running->fresh(), 'mitra');
        Notification::assertSentTo($running->user, SewaSelesai::class);
    }

    public function test_return_with_claim_sends_no_sewa_selesai(): void
    {
        Notification::fake();
        $booking = Booking::factory()->returnRequested()->create(['deposit' => 300000]);

        app(DamageClaimService::class)->fileClaim($booking, 100000, 'Lecet di bodi samping kiri.', ['claims/x/1.jpg']);

        Notification::assertNotSentTo($booking->user, SewaSelesai::class);
    }

    public function test_mail_content_is_indonesian_and_branded(): void
    {
        $booking = Booking::factory()->create();
        $mail = (new PesananDiterima($booking))->toMail($booking->user);

        $this->assertSame("Pesanan {$booking->code} diterima rental · Rodalokal", $mail->subject);
        $this->assertSame('Halo, '.$booking->user->name, $mail->greeting);
    }
}
