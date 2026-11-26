<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Vehicle;
use App\Services\VehicleSearch;
use App\Support\SearchFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function home(): RedirectResponse
    {
        return redirect()->route('search', City::orderBy('id')->firstOrFail());
    }

    public function go(Request $request): RedirectResponse
    {
        $city = City::where('slug', $request->query('kota'))->first() ?? City::orderBy('id')->firstOrFail();

        return redirect()->to(SearchFilters::fromRequest($request)->url($city));
    }

    public function index(Request $request, City $city, VehicleSearch $search): View
    {
        $filters = SearchFilters::fromRequest($request);
        $vehicles = $search->run($city, $filters);

        $pins = $vehicles->groupBy('partner_id')->map(function ($group) {
            /** @var Vehicle $first */
            $first = $group->first();

            [$lat, $lng] = $first->partner->approxPoint();

            return [
                'partnerId' => $first->partner->id,
                'name' => $first->partner->name,
                'lat' => $lat,
                'lng' => $lng,
                'label' => ($group->count() > 1 ? 'mulai ' : '').rupiah_singkat($group->min('price_per_day')),
                'count' => $group->count(),
                'distance' => km($first->distance_km),
            ];
        })->values();

        return view('search.index', [
            'city' => $city,
            'cities' => City::orderBy('id')->get(),
            'filters' => $filters,
            'vehicles' => $vehicles,
            'mapConfig' => ['center' => $city->mapConfig()['center'], 'pins' => $pins],
        ]);
    }
}
