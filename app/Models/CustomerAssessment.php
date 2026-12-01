<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerAssessment extends Model
{
    protected $fillable = [
        'customer_id',
        'ahp_session_id',
        'c1_score',
        'c2_score',
        'c3_score',
        'c4_score',
        'c5_score',
        'criteria_scores',
        'evaluation_trace',
        'r1',
        'r2',
        'r3',
        'r4',
        'r5',
        'normalized_scores',
        'w1_r1',
        'w2_r2',
        'w3_r3',
        'w4_r4',
        'w5_r5',
        'weighted_scores',
        'preference_score',
        'rank',
        'recommended_top',
    ];

    protected function casts(): array
    {
        return [
            'c1_score' => 'integer',
            'c2_score' => 'integer',
            'c3_score' => 'integer',
            'c4_score' => 'integer',
            'c5_score' => 'integer',
            'criteria_scores' => 'array',
            'evaluation_trace' => 'array',
            'r1' => 'float',
            'r2' => 'float',
            'r3' => 'float',
            'r4' => 'float',
            'r5' => 'float',
            'normalized_scores' => 'array',
            'w1_r1' => 'float',
            'w2_r2' => 'float',
            'w3_r3' => 'float',
            'w4_r4' => 'float',
            'w5_r5' => 'float',
            'weighted_scores' => 'array',
            'preference_score' => 'float',
            'rank' => 'integer',
        ];
    }

    public function getScoreFor(string $code): ?float
    {
        $scores = $this->criteria_scores;
        if (is_array($scores) && array_key_exists($code, $scores)) {
            return (float) $scores[$code];
        }

        return match ($code) {
            'C1' => $this->c1_score !== null ? (float) $this->c1_score : null,
            'C2' => $this->c2_score !== null ? (float) $this->c2_score : null,
            'C3' => $this->c3_score !== null ? (float) $this->c3_score : null,
            'C4' => $this->c4_score !== null ? (float) $this->c4_score : null,
            'C5' => $this->c5_score !== null ? (float) $this->c5_score : null,
            default => null,
        };
    }

    public function getNormalizedFor(string $code): float
    {
        $normalized = $this->normalized_scores;
        if (is_array($normalized) && array_key_exists($code, $normalized)) {
            return (float) $normalized[$code];
        }

        return match ($code) {
            'C1' => (float) ($this->r1 ?? 0.0),
            'C2' => (float) ($this->r2 ?? 0.0),
            'C3' => (float) ($this->r3 ?? 0.0),
            'C4' => (float) ($this->r4 ?? 0.0),
            'C5' => (float) ($this->r5 ?? 0.0),
            default => 0.0,
        };
    }

    public function getWeightedFor(string $code): float
    {
        $weighted = $this->weighted_scores;
        if (is_array($weighted) && array_key_exists($code, $weighted)) {
            return (float) $weighted[$code];
        }

        return match ($code) {
            'C1' => (float) ($this->w1_r1 ?? 0.0),
            'C2' => (float) ($this->w2_r2 ?? 0.0),
            'C3' => (float) ($this->w3_r3 ?? 0.0),
            'C4' => (float) ($this->w4_r4 ?? 0.0),
            'C5' => (float) ($this->w5_r5 ?? 0.0),
            default => 0.0,
        };
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function ahpSession(): BelongsTo
    {
        return $this->belongsTo(AhpSession::class);
    }
}
