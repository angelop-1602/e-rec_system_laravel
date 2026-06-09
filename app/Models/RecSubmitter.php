<?php

namespace App\Models;

use Database\Factories\RecSubmitterFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

#[Hidden(['tracking_pin_hash'])]
class RecSubmitter extends Model
{
    /** @use HasFactory<RecSubmitterFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'contact_number',
        'institution',
        'department',
        'email_verified_at',
        'tracking_code',
        'tracking_pin_hash',
        'tracking_credentials_generated_at',
    ];

    /**
     * @return HasMany<Protocol, $this>
     */
    public function protocols(): HasMany
    {
        return $this->hasMany(Protocol::class);
    }

    /**
     * @return array{tracking_code: string, pin: string}
     */
    public function issueTrackingCredentials(): array
    {
        $pin = (string) random_int(100000, 999999);

        $this->forceFill([
            'tracking_code' => $this->tracking_code ?: self::generateTrackingCode(),
            'tracking_pin_hash' => Hash::make($pin),
            'tracking_credentials_generated_at' => now(),
        ])->save();

        return [
            'tracking_code' => $this->tracking_code,
            'pin' => $pin,
        ];
    }

    public function hasTrackingPin(string $pin): bool
    {
        return $this->tracking_pin_hash !== null && Hash::check($pin, $this->tracking_pin_hash);
    }

    private static function generateTrackingCode(): string
    {
        do {
            $code = 'REC-'.now()->format('Y').'-'.Str::upper(Str::random(8));
        } while (self::where('tracking_code', $code)->exists());

        return $code;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'tracking_credentials_generated_at' => 'datetime',
        ];
    }
}
