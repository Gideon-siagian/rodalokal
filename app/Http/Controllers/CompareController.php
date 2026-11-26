<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Services\CompareList;
use App\Services\PricingService;
use App\Support\SearchFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CompareController extends Controller
{
    public function index(Request $request, CompareList $list, PricingService $pricing): View
    {
        $filters = SearchFilters::fromRequest($request);
        $vehicles = $list->vehicles();

        $items = $vehicles->values()->map(fn (Vehicle $v, int $i) => [
            'letter' => chr(65 + $i),
            'vehicle' => $v,
            'quote' => $pricing->quote($v, $filters->start, $filters->end, false),
            'km' => $v->city->distanceKmTo($v->partner->lat, $v->partner->lng),
            'booked' => ! $v->is_available || $v->isBookedBetween($filters->start, $filters->end),
        ]);

        $best = null;
        $mapConfig = null;
        if ($items->count() >= 2) {
            $bestRating = $items->sortByDesc(fn ($x) => (float) ($x['vehicle']->partner->rating_avg ?? 0))->keys()->first();
            if ((float) ($items[$bestRating]['vehicle']->partner->rating_avg ?? 0) <= 0) {
                $bestRating = null;
            }
            $best = [
                'cheap' => $items->sortBy(fn ($x) => $x['quote']->total)->keys()->first(),
                'rating' => $bestRating,
                'near' => $items->sortBy('km')->keys()->first(),
            ];

            $seen = [];
            $mapConfig = [
                'center' => $vehicles->first()->city->mapConfig()['center'],
                'pins' => $items->map(function ($x) use (&$seen) {
                    $partnerId = $x['vehicle']->partner_id;
                    $offset = $seen[$partnerId] = ($seen[$partnerId] ?? -1) + 1;
                    [$lat, $lng] = $x['vehicle']->partner->approxPoint();

                    return ['letter' => $x['letter'], 'name' => $x['vehicle']->partner->name, 'lat' => $lat, 'lng' => $lng, 'offset' => $offset];
                })->values(),
            ];
        }

        return view('compare.index', compact('items', 'best', 'filters', 'mapConfig'));
    }

    public function store(Vehicle $vehicle, CompareList $list): RedirectResponse
    {
        $result = $list->add($vehicle);

        return match (true) {
            ! $result['added'] => $this->back($vehicle)->with('error', $result['message']),
            $result['message'] !== null => $this->back($vehicle)->with('info', $result['message']),
            default => $this->back($vehicle)->with('success', 'Ditambahkan ke perbandingan.'),
        };
    }

    public function destroy(Vehicle $vehicle, CompareList $list): RedirectResponse
    {
        $list->remove($vehicle->id);

        return $this->back($vehicle)->with('success', 'Dihapus dari perbandingan.');
    }

    private function back(Vehicle $vehicle): RedirectResponse
    {
        $prev = url()->previous();
        if (parse_url($prev, PHP_URL_HOST) !== request()->getHost()) {
            $prev = route('home');
        }

        return redirect()->to(Str::before($prev, '#').'#kendaraan-'.$vehicle->id);
    }
}
