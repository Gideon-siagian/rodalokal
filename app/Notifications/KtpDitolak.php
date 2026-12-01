<?php

namespace App\Notifications;

class KtpDitolak extends RodalokalNotification
{
    public function __construct(public string $reason, public int $cancelled) {}

    protected function subject(): string
    {
        return 'Verifikasi KTP ditolak';
    }

    protected function body(): string
    {
        $cancelled = $this->cancelled ? " {$this->cancelled} pesanan yang menunggu dibatalkan dengan uang kembali 100%." : '';

        return 'Alasan: '.rtrim($this->reason, '.').'.'.$cancelled.' Unggah ulang foto KTP dan selfie yang jelas saat memesan berikutnya.';
    }

    protected function url(): string
    {
        return route('profile.edit');
    }
}
