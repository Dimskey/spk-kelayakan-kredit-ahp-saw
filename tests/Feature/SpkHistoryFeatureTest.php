<?php

namespace Tests\Feature;

use App\Models\AhpSession;
use App\Models\Customer;
use App\Models\SpkCalculationHistory;
use App\Models\SpkCalculationHistoryItem;
use App\Models\User;
use App\Services\Spk\AhpCalculatorService;
use App\Services\Spk\SpkAssessmentOrchestratorService;
use Database\Seeders\SpkCriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpkHistoryFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    private function seedInitialCustomers(): void
    {
        $this->seed(SpkCriteriaSeeder::class);

        Customer::create([
            'customer_code' => 'C-HIST-1',
            'customer_name' => 'PT SINAR HISTORY ABADI',
            'business_entity' => 'pt',
            'business_entity_name' => 'PT. SINAR HISTORY ABADI',
            'npwp' => '0503508210418000',
            'nib' => '1509230149162',
            'sppkp' => 'S-529/PKP/2023',
            'pic' => 'Budi',
            'nik' => '3174050804770004',
            'img_ktp' => 'https://solusi-pack.com/uploads/ktp.jpg',
            'customer_type' => 'reseller',
            'delivery_address' => 'Jl. Industri No. 10 Bekasi',
            'billing_address' => 'Jl. Industri No. 10 Bekasi',
            'delivery_phone' => '08111386860',
            'email' => 'finance@sinarhistory.co.id',
            'current_payment_term' => 'CBD',
            'status' => 'Active',
        ]);

        Customer::create([
            'customer_code' => 'C-HIST-2',
            'customer_name' => 'UD WARUNG LAMA',
            'business_entity' => 'individu',
            'business_entity_name' => 'UD WARUNG LAMA',
            'npwp' => '0000000000000000',
            'nib' => null,
            'sppkp' => null,
            'pic' => null,
            'nik' => null,
            'img_ktp' => null,
            'customer_type' => 'enduser',
            'delivery_address' => 'Jl. Mawar No. 1 Jakarta',
            'billing_address' => 'Jl. Melati No. 2 Bandung',
            'delivery_phone' => '08123456789',
            'email' => null,
            'current_payment_term' => '30 Days',
            'status' => 'Active',
        ]);

        app(SpkAssessmentOrchestratorService::class)->recalculateForActiveSession();
    }

    public function test_user_can_save_ahp_saw_history_and_it_persists_independently_on_dashboard(): void
    {
        $this->seedInitialCustomers();

        $storeRes = $this->post(route('spk.histories.store'), [
            'name' => 'Snapshot Awal Q4',
            'notes' => 'Sebelum pembaruan data CSV & bobot',
        ]);

        $storeRes->assertRedirect(route('spk.dashboard'));
        $storeRes->assertSessionHas('status');

        $history = SpkCalculationHistory::first();
        $this->assertNotNull($history);
        $this->assertSame('Snapshot Awal Q4', $history->name);
        $this->assertSame(2, $history->total_customers);
        $this->assertSame(2, SpkCalculationHistoryItem::where('history_id', $history->id)->count());

        // Replace live customers and change active AHP weights
        Customer::query()->delete();
        Customer::create([
            'customer_code' => 'C-NEW-99',
            'customer_name' => 'PT DATA BARU SAJA',
            'business_entity' => 'pt',
            'customer_type' => 'reseller',
            'current_payment_term' => '30 Days',
            'status' => 'Active',
        ]);

        $identityMatrix = app(AhpCalculatorService::class)->buildReciprocalMatrix(5, []);
        app(SpkAssessmentOrchestratorService::class)->applyAhpMatrix($identityMatrix, 'Sesi Bobot Merata Baru');

        // Live dashboard now shows C-NEW-99 and new AHP session
        $liveRes = $this->get(route('spk.dashboard'));
        $liveRes->assertStatus(200);
        $liveRes->assertSee('PT DATA BARU SAJA');
        $liveRes->assertDontSee('PT SINAR HISTORY ABADI');
        $liveRes->assertSee('Sesi Bobot Merata Baru');

        // Selecting saved history replaces Dashboard SAW view with snapshot data
        $historyRes = $this->get(route('spk.dashboard', ['history_id' => $history->id]));
        $historyRes->assertStatus(200);
        $historyRes->assertSee('Mode History Dashboard SAW');
        $historyRes->assertSee('Snapshot Awal Q4');
        $historyRes->assertSee('PT SINAR HISTORY ABADI');
        $historyRes->assertSee('UD WARUNG LAMA');
        $historyRes->assertDontSee('PT DATA BARU SAJA');

        // Active AHP session in AHP Inspector must remain untouched (isolated to Dashboard SAW only)
        $activeSession = AhpSession::where('is_active', true)->firstOrFail();
        $this->assertSame('Sesi Bobot Merata Baru', $activeSession->name);

        $inspectorRes = $this->get(route('spk.ahp.inspector'));
        $inspectorRes->assertStatus(200);
        $inspectorRes->assertSee('Sesi Bobot Merata Baru');
    }

    public function test_history_supports_filters_dossier_exports_and_deletion(): void
    {
        $this->seedInitialCustomers();

        $this->post(route('spk.histories.store'), [
            'name' => 'Snapshot Uji Lengkap',
        ])->assertRedirect(route('spk.dashboard'));

        $history = SpkCalculationHistory::firstOrFail();
        $firstItem = SpkCalculationHistoryItem::where('history_id', $history->id)
            ->orderBy('rank')
            ->firstOrFail();

        // Filter search within selected history
        $filteredRes = $this->get(route('spk.dashboard', [
            'history_id' => $history->id,
            'search' => 'SINAR HISTORY',
        ]));
        $filteredRes->assertStatus(200);
        $filteredRes->assertSee('PT SINAR HISTORY ABADI');
        $filteredRes->assertDontSee('UD WARUNG LAMA');

        // History dossier JSON endpoint
        $dossierRes = $this->getJson(route('spk.histories.dossier', [
            'history' => $history->id,
            'item' => $firstItem->id,
        ]));
        $dossierRes->assertStatus(200);
        $dossierRes->assertJsonPath('customer.customer_code', $firstItem->customer_code);
        $dossierRes->assertJsonPath('assessment.rank', $firstItem->rank);

        // Export CSV for selected history
        $csvRes = $this->get(route('spk.export.csv', ['history_id' => $history->id]));
        $csvRes->assertStatus(200);
        $csvBody = $csvRes->streamedContent();
        $this->assertStringContainsString('C-HIST-1', $csvBody);
        $this->assertStringContainsString('C-HIST-2', $csvBody);

        // Export PDF for selected history
        $pdfRes = $this->get(route('spk.export.pdf', ['history_id' => $history->id]));
        $pdfRes->assertStatus(200);
        $this->assertStringStartsWith('application/pdf', (string) $pdfRes->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // Delete history removes header and cascaded items
        $deleteRes = $this->delete(route('spk.histories.destroy', $history));
        $deleteRes->assertRedirect(route('spk.dashboard'));
        $this->assertDatabaseCount('spk_calculation_histories', 0);
        $this->assertDatabaseCount('spk_calculation_history_items', 0);
    }
}
