<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Partner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_mitra_login(): void
    {
        $this->get('/mitra')->assertRedirect(route('mitra.login'));
    }

    public function test_partner_can_log_in_with_partner_guard(): void
    {
        $partner = Partner::factory()->create(['email' => 'mitra@rodalokal.test']);

        $this->post('/mitra/login', ['email' => 'mitra@rodalokal.test', 'password' => 'password'])
            ->assertRedirect(route('mitra.dashboard'));

        $this->assertAuthenticatedAs($partner, 'partner');
        $this->assertGuest('web');
    }

    public function test_wrong_password_shows_indonesian_error(): void
    {
        Partner::factory()->create(['email' => 'mitra@rodalokal.test']);

        $this->post('/mitra/login', ['email' => 'mitra@rodalokal.test', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
    }

    public function test_register_saves_chosen_location(): void
    {
        $city = City::factory()->create();

        $this->post('/mitra/register', [
            'name' => 'Rental Baru', 'email' => 'baru@rodalokal.test', 'phone' => '081200001111',
            'address' => 'Jl. Magelang Km 5', 'area' => 'Mlati, Sleman', 'city_id' => $city->id,
            'lat' => -7.7512, 'lng' => 110.3421,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('mitra.dashboard'));

        $partner = Partner::where('email', 'baru@rodalokal.test')->firstOrFail();
        $this->assertEqualsWithDelta(-7.7512, $partner->lat, 0.000001);
        $this->assertEqualsWithDelta(110.3421, $partner->lng, 0.000001);
        $this->assertSame((int) now()->year, $partner->since_year);
        $this->assertAuthenticatedAs($partner, 'partner');
    }

    public function test_register_rejects_point_outside_city_zone(): void
    {
        $city = City::factory()->create(['name' => 'Yogyakarta']);

        $this->post('/mitra/register', [
            'name' => 'Rental Jauh', 'email' => 'jauh@rodalokal.test', 'phone' => '081200001112',
            'address' => 'Jl. Sudirman', 'area' => 'Jakarta', 'city_id' => $city->id,
            'lat' => -6.2000, 'lng' => 106.8166,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors(['lat' => 'Titik lokasi harus di dalam wilayah Yogyakarta.']);

        $this->assertSame(0, Partner::count());
    }

    public function test_register_page_has_location_picker(): void
    {
        City::factory()->create();

        $this->get('/mitra/register')->assertOk()->assertSee('Pakai lokasi saya');
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        Partner::factory()->create(['email' => 'mitra@rodalokal.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/mitra/login', ['email' => 'mitra@rodalokal.test', 'password' => 'salah']);
        }

        $response = $this->post('/mitra/login', ['email' => 'mitra@rodalokal.test', 'password' => 'password']);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('email'));
        $this->assertGuest('partner');
    }

    public function test_login_email_is_case_insensitive(): void
    {
        $partner = Partner::factory()->create(['email' => 'mitra@rodalokal.test']);

        $this->post('/mitra/login', ['email' => 'Mitra@Rodalokal.Test', 'password' => 'password'])
            ->assertRedirect(route('mitra.dashboard'));

        $this->assertAuthenticatedAs($partner, 'partner');
    }

    public function test_customer_intended_url_is_ignored_for_partner_login(): void
    {
        Partner::factory()->create(['email' => 'mitra@rodalokal.test']);

        $this->withSession(['url.intended' => url('/profile')])
            ->post('/mitra/login', ['email' => 'mitra@rodalokal.test', 'password' => 'password'])
            ->assertRedirect(route('mitra.dashboard'));
    }

    public function test_register_lowercases_email(): void
    {
        $city = City::factory()->create();

        $this->post('/mitra/register', [
            'name' => 'Rental Baru', 'email' => 'Baru@Rodalokal.Test', 'phone' => '081200001111',
            'address' => 'Jl. Magelang Km 5', 'area' => 'Mlati, Sleman', 'city_id' => $city->id,
            'lat' => -7.7512, 'lng' => 110.3421,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('mitra.dashboard'));

        $this->assertDatabaseHas('partners', ['email' => 'baru@rodalokal.test']);
    }

    public function test_logout(): void
    {
        $partner = Partner::factory()->create();

        $this->actingAs($partner, 'partner')->post('/mitra/logout')->assertRedirect(route('mitra.login'));
        $this->assertGuest('partner');
    }

    public function test_suspended_partner_cannot_log_in(): void
    {
        Partner::factory()->create(['email' => 'mitra@rodalokal.test', 'status' => 'suspended']);

        $this->post('/mitra/login', ['email' => 'mitra@rodalokal.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->assertGuest('partner');
    }
}
