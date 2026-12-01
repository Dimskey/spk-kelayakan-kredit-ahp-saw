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
        $response->assertSee('Daftar sekarang');
    }

    public function test_register_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Buat Akun Analis');
        $response->assertSee('Masuk di sini');
    }

    public function test_database_seeder_does_not_create_hardcoded_admin_user_without_env(): void
    {
        $prevEmail = $_ENV['SEED_ADMIN_EMAIL'] ?? null;
        $prevPass = $_ENV['SEED_ADMIN_PASSWORD'] ?? null;

        putenv('SEED_ADMIN_EMAIL=');
        putenv('SEED_ADMIN_PASSWORD=');
        $_ENV['SEED_ADMIN_EMAIL'] = '';
        $_ENV['SEED_ADMIN_PASSWORD'] = '';
        $_SERVER['SEED_ADMIN_EMAIL'] = '';
        $_SERVER['SEED_ADMIN_PASSWORD'] = '';

        try {
            $this->seed(DatabaseSeeder::class);

            $this->assertSame(0, User::count());
            $this->assertDatabaseMissing('users', ['email' => 'admin@spk.test']);
        } finally {
            if ($prevEmail !== null) {
                putenv("SEED_ADMIN_EMAIL={$prevEmail}");
                $_ENV['SEED_ADMIN_EMAIL'] = $prevEmail;
                $_SERVER['SEED_ADMIN_EMAIL'] = $prevEmail;
            }
            if ($prevPass !== null) {
                putenv("SEED_ADMIN_PASSWORD={$prevPass}");
                $_ENV['SEED_ADMIN_PASSWORD'] = $prevPass;
                $_SERVER['SEED_ADMIN_PASSWORD'] = $prevPass;
            }
        }
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Analis',
            'email' => 'budi@spk.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('spk.dashboard'));

        $this->assertDatabaseHas('users', [
            'name' => 'Budi Analis',
            'email' => 'budi@spk.test',
        ]);
    }

    public function test_registration_requires_unique_email_and_matching_password(): void
    {
        User::factory()->create(['email' => 'existing@spk.test']);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Duplikat',
            'email' => 'existing@spk.test',
            'password' => 'password123',
            'password_confirmation' => 'different123',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['email', 'password']);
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
