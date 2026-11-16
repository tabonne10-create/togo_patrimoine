<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function adminWithToken(): array
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $adminRole = Role::where('name', 'admin')->first();
        $admin = User::create([
            'first_name' => 'Admin',
            'last_name' => 'Test',
            'email' => 'admin@test.tg',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
        $admin->assignRole($adminRole);

        return [$admin, $admin->createToken('test')->plainTextToken];
    }

    public function test_admin_can_list_users(): void
    {
        [$admin, $token] = $this->adminWithToken();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/users')
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_admin_can_create_user_with_role(): void
    {
        [$admin, $token] = $this->adminWithToken();
        $role = Role::where('name', 'agent_inventaire')->first();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/users', [
                'first_name' => 'Nouveau',
                'last_name' => 'Agent',
                'email' => 'nouveau@test.tg',
                'password' => 'motdepasse123',
                'password_confirmation' => 'motdepasse123',
                'roles' => [$role->id],
            ])
            ->assertCreated()
            ->assertJsonPath('user.email', 'nouveau@test.tg');

        $this->assertDatabaseHas('users', ['email' => 'nouveau@test.tg']);
        $this->assertDatabaseHas('user_role', [
            'user_id' => User::where('email', 'nouveau@test.tg')->first()->id,
            'role_id' => $role->id,
        ]);
    }

    public function test_admin_can_deactivate_user(): void
    {
        [$admin, $token] = $this->adminWithToken();

        $user = User::create([
            'first_name' => 'À',
            'last_name' => 'Désactiver',
            'email' => 'desactive@test.tg',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/users/{$user->id}")
            ->assertOk();

        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_actions_are_logged_in_audit_logs(): void
    {
        [$admin, $token] = $this->adminWithToken();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/users', [
                'first_name' => 'Audit',
                'last_name' => 'Test',
                'email' => 'audit@test.tg',
                'password' => 'motdepasse123',
                'password_confirmation' => 'motdepasse123',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.created',
            'user_id' => $admin->id,
        ]);
    }
}
