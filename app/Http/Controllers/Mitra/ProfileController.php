<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Requests\Mitra\ProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfileController extends MitraController
{
    public function edit(): View
    {
        $partner = $this->partner()->load('city');

        return view('mitra.profile.edit', [
            'partner' => $partner,
            'responseOptions' => ProfileRequest::responseOptions($partner),
        ]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        // validated() tidak memuat city_id, jadi kota mitra tidak bisa diubah lewat form ini.
        $this->partner()->update($request->validated());

        return redirect()->route('mitra.profile.edit')->with('success', 'Profil rental disimpan.');
    }
}
