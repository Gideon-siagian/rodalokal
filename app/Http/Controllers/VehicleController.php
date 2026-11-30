<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Vehicle;
use App\Services\PricingService;
use App\Support\SearchFilters;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function show(Request $request, Vehicle $vehicle, PricingService $pricing): View
    {
        $vehicle->load(['city', 'partner' => fn ($q) => $q->withRatingStats()]);
        abort_unless($vehicle->partner->isActive(), 404);
        $filters = SearchFilters::fromRequest($request);
        $deliver = $request->boolean('antar') && $vehicle->delivery_fee !== null;
        [$lat, $lng] = $vehicle->partner->approxPoint();

        return view('vehicles.show', [
            'vehicle' => $vehicle,
            'filters' => $filters,
            'deliver' => $deliver,
            'quote' => $pricing->quote($vehicle, $filters->start, $filters->end, $deliver),
            'booked' => ! $vehicle->is_available || $vehicle->isBookedBetween($filters->start, $filters->end),
            'distance' => $vehicle->city->distanceKmTo($vehicle->partner->lat, $vehicle->partner->lng),
            'areaMap' => ['lat' => $lat, 'lng' => $lng, 'exact' => false, 'center' => $vehicle->city->mapConfig()['center']],
            'messages' => $request->user()
                ? Message::where('vehicle_id', $vehicle->id)->where('user_id', $request->user()->id)->oldest()->get()
                : collect(),
        ]);
    }
}
