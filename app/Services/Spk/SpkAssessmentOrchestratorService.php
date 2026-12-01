<?php

namespace App\Services\Spk;

use App\Models\AhpComparison;
use App\Models\AhpSession;
use App\Models\Criterion;
use App\Models\Customer;
use App\Models\CustomerAssessment;
use App\Models\SpkSetting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class SpkAssessmentOrchestratorService
{
    public const MIN_CRITERIA = 2;

    public const MAX_CRITERIA = 10;

    public function __construct(
        private readonly CriteriaScoringRuleEngine $ruleEngine,
        private readonly AhpCalculatorService $ahpCalculator,
        private readonly SawCalculatorService $sawCalculator
    ) {}

    public function recalculateForActiveSession(?array $thresholds = null): array
    {
        $resolvedThresholds = $thresholds ?? SpkSetting::getTopThresholds();

        $session = AhpSession::where('is_active', true)->first();
        if (! $session) {
            throw new RuntimeException('Belum ada sesi AHP aktif. Jalankan SpkCriteriaSeeder terlebih dahulu.');
        }

        $criteria = Criterion::active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $criteriaCount = $criteria->count();
        if ($criteriaCount < self::MIN_CRITERIA || $criteriaCount > self::MAX_CRITERIA) {
            throw new RuntimeException(
                sprintf('Jumlah kriteria SPK aktif harus antara %d hingga %d (saat ini: %d).', self::MIN_CRITERIA, self::MAX_CRITERIA, $criteriaCount)
            );
        }

        $weights = $criteria->pluck('weight', 'code')->toArray();
        $types = $criteria->pluck('type', 'code')->toArray();
        $criteriaMeta = [];
        foreach ($criteria as $criterion) {
            $criteriaMeta[$criterion->code] = [
                'target_value' => $criterion->target_value,
            ];
        }

        $customers = Customer::orderBy('id')->get();
        if ($customers->isEmpty()) {
            return [
                'total' => 0,
                'net_30' => 0,
                'net_14' => 0,
                'cbd' => 0,
                'ahp_session_id' => $session->id,
                'cr' => $session->cr,
                'thresholds' => $resolvedThresholds,
            ];
        }

        $items = [];
        $tracesByCustomerId = [];

        foreach ($customers as $customer) {
            $evaluated = $this->ruleEngine->evaluate($customer, $criteria);
            $tracesByCustomerId[$customer->id] = $evaluated['trace'];
            $items[] = [
                'customer_id' => $customer->id,
                'customer_code' => $customer->customer_code,
                'scores' => $evaluated['scores'],
            ];
        }

        $sawOutput = $this->sawCalculator->calculate($items, $weights, $types, $resolvedThresholds, $criteriaMeta);
        $now = now()->toDateTimeString();
        $rowsToUpsert = [];
        $counts = ['NET_30' => 0, 'NET_14' => 0, 'CBD' => 0];

        foreach ($sawOutput['results'] as $res) {
            $customerId = (int) $res['customer_id'];
            $counts[$res['recommended_top']] = ($counts[$res['recommended_top']] ?? 0) + 1;

            $fullTrace = $tracesByCustomerId[$customerId] ?? [];
            $fullTrace['saw'] = [
                'extrema' => $sawOutput['extrema'],
                'formula_trace' => $res['formula_trace'],
                'thresholds' => $sawOutput['thresholds'],
            ];

            $scores = $res['scores'];
            $norm = $res['normalized'];
            $weighted = $res['weighted'];

            $rowsToUpsert[] = [
                'customer_id' => $customerId,
                'ahp_session_id' => $session->id,
                'c1_score' => isset($scores['C1']) ? (int) round((float) $scores['C1']) : null,
                'c2_score' => isset($scores['C2']) ? (int) round((float) $scores['C2']) : null,
                'c3_score' => isset($scores['C3']) ? (int) round((float) $scores['C3']) : null,
                'c4_score' => isset($scores['C4']) ? (int) round((float) $scores['C4']) : null,
                'c5_score' => isset($scores['C5']) ? (int) round((float) $scores['C5']) : null,
                'criteria_scores' => json_encode($scores, JSON_UNESCAPED_UNICODE),
                'evaluation_trace' => json_encode($fullTrace, JSON_UNESCAPED_UNICODE),
                'r1' => $norm['C1'] ?? null,
                'r2' => $norm['C2'] ?? null,
                'r3' => $norm['C3'] ?? null,
                'r4' => $norm['C4'] ?? null,
                'r5' => $norm['C5'] ?? null,
                'normalized_scores' => json_encode($norm, JSON_UNESCAPED_UNICODE),
                'w1_r1' => $weighted['C1'] ?? null,
                'w2_r2' => $weighted['C2'] ?? null,
                'w3_r3' => $weighted['C3'] ?? null,
                'w4_r4' => $weighted['C4'] ?? null,
                'w5_r5' => $weighted['C5'] ?? null,
                'weighted_scores' => json_encode($weighted, JSON_UNESCAPED_UNICODE),
                'preference_score' => $res['preference_score'],
                'rank' => $res['rank'],
                'recommended_top' => $res['recommended_top'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $updateColumns = array_values(array_diff(array_keys($rowsToUpsert[0]), ['customer_id', 'ahp_session_id', 'created_at']));

        DB::transaction(function () use ($rowsToUpsert, $updateColumns): void {
            foreach (array_chunk($rowsToUpsert, 300) as $chunk) {
                CustomerAssessment::upsert($chunk, ['customer_id', 'ahp_session_id'], $updateColumns);
            }
        });

        return [
            'total' => count($rowsToUpsert),
            'net_30' => $counts['NET_30'],
            'net_14' => $counts['NET_14'],
            'cbd' => $counts['CBD'],
            'ahp_session_id' => $session->id,
            'cr' => $session->cr,
            'thresholds' => $resolvedThresholds,
        ];
    }

    public function applyAhpMatrix(
        array $pairwiseMatrix,
        string $sessionName = 'Simulasi Kebijakan Manajemen',
        ?array $thresholds = null
    ): array {
        $ahpResult = $this->ahpCalculator->calculate($pairwiseMatrix);

        if (! $ahpResult['is_consistent']) {
            throw new InvalidArgumentException(
                sprintf(
                    'Matriks AHP tidak konsisten (CR = %.4f > 0.1000). Perbaiki perbandingan kriteria sebelum menyimpan bobot aktif.',
                    $ahpResult['cr']
                )
            );
        }

        $criteria = Criterion::active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($criteria->count() !== $ahpResult['matrix_size']) {
            throw new InvalidArgumentException('Ukuran matriks tidak sesuai dengan jumlah kriteria aktif (' . $criteria->count() . ').');
        }

        $session = DB::transaction(function () use ($ahpResult, $criteria, $sessionName): AhpSession {
            Criterion::where('is_active', false)->update(['weight' => 0.0]);

            $weightsSnapshot = [];
            foreach ($criteria as $index => $criterion) {
                $weight = $ahpResult['weights'][$index];
                $criterion->update(['weight' => $weight]);
                $weightsSnapshot[$criterion->code] = $weight;
            }

            AhpSession::where('is_active', true)->update(['is_active' => false]);

            $newSession = AhpSession::create([
                'name' => $sessionName,
                'matrix_size' => $ahpResult['matrix_size'],
                'lambda_max' => $ahpResult['lambda_max'],
                'ci' => $ahpResult['ci'],
                'ri' => $ahpResult['ri'],
                'cr' => $ahpResult['cr'],
                'is_consistent' => true,
                'raw_matrix_snapshot' => $ahpResult['raw_matrix'],
                'normalized_matrix_snapshot' => $ahpResult['normalized_matrix'],
                'weights_snapshot' => $weightsSnapshot,
                'is_active' => true,
            ]);

            $comparisonRows = [];
            $now = now()->toDateTimeString();
            foreach ($criteria as $rowIdx => $rowCriterion) {
                foreach ($criteria as $colIdx => $colCriterion) {
                    $comparisonRows[] = [
                        'ahp_session_id' => $newSession->id,
                        'criterion_row_id' => $rowCriterion->id,
                        'criterion_col_id' => $colCriterion->id,
                        'value' => $ahpResult['raw_matrix'][$rowIdx][$colIdx],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            AhpComparison::insert($comparisonRows);

            return $newSession;
        });

        $sawSummary = $this->recalculateForActiveSession($thresholds);

        return [
            'ahp' => $ahpResult,
            'session' => $session,
            'saw_summary' => $sawSummary,
        ];
    }

    /**
     * Automatically synchronize AHP pairwise matrix & weights when active criteria count/composition changes.
     */
    public function syncAhpWithActiveCriteria(string $sessionName = 'Sinkronisasi Perubahan Kriteria'): array
    {
        $criteria = Criterion::active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $n = $criteria->count();
        if ($n < self::MIN_CRITERIA || $n > self::MAX_CRITERIA) {
            throw new InvalidArgumentException(
                sprintf('Jumlah kriteria aktif harus antara %d hingga %d (saat ini: %d).', self::MIN_CRITERIA, self::MAX_CRITERIA, $n)
            );
        }

        $previousSession = AhpSession::where('is_active', true)->first();
        $existingPairs = [];

        if ($previousSession) {
            $comparisons = AhpComparison::where('ahp_session_id', $previousSession->id)->get();
            foreach ($comparisons as $comp) {
                $existingPairs[$comp->criterion_row_id][$comp->criterion_col_id] = (float) $comp->value;
            }
        }

        $upperPairs = [];
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $rowId = $criteria[$i]->id;
                $colId = $criteria[$j]->id;
                $upperPairs[$i][$j] = $existingPairs[$rowId][$colId] ?? 1.0;
            }
        }

        $matrix = $this->ahpCalculator->buildReciprocalMatrix($n, $upperPairs);
        $preview = $this->ahpCalculator->calculate($matrix);
        $fellBackToIdentity = false;

        if (! $preview['is_consistent']) {
            $matrix = $this->ahpCalculator->buildReciprocalMatrix($n, []);
            $fellBackToIdentity = true;
            $sessionName .= ' (Reset Bobot Merata)';
        }

        $applied = $this->applyAhpMatrix($matrix, $sessionName);
        $applied['fell_back_to_identity'] = $fellBackToIdentity;

        return $applied;
    }
}
