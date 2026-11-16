<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WebAuthTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $overrides = []): User
    {
        $role = Role::firstOrCreate(['name' => 'agent_inventaire'], ['label' => 'Agent inventaire']);

        $user = User::create(array_merge([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'web@togopatrim.tg',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ], $overrides));

        $user->assignRole($role);

        return $user;
    }

    public function test_guest_is_redirected_from_dashboard_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_guest_is_redirected_from_logout(): void
    {
        $this->post('/logout')->assertRedirect(route('login'));
    }

    public function test_login_page_is_displayed(): void
    {
        $this->get('/login')->assertOk()->assertSee('Connexion');
    }

    public function test_authenticated_user_is_redirected_from_login_to_dashboard(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)->get('/login')->assertRedirect(route('dashboard'));
    }

    public function test_login_with_invalid_credentials_shows_error_without_session(): void
    {
        $this->createUser();

        $response = $this->from('/login')->post('/login', [
            'email' => 'web@togopatrim.tg',
            'password' => 'mauvais',
        ]);

        $response->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_with_valid_credentials_reaches_dashboard(): void
    {
        $user = $this->createUser();

        $response = $this->post('/login', [
            'email' => 'web@togopatrim.tg',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->get('/dashboard')->assertOk()->assertSee('Test User');
    }

    public function test_inactive_user_cannot_login_via_web(): void
    {
        $this->createUser(['is_active' => false]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'web@togopatrim.tg',
            'password' => 'secret123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout_invalidates_session_and_blocks_dashboard(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_web_logout_does_not_delete_api_tokens(): void
    {
        $user = $this->createUser();
        $user->createToken('api-test');

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->actingAs($user)->post('/logout');

        // Le logout web ne doit pas révoquer les tokens Sanctum.
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_login_is_rate_limited(): void
    {
        $this->createUser();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'web@togopatrim.tg',
                'password' => 'mauvais',
            ]);
        }

        $this->post('/login', [
            'email' => 'web@togopatrim.tg',
            'password' => 'mauvais',
        ])->assertStatus(429);
    }

    public function test_csrf_middleware_is_bypassed_in_testing_environment(): void
    {
        // Laravel ignore ValidateCsrfToken quand runningUnitTests() est vrai
        // (VerifyCsrfToken::runningUnitTests). Un POST sans jeton aboutit donc
        // à la validation classique (302), pas à un 419. La protection CSRF
        // réelle est vérifiée manuellement contre le serveur en env=local.
        $this->createUser();

        $this->post('/login', [
            'email' => 'web@togopatrim.tg',
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }

    public function test_api_route_rejects_request_without_session_or_token(): void
    {
        // Sanctum stateful : sans session valide ET sans Bearer → 401.
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }
}
