<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PartnerStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Partner extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'address', 'area', 'city_id',
        'lat', 'lng', 'since_year', 'response_label',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'lat' => 'float',
            'lng' => 'float',
            'since_year' => 'integer',
            'status' => PartnerStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** Menambah rating_avg dan trips_count (jumlah sewa selesai). */
    public function scopeWithRatingStats(Builder $query): Builder
    {
        return $query
            ->withAvg(['bookings as rating_avg' => fn ($q) => $q->whereNotNull('rating')], 'rating')
            ->withCount(['bookings as trips_count' => fn ($q) => $q->where('status', BookingStatus::Selesai)]);
    }

    public function ratingLabel(): string
    {
        $avg = $this->getAttribute('rating_avg');

        return $avg ? number_format((float) $avg, 1, ',', '.') : 'Baru';
    }

    public function isActive(): bool
    {
        return $this->status === PartnerStatus::Active;
    }

    public function suspensionMessage(): string
    {
        return 'Akun rental ditangguhkan'.($this->status_reason ? ': '.$this->status_reason : '.');
    }

    /** False bila lokasi masih titik pusat kota bawaan pendaftaran (belum ada lokasi asli). */
    public function hasPreciseLocation(): bool
    {
        return ! (abs($this->lat - $this->city->center_lat) < 0.0001
            && abs($this->lng - $this->city->center_lng) < 0.0001);
    }

    /** Titik perkiraan (± 400 m dari lokasi asli) agar alamat persis tidak terbaca sebelum bayar. */
    public function approxPoint(): array
    {
        $angle = deg2rad(($this->id * 137) % 360);

        return [
            round($this->lat + 0.0035 * sin($angle), 6),
            round($this->lng + 0.0035 * cos($angle), 6),
        ];
    }
}
