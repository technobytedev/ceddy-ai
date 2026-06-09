<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'name',
    'slug',
    'domain',
    'description',
    'is_active',
    'welcome_message',
    'fallback_message',
    'tone',
    'model',
    'instructions',
    'company_context',
    'widget_settings',
    'last_trained_at',
])]
class Chatbot extends Model
{
    use HasFactory;

    protected $attributes = [
        'is_active' => true,
    ];

    protected static function booted(): void
    {
        static::creating(function (self $chatbot): void {
            if (blank($chatbot->slug)) {
                $chatbot->slug = self::generateUniqueSlug($chatbot->user_id, $chatbot->name);
            }

            if (blank($chatbot->embed_token)) {
                do {
                    $embedToken = Str::random(40);
                } while (self::query()->where('embed_token', $embedToken)->exists());

                $chatbot->embed_token = $embedToken;
            }
        });

        static::updating(function (self $chatbot): void {
            if ($chatbot->isDirty('name')) {
                $chatbot->slug = self::generateUniqueSlug(
                    $chatbot->user_id,
                    $chatbot->name,
                    $chatbot->id,
                );
            }
        });

        static::saving(function (self $chatbot): void {
            if ($chatbot->exists && $chatbot->isDirty('user_id')) {
                $chatbot->user_id = $chatbot->getOriginal('user_id');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'company_context' => 'array',
            'is_active' => 'boolean',
            'last_trained_at' => 'datetime',
            'widget_settings' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(ChatbotFaq::class);
    }

    public function usageLogs(): HasMany
    {
        return $this->hasMany(ChatbotUsageLog::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(ChatbotConversation::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatbotMessage::class);
    }

    private static function generateUniqueSlug(int $userId, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $baseSlug = $base !== '' ? $base : 'chatbot';
        $slug = $baseSlug;
        $suffix = 2;

        while (self::query()
            ->where('user_id', $userId)
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
