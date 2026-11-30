<?php

namespace App\Models;

use App\Enums\DamageClaimStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class DamageClaim extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id', 'amount', 'approved_amount', 'description', 'photos', 'status',
        'customer_note', 'admin_note', 'responded_at', 'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'status' => DamageClaimStatus::class,
            'amount' => 'integer',
            'approved_amount' => 'integer',
            'responded_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function responseDeadline(): Carbon
    {
        return $this->created_at->copy()->addHours((int) config('rodalokal.claim_response_hours'));
    }
}
