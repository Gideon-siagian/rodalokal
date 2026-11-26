<?php

namespace Database\Factories;

use App\Models\City;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Partner> */
class PartnerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Rental '.fake()->unique()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'phone' => '0812 3000 4101',
            'address' => 'Jl. Kaliurang Km 9, Ngaglik, Sleman',
            'area' => 'Ngaglik, Sleman',
            'city_id' => City::factory(),
            'lat' => -7.7080,
            'lng' => 110.4130,
            'since_year' => 2019,
            'response_label' => '± 8 menit',
            'status' => 'active',
        ];
    }
}
