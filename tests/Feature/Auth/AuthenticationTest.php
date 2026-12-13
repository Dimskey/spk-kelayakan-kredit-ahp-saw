<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_page_can_be_rendered_for_guests(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('SPK KREDIT B2B');
        $response->assertSee('Coba Simulasi Live');
    }

    public function test_guests_are_redirected_to_login_from_protected_routes(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/ahp-inspector')->assertRedirect('/login');
        $this->get('/export-csv')->assertRedirect('/login');
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Masuk ke Sistem');
        $response->assertDontSee('Daftar sekarang');
    }

    public function test_register_screen_is_disabled(): void
    {
        $this->get('/register')->assertStatus(404);
    }

    public function test_database_seeder_does_not_create_hardcoded_admin_user_without_env(): void
    {
        $keys = ['SEED_ADMIN_EMAIL', 'SEED_ADMIN_PASSWORD', 'SEED_MANAGER_EMAIL', 'SEED_MANAGER_PASSWORD'];
        $previous = [];

        foreach ($keys as $key) {
            $previous[$key] = $_ENV[$key] ?? null;
            putenv("{$key}=");
            $_ENV[$key] = '';
            $_SERVER[$key] = '';
        }

        try {
            $this->seed(DatabaseSeeder::class);

            $this->assertSame(0, User::count());
            $this->assertDatabaseMissing('users', ['email' => 'admin@spk.test']);
        } finally {
            foreach ($keys as $key) {
                if ($previous[$key] !== null) {
                    putenv("{$key}={$previous[$key]}");
                    $_ENV[$key] = $previous[$key];
                    $_SERVER[$key] = $previous[$key];
                }
            }
        }
    }

    public function test_new_users_cannot_register_via_public_endpoint(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Analis',
            'email' => 'budi@spk.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertStatus(404);

        $this->assertDatabaseMissing('users', [
            'email' => 'budi@spk.test',
        ]);
    }

    public function test_public_registration_rejects_disabled_post_even_with_existing_email(): void
    {
        User::factory()->create(['email' => 'existing@spk.test']);

        $response = $this->post('/register', [
            'name' => 'Duplikat',
            'email' => 'existing@spk.test',
            'password' => 'password123',
            'password_confirmation' => 'different123',
        ]);

        $this->assertGuest();
        $response->assertStatus(404);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('spk.dashboard'));
    }

    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }
}
