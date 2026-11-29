<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Partner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraProfileTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Kaliurang Motor Baru', 'phone' => '0812 3000 9999', 'address' => 'Jl. Kaliurang Km 10',
            'area' => 'Ngaglik, Sleman', 'response_label' => '± 10 menit', 'lat' => -7.7000, 'lng' => 110.4200,
        ], $override);
    }

    public function test_guest_is_sent_to_mitra_login(): void
    {
        $this->get('/mitra/profil')->assertRedirect(route('mitra.login'));
    }

    public function test_page_shows_current_values_and_picker(): void
    {
        $partner = Partner::factory()->create(['name' => 'Kaliurang Motor']);

        $this->actingAs($partner, 'partner')->get('/mitra/profil')
            ->assertOk()
            ->assertSee('Kaliurang Motor')
            ->assertSee('Pakai lokasi saya')
            ->assertSee($partner->city->name);
    }

    public function test_update_saves_values_but_not_city(): void
    {
        $partner = Partner::factory()->create();
        $otherCity = City::factory()->create();

        $this->actingAs($partner, 'partner')
            ->put('/mitra/profil', $this->payload(['city_id' => $otherCity->id]))
            ->assertRedirect('/mitra/profil')
            ->assertSessionHas('success', 'Profil rental disimpan.');

        $fresh = $partner->fresh();
        $this->assertSame('Kaliurang Motor Baru', $fresh->name);
        $this->assertSame('± 10 menit', $fresh->response_label);
        $this->assertEqualsWithDelta(-7.7, $fresh->lat, 0.000001);
        $this->assertSame($partner->city_id, $fresh->city_id);
    }

    public function test_point_outside_zone_is_rejected(): void
    {
        $partner = Partner::factory()->create();

        $this->actingAs($partner, 'partner')
            ->put('/mitra/profil', $this->payload(['lat' => -6.2, 'lng' => 106.8166]))
            ->assertSessionHasErrors(['lat' => "Titik lokasi harus di dalam wilayah {$partner->city->name}."]);
    }

    public function test_existing_unlisted_response_label_is_still_accepted(): void
    {
        $partner = Partner::factory()->create(['response_label' => '± 8 menit']);

        $this->actingAs($partner, 'partner')
            ->put('/mitra/profil', $this->payload(['response_label' => '± 8 menit']))
            ->assertSessionHasNoErrors();
    }
}
