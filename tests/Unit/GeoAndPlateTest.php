<?php

namespace Tests\Unit;

use App\Models\Vehicle;
use App\Support\Geo;
use Tests\TestCase;

class GeoAndPlateTest extends TestCase
{
    public function test_rupiah_formats_with_dots(): void
    {
        $this->assertSame('Rp85.000', rupiah(85000));
        $this->assertSame('Rp1.300.000', rupiah(1300000));
        $this->assertSame('Rp0', rupiah(null));
    }

    public function test_rupiah_singkat_for_map_pins(): void
    {
        $this->assertSame('85rb', rupiah_singkat(85000));
        $this->assertSame('1,3jt', rupiah_singkat(1300000));
        $this->assertSame('1jt', rupiah_singkat(1000000));
    }

    public function test_km_formats_one_decimal(): void
    {
        $this->assertSame('8,4 km', km(8.42));
    }

    public function test_haversine_distance_malioboro_to_kaliurang_km9(): void
    {
        $d = Geo::distanceKm(-7.7926, 110.3658, -7.7080, 110.4130);

        $this->assertEqualsWithDelta(10.7, $d, 0.3);
    }

    public function test_plate_is_masked_on_last_two_digits(): void
    {
        $this->assertSame('AB 48•• KJ', (new Vehicle(['plate' => 'AB 4821 KJ']))->maskedPlate());
        $this->assertSame('N 77•• BT', (new Vehicle(['plate' => 'N 7730 BT']))->maskedPlate());
    }

    public function test_rent_label(): void
    {
        $this->assertSame('Motor', (new Vehicle(['type' => 'motor']))->rentLabel());
        $this->assertSame('Mobil + sopir', (new Vehicle(['type' => 'mobil', 'with_driver' => true]))->rentLabel());
        $this->assertSame('Mobil lepas kunci', (new Vehicle(['type' => 'mobil', 'with_driver' => false]))->rentLabel());
    }
}
