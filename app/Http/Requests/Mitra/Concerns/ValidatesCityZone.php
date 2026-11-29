<?php

namespace App\Http\Requests\Mitra\Concerns;

use App\Models\City;
use Illuminate\Validation\Validator;

trait ValidatesCityZone
{
    /** Tambah error di "lat" bila titik di luar kotak zona kota. Dilewati bila lat/lng sudah tidak valid. */
    protected function checkCityZone(Validator $validator, ?City $city): void
    {
        if (! $city || $validator->errors()->hasAny(['lat', 'lng'])) {
            return;
        }

        if (! $city->containsPoint((float) $this->input('lat'), (float) $this->input('lng'))) {
            $validator->errors()->add('lat', "Titik lokasi harus di dalam wilayah {$city->name}.");
        }
    }
}
