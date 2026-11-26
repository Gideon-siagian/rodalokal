<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraFleetTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $override = []): array
    {
        return array_merge([
            'type' => 'motor', 'model' => 'Honda Genio', 'year' => 2024, 'transmission' => 'Matic',
            'capacity_label' => '2 orang', 'price_per_day' => 70000, 'deposit' => '',
            'delivery_mode' => 'gratis', 'delivery_fee' => '', 'plate' => 'ab  1234 cd', 'features' => '2 helm, Jas hujan',
        ], $override);
    }

    public function test_add_vehicle(): void
    {
        $partner = Partner::factory()->create();

        $this->actingAs($partner, 'partner')->post('/mitra/armada', $this->form())->assertRedirect('/mitra/armada');

        $vehicle = Vehicle::firstOrFail();
        $this->assertSame($partner->id, $vehicle->partner_id);
        $this->assertSame($partner->city_id, $vehicle->city_id);
        $this->assertSame(0, $vehicle->delivery_fee);
        $this->assertSame(0, $vehicle->deposit);
        $this->assertSame('AB 1234 CD', $vehicle->plate);
        $this->assertSame(['2 helm', 'Jas hujan'], $vehicle->features);
        $this->assertFalse($vehicle->with_driver);
    }

    public function test_paid_delivery_needs_fee_and_plate_must_be_valid(): void
    {
        $this->actingAs(Partner::factory()->create(), 'partner')
            ->post('/mitra/armada', $this->form(['delivery_mode' => 'bayar', 'plate' => 'ABC']))
            ->assertSessionHasErrors(['delivery_fee', 'plate']);
    }

    public function test_update_and_toggle_own_vehicle(): void
    {
        $vehicle = Vehicle::factory()->create();
        $this->actingAs($vehicle->partner, 'partner');

        $this->put("/mitra/armada/{$vehicle->id}", $this->form(['price_per_day' => 99000, 'delivery_mode' => 'tidak']))->assertRedirect('/mitra/armada');
        $this->assertSame(99000, $vehicle->fresh()->price_per_day);
        $this->assertNull($vehicle->fresh()->delivery_fee);

        $this->patch("/mitra/armada/{$vehicle->id}/tersedia");
        $this->assertFalse($vehicle->fresh()->is_available);
    }

    public function test_other_partner_cannot_edit(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->actingAs(Partner::factory()->create(), 'partner')->get("/mitra/armada/{$vehicle->id}/ubah")->assertForbidden();
    }

    public function test_issue_gps_token_is_shown_once_and_stored_hashed(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->actingAs($vehicle->partner, 'partner')
            ->post("/mitra/armada/{$vehicle->id}/gps", ['gps_device_id' => 'GT06-9999'])
            ->assertRedirect('/mitra/armada')
            ->assertSessionHas('gps_token');

        $token = session('gps_token')['token'];
        $this->assertSame(hash('sha256', $token), $vehicle->fresh()->gps_device_token);
        $this->assertSame('GT06-9999', $vehicle->fresh()->gps_device_id);

        $this->get('/mitra/armada')->assertSee('GT06-9999');
    }
}
