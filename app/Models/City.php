<?php

namespace App\Models;

use App\Support\Geo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'center_lat', 'center_lng', 'center_label',
        'zone_min_lat', 'zone_max_lat', 'zone_min_lng', 'zone_max_lng',
    ];

    protected function casts(): array
    {
        return [
            'center_lat' => 'float', 'center_lng' => 'float',
            'zone_min_lat' => 'float', 'zone_max_lat' => 'float',
            'zone_min_lng' => 'float', 'zone_max_lng' => 'float',
        ];
    }

    public function partners(): HasMany
    {
        return $this->hasMany(Partner::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function containsPoint(float $lat, float $lng): bool
    {
        return $lat >= $this->zone_min_lat && $lat <= $this->zone_max_lat
            && $lng >= $this->zone_min_lng && $lng <= $this->zone_max_lng;
    }

    public function distanceKmTo(float $lat, float $lng): float
    {
        return Geo::distanceKm($this->center_lat, $this->center_lng, $lat, $lng);
    }

    /** Data untuk komponen peta Alpine. */
    public function mapConfig(): array
    {
        return [
            'center' => ['lat' => $this->center_lat, 'lng' => $this->center_lng, 'label' => $this->center_label],
            'zone' => [[$this->zone_min_lat, $this->zone_min_lng], [$this->zone_max_lat, $this->zone_max_lng]],
        ];
    }
}
