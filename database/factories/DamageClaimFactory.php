<?php

namespace Database\Factories;

use App\Enums\DamageClaimStatus;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\DamageClaim> */
class DamageClaimFactory extends Factory
{
    public function definition(): array
    {
        return [
            // Klaim terbuka: deposit pesanan belum diselesaikan.
            'booking_id' => Booking::factory()->completed()->state(['deposit' => 300000, 'deposit_settled_at' => null]),
            'amount' => 150000,
            'description' => 'Lecet di bodi samping kiri.',
            'photos' => ['claims/contoh/1.jpg'],
            'status' => DamageClaimStatus::Diajukan,
        ];
    }

    public function disputed(): static
    {
        return $this->state(fn () => [
            'status' => DamageClaimStatus::Dibantah,
            'customer_note' => 'Lecet itu sudah ada saat serah terima.',
            'responded_at' => now(),
        ]);
    }
}
