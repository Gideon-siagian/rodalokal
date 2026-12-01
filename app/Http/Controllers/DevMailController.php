<?php

namespace App\Http\Controllers;

use App\Models\DemoMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DevMailController extends Controller
{
    private function ensureEnabled(): void
    {
        abort_unless(config('rodalokal.mail_preview'), 404);
    }

    public function index(): View
    {
        $this->ensureEnabled();

        return view('dev.mails.index', ['mails' => DemoMail::latest('id')->paginate(30)]);
    }

    public function show(DemoMail $demoMail): View
    {
        $this->ensureEnabled();

        return view('dev.mails.show', ['mail' => $demoMail]);
    }

    public function clear(): RedirectResponse
    {
        $this->ensureEnabled();
        DemoMail::query()->delete();

        return redirect()->route('dev.mails.index')->with('success', 'Kotak surat demo dikosongkan.');
    }
}
