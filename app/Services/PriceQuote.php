<?php

namespace App\Services;

final class PriceQuote
{
    public function __construct(
        public readonly int $days,
        public readonly int $pricePerDay,
        public readonly int $subtotal,
        public readonly int $deliveryFee,
        public readonly int $serviceFee,
        public readonly int $total,
        public readonly int $deposit,
        public readonly float $commissionRate,
        public readonly int $commissionAmount,
        public readonly int $partnerPayout,
    ) {}

    public function toBookingAttributes(): array
    {
        return [
            'days' => $this->days,
            'price_per_day' => $this->pricePerDay,
            'subtotal' => $this->subtotal,
            'delivery_fee' => $this->deliveryFee,
            'service_fee' => $this->serviceFee,
            'total' => $this->total,
            'deposit' => $this->deposit,
            'commission_rate' => $this->commissionRate,
            'commission_amount' => $this->commissionAmount,
            'partner_payout' => $this->partnerPayout,
        ];
    }
}
