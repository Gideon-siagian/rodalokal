<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'partner_id', 'city_id', 'type', 'model', 'year', 'transmission', 'capacity_label',
        'price_per_day', 'deposit', 'delivery_fee', 'with_driver', 'plate', 'features', 'photo_path', 'is_available',
    ];

    protected $hidden = ['gps_device_token'];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'with_driver' => 'boolean',
            'is_available' => 'boolean',
            'price_per_day' => 'integer',
            'deposit' => 'integer',
            'delivery_fee' => 'integer',
            'year' => 'integer',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(GpsPosition::class);
    }

    public function maskedPlate(): string
    {
        return preg_replace_callback(
            '/\d+/',
            fn (array $m) => strlen($m[0]) > 2 ? substr($m[0], 0, -2).'••' : '••',
            (string) $this->plate,
            1
        );
    }

    /** Foto bawaan ada di public/images/kendaraan; foto unggahan mitra ada di disk "public". */
    public function photoUrl(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return $this->hasBundledPhoto()
            ? asset($this->photo_path)
            : Storage::disk('public')->url($this->photo_path);
    }

    public function hasBundledPhoto(): bool
    {
        return str_starts_with((string) $this->photo_path, 'images/kendaraan/');
    }

    public function rentLabel(): string
    {
        if ($this->type === 'motor') {
            return 'Motor';
        }

        return $this->with_driver ? 'Mobil + sopir' : 'Mobil lepas kunci';
    }

    public function deliveryLabel(): string
    {
        return match (true) {
            $this->delivery_fee === null => 'Ambil di lokasi',
            $this->delivery_fee === 0 => 'Gratis',
            default => rupiah($this->delivery_fee),
        };
    }

    public function isLarge(): bool
    {
        return (int) $this->capacity_label >= 10;
    }

    public function isBookedBetween(\DateTimeInterface $start, \DateTimeInterface $end, ?int $ignoreBookingId = null): bool
    {
        // whereDate: SQLite menyimpan kolom date sebagai "Y-m-d H:i:s", jadi perbandingan string biasa salah.
        return $this->bookings()
            ->whereIn('status', BookingStatus::blocking())
            ->whereDate('start_date', '<', $end->format('Y-m-d'))
            ->whereDate('end_date', '>', $start->format('Y-m-d'))
            ->when($ignoreBookingId, fn ($q) => $q->whereKeyNot($ignoreBookingId))
            ->exists();
    }

    /** Membuat token perangkat baru. Token asli hanya dikembalikan sekali; yang disimpan hash-nya. */
    public function issueGpsToken(string $deviceId): string
    {
        $plain = Str::random(40);
        $this->forceFill([
            'gps_device_id' => $deviceId,
            'gps_device_token' => hash('sha256', $plain),
        ])->save();

        return $plain;
    }
}
