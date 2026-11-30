<?php

namespace Tests\Feature;

use App\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TampilanTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_layout_has_tinted_navbar_logo_footer_and_no_google_fonts(): void
    {
        $city = City::factory()->create();

        $this->get(route('search', $city))
            ->assertOk()
            ->assertSee('data-logo="rodalokal"', false)
            ->assertSee('Daftarkan rental')
            ->assertSee('data-site-footer', false)
            ->assertDontSee('Mitra rental')
            ->assertDontSee('fonts.googleapis.com');
    }

    public function test_mitra_layout_has_sidebar_with_partner_info(): void
    {
        $partner = \App\Models\Partner::factory()->create(['name' => 'Rental Uji Tampilan']);

        $this->actingAs($partner, 'partner')->get('/mitra')
            ->assertOk()
            ->assertSee('data-mitra-sidebar', false)
            ->assertSee('Rental Uji Tampilan')
            ->assertSee('Profil rental')
            ->assertDontSee('fonts.googleapis.com');
    }
}
