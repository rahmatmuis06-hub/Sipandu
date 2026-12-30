<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaSession extends Model
{
    protected $table = 'wa_sessions';

    protected $fillable = [
        'user_id',
        'wa_phone',
        'active_flow',
        'current_step',
        'payload_json',
        'last_interaction_at',
        'expires_at',
    ];

    protected $casts = [
        'payload_json' => 'array',
        'last_interaction_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isExpired(): bool
    {
        if (!$this->expires_at) {
            return false;
        }

        return $this->expires_at->isPast();
    }

    public function clearFlow(int $timeoutMinutes = 30): void
    {
        $this->active_flow = null;
        $this->current_step = null;
        $this->payload_json = [];
        $this->last_interaction_at = now();
        $this->expires_at = now()->addMinutes(max(5, $timeoutMinutes));
        $this->save();
    }
}
