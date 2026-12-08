<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpkCalculationHistoryItem extends Model
{
    protected $fillable = [
        'history_id',
        'original_customer_id',
        'customer_code',
        'customer_name',
        'business_entity',
        'business_entity_name',
        'customer_type',
        'current_payment_term',
        'pic',
        'npwp',
        'email',
        'customer_snapshot',
        'c1_score',
        'c2_score',
        'c3_score',
        'c4_score',
        'c5_score',
        'criteria_scores',
        'normalized_scores',
        'weighted_scores',
        'evaluation_trace',
        'preference_score',
        'rank',
        'recommended_top',
    ];

    protected function casts(): array
    {
        return [
            'original_customer_id' => 'integer',
            'customer_snapshot' => 'array',
            'c1_score' => 'integer',
            'c2_score' => 'integer',
            'c3_score' => 'integer',
            'c4_score' => 'integer',
            'c5_score' => 'integer',
            'criteria_scores' => 'array',
            'normalized_scores' => 'array',
            'weighted_scores' => 'array',
            'evaluation_trace' => 'array',
            'preference_score' => 'float',
            'rank' => 'integer',
        ];
    }

    public function history(): BelongsTo
    {
        return $this->belongsTo(SpkCalculationHistory::class, 'history_id');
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

        return 0.0;
    }

    public function getWeightedFor(string $code): float
    {
        $weighted = $this->weighted_scores;
        if (is_array($weighted) && array_key_exists($code, $weighted)) {
            return (float) $weighted[$code];
        }

        return 0.0;
    }

    public function getCustomerAttribute(): object
    {
        $snap = $this->customer_snapshot ?? [];

        return (object) [
            'id' => $this->id,
            'customer_code' => $this->customer_code,
            'customer_name' => $this->customer_name,
            'business_entity' => $this->business_entity,
            'business_entity_name' => $this->business_entity_name,
            'customer_type' => $this->customer_type,
            'current_payment_term' => $this->current_payment_term,
            'pic' => $this->pic,
            'npwp' => $this->npwp,
            'email' => $this->email,
            'type' => $snap['type'] ?? null,
            'company' => $snap['company'] ?? null,
            'status' => $snap['status'] ?? null,
            'nik' => $snap['nik'] ?? null,
            'img_ktp' => $snap['img_ktp'] ?? null,
            'nib' => $snap['nib'] ?? null,
            'sppkp' => $snap['sppkp'] ?? null,
            'delivery_address' => $snap['delivery_address'] ?? null,
            'billing_address' => $snap['billing_address'] ?? null,
            'delivery_phone' => $snap['delivery_phone'] ?? null,
        ];
    }
}
