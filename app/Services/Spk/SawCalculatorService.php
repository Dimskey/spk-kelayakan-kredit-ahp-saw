<?php

namespace App\Services\Spk;

use InvalidArgumentException;

class SawCalculatorService
{
    public const DEFAULT_THRESHOLDS = [
        'net_30' => 0.80,
        'net_14' => 0.60,
    ];

    public const SUPPORTED_TYPES = [
        'benefit',
        'cost',
        'target',
        'threshold',
    ];

    /**
     * Validate ToP classification thresholds.
     *
     * @param  array<string, mixed>  $thresholds
     * @return array{net_30: float, net_14: float}
     */
    public function validateThresholds(array $thresholds): array
    {
        if (! isset($thresholds['net_30'], $thresholds['net_14']) || ! is_numeric($thresholds['net_30']) || ! is_numeric($thresholds['net_14'])) {
            throw new InvalidArgumentException('Ambang batas NET_30 dan NET_14 wajib berupa angka.');
        }

        $net30 = round((float) $thresholds['net_30'], 6);
        $net14 = round((float) $thresholds['net_14'], 6);

        if ($net14 <= 0.0 || $net30 > 1.0) {
            throw new InvalidArgumentException('Ambang batas skor harus berada pada rentang (0, 1].');
        }

        if ($net30 <= $net14) {
            throw new InvalidArgumentException('Ambang batas NET_30 harus lebih besar daripada NET_14.');
        }

        return [
            'net_30' => $net30,
            'net_14' => $net14,
        ];
    }

