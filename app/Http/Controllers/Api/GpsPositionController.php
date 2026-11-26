<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\NoActiveRental;
use App\Http\Controllers\Controller;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class GpsPositionController extends Controller
{
    public function store(Request $request, TrackingService $tracking): JsonResponse
    {
        $vehicle = $tracking->vehicleForToken($request->header('X-Device-Token'));
        if (! $vehicle) {
            return response()->json(['message' => 'Token perangkat tidak dikenal.'], 401);
        }

        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'speed' => ['required', 'integer', 'between:0,300'],
            'recorded_at' => ['nullable', 'date', 'after:-1 day'],
        ]);

        // Waktu dari masa depan (jam perangkat melenceng/penyalahgunaan) dipotong ke sekarang.
        $at = isset($data['recorded_at']) ? Carbon::parse($data['recorded_at']) : now();
        if ($at->isFuture()) {
            $at = now();
        }

        try {
            $position = $tracking->ingest(
                $vehicle,
                (float) $data['lat'],
                (float) $data['lng'],
                (int) $data['speed'],
                $at,
            );
        } catch (NoActiveRental $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['id' => $position->id], 201);
    }
}
