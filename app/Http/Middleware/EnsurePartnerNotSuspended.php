<?php

namespace App\Http\Middleware;

use App\Enums\PartnerStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePartnerNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $partner = Auth::guard('partner')->user();

        if ($partner && $partner->status === PartnerStatus::Suspended) {
            $reason = $partner->status_reason;
            Auth::guard('partner')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('mitra.login')
                ->withErrors(['email' => 'Akun rental ditangguhkan'.($reason ? ': '.$reason : '.')]);
        }

        return $next($request);
    }
}
