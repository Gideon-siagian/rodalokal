<?php

namespace App\Http\Controllers\Mitra;

use App\Services\TrackingBoard;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class TrackingController extends MitraController
{
    public function index(TrackingBoard $board): View
    {
        $partner = $this->partner()->load('city');
        $data = $board->forPartner($partner);

        return view('mitra.tracking.index', [
            'partner' => $partner,
            'board' => $data,
            'mapConfig' => [
                'garage' => ['lat' => $partner->lat, 'lng' => $partner->lng],
                'zone' => $partner->city->mapConfig()['zone'],
                'zoneLabel' => 'Zona sewa: '.$partner->city->name,
                'dataUrl' => route('mitra.tracking.data'),
                'initial' => ['vehicles' => $data['vehicles'], 'alertsSignature' => $data['alertsSignature']],
            ],
        ]);
    }

    public function data(TrackingBoard $board): JsonResponse
    {
        $data = $board->forPartner($this->partner());

        return response()->json(['vehicles' => $data['vehicles'], 'alertsSignature' => $data['alertsSignature']]);
    }
}
