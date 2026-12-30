<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaMessageLog extends Model
{
    protected $table = 'wa_message_logs';

    protected $fillable = [
        'user_id',
        'wa_phone',
        'wa_message_id',
        'direction',
        'channel',
        'intent',
        'message_text',
        'interactive_payload',
        'reference_type',
        'reference_id',
        'status_delivery',
        'http_status',
    ];

    protected $casts = [
        'interactive_payload' => 'array',
        'reference_id' => 'integer',
        'http_status' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
