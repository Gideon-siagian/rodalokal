<?php

namespace App\Services;

use App\Enums\DamageClaimStatus;
use App\Models\DamageClaim;
use App\Models\Partner;
use Illuminate\Support\Collection;

/** Klaim kerusakan milik mitra: yang terbuka dulu, lalu yang selesai dalam 30 hari terakhir. */
class PartnerClaims
{
    public function forPartner(Partner $partner): Collection
    {
        return DamageClaim::whereHas('booking', fn ($q) => $q->where('partner_id', $partner->id))
            ->where(fn ($q) => $q
                ->whereIn('status', [DamageClaimStatus::Diajukan, DamageClaimStatus::Dibantah])
                ->orWhere('updated_at', '>=', now()->subDays(30)))
            ->with(['booking.vehicle', 'booking.user'])
            ->latest()
            ->get()
            ->sortBy(fn (DamageClaim $c) => $c->status->isOpen() ? 0 : 1)
            ->values();
    }
}
