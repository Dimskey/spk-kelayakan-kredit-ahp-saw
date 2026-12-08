<?php

namespace App\Services\Spk;

use App\Models\AhpSession;
use App\Models\CustomerAssessment;
use App\Models\SpkCalculationHistory;
use App\Models\SpkCalculationHistoryItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SpkHistoryService
{
    public function captureCurrentSnapshot(
        string $name,
        ?string $notes,
        ?int $userId,
        AhpSession $activeSession,
        Collection $criteria,
        array $thresholds,
        array $macro,
        array $matrices
    ): SpkCalculationHistory {
        $assessments = CustomerAssessment::with('customer')
            ->where('ahp_session_id', $activeSession->id)
            ->orderBy('rank')
            ->get();

        if ($assessments->isEmpty()) {
            throw new InvalidArgumentException('Belum ada data perhitungan SAW untuk disimpan ke history.');
        }

        $criteriaSnapshot = $criteria->map(fn ($c) => [
            'code' => $c->code,
            'name' => $c->name,
            'type' => $c->type,
            'rule_type' => $c->rule_type,
            'target_value' => $c->target_value,
            'weight' => (float) $c->weight,
            'description' => $c->description,
            'rubric' => $c->rubric,
            'source_columns' => $c->source_columns,
        ])->values()->all();

        return DB::transaction(function () use (
            $name,
            $notes,
            $userId,
            $activeSession,
            $criteriaSnapshot,
            $thresholds,
            $macro,
            $matrices,
            $assessments
        ): SpkCalculationHistory {
            $now = now();

            $history = SpkCalculationHistory::create([
                'user_id' => $userId,
                'ahp_session_id' => $activeSession->id,
                'name' => $name,
                'notes' => $notes,
                'ahp_session_name' => $activeSession->name,
                'matrix_size' => $activeSession->matrix_size,
                'lambda_max' => $activeSession->lambda_max,
                'ci' => $activeSession->ci,
                'ri' => $activeSession->ri,
                'cr' => $activeSession->cr,
                'is_consistent' => (bool) $activeSession->is_consistent,
                'raw_matrix_snapshot' => $activeSession->raw_matrix_snapshot ?? [],
                'normalized_matrix_snapshot' => $activeSession->normalized_matrix_snapshot ?? [],
                'weights_snapshot' => $activeSession->weights_snapshot ?? [],
                'criteria_snapshot' => $criteriaSnapshot,
                'thresholds_snapshot' => $thresholds,
                'macro_summary' => $macro,
                'matrices_snapshot' => $matrices,
                'total_customers' => $assessments->count(),
                'saved_at' => $now,
            ]);

            $timestamp = $now->toDateTimeString();
            $rows = [];

            foreach ($assessments as $assessment) {
                $cust = $assessment->customer;
                if (! $cust) {
                    continue;
                }

                $scores = $assessment->criteria_scores ?? [
                    'C1' => $assessment->c1_score,
                    'C2' => $assessment->c2_score,
                    'C3' => $assessment->c3_score,
                    'C4' => $assessment->c4_score,
                    'C5' => $assessment->c5_score,
                ];
                $normalized = $assessment->normalized_scores ?? [
                    'C1' => $assessment->r1,
                    'C2' => $assessment->r2,
                    'C3' => $assessment->r3,
                    'C4' => $assessment->r4,
                    'C5' => $assessment->r5,
                ];
                $weighted = $assessment->weighted_scores ?? [
                    'C1' => $assessment->w1_r1,
                    'C2' => $assessment->w2_r2,
                    'C3' => $assessment->w3_r3,
                    'C4' => $assessment->w4_r4,
                    'C5' => $assessment->w5_r5,
                ];

                $customerSnapshot = [
                    'type' => $cust->type,
                    'company' => $cust->company,
                    'status' => $cust->status,
                    'nik' => $cust->nik,
                    'img_ktp' => $cust->img_ktp,
                    'nib' => $cust->nib,
                    'sppkp' => $cust->sppkp,
                    'delivery_address' => $cust->delivery_address,
                    'billing_address' => $cust->billing_address,
                    'delivery_phone' => $cust->delivery_phone,
                ];

                $rows[] = [
                    'history_id' => $history->id,
                    'original_customer_id' => $cust->id,
                    'customer_code' => $cust->customer_code,
                    'customer_name' => $cust->customer_name,
                    'business_entity' => $cust->business_entity,
                    'business_entity_name' => $cust->business_entity_name,
                    'customer_type' => $cust->customer_type,
                    'current_payment_term' => $cust->current_payment_term,
                    'pic' => $cust->pic,
                    'npwp' => $cust->npwp,
                    'email' => $cust->email,
                    'customer_snapshot' => json_encode($customerSnapshot, JSON_UNESCAPED_UNICODE),
                    'c1_score' => $assessment->c1_score,
                    'c2_score' => $assessment->c2_score,
                    'c3_score' => $assessment->c3_score,
                    'c4_score' => $assessment->c4_score,
                    'c5_score' => $assessment->c5_score,
                    'criteria_scores' => json_encode($scores, JSON_UNESCAPED_UNICODE),
                    'normalized_scores' => json_encode($normalized, JSON_UNESCAPED_UNICODE),
                    'weighted_scores' => json_encode($weighted, JSON_UNESCAPED_UNICODE),
                    'evaluation_trace' => json_encode($assessment->evaluation_trace ?? [], JSON_UNESCAPED_UNICODE),
                    'preference_score' => $assessment->preference_score,
                    'rank' => $assessment->rank,
                    'recommended_top' => $assessment->recommended_top,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }

            foreach (array_chunk($rows, 300) as $chunk) {
                SpkCalculationHistoryItem::insert($chunk);
            }

            return $history;
        });
    }

    public function deleteHistory(SpkCalculationHistory $history): void
    {
        $history->delete();
    }
}
