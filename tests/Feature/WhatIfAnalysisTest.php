<?php

namespace Tests\Feature;

use App\Models\AhpSession;
use App\Models\Criterion;
use App\Models\Customer;
use App\Models\CustomerAssessment;
use App\Models\User;
use Database\Seeders\SpkCriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatIfAnalysisTest extends TestCase
{
    use RefreshDatabase;

    private function seedBaseline(): array
    {
        $this->seed(SpkCriteriaSeeder::class);
        $session = AhpSession::where('is_active', true)->firstOrFail();

        $c1 = Customer::create([
            'customer_code' => 'C-2001',
            'customer_name' => 'PT SINAR LOGISTIK',
            'business_entity' => 'pt',
            'current_payment_term' => 'CBD',
            'status' => 'Active',
        ]);

        $c2 = Customer::create([
            'customer_code' => 'C-2002',
            'customer_name' => 'TOKO BERKAH JAYA',
            'business_entity' => 'toko',
            'current_payment_term' => 'CBD',
            'status' => 'Active',
        ]);

        CustomerAssessment::create([
            'customer_id' => $c1->id,
            'ahp_session_id' => $session->id,
            'c1_score' => 5,
            'c2_score' => 5,
            'c3_score' => 5,
            'c4_score' => 5,
            'c5_score' => 1,
            'r1' => 1.0, 'r2' => 1.0, 'r3' => 1.0, 'r4' => 1.0, 'r5' => 1.0,
            'w1_r1' => 0.30, 'w2_r2' => 0.25, 'w3_r3' => 0.20, 'w4_r4' => 0.15, 'w5_r5' => 0.10,
            'preference_score' => 1.0000,
            'rank' => 1,
            'recommended_top' => 'NET_30',
            'evaluation_trace' => [],
        ]);

        CustomerAssessment::create([
            'customer_id' => $c2->id,
            'ahp_session_id' => $session->id,
            'c1_score' => 2,
            'c2_score' => 2,
            'c3_score' => 3,
            'c4_score' => 2,
            'c5_score' => 5,
            'r1' => 0.4, 'r2' => 0.4, 'r3' => 0.6, 'r4' => 0.4, 'r5' => 0.2,
            'w1_r1' => 0.12, 'w2_r2' => 0.10, 'w3_r3' => 0.12, 'w4_r4' => 0.06, 'w5_r5' => 0.02,
            'preference_score' => 0.4200,
            'rank' => 2,
            'recommended_top' => 'CBD',
            'evaluation_trace' => [],
        ]);

        return [$c1, $c2, $session];
    }

    public function test_guests_are_redirected_from_what_if_page(): void
    {
        $this->get('/what-if-analysis')->assertRedirect('/login');
    }

    public function test_authenticated_analyst_can_view_what_if_page(): void
    {
        $this->seedBaseline();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/what-if-analysis');

        $response->assertStatus(200);
        $response->assertSee('Simulasi Sensitivitas &amp; Skenario Kredit B2B', false);
        $response->assertSee('C-2001');
        $response->assertSee('C-2002');
    }

    public function test_customer_what_if_simulation_computes_non_destructive_delta(): void
    {
        [, $c2] = $this->seedBaseline();
        $user = User::factory()->create();
        $weights = Criterion::orderBy('sort_order')->pluck('weight', 'code')->all();

        $response = $this->actingAs($user)->postJson('/what-if-analysis/simulate', [
            'mode' => 'customer',
            'customer_id' => $c2->id,
            'scores' => [
                'C1' => 5,
                'C2' => 5,
                'C3' => 5,
                'C4' => 5,
                'C5' => 1,
            ],
            'weights' => $weights,
            'thresholds' => [
                'net_30' => 0.80,
                'net_14' => 0.60,
            ],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('target_comparison.before.recommended_top', 'CBD')
            ->assertJsonPath('target_comparison.after.recommended_top', 'NET_30')
            ->assertJsonPath('target_comparison.top_changed', true);

        // Database must remain untouched (non-destructive)
        $this->assertDatabaseHas('customer_assessments', [
            'customer_id' => $c2->id,
            'recommended_top' => 'CBD',
        ]);
    }

    public function test_portfolio_threshold_what_if_simulation_validates_and_flips_status(): void
    {
        $this->seedBaseline();
        $user = User::factory()->create();
        $weights = Criterion::orderBy('sort_order')->pluck('weight', 'code')->all();

        // Lower net_14 threshold to 0.35 so C-2002 (0.4200) flips from CBD -> NET_14
        $response = $this->actingAs($user)->postJson('/what-if-analysis/simulate', [
            'mode' => 'portfolio',
            'weights' => $weights,
            'thresholds' => [
                'net_30' => 0.80,
                'net_14' => 0.35,
            ],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('simulated_summary.net_30', 1)
            ->assertJsonPath('simulated_summary.net_14', 1)
            ->assertJsonPath('simulated_summary.cbd', 0)
            ->assertJsonPath('flipped_count', 1);
    }
}
