<?php

namespace App\Notifications;

use App\Models\Booking;

class PesananBaru extends RodalokalNotification
{
    public function __construct(public Booking $booking) {}

    protected function subject(): string
    {
        return "Pesanan baru {$this->booking->code}";
    }

    protected function body(): string
    {
        $b = $this->booking;
        $deadline = $b->confirm_deadline ? ' Jawab sebelum '.$b->confirm_deadline->translatedFormat('j M H.i').' agar tidak kedaluwarsa.' : '';

        return "{$b->user->name} memesan {$b->vehicle->model} untuk {$b->start_date->translatedFormat('j M')} – {$b->end_date->translatedFormat('j M Y')}.".$deadline;
    }

    protected function url(): string
    {
        return route('mitra.dashboard');
    }

    protected function actionText(): string
    {
        return 'Jawab pesanan';
    }
}
