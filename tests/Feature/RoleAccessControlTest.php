<?php

namespace Tests\Feature;

use App\Models\Criterion;
use App\Models\Customer;
use App\Models\SpkCalculationHistory;
use App\Models\SpkCalculationHistoryItem;
use App\Models\User;
use App\Services\Spk\AhpCalculatorService;
use App\Services\Spk\SpkAssessmentOrchestratorService;
use Database\Seeders\SpkCriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function seedSpkWithHistory(): array
    {
        $this->seed(SpkCriteriaSeeder::class);

        $customer = Customer::create([
            'customer_code' => 'C-RBAC-1',
            'customer_name' => 'PT AKSES ROLE JAYA',
            'business_entity' => 'pt',
            'npwp' => '0503508210418000',
            'nib' => '1509230149162',
            'sppkp' => 'S-529/PKP/2023',
            'pic' => 'Andi',
            'nik' => '3174050804770004',
            'img_ktp' => 'https://example.com/ktp.jpg',
            'customer_type' => 'reseller',
            'delivery_address' => 'Jl. Industri No. 1',
            'billing_address' => 'Jl. Industri No. 1',
            'delivery_phone' => '08111386860',
            'email' => 'andi@rbac.co.id',
            'current_payment_term' => 'CBD',
            'status' => 'Active',
        ]);

        app(SpkAssessmentOrchestratorService::class)->recalculateForActiveSession();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('spk.histories.store'), [
            'name' => 'History Untuk Manager',
        ])->assertRedirect(route('spk.dashboard'));

        $history = SpkCalculationHistory::firstOrFail();
        $item = SpkCalculationHistoryItem::where('history_id', $history->id)->firstOrFail();

        return [$admin, $customer, $history, $item];
    }

    public function test_public_registration_assigns_manager_role_by_default(): void
    {
        $response = $this->post('/register', [
            'name' => 'Manager Baru',
            'email' => 'newmanager@spk.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('spk.dashboard'));
        $this->assertDatabaseHas('users', [
            'email' => 'newmanager@spk.test',
            'role' => User::ROLE_MANAGER,
        ]);
    }

    public function test_admin_can_access_all_features_and_admin_endpoints(): void
    {
        [$admin, $customer, $history] = $this->seedSpkWithHistory();

        $this->actingAs($admin);

        $this->get(route('spk.dashboard'))
            ->assertStatus(200)
            ->assertSee('Simpan History')
            ->assertSee('Impor / Sinkronkan CSV')
            ->assertSee('Master &amp; Konfigurasi', false);

        $this->get(route('spk.ahp.inspector'))
            ->assertStatus(200)
            ->assertSee('Reset Baseline Default')
            ->assertSee('Terapkan Bobot');

        $this->get(route('spk.master.index'))
            ->assertStatus(200);

        $this->get(route('spk.whatif'))
            ->assertStatus(200);

        $matrix = app(AhpCalculatorService::class)->buildReciprocalMatrix(5, []);
        $this->postJson(route('spk.ahp.preview'), ['matrix' => $matrix])
            ->assertStatus(200);

        $this->delete(route('spk.histories.destroy', $history))
            ->assertRedirect(route('spk.dashboard'));
    }

    public function test_manager_can_view_portfolio_history_exports_what_if_and_read_only_ahp(): void
    {
        [, $customer, $history, $item] = $this->seedSpkWithHistory();
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager);

        // Portfolio dashboard without admin write controls
        $this->get(route('spk.dashboard'))
            ->assertStatus(200)
            ->assertSee('PT AKSES ROLE JAYA')
            ->assertSee('History Untuk Manager')
            ->assertSee('Ekspor Hasil')
            ->assertDontSee('Simpan History')
            ->assertDontSee('Impor / Sinkronkan CSV')
            ->assertDontSee('Master &amp; Konfigurasi', false);

        // Viewing saved history works, without delete button
        $this->get(route('spk.dashboard', ['history_id' => $history->id]))
            ->assertStatus(200)
            ->assertSee('Mode History Dashboard SAW')
            ->assertDontSee('Hapus History');

        // Live & history dossier + CSV + PDF exports work
        $this->getJson(route('spk.customers.dossier', $customer))->assertStatus(200);
        $this->getJson(route('spk.histories.dossier', [$history, $item]))->assertStatus(200);
        $this->get(route('spk.export.csv', ['history_id' => $history->id]))->assertStatus(200);
        $this->get(route('spk.export.pdf', ['history_id' => $history->id]))->assertStatus(200);

        // AHP Inspector is read-only
        $this->get(route('spk.ahp.inspector'))
            ->assertStatus(200)
            ->assertSee('Mode Lihat Saja (Manager)')
            ->assertDontSee('Reset Baseline Default')
            ->assertDontSee('Terapkan Bobot &amp; Hitung Ulang Pelanggan', false);

        // What-If Analysis is allowed
        $this->get(route('spk.whatif'))->assertStatus(200);
        $this->postJson(route('spk.whatif.simulate'), [
            'mode' => 'portfolio',
            'weights' => [
                'C1' => 0.30,
                'C2' => 0.30,
                'C3' => 0.15,
                'C4' => 0.10,
                'C5' => 0.15,
            ],
            'thresholds' => [
                'net_30' => 0.80,
                'net_14' => 0.60,
            ],
        ])->assertStatus(200);
    }

    public function test_manager_is_forbidden_from_admin_mutations_master_and_ahp_editing(): void
    {
        [, , $history] = $this->seedSpkWithHistory();
        $criterion = Criterion::firstOrFail();
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager);

        $this->post(route('spk.histories.store'), ['name' => 'Ilegal'])->assertStatus(403);
        $this->delete(route('spk.histories.destroy', $history))->assertStatus(403);
        $this->post(route('spk.import.csv'))->assertStatus(403);

        $matrix = app(AhpCalculatorService::class)->buildReciprocalMatrix(5, []);
        $this->postJson(route('spk.ahp.preview'), ['matrix' => $matrix])->assertStatus(403);
        $this->postJson(route('spk.ahp.apply'), ['matrix' => $matrix])->assertStatus(403);
        $this->post(route('spk.ahp.reset'))->assertStatus(403);

        $this->get(route('spk.master.index'))->assertStatus(403);
        $this->post(route('spk.master.criteria.store'), [])->assertStatus(403);
        $this->patch(route('spk.master.criteria.toggle', $criterion))->assertStatus(403);
        $this->post(route('spk.master.thresholds.update'), ['net_30' => 0.8, 'net_14' => 0.6])->assertStatus(403);
        $this->post(route('spk.master.customers.store'), [])->assertStatus(403);
    }
}
