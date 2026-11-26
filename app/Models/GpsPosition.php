<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GpsPosition extends Model
{
    protected $fillable = ['vehicle_id', 'booking_id', 'lat', 'lng', 'speed_kmh', 'recorded_at'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float', 'speed_kmh' => 'integer', 'recorded_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
