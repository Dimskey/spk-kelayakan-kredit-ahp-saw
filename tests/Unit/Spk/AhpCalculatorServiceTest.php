<?php

namespace Tests\Unit\Spk;

use App\Services\Spk\AhpCalculatorService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AhpCalculatorServiceTest extends TestCase
{
    private AhpCalculatorService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AhpCalculatorService();
    }

    public function test_identity_matrix_yields_equal_weights_and_zero_cr(): void
    {
        $matrix = $this->service->buildReciprocalMatrix(5, []);
        $result = $this->service->calculate($matrix);

        $this->assertSame([0.2, 0.2, 0.2, 0.2, 0.2], $result['weights']);
        $this->assertEqualsWithDelta(5.0, $result['lambda_max'], 0.000001);
        $this->assertEqualsWithDelta(0.0, $result['ci'], 0.000001);
        $this->assertEqualsWithDelta(1.12, $result['ri'], 0.0001);
        $this->assertEqualsWithDelta(0.0, $result['cr'], 0.000001);
        $this->assertTrue($result['is_consistent']);
    }

    public function test_baseline_matrix_matches_expected_weights_and_consistency_ratio(): void
    {
        $matrix = $this->service->buildReciprocalMatrix(5, [
            0 => [1 => 0.5, 2 => 2.0, 3 => 3.0, 4 => 1.0],
            1 => [2 => 3.0, 3 => 4.0, 4 => 2.0],
            2 => [3 => 2.0, 4 => 0.5],
            3 => [4 => 1.0 / 3.0],
        ]);

        $result = $this->service->calculate($matrix);

        $this->assertEqualsWithDelta(0.214681, $result['weights'][0], 0.000002);
        $this->assertEqualsWithDelta(0.375063, $result['weights'][1], 0.000002);
        $this->assertEqualsWithDelta(0.121484, $result['weights'][2], 0.000002);
        $this->assertEqualsWithDelta(0.074090, $result['weights'][3], 0.000002);
        $this->assertEqualsWithDelta(0.214681, $result['weights'][4], 0.000002);
        $this->assertEqualsWithDelta(1.0, array_sum($result['weights']), 0.00001);
        $this->assertEqualsWithDelta(5.033170, $result['lambda_max'], 0.00001);
        $this->assertEqualsWithDelta(0.008293, $result['ci'], 0.00001);
        $this->assertEqualsWithDelta(0.007404, $result['cr'], 0.00001);
        $this->assertTrue($result['is_consistent']);
    }

    public function test_inconsistent_matrix_flags_consistency_failure_and_diagnoses_deviations(): void
    {
        // Deliberately circular / contradictory preferences: C1 >> C2 >> C3 >> C1
        $matrix = $this->service->buildReciprocalMatrix(5, [
            0 => [1 => 9.0, 2 => 1.0 / 9.0, 3 => 5.0, 4 => 1.0],
            1 => [2 => 9.0, 3 => 1.0, 4 => 7.0],
            2 => [3 => 1.0 / 5.0, 4 => 1.0 / 3.0],
            3 => [4 => 5.0],
        ]);

        $result = $this->service->calculate($matrix);

        $this->assertGreaterThan(0.10, $result['cr']);
        $this->assertFalse($result['is_consistent']);
        $this->assertNotEmpty($result['deviations']);
        $this->assertGreaterThan(1.0, $result['deviations'][0]['relative_error']);
    }

    public function test_non_reciprocal_matrix_throws_invalid_argument_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $badMatrix = [
            [1, 3, 1, 1, 1],
            [3, 1, 1, 1, 1], // should be 1/3
            [1, 1, 1, 1, 1],
            [1, 1, 1, 1, 1],
            [1, 1, 1, 1, 1],
        ];

        $this->service->calculate($badMatrix);
    }

    public function test_flexible_matrix_sizes_two_three_six_and_seven_calculate_properly(): void
    {
        // n = 2 (RI = 0.00 => always CR = 0)
        $m2 = $this->service->buildReciprocalMatrix(2, [0 => [1 => 3.0]]);
        $res2 = $this->service->calculate($m2);
        $this->assertSame(2, $res2['matrix_size']);
        $this->assertEqualsWithDelta(0.0, $res2['ri'], 0.0001);
        $this->assertEqualsWithDelta(0.0, $res2['cr'], 0.0001);
        $this->assertTrue($res2['is_consistent']);
        $this->assertEqualsWithDelta(0.75, $res2['weights'][0], 0.0001);
        $this->assertEqualsWithDelta(0.25, $res2['weights'][1], 0.0001);

        // n = 3 (RI = 0.58)
        $m3 = $this->service->buildReciprocalMatrix(3, [
            0 => [1 => 2.0, 2 => 4.0],
            1 => [2 => 2.0],
        ]);
        $res3 = $this->service->calculate($m3);
        $this->assertSame(3, $res3['matrix_size']);
        $this->assertEqualsWithDelta(0.58, $res3['ri'], 0.0001);
        $this->assertEqualsWithDelta(0.0, $res3['cr'], 0.0001);
        $this->assertTrue($res3['is_consistent']);
        $this->assertEqualsWithDelta(1.0, array_sum($res3['weights']), 0.0001);

        // n = 6 (RI = 1.24)
        $m6 = $this->service->buildReciprocalMatrix(6, [
            0 => [1 => 2.0, 2 => 3.0],
            1 => [2 => 2.0],
        ]);
        $res6 = $this->service->calculate($m6);
        $this->assertSame(6, $res6['matrix_size']);
        $this->assertEqualsWithDelta(1.24, $res6['ri'], 0.0001);
        $this->assertTrue($res6['is_consistent']);
        $this->assertEqualsWithDelta(1.0, array_sum($res6['weights']), 0.0001);

        // n = 7 (RI = 1.32)
        $m7 = $this->service->buildReciprocalMatrix(7, []);
        $res7 = $this->service->calculate($m7);
        $this->assertSame(7, $res7['matrix_size']);
        $this->assertEqualsWithDelta(1.32, $res7['ri'], 0.0001);
        $this->assertEqualsWithDelta(0.0, $res7['cr'], 0.0001);
        $this->assertCount(7, $res7['weights']);
    }
}
