<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\DamageClaim;
use App\Models\User;
use App\Notifications\KlaimDiajukan;
use App\Notifications\KlaimDibantah;
use App\Notifications\KlaimDitanggapi;
use App\Notifications\KlaimSelesaiMitra;
use App\Notifications\KlaimSelesaiPelanggan;
use App\Services\DamageClaimService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ClaimNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_claim_lifecycle_notifications(): void
    {
        Notification::fake();
        $admin = User::factory()->kycVerified()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $service = app(DamageClaimService::class);

        $booking = Booking::factory()->returnRequested()->create(['deposit' => 300000]);
        $claim = $service->fileClaim($booking, 150000, 'Spion kanan retak parah.', ['claims/x/1.jpg']);
        Notification::assertSentTo($booking->user, KlaimDiajukan::class, fn ($n) => str_contains($n->toArray($booking->user)['body'], 'Spion kanan retak parah.'));

        $service->dispute($claim, 'Retak itu sudah ada sebelum saya sewa.');
        Notification::assertSentTo($booking->partner, KlaimDitanggapi::class);
        Notification::assertSentTo($admin, KlaimDibantah::class);

        $service->decide($claim->fresh(), 50000, 'Hanya sebagian kerusakan yang baru.');
        Notification::assertSentTo($booking->user, KlaimSelesaiPelanggan::class);
        Notification::assertSentTo($booking->partner, KlaimSelesaiMitra::class);
    }

    public function test_accept_and_auto_accept_notify(): void
    {
        Notification::fake();
        $service = app(DamageClaimService::class);

        $claim = DamageClaim::factory()->create();
        $service->accept($claim);
        Notification::assertSentTo($claim->booking->partner, KlaimDitanggapi::class, fn ($n) => str_contains($n->toArray($claim->booking->partner)['title'], 'diterima'));
        Notification::assertNotSentTo($claim->booking->partner, KlaimSelesaiMitra::class);
        Notification::assertSentTo($claim->booking->partner, KlaimDitanggapi::class, fn ($n) => str_contains($n->toArray($claim->booking->partner)['body'], 'masuk ke pendapatanmu, dicairkan 1×24 jam.'));

        $old = DamageClaim::factory()->create(['created_at' => now()->subHours(49)]);
        $service->autoAcceptExpired();
        Notification::assertSentTo($old->booking->user, KlaimSelesaiPelanggan::class);
        Notification::assertSentTo($old->booking->partner, KlaimSelesaiMitra::class);
    }

    public function test_partner_claim_notifications_link_to_claims_page(): void
    {
        $claim = DamageClaim::factory()->create();
        $partner = $claim->booking->partner;

        $this->assertSame(route('mitra.claims.index'), (new KlaimDitanggapi($claim, true, 'x'))->toArray($partner)['url']);
        $this->assertSame(route('mitra.claims.index'), (new KlaimSelesaiMitra($claim))->toArray($partner)['url']);
    }

    public function test_responded_text_is_frozen_at_dispatch(): void
    {
        $claim = DamageClaim::factory()->create();
        $notification = new KlaimDitanggapi($claim, true, 'Retak itu sudah ada.');

        $claim->update(['status' => \App\Enums\DamageClaimStatus::Diputuskan]);
        $data = $notification->toArray($claim->booking->partner);

        $this->assertStringContainsString('dibantah', $data['title']);
        $this->assertStringContainsString('Retak itu sudah ada', $data['body']);
    }

    public function test_completed_claim_mail_states_refunded_deposit(): void
    {
        $claim = DamageClaim::factory()->create();
        app(DamageClaimService::class)->accept($claim);

        $body = (new KlaimSelesaiPelanggan($claim->fresh()))->toArray($claim->booking->user)['body'];

        $this->assertStringContainsString('Potongan deposit '.rupiah(150000), $body);
        $this->assertStringContainsString('Sisa deposit '.rupiah(150000), $body);
    }
}
