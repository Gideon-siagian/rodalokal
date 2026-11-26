<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use Illuminate\Support\Facades\Auth;

abstract class MitraController extends Controller
{
    protected function partner(): Partner
    {
        return Auth::guard('partner')->user();
    }

    /** 403 bila data bukan milik mitra yang login. */
    protected function ensureOwns(int $partnerId): void
    {
        abort_unless($partnerId === $this->partner()->id, 403);
    }
}
