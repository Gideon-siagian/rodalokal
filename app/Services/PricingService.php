<?php

namespace App\Services;

use App\Models\Vehicle;
use DateTimeInterface;
use Illuminate\Support\Carbon;

class PricingService
{
    public function quote(Vehicle $vehicle, DateTimeInterface|string $start, DateTimeInterface|string $end, bool $deliver): PriceQuote
    {
        $start = Carbon::parse($start)->startOfDay();
        $end = Carbon::parse($end)->startOfDay();
        $days = max(1, (int) round($start->diffInDays($end, false)));

        $subtotal = $vehicle->price_per_day * $days;
        $delivery = $deliver && $vehicle->delivery_fee !== null ? (int) $vehicle->delivery_fee : 0;
        $service = (int) config("rodalokal.service_fee.{$vehicle->type}");
        $rate = (float) config('rodalokal.commission_rate');
        $commission = (int) round(($subtotal + $delivery) * $rate);

        return new PriceQuote(
            days: $days,
            pricePerDay: $vehicle->price_per_day,
            subtotal: $subtotal,
            deliveryFee: $delivery,
            serviceFee: $service,
            total: $subtotal + $delivery + $service,
            deposit: (int) $vehicle->deposit,
            commissionRate: $rate,
            commissionAmount: $commission,
            partnerPayout: $subtotal + $delivery - $commission,
        );
    }
}
