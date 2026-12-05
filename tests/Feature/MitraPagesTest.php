<?php

namespace Tests\Feature;

use App\Enums\AlertType;
use App\Models\Booking;
use App\Models\Partner;
use App\Models\TrackingAlert;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_bottom_bar_badge_counts_waiting_orders(): void
    {
        $partner = Partner::factory()->create();
        $vehicle = Vehicle::factory()->for($partner)->create();
        Booking::factory()->for($vehicle)->count(2)->sequence(
            ['start_date' => today()->addDays(3), 'end_date' => today()->addDays(4)],
            ['start_date' => today()->addDays(8), 'end_date' => today()->addDays(9)],
        )->create();
        Booking::factory()->for($vehicle)->active()->create(['start_date' => today(), 'end_date' => today()->addDay()]);

        $this->actingAs($partner, 'partner')->get('/mitra/armada')
            ->assertOk()
            ->assertSee('data-incoming-count="2"', false)
            ->assertSee('data-mitra-tabbar', false)
            ->assertSeeInOrder(['data-mitra-tabbar', 'bg-accent px-1 text-[10px] font-bold text-ink">2</span>'], false);
    }

    public function test_dashboard_tab_query_preselects_panel_and_links_to_claims(): void
    {
        $partner = Partner::factory()->create();
        $this->actingAs($partner, 'partner');

        $this->get('/mitra?tab=klaim')->assertOk()
            ->assertSee("x-data=\"{ tab: 'klaim' }\"", false)
            ->assertSee(route('mitra.claims.index'));
        $this->get('/mitra?tab=sembarang')->assertSee("x-data=\"{ tab: 'berjalan' }\"", false);
        $this->get('/mitra')->assertSee("x-data=\"{ tab: 'berjalan' }\"", false);
    }

    public function test_suspended_partner_is_logged_out_from_new_pages(): void
    {
        foreach (['/mitra/pendapatan', '/mitra/klaim', '/mitra/lainnya'] as $url) {
            $partner = Partner::factory()->create();
            $this->actingAs($partner, 'partner')->get($url)->assertOk();

            app(\App\Services\PartnerReview::class)->suspend($partner, 'Pelanggaran aturan');

            $this->get($url)->assertRedirect(route('mitra.login'));
            $this->assertGuest('partner');
        }
    }

    public function test_tracking_tab_shows_alert_dot_only_with_open_alert(): void
    {
        $partner = Partner::factory()->create();
        $this->actingAs($partner, 'partner')->get('/mitra/armada')->assertDontSee('data-alert-dot', false);

        $booking = Booking::factory()->for(Vehicle::factory()->for($partner))->active()->create();
        TrackingAlert::create([
            'vehicle_id' => $booking->vehicle_id, 'booking_id' => $booking->id,
            'type' => AlertType::KeluarZona, 'status' => 'open', 'lat' => -7.7, 'lng' => 110.4,
        ]);

        $this->get('/mitra/armada')->assertSee('data-alert-dot', false);
    }

    public function test_new_pages_require_partner_login(): void
    {
        foreach (['/mitra/pendapatan', '/mitra/klaim', '/mitra/lainnya'] as $url) {
            $this->get($url)->assertRedirect(route('mitra.login'));
        }
    }

    public function test_earnings_page_shows_payouts_and_status(): void
    {
        $partner = Partner::factory()->create();
        $vehicle = Vehicle::factory()->for($partner)->create();
        $done = Booking::factory()->for($vehicle)->completed()->create();

        $this->actingAs($partner, 'partner')->get('/mitra/pendapatan')
            ->assertOk()
            ->assertSee($done->code)
            ->assertSee(rupiah($done->partner_payout + $done->deposit_deduction))
            ->assertSee('Dicairkan')
            ->assertSee('Dana dicairkan 1×24 jam setelah sewa selesai');
    }

    public function test_earnings_marks_deposit_held_while_claim_open(): void
    {
        $claim = \App\Models\DamageClaim::factory()->create();

        $this->actingAs($claim->booking->partner, 'partner')->get('/mitra/pendapatan')
            ->assertSee('deposit ditahan (klaim berjalan)');
    }

    public function test_claims_page_lists_only_own_claims_with_outcome(): void
    {
        $claim = \App\Models\DamageClaim::factory()->disputed()->create();
        app(\App\Services\DamageClaimService::class)->decide($claim, 50000, 'Hanya bemper yang terbukti rusak baru.');
        $other = \App\Models\DamageClaim::factory()->create();

        $this->actingAs($claim->booking->partner, 'partner')->get('/mitra/klaim')
            ->assertOk()
            ->assertSee('Diputuskan admin')
            ->assertSee('potongan '.rupiah(50000))
            ->assertSee('Hanya bemper yang terbukti rusak baru.')
            ->assertDontSee($other->booking->code);
    }

    public function test_more_page_links_secondary_pages(): void
    {
        $partner = Partner::factory()->create();

        $this->actingAs($partner, 'partner')->get('/mitra/lainnya')
            ->assertOk()
            ->assertSee(route('mitra.earnings'))
            ->assertSee(route('mitra.claims.index'))
            ->assertSee(route('mitra.profile.edit'))
            ->assertSee(route('mitra.notifications.index'))
            ->assertSee(route('mitra.logout'));
    }
}
