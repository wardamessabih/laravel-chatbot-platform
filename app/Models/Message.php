<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'chat_id',
        'sender_type',
        'sender_id',
        'message_type',
        'content',
        'metadata',
        'intent_id',
        'confidence_score',
        'is_read',
        'created_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'confidence_score' => 'decimal:4',
        'is_read' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function chat(): BelongsTo
    {
        return $this->belongsTo(Chat::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function intent(): BelongsTo
    {
        return $this->belongsTo(Intent::class);
    }

    public function entityExtractions(): HasMany
    {
        return $this->hasMany(EntityExtraction::class);
    }

    public function isFromUser(): bool
    {
        return $this->sender_type === 'user';
    }

    public function isFromBot(): bool
    {
        return $this->sender_type === 'bot';
    }
}