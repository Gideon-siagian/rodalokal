<?php

namespace Tests\Unit;

use App\Models\Vehicle;
use App\Services\PricingService;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    private function motor(array $attrs = []): Vehicle
    {
        return new Vehicle(array_merge(['type' => 'motor', 'price_per_day' => 85000, 'deposit' => 0, 'delivery_fee' => 15000], $attrs));
    }

    public function test_motor_three_days_with_delivery(): void
    {
        $q = (new PricingService)->quote($this->motor(), '2026-12-03', '2026-12-06', true);

        $this->assertSame(3, $q->days);
        $this->assertSame(255000, $q->subtotal);
        $this->assertSame(15000, $q->deliveryFee);
        $this->assertSame(5000, $q->serviceFee);
        $this->assertSame(275000, $q->total);
        $this->assertSame(32400, $q->commissionAmount);   // 12% × 270.000
        $this->assertSame(237600, $q->partnerPayout);     // 270.000 − 32.400
    }

    public function test_minimum_one_day(): void
    {
        $q = (new PricingService)->quote($this->motor(), '2026-12-03', '2026-12-03', false);

        $this->assertSame(1, $q->days);
        $this->assertSame(85000, $q->subtotal);
        $this->assertSame(0, $q->deliveryFee);
    }

    public function test_no_delivery_fee_when_vehicle_cannot_deliver(): void
    {
        $q = (new PricingService)->quote($this->motor(['delivery_fee' => null]), '2026-12-03', '2026-12-04', true);

        $this->assertSame(0, $q->deliveryFee);
    }

    public function test_car_service_fee_and_deposit(): void
    {
        $car = new Vehicle(['type' => 'mobil', 'price_per_day' => 350000, 'deposit' => 500000, 'delivery_fee' => 50000]);

        $q = (new PricingService)->quote($car, '2026-12-03', '2026-12-05', false);

        $this->assertSame(15000, $q->serviceFee);
        $this->assertSame(715000, $q->total);
        $this->assertSame(500000, $q->deposit);
    }

    public function test_to_booking_attributes_has_all_money_columns(): void
    {
        $attrs = (new PricingService)->quote($this->motor(), '2026-12-03', '2026-12-04', false)->toBookingAttributes();

        $this->assertSame(
            ['days', 'price_per_day', 'subtotal', 'delivery_fee', 'service_fee', 'total', 'deposit', 'commission_rate', 'commission_amount', 'partner_payout'],
            array_keys($attrs)
        );
    }
}
