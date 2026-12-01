<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Concerns\ResolvesNotificationUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotificationController extends MitraController
{
    use ResolvesNotificationUrl;

    public function index(): View
    {
        return view('mitra.notifications.index', ['notifications' => $this->partner()->notifications()->latest()->limit(30)->get()]);
    }

    public function open(string $id): RedirectResponse
    {
        $notification = $this->partner()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return redirect()->to($this->safeUrl($notification->data['url'] ?? null, route('mitra.dashboard')));
    }

    public function readAll(): RedirectResponse
    {
        $this->partner()->unreadNotifications->markAsRead();

        return redirect()->route('mitra.notifications.index');
    }
}
