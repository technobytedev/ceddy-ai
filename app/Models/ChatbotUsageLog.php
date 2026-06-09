<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'chatbot_id',
    'event_date',
    'conversations_count',
    'messages_count',
    'tokens_in',
    'tokens_out',
    'estimated_cost',
])]
class ChatbotUsageLog extends Model
{
    protected $attributes = [
        'conversations_count' => 0,
        'messages_count' => 0,
        'tokens_in' => 0,
        'tokens_out' => 0,
    ];

    protected static function booted(): void
    {
        static::saving(function (self $usageLog): void {
            if (blank($usageLog->chatbot_id)) {
                return;
            }

            $chatbot = Chatbot::query()
                ->select(['id', 'user_id'])
                ->find($usageLog->chatbot_id);

            if ($chatbot !== null) {
                $usageLog->user_id = $chatbot->user_id;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'estimated_cost' => 'decimal:4',
        ];
    }

    public function chatbot(): BelongsTo
    {
        return $this->belongsTo(Chatbot::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
