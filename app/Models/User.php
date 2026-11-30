<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'kyc_status', 'ktp_path', 'selfie_path', 'kyc_verified_at',
        'kyc_rejection_reason', 'kyc_reviewed_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'kyc_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'kyc_reviewed_at' => 'datetime',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function isKycVerified(): bool
    {
        return $this->kyc_status === 'verified';
    }

    public function isKycPending(): bool
    {
        return $this->kyc_status === 'pending';
    }

    public function isKycRejected(): bool
    {
        return $this->kyc_status === 'rejected';
    }

    /** Belum pernah unggah, atau unggahan sebelumnya ditolak. */
    public function needsKycUpload(): bool
    {
        return in_array($this->kyc_status ?? 'none', ['none', 'rejected'], true);
    }

    public function kycLabel(): string
    {
        return match ($this->kyc_status ?? 'none') {
            'pending' => 'Menunggu pemeriksaan',
            'verified' => 'Terverifikasi',
            'rejected' => 'Ditolak',
            default => 'Belum unggah',
        };
    }

    public function kycChipClass(): string
    {
        return match ($this->kyc_status ?? 'none') {
            'pending' => 'chip-warn',
            'verified' => 'chip-ok',
            'rejected' => 'chip-bad',
            default => 'chip',
        };
    }
}
