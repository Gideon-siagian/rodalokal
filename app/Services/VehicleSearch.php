<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\City;
use App\Models\Vehicle;
use App\Support\SearchFilters;
use Illuminate\Support\Collection;

class VehicleSearch
{
    /** @return Collection<int, Vehicle> dengan atribut tambahan distance_km dan bookable */
    public function run(City $city, SearchFilters $f): Collection
    {
        $vehicles = Vehicle::query()
            ->where('city_id', $city->id)
            ->whereHas('partner', fn ($q) => $q->where('status', 'active'))
            ->with(['city', 'partner' => fn ($q) => $q->withRatingStats()])
            ->when($f->type !== 'semua', fn ($q) => $q->where('type', $f->type))
            ->when($f->antar, fn ($q) => $q->whereNotNull('delivery_fee'))
            ->when($f->tanpaDeposit, fn ($q) => $q->where('deposit', 0))
            ->when($f->sopir !== '', fn ($q) => $q->where('type', 'mobil')->where('with_driver', $f->sopir === 'sopir'))
            ->get();

        $booked = Booking::whereIn('vehicle_id', $vehicles->modelKeys())
            ->whereIn('status', BookingStatus::blocking())
            ->whereDate('start_date', '<', $f->end->toDateString())
            ->whereDate('end_date', '>', $f->start->toDateString())
            ->pluck('vehicle_id')
            ->all();

        foreach ($vehicles as $vehicle) {
            $vehicle->setAttribute('distance_km', $city->distanceKmTo($vehicle->partner->lat, $vehicle->partner->lng));
            $vehicle->setAttribute('bookable', $vehicle->is_available && ! in_array($vehicle->id, $booked));
        }

        $sorted = match ($f->urut) {
            'termurah' => $vehicles->sortBy('price_per_day'),
            'terdekat' => $vehicles->sortBy('distance_km'),
            'rating' => $vehicles->sortByDesc(fn (Vehicle $v) => (float) ($v->partner->rating_avg ?? 0)),
            default => $vehicles->sortBy([
                fn (Vehicle $a, Vehicle $b) => $b->bookable <=> $a->bookable,
                fn (Vehicle $a, Vehicle $b) => $b->partner->trips_count <=> $a->partner->trips_count,
            ]),
        };

        return $sorted->values();
    }
}
