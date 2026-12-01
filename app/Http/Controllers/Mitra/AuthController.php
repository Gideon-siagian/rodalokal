<?php

namespace App\Http\Controllers\Mitra;

use App\Enums\PartnerStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mitra\RegisterPartnerRequest;
use App\Models\City;
use App\Models\Partner;
use App\Notifications\MitraBaru;
use App\Services\AdminNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('mitra.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['email'] = Str::lower($credentials['email']);

        $key = Str::transliterate($credentials['email'].'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $s = RateLimiter::availableIn($key);

            return back()->withErrors(['email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$s} detik."])->onlyInput('email');
        }

        $guard = Auth::guard('partner');

        if (! $guard->validate($credentials)) {
            RateLimiter::hit($key);

            return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
        }

        $partner = $guard->getLastAttempted();

        if ($partner->status === PartnerStatus::Suspended) {
            return back()->withErrors(['email' => $partner->suspensionMessage()])->onlyInput('email');
        }

        RateLimiter::clear($key);
        // Kredensial sudah terbukti benar; attempt() masuk sekaligus memperbarui hash sandi bila perlu.
        $guard->attempt($credentials, $request->boolean('remember'));
        $request->session()->regenerate();

        $intended = $request->session()->pull('url.intended');

        return redirect()->to($intended && str_starts_with(parse_url($intended, PHP_URL_PATH) ?? '', '/mitra') ? $intended : route('mitra.dashboard'));
    }

    public function showRegister(): View
    {
        return view('mitra.auth.register', ['cities' => City::orderBy('id')->get()]);
    }

    public function register(RegisterPartnerRequest $request): RedirectResponse
    {
        $partner = new Partner($request->validated());
        $partner->forceFill(['since_year' => now()->year, 'status' => PartnerStatus::Pending])->save();
        AdminNotifier::send(new MitraBaru($partner));

        Auth::guard('partner')->login($partner);
        $request->session()->regenerate();

        return redirect()->route('mitra.dashboard')->with('success', 'Pendaftaran diterima. Lengkapi profil dan armada; rentalmu tampil di pencarian setelah diverifikasi admin.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('partner')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('mitra.login');
    }
}
