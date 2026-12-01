<?php

namespace App\Services;

use App\Enums\PartnerStatus;
use App\Exceptions\InvalidReviewAction;
use App\Models\Partner;
use App\Notifications\StatusMitraBerubah;

class PartnerReview
{
    public function approve(Partner $partner): void
    {
        $this->move($partner, [PartnerStatus::Pending, PartnerStatus::Rejected], PartnerStatus::Active, null);
    }

    public function reject(Partner $partner, string $reason): void
    {
        $this->move($partner, [PartnerStatus::Pending], PartnerStatus::Rejected, $reason);
    }

    public function suspend(Partner $partner, string $reason): void
    {
        $this->move($partner, [PartnerStatus::Active], PartnerStatus::Suspended, $reason);
    }

    public function reactivate(Partner $partner): void
    {
        $this->move($partner, [PartnerStatus::Suspended], PartnerStatus::Active, null);
    }

    /** @param PartnerStatus[] $from */
    private function move(Partner $partner, array $from, PartnerStatus $to, ?string $reason): void
    {
        if (! in_array($partner->status, $from, true)) {
            throw new InvalidReviewAction("Mitra berstatus \"{$partner->status->label()}\" tidak bisa diubah dengan cara ini.");
        }

        $partner->forceFill(['status' => $to, 'status_reason' => $reason, 'reviewed_at' => now()])->save();
        $partner->notify(new StatusMitraBerubah($partner, $to, $reason));
    }
}
