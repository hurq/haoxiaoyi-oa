<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $fillable = ['company_id', 'user_id', 'token_hash', 'name', 'client', 'last_used_at', 'expires_at'];

    protected $casts = ['last_used_at' => 'datetime', 'expires_at' => 'datetime'];

    /** 明文 token 只返回一次，库内仅存 sha256 */
    public static function issue(User $user, string $client = 'api', int $days = 30): array
    {
        $plain = 'oao_' . Str::random(48);
        $token = self::create([
            'company_id' => $user->company_id ?: null,
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plain),
            'name' => $client,
            'client' => $client,
            'expires_at' => now()->addDays($days),
        ]);
        return [$token, $plain];
    }

    public static function verify(?string $plain): ?self
    {
        if (!$plain) {
            return null;
        }
        $t = self::where('token_hash', hash('sha256', $plain))->first();
        if (!$t || ($t->expires_at && $t->expires_at->isPast())) {
            return null;
        }
        return $t;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}