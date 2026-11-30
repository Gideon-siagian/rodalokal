<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'user_id', 'vehicle_id', 'partner_id', 'start_date', 'end_date', 'days', 'deliver',
        'delivery_address', 'note', 'price_per_day', 'subtotal', 'delivery_fee', 'service_fee', 'total',
        'deposit', 'commission_rate', 'commission_amount', 'partner_payout', 'status', 'payment_method',
        'paid_at', 'confirm_deadline', 'confirmed_at', 'handed_over_at', 'returned_at', 'return_requested_at', 'return_confirmed_by', 'cancelled_at', 'cancel_reason',
        'refund_percent', 'refund_amount', 'payout_status', 'gps_consent_at', 'rating', 'review',
        'deposit_deduction', 'deposit_settled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'deliver' => 'boolean',
            'rating' => 'integer',
            'commission_rate' => 'float',
            'paid_at' => 'datetime',
            'confirm_deadline' => 'datetime',
            'confirmed_at' => 'datetime',
            'handed_over_at' => 'datetime',
            'returned_at' => 'datetime',
            'return_requested_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'gps_consent_at' => 'datetime',
            'deposit_deduction' => 'integer',
            'deposit_settled_at' => 'datetime',
        ];
    }

    public static function newCode(): string
    {
        do {
            $code = 'RL-'.strtoupper(Str::random(6));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(GpsPosition::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(TrackingAlert::class);
    }

    public function claim(): HasOne
    {
        return $this->hasOne(DamageClaim::class);
    }

    /** Deposit yang kembali ke pelanggan setelah potongan klaim. */
    public function depositRefund(): int
    {
        return max(0, $this->deposit - $this->deposit_deduction);
    }

    /** Deposit masih ditahan karena ada klaim kerusakan yang belum selesai. */
    public function depositHeld(): bool
    {
        return (bool) $this->claim?->status->isOpen();
    }

    public function contactUnlocked(): bool
    {
        return in_array($this->status, BookingStatus::contactUnlocked(), true);
    }

    /** Null bila belum ada batas jawab (pesanan masih menunggu verifikasi KTP penyewa). */
    public function minutesLeftToConfirm(): ?int
    {
        return $this->confirm_deadline
            ? max(0, (int) floor(now()->diffInMinutes($this->confirm_deadline, false)))
            : null;
    }

    public function isAwaitingKyc(): bool
    {
        return $this->status === BookingStatus::MenungguKonfirmasi && $this->confirm_deadline === null;
    }

    /** Kapan pesanan tertahan KTP batal otomatis: 24 jam setelah dibuat, atau tanggal ambil bila lebih dulu. */
    public function kycHoldExpiresAt(): ?\Illuminate\Support\Carbon
    {
        if (! $this->isAwaitingKyc()) {
            return null;
        }

        return $this->created_at->copy()->addHours((int) config('rodalokal.kyc_hold_hours'))
            ->min($this->start_date->copy()->startOfDay());
    }

    public function paymentLabel(): string
    {
        return ['qris' => 'QRIS', 'va' => 'Virtual Account', 'ewallet' => 'E-wallet'][$this->payment_method] ?? $this->payment_method;
    }

    /** Rincian harga yang tersimpan, dalam bentuk yang sama dengan hasil PricingService (dipakai komponen ringkasan harga). */
    public function asQuote(): \App\Services\PriceQuote
    {
        return new \App\Services\PriceQuote(
            days: $this->days,
            pricePerDay: $this->price_per_day,
            subtotal: $this->subtotal,
            deliveryFee: $this->delivery_fee,
            serviceFee: $this->service_fee,
            total: $this->total,
            deposit: $this->deposit,
            commissionRate: $this->commission_rate,
            commissionAmount: $this->commission_amount,
            partnerPayout: $this->partner_payout,
        );
    }
}
