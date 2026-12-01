<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Criterion extends Model
{
    public const TYPES = [
        'benefit',
        'cost',
        'target',
        'threshold',
    ];

    public const RULE_TYPES = [
        'builtin_c1',
        'builtin_c2',
        'builtin_c3',
        'builtin_c4',
        'builtin_c5',
        'presence_count',
        'keyword_map',
        'numeric_range',
    ];

    protected $table = 'criteria';

    protected $fillable = [
        'code',
        'name',
        'type',
        'rule_type',
        'target_value',
        'description',
        'source_columns',
        'weight',
        'rubric',
        'rule_config',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'source_columns' => 'array',
            'rubric' => 'array',
            'rule_config' => 'array',
            'weight' => 'float',
            'target_value' => 'float',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function rowComparisons(): HasMany
    {
        return $this->hasMany(AhpComparison::class, 'criterion_row_id');
    }

    public function colComparisons(): HasMany
    {
        return $this->hasMany(AhpComparison::class, 'criterion_col_id');
    }
}
