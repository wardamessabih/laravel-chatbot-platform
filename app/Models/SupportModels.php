<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class EntityExtraction extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'message_id',
        'entity_id',
        'value',
        'confidence_score',
        'start_pos',
        'end_pos',
        'created_at',
    ];

    protected $casts = [
        'confidence_score' => 'decimal:4',
        'start_pos' => 'integer',
        'end_pos' => 'integer',
        'created_at' => 'datetime',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }
}

class ConversationContext extends Model
{
    protected $table = 'conversation_contexts';

    protected $fillable = [
        'chat_id',
        'context_key',
        'context_value',
        'expires_at',
    ];

    protected $casts = [
        'context_value' => 'array',
        'expires_at' => 'datetime',
    ];

    public function chat(): BelongsTo
    {
        return $this->belongsTo(Chat::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }
}

class ChatbotLog extends Model
{
    protected $table = 'chatbot_logs';

    public $timestamps = false;

    protected $fillable = [
        'bot_id',
        'chat_id',
        'level',
        'event_type',
        'message',
        'metadata',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];
}

class ApiKey extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'bot_id',
        'name',
        'key_hash',
        'permissions',
        'rate_limit',
        'last_used_at',
        'expires_at',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'permissions' => 'array',
        'is_active' => 'boolean',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function bot(): BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isValid(): bool
    {
        if (!$this->is_active) {
            return false;
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }
        return true;
    }
}

class Webhook extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'bot_id',
        'name',
        'url',
        'events',
        'secret_key',
        'is_active',
        'retry_count',
        'created_by',
    ];

    protected $casts = [
        'events' => 'array',
        'is_active' => 'boolean',
        'retry_count' => 'integer',
    ];

    public function bot(): BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

class Analytic extends Model
{
    protected $table = 'analytics';

    public $timestamps = false;

    protected $fillable = [
        'bot_id',
        'date',
        'hour',
        'metric_type',
        'metric_value',
        'metadata',
        'created_at',
    ];

    protected $casts = [
        'date' => 'date',
        'hour' => 'integer',
        'metric_value' => 'integer',
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    public function bot(): BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }
}