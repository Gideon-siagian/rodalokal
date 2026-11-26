<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Partner;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompareTest extends TestCase
{
    use RefreshDatabase;

    public function test_needs_two_vehicles(): void
    {
        $this->get('/bandingkan')->assertOk()->assertSee('Pilih minimal 2 kendaraan');
    }

    public function test_add_remove_and_compare_two_rentals(): void
    {
        $first = Partner::factory()->create(['name' => 'Kaliurang Motor']);
        $second = Partner::factory()->create(['name' => 'Prawirotaman Rent', 'city_id' => $first->city_id, 'lat' => -7.8186, 'lng' => 110.3684]);
        $cheap = Vehicle::factory()->for($first)->create(['model' => 'Honda BeAT', 'price_per_day' => 65000]);
        $pricey = Vehicle::factory()->for($second)->create(['model' => 'Yamaha NMAX', 'price_per_day' => 150000, 'deposit' => 300000]);
        Booking::factory()->for($pricey)->completed()->create(['rating' => 5]);

        $this->from('/sewa/x')->post(route('compare.add', $cheap))->assertRedirect('/sewa/x#kendaraan-'.$cheap->id);
        $this->post(route('compare.add', $pricey))->assertSessionHas('success', 'Ditambahkan ke perbandingan.');

        $this->get('/bandingkan')
            ->assertOk()
            ->assertSee('Kaliurang Motor')
            ->assertSee('Prawirotaman Rent')
            ->assertSee('paling hemat')
            ->assertSee('Termurah')
            ->assertSee('Rating tertinggi')
            ->assertSee('Terdekat')
            ->assertSee('Tanpa deposit');

        $this->delete(route('compare.remove', $cheap))->assertSessionHas('success', 'Dihapus dari perbandingan.');
        $this->get('/bandingkan')->assertSee('Pilih minimal 2 kendaraan');
    }

    public function test_fourth_vehicle_is_refused(): void
    {
        $partner = Partner::factory()->create();
        $vehicles = Vehicle::factory()->count(4)->for($partner)->create();
        foreach ($vehicles->take(3) as $v) {
            $this->post(route('compare.add', $v));
        }

        $this->post(route('compare.add', $vehicles[3]))->assertSessionHas('error', 'Maksimal 3 kendaraan. Hapus salah satu dulu.');
    }
}
