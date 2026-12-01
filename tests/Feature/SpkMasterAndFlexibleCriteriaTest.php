<?php

namespace Tests\Feature;

use App\Models\AhpSession;
use App\Models\Criterion;
use App\Models\Customer;
use App\Models\CustomerAssessment;
use App\Models\SpkSetting;
use App\Models\User;
use App\Services\Spk\AhpCalculatorService;
use App\Services\Spk\SpkAssessmentOrchestratorService;
use Database\Seeders\SpkCriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpkMasterAndFlexibleCriteriaTest extends TestCase
{
    use RefreshDatabase;

    private function authenticateAndSeedSample(): array
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->seed(SpkCriteriaSeeder::class);

        $c1 = Customer::create([
            'customer_code' => 'C-1001',
            'customer_name' => 'PT PRIMA MITRA SEJAHTERA',
            'business_entity' => 'pt',
            'npwp' => '0503508210418000',
            'nib' => '1509230149162',
            'sppkp' => 'S-529/PKP/KPP.080603/2023',
            'pic' => 'Budi Santoso',
            'nik' => '3174050804770004',
            'img_ktp' => 'https://solusi-pack.com/uploads/ktp_budi.jpg',
            'customer_type' => 'reseller',
            'delivery_address' => 'Jl. Raya Industri No. 10 Bekasi 17530',
            'billing_address' => 'Jl. Raya Industri No. 10 Bekasi',
            'delivery_phone' => '08111386860',
            'email' => 'finance@primamitra.co.id',
            'current_payment_term' => 'CBD',
            'status' => 'Active',
        ]);

        $c2 = Customer::create([
            'customer_code' => 'C-1002',
            'customer_name' => 'TOKO MAJU MANDIRI',
            'business_entity' => 'toko',
            'npwp' => '0000000000000000',
            'nib' => 'null',
            'sppkp' => 'null',
            'pic' => 'Andi',
            'nik' => null,
            'img_ktp' => null,
            'customer_type' => 'enduser',
            'delivery_address' => 'Jl. Kenanga No. 1 Jakarta',
            'billing_address' => 'Jl. Melati No. 99 Surabaya',
            'delivery_phone' => '08123456789',
            'email' => null,
            'current_payment_term' => '30 Days',
            'status' => 'Inactive',
        ]);

        app(SpkAssessmentOrchestratorService::class)->recalculateForActiveSession();

        return [$user, $c1->fresh(), $c2->fresh()];
    }

    public function test_adding_sixth_criterion_resizes_ahp_to_6x6_and_updates_dashboard_dossier_and_export(): void
    {
        [, $cust1] = $this->authenticateAndSeedSample();

        $res = $this->post(route('spk.master.criteria.store'), [
            'code' => 'C6',
            'name' => 'Status Aktif Pelanggan',
            'type' => 'threshold',
            'rule_type' => 'keyword_map',
            'target_value' => 3,
            'source_columns' => 'STATUS',
            'rule_config' => [
                'match_mode' => 'exact',
                'mappings' => [
                    ['keyword' => 'active', 'score' => 5],
                ],
                'default_score' => 1,
            ],
            'description' => 'Memeriksa status aktif akun',
            'sort_order' => 6,
            'is_active' => 1,
        ]);

        $res->assertRedirect(route('spk.master.index', ['tab' => 'criteria']));
        $this->assertEquals(6, Criterion::active()->count());

        $session = AhpSession::where('is_active', true)->firstOrFail();
        $this->assertSame(6, $session->matrix_size);
        $this->assertTrue($session->is_consistent);

        $assessment = CustomerAssessment::where('customer_id', $cust1->id)
            ->where('ahp_session_id', $session->id)
            ->firstOrFail();
        $this->assertArrayHasKey('C6', $assessment->criteria_scores);
        $this->assertSame(5, $assessment->criteria_scores['C6']);

        $dashboard = $this->get(route('spk.dashboard'));
        $dashboard->assertStatus(200);
        $dashboard->assertSee('C6');
        $dashboard->assertSee('6');

        $dossier = $this->getJson(route('spk.customers.dossier', $cust1));
        $dossier->assertStatus(200)->assertJsonCount(6, 'criteria_details');

        $export = $this->get(route('spk.export.csv'));
        $export->assertStatus(200);
        $this->assertStringContainsString('C6 (Status Aktif Pelanggan)', $export->streamedContent());

        // Also test 6x6 preview & apply on AHP Inspector
        $ahp6 = app(AhpCalculatorService::class)->buildReciprocalMatrix(6, []);
        $this->postJson(route('spk.ahp.preview'), ['matrix' => $ahp6])
            ->assertStatus(200)
            ->assertJsonPath('matrix_size', 6);
    }

    public function test_reducing_criteria_to_three_resizes_ahp_to_3x3_and_blocks_below_two(): void
    {
        $this->authenticateAndSeedSample();

        $c4 = Criterion::where('code', 'C4')->firstOrFail();
        $c5 = Criterion::where('code', 'C5')->firstOrFail();

        $this->patch(route('spk.master.criteria.toggle', $c4))->assertRedirect();
        $this->patch(route('spk.master.criteria.toggle', $c5))->assertRedirect();

        $this->assertEquals(3, Criterion::active()->count());
        $this->assertSame(3, AhpSession::where('is_active', true)->value('matrix_size'));

        $this->get(route('spk.dashboard'))->assertStatus(200);
        $this->get(route('spk.ahp.inspector'))->assertStatus(200)->assertSee('3 Kriteria');

        // Deactivate C3 -> 2 active criteria (still allowed)
        $c3 = Criterion::where('code', 'C3')->firstOrFail();
        $this->patch(route('spk.master.criteria.toggle', $c3))->assertRedirect();
        $this->assertEquals(2, Criterion::active()->count());

        // Attempt to deactivate C2 -> must fail because minimum is 2 active criteria
        $c2 = Criterion::where('code', 'C2')->firstOrFail();
        $blocked = $this->from(route('spk.master.index', ['tab' => 'criteria']))
            ->patch(route('spk.master.criteria.toggle', $c2));
        $blocked->assertRedirect();
        $blocked->assertSessionHasErrors('criteria');
        $this->assertEquals(2, Criterion::active()->count());
    }

    public function test_master_thresholds_update_recalculates_assessments_and_rejects_invalid_thresholds(): void
    {
        $this->authenticateAndSeedSample();

        // Reject invalid threshold where net_30 <= net_14
        $invalid = $this->post(route('spk.master.thresholds.update'), [
            'net_30' => 0.55,
            'net_14' => 0.70,
        ]);
        $invalid->assertRedirect(route('spk.master.index', ['tab' => 'thresholds']));
        $invalid->assertSessionHasErrors('net_30');

        // Apply strict threshold 0.85 / 0.65
        $ok = $this->post(route('spk.master.thresholds.update'), [
            'net_30' => 0.85,
            'net_14' => 0.65,
        ]);
        $ok->assertRedirect(route('spk.master.index', ['tab' => 'thresholds']));
        $this->assertSame(['net_30' => 0.85, 'net_14' => 0.65], SpkSetting::getTopThresholds());

        $dashboard = $this->get(route('spk.dashboard'));
        $dashboard->assertStatus(200);
        $dashboard->assertSee('0.85');
        $dashboard->assertSee('0.65');

        // Reset defaults -> 0.80 / 0.60
        $this->post(route('spk.master.thresholds.reset'))
            ->assertRedirect(route('spk.master.index', ['tab' => 'thresholds']));
        $this->assertSame(['net_30' => 0.80, 'net_14' => 0.60], SpkSetting::getTopThresholds());
    }

    public function test_master_manual_customer_crud_recalculates_rankings_and_rule_preview_works(): void
    {
        [, $cust1] = $this->authenticateAndSeedSample();

        // Create new customer manually
        $this->post(route('spk.master.customers.store'), [
            'customer_code' => 'C-9901',
            'customer_name' => 'PT KREDIT BARU SENTOSA',
            'business_entity' => 'pt',
            'customer_type' => 'reseller',
            'current_payment_term' => 'CBD',
            'npwp' => '0503508210418999',
            'nib' => '1509230149999',
            'sppkp' => 'S-999/PKP/2025',
            'pic' => 'Rina Kartika',
            'nik' => '3174050804770999',
            'img_ktp' => 'https://solusi-pack.com/uploads/ktp_rina.jpg',
            'delivery_address' => 'Jl. Sudirman No. 50 Jakarta',
            'billing_address' => 'Jl. Sudirman No. 50 Jakarta',
            'delivery_phone' => '081299998888',
            'email' => 'rina@kreditbaru.co.id',
        ])->assertRedirect(route('spk.master.index', ['tab' => 'customers']));

        $created = Customer::where('customer_code', 'C-9901')->firstOrFail();
        $this->assertEquals(3, Customer::count());
        $this->assertSame('NET_30', $created->activeAssessment->recommended_top);

        // Update customer (clear legal docs & use individu/perorangan name so SPK downgrades to CBD)
        $this->put(route('spk.master.customers.update', $created), [
            'customer_code' => 'C-9901',
            'customer_name' => 'BUDI MANDIRI UPDATED',
            'business_entity' => 'individu',
            'customer_type' => 'enduser',
            'current_payment_term' => 'CBD',
            'npwp' => '',
            'nib' => '',
            'sppkp' => '',
            'pic' => '',
            'nik' => '',
            'img_ktp' => '',
            'delivery_address' => 'Jl. Melati No. 1 Jakarta',
            'billing_address' => 'Jl. Anggrek No. 99 Surabaya',
            'delivery_phone' => '',
            'email' => '',
        ])->assertRedirect(route('spk.master.index', ['tab' => 'customers']));

        $created = $created->fresh(['activeAssessment']);
        $this->assertSame('BUDI MANDIRI UPDATED', $created->customer_name);
        $this->assertSame('CBD', $created->activeAssessment->recommended_top);

        // Rule live preview endpoint
        $preview = $this->postJson(route('spk.master.criteria.preview'), [
            'customer_id' => $cust1->id,
            'code' => 'C6_TEST',
            'name' => 'Kontak Digital',
            'type' => 'benefit',
            'rule_type' => 'presence_count',
            'source_columns' => 'email, deliveryPhone',
            'rule_config' => ['score_map' => ['0' => 1, '1' => 3, '2' => 5]],
        ]);
        $preview->assertStatus(200)->assertJsonPath('score', 5);

        // Delete customer
        $this->delete(route('spk.master.customers.destroy', $created))
            ->assertRedirect(route('spk.master.index', ['tab' => 'customers']));
        $this->assertEquals(2, Customer::count());
    }
}
