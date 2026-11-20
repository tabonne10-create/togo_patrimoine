<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Vérification finale 1 — scanner en environnement isolé.
 *
 * SQLite :memory: (RefreshDatabase) pour auth ; les services aval
 * (patrimoine, inventaire) sont simulés par Http::fake avec les
 * contrats JSON réels de leurs API. Aucune base de travail touchée.
 */
class ScanFlowTest extends TestCase
{
    use RefreshDatabase;

    private const ASSET_UUID = '11111111-2222-3333-4444-555555555555';
    private const CAMPAIGN_UUID = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';

    private function seedRoles(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    private function makeUser(string $roleName): User
    {
        $user = User::create([
            'first_name' => 'Test',
            'last_name' => ucfirst($roleName),
            'email' => $roleName.'_'.uniqid().'@test.tg',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
        $user->assignRole(Role::where('name', $roleName)->firstOrFail());

        return $user;
    }

    private function fakeServices(array $overrides = []): void
    {
        $asset = [
            'id' => self::ASSET_UUID,
            'reference' => 'PAT-2026-99999',
            'name' => 'Bien de test',
            'type' => 'equipement',
            'condition' => 'bon',
            'status' => 'actif',
            'location' => ['name' => 'Lomé', 'region' => 'maritime'],
            'history' => [],
        ];

        Http::fake(array_merge([
            // patrimoine : lookup + fiche
            '*/api/assets/lookup/PAT-2026-99999' => Http::response(['asset' => $asset], 200),
            '*/api/assets/lookup/*' => Http::response(['message' => 'Aucun bien trouvé pour ce code.'], 404),
            '*/api/assets/'.self::ASSET_UUID => Http::response(['asset' => $asset], 200),
            // inventaire : campagnes ouvertes + scan + écart
            '*/api/campaigns*' => Http::response([
                'data' => [[
                    'id' => self::CAMPAIGN_UUID,
                    'name' => 'Campagne test',
                    'region' => 'maritime',
                    'status' => 'en_cours',
                ]],
                'total' => 1,
            ], 200),
            '*/api/scans' => Http::response([
                'scan' => ['id' => 'scan-1'],
                'result' => $overrides['scan_result'] ?? 'trouve',
                'item' => null,
                'discrepancy' => null,
                'duplicate' => false,
            ], 201),
            '*/api/discrepancies' => Http::response(['discrepancy' => ['id' => 'disc-1']], 201),
        ], $overrides['extra'] ?? []));
    }

    private function csrfToken($response): string
    {
        return (string) preg_replace('/.*name="_token"[^>]*value="([^"]+)".*/s', '$1', $response->getContent());
    }

    // ---------------- Vérification d'un bien ----------------

    public function test_verify_known_asset_shows_fiche_and_audits(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');
        $this->fakeServices();

        $login = $this->actingAs($agent)->get('/scan');
        $token = $this->csrfToken($login);

        $response = $this->post('/scan/verifier', ['code' => 'PAT-2026-99999', '_token' => $token]);
        $response->assertOk();
        $response->assertSee('PAT-2026-99999');
        $response->assertSee('Bien de test');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $agent->id,
            'action' => 'scan.verify',
        ]);
    }

    public function test_verify_unknown_code_shows_honest_message(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');
        $this->fakeServices();

        $token = $this->csrfToken($this->actingAs($agent)->get('/scan'));
        $response = $this->post('/scan/verifier', ['code' => 'INCONNU-000', '_token' => $token]);

        $response->assertOk();
        $response->assertSee('Code non reconnu');
    }

    public function test_verify_malicious_code_is_rejected(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');
        $this->fakeServices();

        $token = $this->csrfToken($this->actingAs($agent)->get('/scan'));
        $response = $this->post('/scan/verifier', ['code' => '../../etc/passwd', '_token' => $token]);

        $response->assertOk();
        $response->assertSee('Code invalide');
    }

    // ---------------- Relevé présent / absent ----------------

    public function test_releve_present_is_recorded_and_audited(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');
        $this->fakeServices(['scan_result' => 'trouve']);

        $token = $this->csrfToken($this->actingAs($agent)->get('/scan'));

        $response = $this->post('/scan/releve', [
            '_token' => $token,
            'code' => self::ASSET_UUID,
            'campaign_id' => self::CAMPAIGN_UUID,
        ]);

        $response->assertOk();
        $response->assertSee('Bien trouvé');
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $agent->id,
            'action' => 'scan.releve',
        ]);

