<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SessionTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Preuves de sécurité du token de session « session-web ».
 * Chaque test correspond à un contrôle exigé avant le scanner.
 */
class SessionTokenSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $attrs = []): User
    {
        return User::create(array_merge([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'tok_'.uniqid().'@test.tg',
            'password' => bcrypt('secret'),
            'is_active' => true,
        ], $attrs));
    }

    private function requestWithSession(): array
    {
        $request = Request::create('/scan', 'GET');
        $request->setLaravelSession(app('session')->driver());

        return [$request, app(SessionTokenService::class)];
    }

    private function freshSessionRequest(): Request
    {
        $request = Request::create('/scan', 'GET');
        $store = new \Illuminate\Session\Store('test_'.uniqid(), new \Illuminate\Session\ArraySessionHandler(120));
        $store->start();
        $request->setLaravelSession($store);

        return $request;
    }

    public function test_token_is_unique_per_session(): void
    {
        $user = $this->user();
        $svc = app(SessionTokenService::class);

        $t1 = $svc->tokenFor($user, $this->requestWithSession()[0]);
        $t2 = $svc->tokenFor($user, $this->freshSessionRequest());

        $this->assertNotNull($t1);
        $this->assertNotNull($t2);
        $this->assertNotSame($t1, $t2, 'Deux sessions ne doivent pas partager le même jeton.');
        $this->assertSame(2, $user->tokens()->where('name', 'session-web')->count());
    }

    public function test_token_is_stored_encrypted_in_session(): void
    {
        $user = $this->user();
        [$request, $svc] = $this->requestWithSession();

        $plain = $svc->tokenFor($user, $request);
        $stored = $request->session()->get('patrimoine_session_token');

        $this->assertIsArray($stored);
        $this->assertArrayHasKey('id', $stored);
        $this->assertArrayHasKey('token', $stored);
        $this->assertArrayHasKey('expires_at', $stored);
        $this->assertNotSame($plain, $stored['token'], 'Le jeton en clair ne doit pas être stocké en session.');
        $this->assertSame($plain, Crypt::decryptString($stored['token']));
    }

    public function test_token_has_explicit_expiration(): void
    {
        $user = $this->user();
        [$request, $svc] = $this->requestWithSession();

        $svc->tokenFor($user, $request);
        $pat = $user->tokens()->where('name', 'session-web')->sole();

        $this->assertNotNull($pat->expires_at, 'expires_at doit être renseigné.');
        $this->assertTrue($pat->expires_at->isFuture());
        $this->assertLessThanOrEqual(490, now()->diffInMinutes($pat->expires_at));
    }

    public function test_token_abilities_are_limited(): void
    {
        $user = $this->user();
        [$request, $svc] = $this->requestWithSession();

        $svc->tokenFor($user, $request);
        $pat = $user->tokens()->where('name', 'session-web')->sole();

        $this->assertTrue($pat->can('service:read'));
        $this->assertFalse($pat->can('admin'));
        $this->assertFalse($pat->can('assets.delete'));
        $this->assertFalse($pat->can('movements.validate'));
    }

    public function test_inactive_user_gets_no_token(): void
    {
        $user = $this->user(['is_active' => false]);
        [$request, $svc] = $this->requestWithSession();

        $this->assertNull($svc->tokenFor($user, $request));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_logout_revokes_only_session_token(): void
    {
        $user = $this->user();
        [$request, $svc] = $this->requestWithSession();
        $plain = $svc->tokenFor($user, $request);
        $patId = $user->tokens()->where('name', 'session-web')->sole()->id;

        // Un token API mobile préexistant ne doit pas être touché.
        $mobile = $user->createToken('mobile-app')->plainTextToken;

        // La session de test partage le même store : logout réel.
        $this->actingAs($user)->post('/logout');

        $this->assertNull(\Laravel\Sanctum\PersonalAccessToken::find($patId), 'Le token de session doit être révoqué.');
        $this->assertNotNull(
            \Laravel\Sanctum\PersonalAccessToken::findToken(explode('|', $mobile)[1]),
            'Le token API mobile doit survivre au logout web.'
        );
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = $this->user();
        $token = $user->createToken('expired', ['service:read'], now()->subMinute())->plainTextToken;

        $this->getJson('/api/auth/me', ['Authorization' => 'Bearer '.$token])
            ->assertUnauthorized();
    }

    public function test_revoked_token_is_rejected(): void
    {
        $user = $this->user();
        $token = $user->createToken('revoked', ['service:read'])->plainTextToken;

        $pat = \Laravel\Sanctum\PersonalAccessToken::findToken(explode('|', $token)[1]);
        $pat->delete();

        $this->getJson('/api/auth/me', ['Authorization' => 'Bearer '.$token])
            ->assertUnauthorized();
    }

    public function test_session_token_never_appears_in_html(): void
    {
        $user = $this->user();
        Http::fake([
            '*/api/assets*' => Http::response(['data' => [], 'total' => 0], 200),
        ]);

        $response = $this->actingAs($user)->get('/patrimoine');
        $response->assertOk();

        // Récupère le jeton réellement envoyé au service.
        $sentToken = null;
        Http::assertSent(function ($request) use (&$sentToken) {
            $auth = $request->header('Authorization')[0] ?? '';
            if (str_starts_with($auth, 'Bearer ')) {
                $sentToken = substr($auth, 7);
            }
            return true;
        });

        $this->assertNotNull($sentToken, 'Un jeton Bearer doit être envoyé côté serveur.');
        $this->assertStringNotContainsString($sentToken, $response->getContent(),
            'Le jeton ne doit apparaître nulle part dans le HTML.');
    }

    public function test_inactive_user_is_refused_on_protected_page(): void
    {
        $user = $this->user(['is_active' => false]);

        $this->actingAs($user)->get('/patrimoine')
            ->assertRedirect(route('login'));
    }

    public function test_service_failure_is_reported_without_technical_details(): void
    {
        $user = $this->user();
        Http::fake(['*' => Http::response('boom', 500)]);

        $response = $this->actingAs($user)->get('/patrimoine');
        $response->assertOk();
        $response->assertSee('Erreur du service métier.', false);
        $response->assertDontSee('GuzzleHttp');
        $response->assertDontSee('cURL');
    }
}
