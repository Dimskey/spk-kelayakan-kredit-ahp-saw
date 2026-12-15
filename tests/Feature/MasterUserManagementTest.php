<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SpkCriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterUserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SpkCriteriaSeeder::class);
    }

    public function test_guest_cannot_access_master_user_tab_or_endpoints(): void
    {
        $user = User::factory()->manager()->create();

        $this->get(route('spk.master.index', ['tab' => 'users']))
            ->assertRedirect('/login');

        $this->post(route('spk.master.users.store'), [])
            ->assertRedirect('/login');

        $this->put(route('spk.master.users.update', $user), [])
            ->assertRedirect('/login');

        $this->delete(route('spk.master.users.destroy', $user))
            ->assertRedirect('/login');
    }

    public function test_manager_cannot_access_master_user_tab_or_endpoints(): void
    {
        $manager = User::factory()->manager()->create();
        $otherUser = User::factory()->manager()->create();

        $this->actingAs($manager)
            ->get('/')
            ->assertOk()
            ->assertDontSee('Master User');

        $this->actingAs($manager)
            ->get(route('spk.master.index', ['tab' => 'users']))
            ->assertForbidden();

        $this->actingAs($manager)
            ->post(route('spk.master.users.store'), [
                'name' => 'Unauthorized',
                'email' => 'unauth@example.com',
                'role' => User::ROLE_MANAGER,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertForbidden();

        $this->actingAs($manager)
            ->put(route('spk.master.users.update', $otherUser), [
                'name' => 'Hacked',
                'email' => $otherUser->email,
                'role' => User::ROLE_ADMIN,
            ])
            ->assertForbidden();

        $this->actingAs($manager)
            ->delete(route('spk.master.users.destroy', $otherUser))
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $otherUser->id,
            'role' => User::ROLE_MANAGER,
        ]);
    }

    public function test_admin_can_view_search_and_filter_users(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Kepala Admin',
            'email' => 'kepala@spk.test',
        ]);
        User::factory()->admin()->create([
            'name' => 'Admin Kedua',
            'email' => 'admin2@spk.test',
        ]);
        User::factory()->manager()->create([
            'name' => 'Budi Manager',
            'email' => 'budi@spk.test',
        ]);
        User::factory()->manager()->create([
            'name' => 'Siti Manager',
            'email' => 'siti@spk.test',
        ]);

        $this->actingAs($admin)
            ->get(route('spk.master.index', ['tab' => 'users']))
            ->assertOk()
            ->assertSee('4. Master User')
            ->assertSee('Kepala Admin')
            ->assertSee('Admin Kedua')
            ->assertSee('Budi Manager')
            ->assertSee('Siti Manager');

        $this->actingAs($admin)
            ->get(route('spk.master.index', [
                'tab' => 'users',
                'user_search' => 'Budi',
                'user_role' => User::ROLE_MANAGER,
            ]))
            ->assertOk()
            ->assertSee('Budi Manager')
            ->assertDontSee('Siti Manager')
            ->assertDontSee('Admin Kedua');
    }

    public function test_admin_can_create_user_and_new_user_can_login(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->post(route('spk.master.users.store'), [
                'name' => 'Manager Baru',
                'email' => '  Manager.Baru@SPK.Test ',
                'role' => User::ROLE_MANAGER,
                'password' => 'secret1234',
                'password_confirmation' => 'secret1234',
            ]);

        $response->assertRedirect(route('spk.master.index', ['tab' => 'users']))
            ->assertSessionHas('status');

        $created = User::where('email', 'manager.baru@spk.test')->first();
        $this->assertNotNull($created);
        $this->assertSame('Manager Baru', $created->name);
        $this->assertSame(User::ROLE_MANAGER, $created->role);
        $this->assertTrue(Hash::check('secret1234', $created->password));

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'manager.baru@spk.test',
            'password' => 'secret1234',
        ])->assertRedirect(route('spk.dashboard'));

        $this->assertAuthenticatedAs($created);
    }

    public function test_admin_cannot_create_user_with_duplicate_email(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'ada@spk.test']);

        $this->actingAs($admin)
            ->from(route('spk.master.index', ['tab' => 'users']))
            ->post(route('spk.master.users.store'), [
                'name' => 'Duplikat',
                'email' => 'ADA@SPK.TEST',
                'role' => User::ROLE_MANAGER,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect(route('spk.master.index', ['tab' => 'users']))
            ->assertSessionHasErrors('email');
    }

    public function test_admin_can_update_user_with_or_without_changing_password(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->manager()->create([
            'name' => 'Nama Awal',
            'email' => 'awal@spk.test',
            'password' => Hash::make('oldpassword1'),
        ]);

        // Update without password -> keeps old password
        $this->actingAs($admin)
            ->put(route('spk.master.users.update', $target), [
                'name' => 'Nama Revisi',
                'email' => 'revisi@spk.test',
                'role' => User::ROLE_ADMIN,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('spk.master.index', ['tab' => 'users']))
            ->assertSessionHas('status');

        $target->refresh();
        $this->assertSame('Nama Revisi', $target->name);
        $this->assertSame('revisi@spk.test', $target->email);
        $this->assertSame(User::ROLE_ADMIN, $target->role);
        $this->assertTrue(Hash::check('oldpassword1', $target->password));

        // Update with new password
        $this->actingAs($admin)
            ->put(route('spk.master.users.update', $target), [
                'name' => 'Nama Final',
                'email' => 'revisi@spk.test',
                'role' => User::ROLE_MANAGER,
                'password' => 'newpassword9',
                'password_confirmation' => 'newpassword9',
            ])
            ->assertRedirect(route('spk.master.index', ['tab' => 'users']))
            ->assertSessionHas('status');

        $target->refresh();
        $this->assertSame('Nama Final', $target->name);
        $this->assertSame(User::ROLE_MANAGER, $target->role);
        $this->assertTrue(Hash::check('newpassword9', $target->password));
    }

    public function test_admin_cannot_delete_self_or_downgrade_last_admin(): void
    {
        $onlyAdmin = User::factory()->admin()->create();

        // Cannot delete own account
        $this->actingAs($onlyAdmin)
            ->delete(route('spk.master.users.destroy', $onlyAdmin))
            ->assertRedirect(route('spk.master.index', ['tab' => 'users']))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $onlyAdmin->id]);

        // Cannot downgrade the last remaining admin
        $this->actingAs($onlyAdmin)
            ->put(route('spk.master.users.update', $onlyAdmin), [
                'name' => $onlyAdmin->name,
                'email' => $onlyAdmin->email,
                'role' => User::ROLE_MANAGER,
            ])
            ->assertRedirect(route('spk.master.index', ['tab' => 'users']))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', [
            'id' => $onlyAdmin->id,
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_admin_can_delete_other_user(): void
    {
        $admin = User::factory()->admin()->create();
        $otherManager = User::factory()->manager()->create();

        $this->actingAs($admin)
            ->delete(route('spk.master.users.destroy', $otherManager))
            ->assertRedirect(route('spk.master.index', ['tab' => 'users']))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('users', ['id' => $otherManager->id]);
    }
}
