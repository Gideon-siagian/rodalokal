<?php

namespace App\Http\Controllers\Mitra;

use App\Models\Message;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\ContactMasker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends MitraController
{
    public function index(Request $request): View
    {
        $vehicleIds = $this->partner()->vehicles()->pluck('id');

        $threads = Message::whereIn('vehicle_id', $vehicleIds)
            ->selectRaw('vehicle_id, user_id, max(created_at) as last_at, count(*) as total')
            ->groupBy('vehicle_id', 'user_id')
            ->orderByDesc('last_at')
            ->get();
        $vehicles = Vehicle::whereIn('id', $threads->pluck('vehicle_id'))->get()->keyBy('id');
        $users = User::whereIn('id', $threads->pluck('user_id'))->get()->keyBy('id');

        $vehicleId = (int) $request->query('v');
        $userId = (int) $request->query('u');
        if (! $vehicleId && $threads->isNotEmpty()) {
            $vehicleId = (int) $threads[0]->vehicle_id;
            $userId = (int) $threads[0]->user_id;
        }

        $current = null;
        $messages = collect();
        if ($vehicleId) {
            abort_unless($vehicleIds->contains($vehicleId), 403);
            $messages = Message::where('vehicle_id', $vehicleId)->where('user_id', $userId)->oldest()->get();
            abort_if($messages->isEmpty(), 404);
            $current = [
                'vehicle' => $vehicles[$vehicleId] ?? Vehicle::findOrFail($vehicleId),
                'user' => $users[$userId] ?? User::findOrFail($userId),
            ];
        }

        return view('mitra.chat.index', compact('threads', 'vehicles', 'users', 'current', 'messages'));
    }

    public function store(Request $request, Vehicle $vehicle, User $user, ContactMasker $masker): RedirectResponse
    {
        $this->ensureOwns($vehicle->partner_id);
        abort_unless(Message::where('vehicle_id', $vehicle->id)->where('user_id', $user->id)->exists(), 403);
        $data = $request->validate(['body' => ['required', 'string', 'max:500']]);

        $message = Message::post($vehicle, $user, 'partner', $data['body'], $masker);

        return redirect()->route('mitra.chat.index', ['v' => $vehicle->id, 'u' => $user->id])
            ->with($message->was_masked ? 'info' : 'success', $message->was_masked
                ? 'Nomor dan ajakan di luar platform disensor sampai pesanan dikonfirmasi.'
                : 'Balasan terkirim.');
    }
}
