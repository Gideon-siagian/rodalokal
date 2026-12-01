<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\GpsPosition;
use App\Models\Partner;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\KtpDisetujui;
use App\Notifications\KtpDitolak;
use App\Notifications\KtpMenunggu;
use App\Notifications\MitraBaru;
use App\Notifications\PeringatanLacak;
use App\Notifications\StatusMitraBerubah;
use App\Services\KycReview;
use App\Services\PartnerReview;
use App\Services\TrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->kycVerified()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_kyc_upload_notifies_admins_and_review_notifies_customer(): void
    {
        Notification::fake();
        Storage::fake('local');
        $admin = $this->admin();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('checkout.store', Vehicle::factory()->create()), [
            'name' => 'Pelanggan Baru', 'phone' => '081211112222',
            'start_date' => today()->addDays(3)->toDateString(), 'end_date' => today()->addDays(5)->toDateString(),
            'payment_method' => 'qris', 'gps_consent' => '1',
            'ktp' => UploadedFile::fake()->image('ktp.jpg'), 'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ]);
        Notification::assertSentTo($admin, KtpMenunggu::class);

        app(KycReview::class)->approve($user->fresh());
        Notification::assertSentTo($user, KtpDisetujui::class);

        $other = User::factory()->kycPending()->create();
        Booking::factory()->create(['user_id' => $other->id]);
        app(KycReview::class)->reject($other, 'Foto KTP buram');
        Notification::assertSentTo($other, KtpDitolak::class, fn ($n) => str_contains($n->toArray($other)['body'], 'Foto KTP buram') && str_contains($n->toArray($other)['body'], '1 pesanan'));
    }

    public function test_no_admin_notification_when_user_is_already_verified(): void
    {
        Notification::fake();
        $admin = $this->admin();

        $this->actingAs(User::factory()->kycVerified()->create())->post(route('checkout.store', Vehicle::factory()->create()), [
            'name' => 'Pelanggan Lama', 'phone' => '081211112222',
            'start_date' => today()->addDays(3)->toDateString(), 'end_date' => today()->addDays(5)->toDateString(),
            'payment_method' => 'qris', 'gps_consent' => '1',
        ]);

        Notification::assertNotSentTo($admin, KtpMenunggu::class);
    }

    public function test_partner_registration_and_status_changes(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $city = City::factory()->create();

        $this->post('/mitra/register', [
            'name' => 'Rental Baru', 'email' => 'baru@rodalokal.test', 'phone' => '081200001111',
            'address' => 'Jl. Magelang Km 5', 'area' => 'Mlati, Sleman', 'city_id' => $city->id,
            'lat' => $city->center_lat, 'lng' => $city->center_lng,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ]);
        Notification::assertSentTo($admin, MitraBaru::class);

        $partner = Partner::where('email', 'baru@rodalokal.test')->firstOrFail();
        app(PartnerReview::class)->approve($partner);
        Notification::assertSentTo($partner, StatusMitraBerubah::class, fn ($n) => str_contains($n->toArray($partner)['title'], 'aktif'));

        app(PartnerReview::class)->suspend($partner->fresh(), 'Banyak keluhan pelanggan');
        Notification::assertSentTo($partner, StatusMitraBerubah::class, fn ($n) => str_contains($n->toArray($partner)['body'], 'Banyak keluhan pelanggan'));
    }

    public function test_partner_status_text_is_frozen_at_dispatch(): void
    {
        $partner = Partner::factory()->create();
        $notification = new StatusMitraBerubah($partner, \App\Enums\PartnerStatus::Suspended, 'Banyak keluhan');

        $partner->forceFill(['status' => \App\Enums\PartnerStatus::Active, 'status_reason' => null])->save();
        $data = $notification->toArray($partner);

        $this->assertStringContainsString('ditangguhkan', $data['title']);
        $this->assertStringContainsString('Banyak keluhan', $data['body']);
    }

    public function test_kyc_rejection_with_waiting_booking_sends_only_ktp_ditolak(): void
    {
        Notification::fake();
        $user = User::factory()->kycPending()->create();
        Booking::factory()->create(['user_id' => $user->id]);

        app(KycReview::class)->reject($user, 'Foto KTP buram');

        Notification::assertSentToTimes($user, KtpDitolak::class, 1);
        Notification::assertNotSentTo($user, \App\Notifications\PesananDitutup::class);
    }

    public function test_signal_loss_alert_notifies_partner(): void
    {
        Notification::fake();
        $booking = Booking::factory()->active()->create(['handed_over_at' => now()->subMinutes(30)]);
        GpsPosition::create([
            'vehicle_id' => $booking->vehicle_id, 'booking_id' => $booking->id,
            'lat' => -7.79, 'lng' => 110.36, 'speed_kmh' => 20, 'recorded_at' => now()->subMinutes(12),
        ]);

        $this->assertSame(1, app(TrackingService::class)->detectSignalLoss());

        Notification::assertSentTo($booking->partner, PeringatanLacak::class, fn ($n) => str_contains($n->toArray($booking->partner)['title'], 'Sinyal GPS'));
    }

    public function test_leaving_zone_notifies_partner_once(): void
    {
        Notification::fake();
        $booking = Booking::factory()->active()->create();

        app(TrackingService::class)->ingest($booking->vehicle, -7.40, 110.36, 70, now());
        app(TrackingService::class)->ingest($booking->vehicle, -7.35, 110.36, 72, now());

        Notification::assertSentToTimes($booking->partner, PeringatanLacak::class, 1);
        Notification::assertSentTo($booking->partner, PeringatanLacak::class, fn ($n) => str_contains($n->toArray($booking->partner)['title'], 'keluar zona'));
    }
}
