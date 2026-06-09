<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'subscription_plan_id',
    'provider',
    'provider_customer_id',
    'provider_subscription_id',
    'provider_order_id',
    'status',
    'trial_ends_at',
    'renews_at',
    'ends_at',
    'cancelled_at',
    'meta',
])]
class UserSubscription extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'cancelled_at' => 'datetime',
            'ends_at' => 'datetime',
            'meta' => 'array',
            'renews_at' => 'datetime',
            'trial_ends_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }
}
