<?php

namespace App\Http\Controllers\Mitra;

use App\Enums\BookingStatus;
use App\Http\Requests\Mitra\VehicleRequest;
use App\Models\Vehicle;
use App\Services\PhotoProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VehicleController extends MitraController
{
    public function index(): View
    {
        return view('mitra.fleet.index', [
            'vehicles' => $this->partner()->vehicles()
                // Hanya sewa yang sedang berlangsung: Dikonfirmasi baru dihitung bila tanggal mulainya sudah tiba.
                ->with(['bookings' => fn ($q) => $q
                    ->where(fn ($w) => $w
                        ->whereIn('status', BookingStatus::inRental())
                        ->orWhere(fn ($c) => $c->where('status', BookingStatus::Dikonfirmasi)->whereDate('start_date', '<=', today())))
                    ->orderBy('end_date')])
                ->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('mitra.fleet.form', ['vehicle' => new Vehicle([
            'type' => 'motor', 'transmission' => 'Matic', 'capacity_label' => '2 orang',
            'deposit' => 0, 'delivery_fee' => 0, 'year' => now()->year, 'features' => ['2 helm'],
        ])]);
    }

    public function store(VehicleRequest $request): RedirectResponse
    {
        $partner = $this->partner();
        $vehicle = $partner->vehicles()->create([...$request->toAttributes(), 'city_id' => $partner->city_id]);
        $this->savePhoto($request, $vehicle);

        return redirect()->route('mitra.vehicles.index')->with('success', 'Kendaraan ditambahkan dan langsung tampil di pencarian.');
    }

    public function edit(Vehicle $vehicle): View
    {
        $this->ensureOwns($vehicle->partner_id);

        return view('mitra.fleet.form', ['vehicle' => $vehicle]);
    }

    public function update(VehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $this->ensureOwns($vehicle->partner_id);
        $vehicle->update($request->toAttributes());
        $this->savePhoto($request, $vehicle);

        return redirect()->route('mitra.vehicles.index')->with('success', 'Perubahan disimpan.');
    }

    /** Simpan foto baru di disk "public" dan hapus foto unggahan lama (foto bawaan tidak dihapus). */
    private function savePhoto(VehicleRequest $request, Vehicle $vehicle): void
    {
        if (! $request->hasFile('photo')) {
            return;
        }

        $bytes = app(PhotoProcessor::class)->toJpeg($request->file('photo'));
        if ($bytes === null) {
            return;
        }

        $path = 'kendaraan/'.Str::random(40).'.jpg';
        if (! Storage::disk('public')->put($path, $bytes)) {
            return;
        }

        $old = $vehicle->photo_path;
        $vehicle->update(['photo_path' => $path]);

        if ($old && ! str_starts_with($old, 'images/kendaraan/')) {
            Storage::disk('public')->delete($old);
        }
    }

    public function toggle(Vehicle $vehicle): RedirectResponse
    {
        $this->ensureOwns($vehicle->partner_id);
        $vehicle->update(['is_available' => ! $vehicle->is_available]);

        return back()->with('success', $vehicle->is_available ? 'Kendaraan ditandai tersedia.' : 'Kendaraan ditandai tidak tersedia.');
    }

    public function issueGpsToken(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $this->ensureOwns($vehicle->partner_id);
        $data = $request->validate([
            'gps_device_id' => ['required', 'string', 'max:50', Rule::unique('vehicles', 'gps_device_id')->ignore($vehicle->id)],
        ]);

        $token = $vehicle->issueGpsToken($data['gps_device_id']);

        return redirect()->route('mitra.vehicles.index')
            ->with('gps_token', ['vehicle' => $vehicle->model.' '.$vehicle->maskedPlate(), 'token' => $token])
            ->with('success', 'Token perangkat dibuat. Salin sekarang, token tidak akan ditampilkan lagi.');
    }
}