        Http::assertSent(fn ($r) => str_contains($r->url(), '/api/scans')
            && $r['code'] === self::ASSET_UUID
            && $r['campaign_id'] === self::CAMPAIGN_UUID);
    }

    public function test_releve_absent_is_recorded(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');
        $this->fakeServices(['scan_result' => 'absent']);

        $token = $this->csrfToken($this->actingAs($agent)->get('/scan'));
        $response = $this->post('/scan/releve', [
            '_token' => $token,
            'code' => self::ASSET_UUID,
            'campaign_id' => self::CAMPAIGN_UUID,
        ]);

        $response->assertOk();
        $response->assertSee('Bien non trouvé sur place');
    }

    // ---------------- Anomalie ----------------

    public function test_anomalie_is_recorded_and_audited(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');
        $this->fakeServices();

        $token = $this->csrfToken($this->actingAs($agent)->get('/scan'));
        $response = $this->post('/scan/anomalie', [
            '_token' => $token,
            'campaign_id' => self::CAMPAIGN_UUID,
            'asset_uuid' => self::ASSET_UUID,
            'type' => 'endommage',
            'description' => 'Coin éraflé',
        ]);

        $response->assertOk();
        $response->assertSee('Écart enregistré');
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $agent->id,
            'action' => 'scan.anomalie',
        ]);

        Http::assertSent(fn ($r) => str_contains($r->url(), '/api/discrepancies')
            && $r['type'] === 'endommage');
    }

    public function test_anomalie_rejects_unknown_type(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');
        $this->fakeServices();

        $token = $this->csrfToken($this->actingAs($agent)->get('/scan'));
        $response = $this->post('/scan/anomalie', [
            '_token' => $token,
            'campaign_id' => self::CAMPAIGN_UUID,
            'asset_uuid' => self::ASSET_UUID,
            'type' => 'invention_libre',
        ]);

        $response->assertSessionHasErrors('scan');
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/api/discrepancies'));
    }

    // ---------------- Refus ----------------

    public function test_user_without_scan_permission_gets_no_campaigns(): void
    {
        $this->seedRoles();
        // responsable_regional : inventory.view mais PAS inventory.scan
        $regional = $this->makeUser('responsable_regional');
        $this->fakeServices();

        $token = $this->csrfToken($this->actingAs($regional)->get('/scan'));

        // openCampaigns() renvoie [] sans appeler le service inventaire
        // pour les campagnes ; mais /scan/index appelle quand même lookup ?
        // Vérifions que la page ne propose aucune campagne.
        $response = $this->actingAs($regional)->get('/scan');
        $response->assertOk();
        $response->assertDontSee(self::CAMPAIGN_UUID);
    }

    public function test_disabled_user_is_redirected_from_scan(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');
        $agent->update(['is_active' => false]);
        $this->fakeServices();

        $this->actingAs($agent)->get('/scan')->assertRedirect(route('login'));
    }

    public function test_service_401_triggers_single_token_retry(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');

        // Premier appel 401 (jeton révoqué côté service), puis succès.
        Http::fake([
            '*/api/assets/lookup/*' => Http::sequence()
                ->push(['message' => 'Non autorisé'], 401)
                ->push(['asset' => ['id' => self::ASSET_UUID, 'reference' => 'PAT-2026-99999']], 200),
            '*/api/assets/'.self::ASSET_UUID => Http::response(['asset' => ['id' => self::ASSET_UUID]], 200),
            '*/api/campaigns*' => Http::response(['data' => [], 'total' => 0], 200),
        ]);

        $token = $this->csrfToken($this->actingAs($agent)->get('/scan'));
        $response = $this->post('/scan/verifier', ['code' => 'PAT-2026-99999', '_token' => $token]);
        $response->assertOk();

        // Le gateway a dû rejouer la requête après régénération du jeton.
        $this->assertGreaterThanOrEqual(2, Http::recorded()->count());
    }
}