    /**
     * Calculate SAW normalization, weighted preference score V_i, ranking, and ToP classification.
     *
     * @param  array<int, array{customer_id?: int|string, customer_code?: string, scores: array<string, int|float>}>  $items
     * @param  array<string, float>  $weights  Keyed by criterion code e.g. ['C1' => 0.30, ...]
     * @param  array<string, string>  $criteriaTypes  Keyed by criterion code e.g. ['C1' => 'benefit', 'C5' => 'cost', 'C6' => 'target', 'C7' => 'threshold']
     * @param  array{net_30: float, net_14: float}  $thresholds
     * @param  array<string, array{target_value?: float|int|null}>  $criteriaMeta
     */
    public function calculate(
        array $items,
        array $weights,
        array $criteriaTypes,
        array $thresholds = self::DEFAULT_THRESHOLDS,
        array $criteriaMeta = []
    ): array {
        $resolvedThresholds = $this->validateThresholds($thresholds);

        if ($items === []) {
            return [
                'extrema' => [],
                'thresholds' => $resolvedThresholds,
                'results' => [],
            ];
        }

        $criteriaCodes = array_keys($criteriaTypes);
        if ($criteriaCodes === []) {
            throw new InvalidArgumentException('Daftar kriteria SAW tidak boleh kosong.');
        }

        foreach ($criteriaCodes as $code) {
            if (! array_key_exists($code, $weights)) {
                throw new InvalidArgumentException("Bobot untuk kriteria {$code} tidak ditemukan.");
            }
            $type = strtolower((string) $criteriaTypes[$code]);
            if (! in_array($type, self::SUPPORTED_TYPES, true)) {
                throw new InvalidArgumentException("Tipe kriteria '{$type}' pada {$code} tidak didukung.");
            }
        }

        // 1. Find column extrema / target parameters per criterion type
        $extrema = [];
        foreach ($criteriaCodes as $code) {
            $type = strtolower((string) $criteriaTypes[$code]);

            $values = array_map(function (array $item) use ($code, $type): float {
                if (! array_key_exists($code, $item['scores'])) {
                    throw new InvalidArgumentException("Skor kriteria {$code} hilang pada salah satu item.");
                }
                $val = (float) $item['scores'][$code];
                if (in_array($type, ['benefit', 'cost'], true) && $val <= 0.0) {
                    throw new InvalidArgumentException("Skor kriteria {$code} bertipe {$type} harus > 0 agar normalisasi SAW valid.");
                }
                if (in_array($type, ['target', 'threshold'], true) && $val < 0.0) {
                    throw new InvalidArgumentException("Skor kriteria {$code} tidak boleh negatif.");
                }

                return $val;
            }, $items);

            if ($type === 'target') {
                $targetValue = (float) ($criteriaMeta[$code]['target_value'] ?? 3.0);
                $deviations = array_map(fn (float $v): float => abs($v - $targetValue), $values);
                $maxDeviation = max($deviations);

                $extrema[$code] = [
                    'type' => $type,
                    'operator' => 'target',
                    'value' => $targetValue,
                    'target_value' => $targetValue,
                    'max_deviation' => $maxDeviation,
                    'min' => min($values),
                    'max' => max($values),
                ];
            } elseif ($type === 'threshold') {
                $targetValue = (float) ($criteriaMeta[$code]['target_value'] ?? 3.0);

                $extrema[$code] = [
                    'type' => $type,
                    'operator' => 'threshold',
                    'value' => $targetValue,
                    'target_value' => $targetValue,
                    'max_deviation' => null,
                    'min' => min($values),
                    'max' => max($values),
                ];
            } else {
                $extrema[$code] = [
                    'type' => $type,
                    'operator' => $type === 'cost' ? 'min' : 'max',
                    'value' => $type === 'cost' ? min($values) : max($values),
                    'target_value' => null,
                    'max_deviation' => null,
                    'min' => min($values),
                    'max' => max($values),
                ];
            }
        }

        // 2. Normalize, apply weights, compute preference score V_i, and classify ToP
        $results = [];
        foreach ($items as $item) {
            $normalized = [];
            $weighted = [];
            $formulaTrace = [];
            $preferenceScore = 0.0;

            foreach ($criteriaCodes as $code) {
                $rawScore = (float) $item['scores'][$code];
                $weight = (float) $weights[$code];
                $meta = $extrema[$code];
                $type = $meta['type'];
                $extVal = (float) $meta['value'];

                if ($type === 'cost') {
                    $r = $extVal / $rawScore;
                    $extremumLabel = 'min(X)';
                } elseif ($type === 'target') {
                    $maxDev = (float) ($meta['max_deviation'] ?? 0.0);
                    $r = $maxDev == 0.0 ? 1.0 : (1.0 - (abs($rawScore - $extVal) / $maxDev));
                    $extremumLabel = 'Target T';
                } elseif ($type === 'threshold') {
                    $r = $rawScore >= $extVal ? 1.0 : 0.0;
                    $extremumLabel = 'Ambang T';
                } else {
                    $r = $rawScore / $extVal;
                    $extremumLabel = 'max(X)';
                }

                $wr = $weight * $r;
                $preferenceScore += $wr;

                $normalized[$code] = round($r, 6);
                $weighted[$code] = round($wr, 6);
                $formulaTrace[$code] = [
                    'type' => $type,
                    'raw_score' => $rawScore,
                    'extremum_label' => $extremumLabel,
                    'extremum_value' => $extVal,
                    'target_value' => $meta['target_value'],
                    'max_deviation' => $meta['max_deviation'],
                    'normalized_r' => round($r, 6),
                    'weight_w' => round($weight, 6),
                    'weighted_wr' => round($wr, 6),
                ];
            }

            $roundedV = round($preferenceScore, 6);
            $recommendedTop = $this->classifyToP($roundedV, $resolvedThresholds);

            $results[] = [
                'customer_id' => $item['customer_id'] ?? null,
                'customer_code' => $item['customer_code'] ?? '',
                'scores' => $item['scores'],
                'normalized' => $normalized,
                'weighted' => $weighted,
                'formula_trace' => $formulaTrace,
                'preference_score' => $roundedV,
                'recommended_top' => $recommendedTop,
            ];
        }

        // 3. Deterministic descending rank sort with dynamic tie-breaking
        $firstCostCode = null;
        $firstBenefitCode = null;
        foreach ($criteriaTypes as $code => $type) {
            $normalizedType = strtolower((string) $type);
            if ($normalizedType === 'cost' && $firstCostCode === null) {
                $firstCostCode = $code;
            } elseif ($normalizedType !== 'cost' && $firstBenefitCode === null) {
                $firstBenefitCode = $code;
            }
        }

        usort($results, function (array $a, array $b) use ($firstCostCode, $firstBenefitCode): int {
            $cmp = $b['preference_score'] <=> $a['preference_score'];
            if ($cmp !== 0) {
                return $cmp;
            }

            if ($firstCostCode !== null) {
                $costCmp = ($a['scores'][$firstCostCode] ?? 0) <=> ($b['scores'][$firstCostCode] ?? 0);
                if ($costCmp !== 0) {
                    return $costCmp;
                }
            }

            if ($firstBenefitCode !== null) {
                $benCmp = ($b['scores'][$firstBenefitCode] ?? 0) <=> ($a['scores'][$firstBenefitCode] ?? 0);
                if ($benCmp !== 0) {
                    return $benCmp;
                }
            }

            return strcmp((string) $a['customer_code'], (string) $b['customer_code']);
        });

        foreach ($results as $idx => &$row) {
            $row['rank'] = $idx + 1;
        }
        unset($row);

        return [
            'extrema' => $extrema,
            'thresholds' => $resolvedThresholds,
            'results' => $results,
        ];
    }

    public function classifyToP(float $preferenceScore, array $thresholds = self::DEFAULT_THRESHOLDS): string
    {
        $resolved = $this->validateThresholds($thresholds);

        if ($preferenceScore >= $resolved['net_30']) {
            return 'NET_30';
        }
        if ($preferenceScore >= $resolved['net_14']) {
            return 'NET_14';
        }

        return 'CBD';
    }
}
