<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Dasar semua notifikasi Rodalokal: email + lonceng, lewat antrean (setelah transaksi selesai). */
abstract class RodalokalNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** Judul (subjek email & judul di lonceng). */
    abstract protected function subject(): string;

    /** Satu paragraf isi. */
    abstract protected function body(): string;

    /** Halaman tujuan tombol/tautan. */
    abstract protected function url(): string;

    protected function actionText(): string
    {
        return 'Lihat detail';
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subject().' · Rodalokal')
            ->greeting('Halo, '.$notifiable->name)
            ->line($this->body())
            ->action($this->actionText(), $this->url())
            ->salutation('Salam, tim Rodalokal');
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->subject(), 'body' => $this->body(), 'url' => $this->url()];
    }
}
