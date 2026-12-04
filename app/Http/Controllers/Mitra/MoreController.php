<?php

namespace App\Http\Controllers\Mitra;

use App\Services\PartnerClaims;
use App\Services\PartnerEarnings;
use Illuminate\View\View;

class MoreController extends MitraController
{
    public function index(PartnerEarnings $earnings, PartnerClaims $claims): View
    {
        $partner = $this->partner();

        return view('mitra.more', [
            'partner' => $partner,
            'unread' => $partner->unreadNotifications()->count(),
            'net' => $earnings->stats($partner)['net'],
            'openClaims' => $claims->forPartner($partner)->filter(fn ($c) => $c->status->isOpen())->count(),
        ]);
    }
}
