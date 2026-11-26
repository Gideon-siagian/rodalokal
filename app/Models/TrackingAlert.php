<?php

namespace App\Models;

use App\Enums\AlertType;
use App\Enums\ImmobilizeStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingAlert extends Model
{
    protected $fillable = [
        'vehicle_id', 'booking_id', 'type', 'status', 'lat', 'lng', 'speed_kmh',
        'immobilize_status', 'contact_revealed_at', 'resolved_at',
    ];

    // Nilai awal di memori, sama dengan default kolom, supaya model yang baru dibuat langsung punya status.
    protected $attributes = [
        'status' => 'open',
        'immobilize_status' => 'none',
    ];

    protected function casts(): array
    {
        return [
            'type' => AlertType::class,
            'immobilize_status' => ImmobilizeStatus::class,
            'lat' => 'float',
            'lng' => 'float',
            'contact_revealed_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', 'open');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
