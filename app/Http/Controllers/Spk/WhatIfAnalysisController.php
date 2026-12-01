<?php

namespace App\Http\Controllers\Spk;

use App\Http\Controllers\Controller;
use App\Models\AhpSession;
use App\Models\Criterion;
use App\Models\CustomerAssessment;
use App\Services\Spk\SawCalculatorService;
use Database\Seeders\SpkCriteriaSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class WhatIfAnalysisController extends Controller
{
    public function __construct(
        private readonly SawCalculatorService $sawCalculator
    ) {}

    public function index(): View
    {
        if (Criterion::count() === 0 || ! AhpSession::where('is_active', true)->exists()) {
            app(SpkCriteriaSeeder::class)->run();
        }

        $activeSession = AhpSession::where('is_active', true)->firstOrFail();
        $criteria = Criterion::orderBy('sort_order')->get();

        $assessments = CustomerAssessment::with('customer')
            ->where('ahp_session_id', $activeSession->id)
            ->orderBy('rank')
            ->get();

        $customersPayload = $assessments->map(fn (CustomerAssessment $a): array => [
            'id' => $a->customer_id,
            'code' => $a->customer?->customer_code ?? '-',
            'name' => $a->customer?->customer_name ?? '-',
            'entity' => strtoupper((string) ($a->customer?->business_entity ?: '-')),
            'current_term' => $a->customer?->current_payment_term ?: '-',
            'rank' => (int) $a->rank,
            'preference_score' => (float) $a->preference_score,
            'recommended_top' => $a->recommended_top,
            'scores' => [
                'C1' => (int) $a->c1_score,
                'C2' => (int) $a->c2_score,
                'C3' => (int) $a->c3_score,
                'C4' => (int) $a->c4_score,
                'C5' => (int) $a->c5_score,
            ],
        ])->values();

        $baselineSummary = [
            'total' => $assessments->count(),
            'net_30' => $assessments->where('recommended_top', 'NET_30')->count(),
            'net_14' => $assessments->where('recommended_top', 'NET_14')->count(),
            'cbd' => $assessments->where('recommended_top', 'CBD')->count(),
        ];

        return view('spk.what-if', [
            'activeSession' => $activeSession,
            'criteria' => $criteria,
            'customersPayload' => $customersPayload,
            'baselineSummary' => $baselineSummary,
            'defaultThresholds' => SawCalculatorService::DEFAULT_THRESHOLDS,
        ]);
    }

    public function simulate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:customer,portfolio'],
            'customer_id' => ['nullable', 'integer'],
            'scores' => ['nullable', 'array'],
            'scores.C1' => ['nullable', 'integer', 'min:1', 'max:5'],
            'scores.C2' => ['nullable', 'integer', 'min:1', 'max:5'],
            'scores.C3' => ['nullable', 'integer', 'min:1', 'max:5'],
            'scores.C4' => ['nullable', 'integer', 'min:1', 'max:5'],
            'scores.C5' => ['nullable', 'integer', 'min:1', 'max:5'],
            'weights' => ['required', 'array'],
            'weights.C1' => ['required', 'numeric', 'gt:0'],
            'weights.C2' => ['required', 'numeric', 'gt:0'],
            'weights.C3' => ['required', 'numeric', 'gt:0'],
            'weights.C4' => ['required', 'numeric', 'gt:0'],
            'weights.C5' => ['required', 'numeric', 'gt:0'],
            'thresholds' => ['required', 'array'],
            'thresholds.net_30' => ['required', 'numeric', 'min:0.40', 'max:0.99'],
            'thresholds.net_14' => ['required', 'numeric', 'min:0.20', 'max:0.95'],
        ]);

        $net30 = (float) $validated['thresholds']['net_30'];
        $net14 = (float) $validated['thresholds']['net_14'];
        if ($net14 >= $net30) {
            return response()->json([
                'message' => 'Ambang batas NET_14 harus lebih kecil dari NET_30.',
            ], 422);
        }

        $activeSession = AhpSession::where('is_active', true)->firstOrFail();
        $criteria = Criterion::orderBy('sort_order')->get();
        $criteriaTypes = $criteria->pluck('type', 'code')->map(fn ($t) => strtolower((string) $t))->all();

        // Normalize weights to sum = 1.0
        $rawWeights = $validated['weights'];
        $weightSum = array_sum(array_map('floatval', $rawWeights));
        if ($weightSum <= 0) {
            return response()->json(['message' => 'Total bobot kriteria harus lebih besar dari 0.'], 422);
        }

        $normalizedWeights = [];
        foreach (array_keys($criteriaTypes) as $code) {
            $normalizedWeights[$code] = round(((float) ($rawWeights[$code] ?? 0)) / $weightSum, 6);
        }

        $assessments = CustomerAssessment::with('customer')
            ->where('ahp_session_id', $activeSession->id)
            ->orderBy('rank')
            ->get();

        if ($assessments->isEmpty()) {
            return response()->json(['message' => 'Belum ada data assessment pelanggan untuk disimulasikan.'], 422);
        }

        $baselineByCustomerId = [];
        $items = [];
        $targetCustomerId = $validated['mode'] === 'customer' ? (int) ($validated['customer_id'] ?? 0) : null;

        foreach ($assessments as $assessment) {
            $cid = (int) $assessment->customer_id;
            $scores = [
                'C1' => (int) $assessment->c1_score,
                'C2' => (int) $assessment->c2_score,
                'C3' => (int) $assessment->c3_score,
                'C4' => (int) $assessment->c4_score,
                'C5' => (int) $assessment->c5_score,
            ];

            $baselineByCustomerId[$cid] = [
                'id' => $cid,
                'code' => $assessment->customer?->customer_code ?? '-',
                'name' => $assessment->customer?->customer_name ?? '-',
                'rank' => (int) $assessment->rank,
                'preference_score' => (float) $assessment->preference_score,
                'recommended_top' => $assessment->recommended_top,
                'scores' => $scores,
            ];

            if ($targetCustomerId === $cid && ! empty($validated['scores'])) {
                foreach (['C1', 'C2', 'C3', 'C4', 'C5'] as $code) {
                    if (isset($validated['scores'][$code])) {
                        $scores[$code] = (int) $validated['scores'][$code];
                    }
                }
            }

            $items[] = [
                'customer_id' => $cid,
                'customer_code' => $assessment->customer?->customer_code ?? '-',
                'scores' => $scores,
            ];
        }

        try {
            $sawResult = $this->sawCalculator->calculate(
                $items,
                $normalizedWeights,
                $criteriaTypes,
                ['net_30' => $net30, 'net_14' => $net14]
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $baselineSummary = [
            'total' => $assessments->count(),
            'net_30' => $assessments->where('recommended_top', 'NET_30')->count(),
            'net_14' => $assessments->where('recommended_top', 'NET_14')->count(),
            'cbd' => $assessments->where('recommended_top', 'CBD')->count(),
        ];

        $simulatedSummary = [
            'total' => count($sawResult['results']),
            'net_30' => 0,
            'net_14' => 0,
            'cbd' => 0,
        ];

        $targetComparison = null;
        $changedCustomers = [];

        foreach ($sawResult['results'] as $row) {
            $cid = (int) $row['customer_id'];
            $base = $baselineByCustomerId[$cid];
            $top = $row['recommended_top'];

            if ($top === 'NET_30') {
                $simulatedSummary['net_30']++;
            } elseif ($top === 'NET_14') {
                $simulatedSummary['net_14']++;
            } else {
                $simulatedSummary['cbd']++;
            }

            $rankDelta = $base['rank'] - (int) $row['rank']; // positive = rank improved
            $scoreDelta = round((float) $row['preference_score'] - $base['preference_score'], 6);
            $topChanged = $base['recommended_top'] !== $top;

            if ($targetCustomerId === $cid) {
                $targetComparison = [
                    'customer_id' => $cid,
                    'code' => $base['code'],
                    'name' => $base['name'],
                    'before' => [
                        'rank' => $base['rank'],
                        'preference_score' => $base['preference_score'],
                        'recommended_top' => $base['recommended_top'],
                        'scores' => $base['scores'],
                    ],
                    'after' => [
                        'rank' => (int) $row['rank'],
                        'preference_score' => (float) $row['preference_score'],
                        'recommended_top' => $top,
                        'scores' => $row['scores'],
                        'formula_trace' => $row['formula_trace'],
                    ],
                    'rank_delta' => $rankDelta,
                    'score_delta' => $scoreDelta,
                    'top_changed' => $topChanged,
                ];
            }

            if ($topChanged || abs($rankDelta) >= 1 || abs($scoreDelta) >= 0.0001) {
                $changedCustomers[] = [
                    'customer_id' => $cid,
                    'code' => $base['code'],
                    'name' => $base['name'],
                    'before_rank' => $base['rank'],
                    'after_rank' => (int) $row['rank'],
                    'rank_delta' => $rankDelta,
                    'before_score' => $base['preference_score'],
                    'after_score' => (float) $row['preference_score'],
                    'score_delta' => $scoreDelta,
                    'before_top' => $base['recommended_top'],
                    'after_top' => $top,
                    'top_changed' => $topChanged,
                ];
            }
        }

        // Sort: status flips first, then largest absolute score delta
        usort($changedCustomers, function (array $a, array $b): int {
            if ($a['top_changed'] !== $b['top_changed']) {
                return $a['top_changed'] ? -1 : 1;
            }

            return abs($b['score_delta']) <=> abs($a['score_delta']);
        });

        return response()->json([
            'normalized_weights' => $normalizedWeights,
            'thresholds' => ['net_30' => $net30, 'net_14' => $net14],
            'baseline_summary' => $baselineSummary,
            'simulated_summary' => $simulatedSummary,
            'target_comparison' => $targetComparison,
            'flipped_count' => count(array_filter($changedCustomers, fn (array $c): bool => $c['top_changed'])),
            'changed_customers' => array_slice($changedCustomers, 0, 25),
        ]);
    }
}
