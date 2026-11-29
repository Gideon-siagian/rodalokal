<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Exceptions\NoActiveRental;
use App\Models\Booking;
use App\Services\TrackingService;
use Illuminate\Console\Command;

class SimulateGps extends Command
{
    protected $signature = 'gps:simulate
        {--sekali : Kirim satu putaran posisi lalu berhenti}
        {--keluar-zona= : Kode pesanan yang kendaraannya dibuat bergerak keluar zona}
        {--putus= : Kode pesanan yang berhenti mengirim posisi (simulasi tracker dicabut)}';

    protected $description = 'Kirim posisi GPS palsu untuk semua sewa berjalan, lewat logika yang sama dengan API.';

    public function handle(TrackingService $tracking): int
    {
        $step = 0;

        do {
            $bookings = Booking::whereIn('status', BookingStatus::inRental())->with(['vehicle.city', 'partner'])->get();
            if ($bookings->isEmpty()) {
                $this->warn('Tidak ada sewa berjalan. Terima pesanan dan tandai serah terima dulu.');

                return self::SUCCESS;
            }

            if ($step === 0) {
                foreach (['keluar-zona', 'putus'] as $opt) {
                    $code = $this->option($opt);
                    if ($code && ! $bookings->contains('code', $code)) {
                        $this->warn("--{$opt}: tidak ada sewa berjalan dengan kode {$code}.");
                    }
                }
            }

            foreach ($bookings as $booking) {
                if ($this->option('putus') === $booking->code) {
                    continue;
                }

                [$lat, $lng, $speed] = match (true) {
                    // Sudah ditandai dikembalikan: kendaraan diparkir di garasi menunggu konfirmasi mitra.
                    $booking->status === BookingStatus::MenungguKonfirmasiKembali => [(float) $booking->partner->lat, (float) $booking->partner->lng, 0],
                    $this->option('keluar-zona') === $booking->code => $this->escapePoint($booking),
                    default => $this->routePoint($booking, $step),
                };

                try {
                    $tracking->ingest($booking->vehicle, $lat, $lng, $speed, now());
                } catch (NoActiveRental) {
                    $this->warn("{$booking->code}: sewa sudah tidak berjalan, dilewati.");

                    continue;
                }
                $this->line(sprintf('%s  %s  %.5f, %.5f  %d km/j', $booking->code, $booking->vehicle->maskedPlate(), $lat, $lng, $speed));
            }

            $step++;
            if (! $this->option('sekali')) {
                sleep(3);
            }
        } while (! $this->option('sekali'));

        return self::SUCCESS;
    }

    /** Berputar ± 2 km di antara garasi dan pusat kota. */
    private function routePoint(Booking $booking, int $step): array
    {
        $city = $booking->vehicle->city;
        $midLat = ($city->center_lat + $booking->partner->lat) / 2;
        $midLng = ($city->center_lng + $booking->partner->lng) / 2;
        $angle = deg2rad(($step * 12 + $booking->id * 47) % 360);

        return [$midLat + 0.018 * sin($angle), $midLng + 0.018 * cos($angle), random_int(20, 45)];
    }

    /** Bergerak ke utara ± 4 km per putaran dari posisi terakhir, lalu berhenti di luar zona. */
    private function escapePoint(Booking $booking): array
    {
        $city = $booking->vehicle->city;
        $last = $booking->positions()->latest('recorded_at')->latest('id')->first();
        $lat = (float) ($last?->lat ?? $city->center_lat) + 0.04;
        $limit = $city->zone_max_lat + 0.05;

        if ($lat >= $limit) {
            return [$limit, (float) ($last?->lng ?? $city->center_lng), 0];
        }

        return [$lat, (float) ($last?->lng ?? $city->center_lng), random_int(55, 75)];
    }
}
