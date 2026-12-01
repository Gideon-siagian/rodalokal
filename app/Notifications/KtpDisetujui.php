<?php

namespace App\Notifications;

class KtpDisetujui extends RodalokalNotification
{
    protected function subject(): string
    {
        return 'KTP-mu disetujui';
    }

    protected function body(): string
    {
        return 'Identitasmu sudah terverifikasi. Rental kini bisa menerima pesananmu, dan kamu tidak perlu mengunggah KTP lagi.';
    }

    protected function url(): string
    {
        return route('bookings.index');
    }

    protected function actionText(): string
    {
        return 'Lihat pesanan';
    }
}
