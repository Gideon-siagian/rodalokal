<?php

namespace App\Services;

use App\Models\Vehicle;
use Illuminate\Support\Collection;

/** Daftar kendaraan yang dibandingkan, disimpan di session (bisa tanpa login). */
class CompareList
{
    public const MAX = 3;

    private const KEY = 'compare';

    /** @return int[] */
    public function ids(): array
    {
        return array_values(array_map('intval', session(self::KEY, [])));
    }

    public function has(int $vehicleId): bool
    {
        return in_array($vehicleId, $this->ids(), true);
    }

    /** @return array{added: bool, message: ?string} */
    public function add(Vehicle $vehicle): array
    {
        if (! $vehicle->loadMissing('partner')->partner->isActive()) {
            return ['added' => false, 'message' => 'Kendaraan ini belum tersedia untuk dibandingkan.'];
        }

        $ids = $this->ids();
        if (in_array($vehicle->id, $ids, true)) {
            return ['added' => true, 'message' => null];
        }

        // Buang id kendaraan yang sudah tidak ada, urutan tetap.
        $existing = Vehicle::whereIn('id', $ids)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $ids = array_values(array_filter($ids, fn ($id) => in_array($id, $existing, true)));

        $message = null;
        if ($ids !== []) {
            $first = Vehicle::find($ids[0]);
            if ($first->city_id !== $vehicle->city_id) {
                $ids = [];
                $message = 'Perbandingan diulang karena kendaraan dari kota yang berbeda.';
            }
        }

        if (count($ids) >= self::MAX) {
            return ['added' => false, 'message' => 'Maksimal 3 kendaraan. Hapus salah satu dulu.'];
        }

        $ids[] = $vehicle->id;
        session([self::KEY => $ids]);

        return ['added' => true, 'message' => $message];
    }

    public function remove(int $vehicleId): void
    {
        session([self::KEY => array_values(array_diff($this->ids(), [$vehicleId]))]);
    }

    /** @return Collection<int, Vehicle> urut sesuai urutan ditambahkan */
    public function vehicles(): Collection
    {
        $ids = $this->ids();
        if ($ids === []) {
            return collect();
        }

        return Vehicle::with(['city', 'partner' => fn ($q) => $q->withRatingStats()])
            ->whereIn('id', $ids)
            ->whereHas('partner', fn ($q) => $q->where('status', 'active'))
            ->get()
            ->sortBy(fn (Vehicle $v) => array_search($v->id, $ids, true))
            ->values();
    }
}
