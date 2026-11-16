<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleName, string $password = 'secret123'): User
    {
        $role = Role::firstOrCreate(['name' => $roleName], ['label' => ucfirst($roleName)]);

        $user = User::create([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => "{$roleName}@togopatrim.tg",
            'password' => Hash::make($password),
            'is_active' => true,
        ]);

        $user->assignRole($role);

        return $user;
    }

    public function test_login_returns_sanctum_token(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $user = $this->createUserWithRole('agent_inventaire');

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'email', 'roles']]);

        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $user->id]);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $user = $this->createUserWithRole('agent_inventaire');

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'mauvais',
        ])->assertUnprocessable();
    }

    public function test_login_blocked_for_inactive_user(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $user = $this->createUserWithRole('agent_inventaire');
        $user->update(['is_active' => false]);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ])->assertForbidden();
    }

    public function test_me_returns_user_roles_and_permissions(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $user = $this->createUserWithRole('agent_inventaire');
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonStructure(['user' => ['roles', 'permissions']]);
    }

    public function test_logout_revokes_token(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $user = $this->createUserWithRole('agent_inventaire');
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout')
            ->assertOk();

        // Le token doit être supprimé en base
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);

        // Le token est révoqué : /me doit échouer
        // forgetGuards() : en test, le guard Sanctum met en cache l'utilisateur
        // entre deux requêtes du même test — on le réinitialise pour simuler
        // une vraie nouvelle requête HTTP.
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_permission_middleware_blocks_unauthorized(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);

        // Agent sans permission users.view
        $user = $this->createUserWithRole('agent_inventaire');
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/users')
            ->assertForbidden();
    }

    public function test_password_reset_flow(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $user = $this->createUserWithRole('agent_inventaire');

        // Demande de reset (mail en mode array pendant les tests)
        $this->postJson('/api/auth/forgot-password', ['email' => $user->email])
            ->assertOk();

        // Récupère le token directement en base (usage test uniquement)
        $record = \DB::table('password_reset_tokens')->where('email', $user->email)->first();
        $this->assertNotNull($record);
    }
}
