<?php

namespace Database\Factories;

use App\Models\Partner;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Vehicle> */
class VehicleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'partner_id' => Partner::factory(),
            'city_id' => fn (array $attributes) => Partner::find($attributes['partner_id'])->city_id,
            'type' => 'motor',
            'model' => 'Honda Vario 125',
            'year' => 2024,
            'transmission' => 'Matic',
            'capacity_label' => '2 orang',
            'price_per_day' => 85000,
            'deposit' => 0,
            'delivery_fee' => 15000,
            'with_driver' => false,
            'plate' => 'AB 4821 KJ',
            'features' => ['2 helm', 'Jas hujan'],
            'is_available' => true,
        ];
    }

    public function mobil(bool $withDriver = false): static
    {
        return $this->state(fn () => [
            'type' => 'mobil',
            'model' => 'Toyota Avanza',
            'transmission' => 'Manual',
            'capacity_label' => '7 kursi',
            'price_per_day' => 350000,
            'deposit' => 500000,
            'delivery_fee' => 50000,
            'with_driver' => $withDriver,
            'plate' => 'AB 1749 UD',
        ]);
    }
}
