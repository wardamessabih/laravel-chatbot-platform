<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Intent extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'bot_id',
        'name',
        'slug',
        'description',
        'training_phrases',
        'response_template',
        'response_type',
        'response_data',
        'parent_id',
        'priority',
        'is_active',
        'requires_context',
        'fallback_intent_id',
    ];

    protected $casts = [
        'training_phrases' => 'array',
        'response_data' => 'array',
        'is_active' => 'boolean',
        'requires_context' => 'boolean',
        'priority' => 'integer',
    ];

    public function bot(): BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Intent::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Intent::class, 'parent_id');
    }

    public function fallbackIntent(): BelongsTo
    {
        return $this->belongsTo(Intent::class, 'fallback_intent_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function getTrainingPhrasesArray(): array
    {
        return $this->training_phrases ?? [];
    }

    public function matchTrainingPhrase(string $input): bool
    {
        $phrases = $this->getTrainingPhrasesArray();
        $input = mb_strtolower(trim($input));
        
        foreach ($phrases as $phrase) {
            $phrase = mb_strtolower(trim($phrase));
            if (str_contains($input, $phrase) || $phrase === $input) {
                return true;
            }
        }
        
        return false;
    }
}