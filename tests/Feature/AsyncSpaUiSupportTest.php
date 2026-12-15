<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SpkCriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AsyncSpaUiSupportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SpkCriteriaSeeder::class);
    }

    public function test_dashboard_renders_async_live_region_and_layout_slots(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withHeaders(['X-SPK-Async' => '1'])
            ->get(route('spk.dashboard'))
            ->assertOk()
            ->assertSee('id="app-header-status"', false)
            ->assertSee('id="app-nav-actions"', false)
            ->assertSee('id="dashboard-live-region"', false)
            ->assertSee('id="dashboard-page-state"', false);
    }

    public function test_master_renders_async_live_region_and_sidebar_slots_across_all_tabs(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['criteria', 'thresholds', 'customers', 'users'] as $tab) {
            $this->actingAs($admin)
                ->withHeaders(['X-SPK-Async' => '1'])
                ->get(route('spk.master.index', ['tab' => $tab]))
                ->assertOk()
                ->assertSee('id="sidebar-master-sublinks"', false)
                ->assertSee('id="master-live-region"', false)
                ->assertSee('id="master-page-state"', false);
        }
    }

    public function test_ahp_inspector_renders_static_panels_and_supports_json_and_master_reset(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('spk.ahp.inspector'))
            ->assertOk()
            ->assertSee('id="ahp-static-panels"', false)
            ->assertSee('id="ahp-page-state"', false);

        // Reset triggered from Master tab stays on Master tab=criteria
        $this->actingAs($admin)
            ->post(route('spk.ahp.reset'), ['return_to' => 'master'])
            ->assertRedirect(route('spk.master.index', ['tab' => 'criteria']))
            ->assertSessionHas('status');

        // JSON reset support
        $this->actingAs($admin)
            ->postJson(route('spk.ahp.reset'))
            ->assertOk()
            ->assertJsonStructure([
                'message',
                'matrix',
                'calc',
                'criteria',
                'session_name',
                'cr',
                'is_consistent',
                'matrix_size',
            ]);
    }
}
