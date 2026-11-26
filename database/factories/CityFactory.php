<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\City> */
class CityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Yogyakarta',
            'slug' => 'yogyakarta-'.fake()->unique()->numberBetween(1, 99999),
            'center_lat' => -7.7926,
            'center_lng' => 110.3658,
            'center_label' => 'Malioboro',
            'zone_min_lat' => -8.21,
            'zone_max_lat' => -7.54,
            'zone_min_lng' => 110.00,
            'zone_max_lng' => 110.84,
        ];
    }
}
