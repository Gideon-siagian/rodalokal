<?php

namespace Tests\Feature;

use App\Enums\PartnerStatus;
use App\Exceptions\InvalidReviewAction;
use App\Models\City;
use App\Models\Partner;
use App\Models\Vehicle;
use App\Services\PartnerReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_partner_is_pending_can_log_in_sees_banner_and_is_hidden_from_search(): void
    {
        $city = City::factory()->create();

        $this->post('/mitra/register', [
            'name' => 'Rental Baru', 'email' => 'baru@rodalokal.test', 'phone' => '081200001111',
            'address' => 'Jl. Magelang Km 5', 'area' => 'Mlati, Sleman', 'city_id' => $city->id,
            'lat' => $city->center_lat, 'lng' => $city->center_lng,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('mitra.dashboard'));

        $partner = Partner::where('email', 'baru@rodalokal.test')->firstOrFail();
        $this->assertSame(PartnerStatus::Pending, $partner->status);

        $this->get('/mitra')->assertOk()->assertSee('Rentalmu sedang diverifikasi admin');

        Vehicle::factory()->for($partner)->for($city)->create(['model' => 'Motor Rahasia']);
        $this->get(route('search', $city))->assertDontSee('Motor Rahasia');
    }

    public function test_valid_transitions(): void
    {
        $review = app(PartnerReview::class);
        $partner = Partner::factory()->create(['status' => 'pending']);

        $review->reject($partner, 'Dokumen usaha tidak lengkap');
        $this->assertSame(PartnerStatus::Rejected, $partner->fresh()->status);
        $this->assertSame('Dokumen usaha tidak lengkap', $partner->fresh()->status_reason);

        $review->approve($partner->fresh());
        $this->assertSame(PartnerStatus::Active, $partner->fresh()->status);
        $this->assertNull($partner->fresh()->status_reason);
        $this->assertNotNull($partner->fresh()->reviewed_at);

        $review->suspend($partner->fresh(), 'Banyak keluhan pelanggan');
        $this->assertSame(PartnerStatus::Suspended, $partner->fresh()->status);

        $review->reactivate($partner->fresh());
        $this->assertSame(PartnerStatus::Active, $partner->fresh()->status);
    }

    public function test_invalid_transition_is_rejected(): void
    {
        $this->expectException(InvalidReviewAction::class);

        app(PartnerReview::class)->suspend(Partner::factory()->create(['status' => 'pending']), 'Alasan uji');
    }

    public function test_suspended_partner_cannot_log_in_and_sees_reason(): void
    {
        Partner::factory()->create(['email' => 'tangguh@rodalokal.test', 'status' => 'suspended', 'status_reason' => 'Banyak keluhan']);

        $this->post('/mitra/login', ['email' => 'tangguh@rodalokal.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Akun rental ditangguhkan: Banyak keluhan']);
        $this->assertGuest('partner');
    }

    public function test_active_session_is_logged_out_after_suspension(): void
    {
        $partner = Partner::factory()->create();
        $this->actingAs($partner, 'partner')->get('/mitra')->assertOk();

        app(PartnerReview::class)->suspend($partner, 'Pelanggaran aturan');

        $this->get('/mitra')->assertRedirect(route('mitra.login'));
        $this->assertGuest('partner');
    }

    public function test_suspended_partner_gets_json_401_on_json_request(): void
    {
        $partner = Partner::factory()->create();
        $this->actingAs($partner, 'partner');

        app(PartnerReview::class)->suspend($partner, 'Pelanggaran aturan');

        $this->getJson('/mitra/lacak/data')
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Akun rental ditangguhkan: Pelanggaran aturan']);
        $this->assertGuest('partner');
    }

    public function test_rejected_partner_can_log_in_and_sees_reason(): void
    {
        Partner::factory()->create(['email' => 'tolak@rodalokal.test', 'status' => 'rejected', 'status_reason' => 'Alamat tidak ditemukan']);

        $this->post('/mitra/login', ['email' => 'tolak@rodalokal.test', 'password' => 'password'])->assertRedirect('/mitra');
        $this->get('/mitra')->assertSee('Pendaftaran rental ditolak')->assertSee('Alamat tidak ditemukan');
    }
}
