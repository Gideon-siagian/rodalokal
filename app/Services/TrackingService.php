<?php

namespace App\Services;

use App\Enums\AlertType;
use App\Enums\BookingStatus;
use App\Enums\ImmobilizeStatus;
use App\Exceptions\NoActiveRental;
use App\Models\Booking;
use App\Models\GpsPosition;
use App\Models\TrackingAlert;
use App\Models\Vehicle;
use App\Notifications\PeringatanLacak;
use DateTimeInterface;
use DomainException;
use Illuminate\Support\Carbon;

class TrackingService
{
    public function vehicleForToken(?string $token): ?Vehicle
    {
        if (! $token) {
            return null;
        }

        return Vehicle::where('gps_device_token', hash('sha256', $token))->first();
    }

    public function activeBooking(Vehicle $vehicle): ?Booking
    {
        return $vehicle->bookings()
            ->whereIn('status', BookingStatus::inRental())
            ->latest('handed_over_at')
            ->first();
    }

    public function ingest(Vehicle $vehicle, float $lat, float $lng, int $speed, DateTimeInterface $recordedAt): GpsPosition
    {
        $booking = $this->activeBooking($vehicle) ?? throw new NoActiveRental;

        $position = GpsPosition::create([
            'vehicle_id' => $vehicle->id,
            'booking_id' => $booking->id,
            'lat' => $lat,
            'lng' => $lng,
            'speed_kmh' => $speed,
            'recorded_at' => $recordedAt,
        ]);

        $outside = ! $vehicle->city->containsPoint($lat, $lng);
        $hasOpenZoneAlert = $booking->alerts()->open()->where('type', AlertType::KeluarZona)->exists();
        if ($outside && ! $hasOpenZoneAlert) {
            $alert = TrackingAlert::create([
                'vehicle_id' => $vehicle->id,
                'booking_id' => $booking->id,
                'type' => AlertType::KeluarZona,
                'lat' => $lat,
                'lng' => $lng,
                'speed_kmh' => $speed,
            ]);
            $vehicle->partner->notify(new PeringatanLacak($alert));
        }

        if ($speed === 0) {
            $booking->alerts()->open()
                ->where('immobilize_status', ImmobilizeStatus::Pending)
                ->update(['immobilize_status' => ImmobilizeStatus::Locked]);
        }

        return $position;
    }

    public function detectSignalLoss(?DateTimeInterface $now = null): int
    {
        $cutoff = Carbon::instance($now ?? now())->subMinutes((int) config('rodalokal.signal_loss_minutes'));
        $created = 0;

        Booking::whereIn('status', BookingStatus::inRental())->with('partner')->get()
            ->each(function (Booking $booking) use ($cutoff, &$created) {
                $last = $booking->positions()->latest('recorded_at')->first();
                $lastSeen = $last?->recorded_at ?? $booking->handed_over_at;

                if (! $lastSeen || $lastSeen->gt($cutoff)) {
                    return;
                }
                if ($booking->alerts()->open()->where('type', AlertType::SinyalHilang)->exists()) {
                    return;
                }

                // Sudah ditandai aman dan belum ada posisi baru: jangan buat peringatan berulang.
                if ($booking->alerts()->where('type', AlertType::SinyalHilang)->where('status', 'resolved')->where('resolved_at', '>=', $lastSeen)->exists()) {
                    return;
                }

                $alert = TrackingAlert::create([
                    'vehicle_id' => $booking->vehicle_id,
                    'booking_id' => $booking->id,
                    'type' => AlertType::SinyalHilang,
                    'lat' => $last?->lat ?? $booking->partner->lat,
                    'lng' => $last?->lng ?? $booking->partner->lng,
                    'speed_kmh' => 0,
                ]);
                $booking->partner->notify(new PeringatanLacak($alert));
                $created++;
            });

        return $created;
    }

    public function revealContact(TrackingAlert $alert): void
    {
        $alert->update(['contact_revealed_at' => now()]);
    }

    public function requestImmobilize(TrackingAlert $alert): void
    {
        if ($alert->type !== AlertType::KeluarZona || $alert->status !== 'open' || $alert->immobilize_status !== ImmobilizeStatus::None) {
            throw new DomainException('Kunci mesin hanya untuk peringatan keluar zona yang masih terbuka.');
        }
        $alert->update(['immobilize_status' => ImmobilizeStatus::Pending]);
    }

    public function resolve(TrackingAlert $alert): void
    {
        $alert->update(['status' => 'resolved', 'resolved_at' => now()]);
    }
}
