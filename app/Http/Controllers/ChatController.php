<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Vehicle;
use App\Services\ContactMasker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function store(Request $request, Vehicle $vehicle, ContactMasker $masker): RedirectResponse
    {
        abort_unless($vehicle->loadMissing('partner')->partner->isActive(), 404);
        $data =$request->validate(['body' => ['required', 'string', 'max:500']]);

        $message = Message::post($vehicle, $request->user(), 'user', $data['body'], $masker);

        $redirect = redirect()->to(route('vehicles.show', $vehicle).'#chat');

        return $message->was_masked
            ? $redirect->with('info', 'Nomor dan ajakan transaksi di luar platform disensor otomatis. Kontak rental terbuka setelah pesanan dikonfirmasi.')
            : $redirect->with('success', 'Pesan terkirim ke rental.');
    }
}
