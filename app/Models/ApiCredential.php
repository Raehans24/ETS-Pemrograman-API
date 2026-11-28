<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiCredential extends Model
{
    public const TYPE_API_KEY = 'api_key';
    public const TYPE_JWT = 'jwt';

    protected $fillable = [
        'user_id',
        'type',
        'token_hash',
        'token_preview',
        'is_active',
        'expires_at',
        'rate_limit_max',
        'rate_limit_hits',
        'rate_limit_reset_at',
        'last_used_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
            'rate_limit_max' => 'integer',
            'rate_limit_hits' => 'integer',
            'rate_limit_reset_at' => 'datetime',
            'last_used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && now()->greaterThan($this->expires_at);
    }

    public function isValid(): bool
    {
        return $this->is_active && $this->revoked_at === null && !$this->isExpired();
    }

    public function markAsInactive(): void
    {
        if ($this->is_active) {
            $this->forceFill(['is_active' => false])->save();
        }
    }
}
