<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class SpkCalculationHistory extends Model
{
    protected $fillable = [
        'user_id',
        'ahp_session_id',
        'name',
        'notes',
        'ahp_session_name',
        'matrix_size',
        'lambda_max',
        'ci',
        'ri',
        'cr',
        'is_consistent',
        'raw_matrix_snapshot',
        'normalized_matrix_snapshot',
        'weights_snapshot',
        'criteria_snapshot',
        'thresholds_snapshot',
        'macro_summary',
        'matrices_snapshot',
        'total_customers',
        'saved_at',
    ];

    protected function casts(): array
    {
        return [
            'matrix_size' => 'integer',
            'lambda_max' => 'float',
            'ci' => 'float',
            'ri' => 'float',
            'cr' => 'float',
            'is_consistent' => 'boolean',
            'raw_matrix_snapshot' => 'array',
            'normalized_matrix_snapshot' => 'array',
            'weights_snapshot' => 'array',
            'criteria_snapshot' => 'array',
            'thresholds_snapshot' => 'array',
            'macro_summary' => 'array',
            'matrices_snapshot' => 'array',
            'total_customers' => 'integer',
            'saved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SpkCalculationHistoryItem::class, 'history_id');
    }

    public function toSessionViewObject(): object
    {
        return (object) [
            'id' => $this->ahp_session_id ?: $this->id,
            'name' => $this->ahp_session_name,
            'matrix_size' => $this->matrix_size,
            'lambda_max' => $this->lambda_max,
            'ci' => $this->ci,
            'ri' => $this->ri,
            'cr' => $this->cr,
            'is_consistent' => $this->is_consistent,
            'raw_matrix_snapshot' => $this->raw_matrix_snapshot,
            'normalized_matrix_snapshot' => $this->normalized_matrix_snapshot,
            'weights_snapshot' => $this->weights_snapshot,
        ];
    }

    public function toCriteriaCollection(): Collection
    {
        return collect($this->criteria_snapshot ?? [])->map(function (array $item): object {
            return (object) [
                'code' => $item['code'] ?? '',
                'name' => $item['name'] ?? '',
                'type' => $item['type'] ?? 'benefit',
                'rule_type' => $item['rule_type'] ?? null,
                'target_value' => isset($item['target_value']) ? (float) $item['target_value'] : null,
                'weight' => (float) ($item['weight'] ?? 0.0),
                'description' => $item['description'] ?? '',
                'rubric' => $item['rubric'] ?? [],
                'source_columns' => $item['source_columns'] ?? [],
            ];
        })->values();
    }
}
