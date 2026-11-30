<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Booking> */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'RL-'.strtoupper(fake()->unique()->bothify('??####')),
            'user_id' => User::factory()->kycVerified(),
            'vehicle_id' => Vehicle::factory(),
            'partner_id' => fn (array $a) => Vehicle::find($a['vehicle_id'])->partner_id,
            'start_date' => today()->addDays(3),
            'end_date' => today()->addDays(6),
            'days' => 3,
            'deliver' => false,
            'price_per_day' => 85000,
            'subtotal' => 255000,
            'delivery_fee' => 0,
            'service_fee' => 5000,
            'total' => 260000,
            'deposit' => 0,
            'commission_rate' => 0.12,
            'commission_amount' => 30600,
            'partner_payout' => 224400,
            'status' => BookingStatus::MenungguKonfirmasi,
            'payment_method' => 'qris',
            'paid_at' => now(),
            'confirm_deadline' => now()->addMinutes(60),
            'gps_consent_at' => now(),
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Dikonfirmasi, 'confirmed_at' => now()]);
    }

    public function active(): static
    {
        return $this->state(fn () => [
            'status' => BookingStatus::Berjalan,
            'start_date' => today()->subDay(),
            'end_date' => today()->addDay(),
            'confirmed_at' => now()->subDay(),
            'handed_over_at' => now()->subHours(2),
        ]);
    }

    public function returnRequested(): static
    {
        return $this->active()->state(fn () => [
            'status' => BookingStatus::MenungguKonfirmasiKembali,
            'return_requested_at' => now()->subHours(2),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => BookingStatus::Selesai,
            'start_date' => today()->subDays(10),
            'end_date' => today()->subDays(7),
            'confirmed_at' => now()->subDays(11),
            'handed_over_at' => now()->subDays(10),
            'returned_at' => now()->subDays(7),
            'payout_status' => 'released',
            'deposit_settled_at' => now(),
        ]);
    }
}
