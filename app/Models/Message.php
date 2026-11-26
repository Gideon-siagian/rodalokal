<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Services\ContactMasker;
use App\Services\MaskResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $fillable = ['vehicle_id', 'user_id', 'sender', 'body', 'was_masked'];

    protected function casts(): array
    {
        return ['was_masked' => 'boolean'];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Sensor berhenti setelah ada pesanan yang dikonfirmasi antara pelanggan dan kendaraan ini. */
    public static function unlocked(int $vehicleId, int $userId): bool
    {
        return Booking::where('vehicle_id', $vehicleId)
            ->where('user_id', $userId)
            ->whereIn('status', BookingStatus::contactUnlocked())
            ->exists();
    }

    public static function post(Vehicle $vehicle, User $user, string $sender, string $body, ContactMasker $masker): self
    {
        $result = self::unlocked($vehicle->id, $user->id) ? new MaskResult($body, false) : $masker->mask($body);

        return self::create([
            'vehicle_id' => $vehicle->id,
            'user_id' => $user->id,
            'sender' => $sender,
            'body' => $result->text,
            'was_masked' => $result->masked,
        ]);
    }
}
