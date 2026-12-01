<?php

namespace App\Notifications;

use App\Models\User;

class KtpMenunggu extends RodalokalNotification
{
    public function __construct(public User $customer) {}

    protected function subject(): string
    {
        return 'KTP baru menunggu pemeriksaan';
    }

    protected function body(): string
    {
        return "{$this->customer->name} mengunggah KTP dan selfie. Pesanannya tertahan sampai KTP diperiksa.";
    }

    protected function url(): string
    {
        return route('admin.kyc.show', $this->customer);
    }

    protected function actionText(): string
    {
        return 'Periksa KTP';
    }
}
