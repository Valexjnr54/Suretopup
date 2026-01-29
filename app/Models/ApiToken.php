<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiToken extends Model
{
    protected $fillable = ['provider', 'token', 'expires_at'];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public static function getValid(string $provider): ?string
    {
        return self::where('provider', $provider)
            ->where('expires_at', '>', now())
            ->value('token');
    }

    public static function updateToken(string $provider, string $token, int $expiresInDays = 7): void
    {
        self::updateOrCreate(
            ['provider' => $provider],
            [
                'token' => $token,
                'expires_at' => now()->addDays($expiresInDays),
            ]
        );
    }
}
