<?php

namespace App\Services;

use App\Enums\AlertType;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Partner;
use App\Models\TrackingAlert;
use App\Models\Vehicle;

/** Data peta lacak untuk satu mitra: dipakai untuk render awal dan endpoint JSON. */
class TrackingBoard
{
    /** @return array{vehicles: array<int, array>, alerts: \Illuminate\Support\Collection, alertsSignature: string} */
    public function forPartner(Partner $partner): array
    {
        $vehicles = $partner->vehicles()->orderBy('id')->get();
        $ids = $vehicles->modelKeys();

        $bookings = Booking::whereIn('vehicle_id', $ids)
            ->whereIn('status', [...BookingStatus::inRental(), BookingStatus::Dikonfirmasi])
            ->with('user')
            ->get()
            ->sortBy(fn (Booking $b) => in_array($b->status, BookingStatus::inRental(), true) ? 1 : 0)
            ->keyBy('vehicle_id');

        $alerts = TrackingAlert::open()->whereIn('vehicle_id', $ids)->with(['vehicle', 'booking.user'])->latest()->latest('id')->get();
        $count = $vehicles->count();

        $list = $vehicles->values()->map(function (Vehicle $vehicle, int $i) use ($partner, $bookings, $alerts, $count) {
            $booking = $bookings->get($vehicle->id);
            $active = $booking !== null && in_array($booking->status, BookingStatus::inRental(), true);
            $trail = $active
                ? $booking->positions()->latest('recorded_at')->limit(20)->get()->reverse()->values()
                : collect();
            $last = $trail->last();
            $vehicleAlerts = $alerts->where('vehicle_id', $vehicle->id);

            $state = match (true) {
                $vehicleAlerts->contains(fn (TrackingAlert $a) => $a->type === AlertType::SinyalHilang) => 'lost',
                $vehicleAlerts->isNotEmpty() => 'alert',
                $active => 'active',
                $booking !== null => 'ready',
                default => 'idle',
            };

            return [
                'id' => $vehicle->id,
                'model' => $vehicle->model,
                'plate' => $vehicle->maskedPlate(),
                'state' => $state,
                'moving' => $active,
                // Kendaraan tanpa posisi diletakkan berjajar di dekat garasi.
                'lat' => $last?->lat ?? round($partner->lat - 0.0012, 7),
                'lng' => $last?->lng ?? round($partner->lng + ($i - ($count - 1) / 2) * 0.0012, 7),
                'speed' => $last?->speed_kmh ?? 0,
                'updated' => match (true) {
                    $active && $last !== null => 'diperbarui '.$last->recorded_at->diffForHumans(),
                    $active => 'belum ada sinyal',
                    $booking !== null => 'siap diambil '.$booking->start_date->translatedFormat('j M'),
                    default => 'di garasi',
                },
                'customer' => $booking?->user->name,
                'until' => $booking?->end_date->translatedFormat('j M'),
                'trail' => $trail->map(fn ($p) => [$p->lat, $p->lng])->all(),
            ];
        });

        return [
            'vehicles' => $list->all(),
            'alerts' => $alerts,
            'alertsSignature' => $alerts->map(fn (TrackingAlert $a) => $a->id.':'.$a->immobilize_status->value.':'.($a->contact_revealed_at ? 1 : 0))->implode(','),
        ];
    }
}
