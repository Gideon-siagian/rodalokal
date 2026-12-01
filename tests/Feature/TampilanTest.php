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
            ->assertSee('data-site-header', false)
            ->assertSee('Sewa motor')
            ->assertSee('Sewa mobil')
            ->assertSee('Cara kerja')
            ->assertSee('Jadi mitra rental')
            ->assertSee('data-site-footer', false)
            ->assertSee($city->name)
            ->assertDontSee('Mitra rental')
            ->assertDontSee('fonts.googleapis.com');
    }

    public function test_customer_auth_pages_use_auth_layout_in_indonesian_without_laravel_logo(): void
    {
        foreach (['/login' => 'Lupa sandi?', '/register' => 'Ulangi kata sandi', '/forgot-password' => 'Kirim tautan reset'] as $url => $text) {
            $this->get($url)
                ->assertOk()
                ->assertSee('data-auth-layout', false)
                ->assertSee('data-logo="rodalokal"', false)
                ->assertSee($text)
                ->assertDontSee('viewBox="0 0 316 316"', false)
                ->assertDontSee('fonts.googleapis.com');
        }
    }

    public function test_demo_accounts_only_shown_in_local_environment(): void
    {
        $this->get('/login')->assertDontSee('pelanggan@rodalokal.test');

        $this->app['env'] = 'local';
        $this->get('/login')->assertSee('pelanggan@rodalokal.test');
    }

    public function test_mitra_auth_pages_use_auth_layout(): void
    {
        foreach (['/mitra/login' => 'Masuk sebagai mitra rental', '/mitra/register' => 'Titik lokasi rental'] as $url => $text) {
            $this->get($url)->assertOk()->assertSee('data-auth-layout', false)->assertSee($text);
        }

        $this->get('/mitra/login')->assertDontSee('mitra@rodalokal.test');

        $this->app['env'] = 'local';
        $this->get('/mitra/login')->assertSee('mitra@rodalokal.test');
    }

    public function test_mitra_layout_has_sidebar_with_partner_info(): void
    {
        $partner = \App\Models\Partner::factory()->create(['name' => 'Rental Uji Tampilan']);

        $this->actingAs($partner, 'partner')->get('/mitra')
            ->assertOk()
            ->assertSee('data-mitra-sidebar', false)
            ->assertSeeInOrder(['data-mitra-sidebar', 'Rental Uji Tampilan', '</aside>'], false)
            ->assertSee('Profil rental')
            ->assertDontSee('fonts.googleapis.com');
    }

    public function test_search_page_has_photo_banner_rental_band_and_asetkita_cards(): void
    {
        $vehicle = \App\Models\Vehicle::factory()->create([
            'model' => 'Honda Scoopy', 'photo_path' => 'images/kendaraan/honda-scoopy.jpg',
        ]);

        $this->get(route('search', $vehicle->city))
            ->assertOk()
            ->assertSee('data-hero-banner', false)
            ->assertSee('images/kendaraan/honda-scoopy.jpg')
            ->assertSee('Rekomendasi di '.$vehicle->city->name)
            ->assertSee('Rental di '.$vehicle->city->name)
            ->assertSee($vehicle->partner->name)
            ->assertSee('Cara sewa di Rodalokal')
            ->assertSee('data-card-specs', false)
            ->assertSee($vehicle->rentLabel());
    }
}
