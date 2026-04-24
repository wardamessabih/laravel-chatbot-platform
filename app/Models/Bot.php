<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bot extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'avatar_url',
        'default_language',
        'timezone',
        'is_active',
        'settings',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'settings' => 'array',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function chats(): HasMany
    {
        return $this->hasMany(Chat::class);
    }

    public function intents(): HasMany
    {
        return $this->hasMany(Intent::class);
    }

    public function entities(): HasMany
    {
        return $this->hasMany(Entity::class);
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class);
    }

    public function webhooks(): HasMany
    {
        return $this->hasMany(Webhook::class);
    }

    public function activeIntents(): HasMany
    {
        return $this->hasMany(Intent::class)->where('is_active', true);
    }

    public function getSettingsAttribute($value): array
    {
        return json_decode($value, true) ?? [];
    }

    public function setSettingsAttribute($value): void
    {
        $this->attributes['settings'] = json_encode($value);
    }
}