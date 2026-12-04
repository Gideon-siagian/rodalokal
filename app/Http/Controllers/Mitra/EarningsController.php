<?php

namespace App\Http\Controllers\Mitra;

use App\Services\PartnerEarnings;
use Illuminate\View\View;

class EarningsController extends MitraController
{
    public function index(PartnerEarnings $earnings): View
    {
        $partner = $this->partner();

        return view('mitra.earnings', [
            'stats' => $earnings->stats($partner),
            'history' => $earnings->history($partner),
        ]);
    }
}
