<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Partner;
use App\Models\Vehicle;
use App\Services\CompareList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompareListTest extends TestCase
{
    use RefreshDatabase;

    private function list(): CompareList
    {
        $this->startSession();

        return app(CompareList::class);
    }

    public function test_adds_up_to_three_vehicles_from_same_city(): void
    {
        $partner = Partner::factory()->create();
        [$a, $b, $c, $d] = Vehicle::factory()->count(4)->for($partner)->create();
        $list = $this->list();

        foreach ([$a, $b, $c] as $v) {
            $this->assertSame(['added' => true, 'message' => null], $list->add($v));
        }
        $this->assertSame(['added' => false, 'message' => 'Maksimal 3 kendaraan. Hapus salah satu dulu.'], $list->add($d));
        $this->assertSame([$a->id, $b->id, $c->id], $list->ids());
    }

    public function test_adding_same_vehicle_twice_is_a_no_op(): void
    {
        $v = Vehicle::factory()->create();
        $list = $this->list();

        $list->add($v);
        $list->add($v);

        $this->assertSame([$v->id], $list->ids());
    }

    public function test_vehicle_from_other_city_resets_the_list(): void
    {
        $yogya = Vehicle::factory()->create();
        $bali = Vehicle::factory()->for(Partner::factory()->for(City::factory()->create(['name' => 'Bali'])))->create();
        $list = $this->list();

        $list->add($yogya);
        $result = $list->add($bali);

        $this->assertTrue($result['added']);
        $this->assertSame('Perbandingan diulang karena kendaraan dari kota yang berbeda.', $result['message']);
        $this->assertSame([$bali->id], $list->ids());
    }

    public function test_remove_and_vehicles_keep_order(): void
    {
        $partner = Partner::factory()->create();
        [$a, $b] = Vehicle::factory()->count(2)->for($partner)->create();
        $list = $this->list();
        $list->add($b);
        $list->add($a);

        $this->assertSame([$b->id, $a->id], $list->vehicles()->pluck('id')->all());

        $list->remove($b->id);
        $this->assertSame([$a->id], $list->ids());
    }

    public function test_deleted_vehicle_is_pruned_without_reset_message(): void
    {
        $a = Vehicle::factory()->create();
        $b = Vehicle::factory()->for(Partner::factory()->for(City::factory()->create(['name' => 'Bali'])))->create();
        $list = $this->list();

        $list->add($a);
        $a->delete();

        $this->assertSame(['added' => true, 'message' => null], $list->add($b));
        $this->assertSame([$b->id], $list->ids());
    }
}
