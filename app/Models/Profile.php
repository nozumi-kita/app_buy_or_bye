<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    use HasFactory;

    protected $attributes = [
        'weekly_notification_enabled' => false,
        'monthly_notification_enabled' => false,
    ];

    protected function casts(): array
    {
        return [
            'weekly_notification_enabled' => 'boolean',
            'monthly_notification_enabled' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
