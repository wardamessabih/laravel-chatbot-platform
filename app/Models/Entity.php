<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Entity extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'bot_id',
        'name',
        'slug',
        'description',
        'entity_type',
        'regex_pattern',
        'enum_values',
        'is_active',
    ];

    protected $casts = [
        'enum_values' => 'array',
        'is_active' => 'boolean',
    ];

    public function bot(): BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function extractions(): HasMany
    {
        return $this->hasMany(EntityExtraction::class);
    }

    public function extract(string $text): ?string
    {
        if ($this->regex_pattern) {
            preg_match($this->regex_pattern, $text, $matches);
            return $matches[0] ?? null;
        }

        if ($this->enum_values) {
            foreach ($this->enum_values as $value) {
                if (stripos($text, $value) !== false) {
                    return $value;
                }
            }
        }

        return null;
    }
}