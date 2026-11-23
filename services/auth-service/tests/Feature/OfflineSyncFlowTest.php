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
 * P2 — écritures hors ligne : proxy /scan/sync, anomalies par code brut,
 * client_ref idempotent, réponses JSON pour l'outbox navigateur.
 *
 * SQLite :memory: pour auth ; services aval simulés par Http::fake.
 * Aucune base de travail touchée.
 */
class OfflineSyncFlowTest extends TestCase
{
    use RefreshDatabase;

    private const ASSET_UUID = '11111111-2222-3333-4444-555555555555';
    private const CAMPAIGN_UUID = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';
    private const CAMPAIGN_UUID_2 = 'bbbbbbbb-cccc-dddd-eeee-ffffffffffff';
    private const CLIENT_REF = '99999999-8888-7777-6666-555555555555';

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

    private function fakeSync(array $syncResponse): void
    {
        Http::fake([
            '*/api/scans/sync' => Http::response($syncResponse, 200),
            '*/api/discrepancies' => Http::response(['discrepancy' => ['id' => 'disc-1']], 201),
            '*/api/assets/lookup/*' => Http::response([
                'asset' => ['id' => self::ASSET_UUID, 'reference' => 'PAT-2026-99999', 'name' => 'Bien test'],
            ], 200),
            '*/api/assets/'.self::ASSET_UUID => Http::response(['asset' => ['id' => self::ASSET_UUID]], 200),
        ]);
    }

    private function scanDetail(string $ref, string $result = 'trouve', bool $dup = false): array
    {
        return ['client_ref' => $ref, 'scan_id' => 's-1', 'result' => $result, 'duplicate' => $dup];
    }

    // ---------------- /scan/sync : proxy batch ----------------

    public function test_sync_proxies_scans_and_maps_results(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');
        $this->fakeSync([
            'message' => 'Synchronisation terminée.',
            'processed' => 1,
            'duplicates' => 1,
            'errors' => 0,
            'details' => [
                $this->scanDetail(self::CLIENT_REF, 'trouve'),
                $this->scanDetail('88888888-7777-6666-5555-444444444444', 'inconnu', true),
            ],
            'failures' => [],
        ]);

        $response = $this->actingAs($agent)->postJson('/scan/sync', [
            'scans' => [
                [
                    'client_ref' => self::CLIENT_REF,
                    'campaign_id' => self::CAMPAIGN_UUID,
                    'code' => 'PAT-2026-99999',
                    'scanned_at' => now()->subMinutes(30)->toIso8601String(),
                    'source' => 'offline',
                ],
                [
                    'client_ref' => '88888888-7777-6666-5555-444444444444',
                    'campaign_id' => self::CAMPAIGN_UUID,
                    'code' => 'INCONNU',
                    'scanned_at' => now()->subMinutes(20)->toIso8601String(),
                    'source' => 'offline',
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('processed', 1)
            ->assertJsonPath('duplicates', 1)
            ->assertJsonPath('failed', 0)
            ->assertJsonPath('results.'.self::CLIENT_REF.'.status', 'ok')
            ->assertJsonPath('results.'.self::CLIENT_REF.'.result', 'trouve')
            ->assertJsonPath('results.88888888-7777-6666-5555-444444444444.duplicate', true);

        // Payload relayé au service : client_ref + scanned_at + source conservés.
        Http::assertSent(fn ($r) => str_contains($r->url(), '/api/scans/sync')
            && $r['campaign_id'] === self::CAMPAIGN_UUID
            && count($r['scans']) === 2
            && $r['scans'][0]['client_ref'] === self::CLIENT_REF
            && $r['scans'][0]['scanned_at'] !== null
            && $r['scans'][0]['source'] === 'offline');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $agent->id,
            'action' => 'scan.sync',
        ]);
    }

    public function test_sync_groups_scans_by_campaign(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');
        $this->fakeSync([
            'processed' => 1, 'duplicates' => 0, 'errors' => 0,
            'details' => [$this->scanDetail(self::CLIENT_REF)],
            'failures' => [],
        ]);

        $this->actingAs($agent)->postJson('/scan/sync', [
            'scans' => [
                ['client_ref' => self::CLIENT_REF, 'campaign_id' => self::CAMPAIGN_UUID, 'code' => 'A'],
                ['client_ref' => '77777777-6666-5555-4444-333333333333', 'campaign_id' => self::CAMPAIGN_UUID_2, 'code' => 'B'],
            ],
        ])->assertOk();

        // Un appel /api/scans/sync par campagne.
        $calls = Http::recorded(fn ($r) => str_contains($r->url(), '/api/scans/sync'));
        $this->assertCount(2, $calls);
        $campaigns = collect($calls)->map(fn ($c) => $c[0]['campaign_id'])->sort()->values()->all();
        $this->assertEquals([self::CAMPAIGN_UUID, self::CAMPAIGN_UUID_2], $campaigns);
    }

    public function test_sync_relays_per_scan_failures(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');
        $this->fakeSync([
            'processed' => 0, 'duplicates' => 0, 'errors' => 1,
            'details' => [],
            'failures' => [[
                'index' => 0, 'client_ref' => self::CLIENT_REF,
                'error' => 'La campagne n\'est pas en cours : scans impossibles.',
            ]],
        ]);

        $this->actingAs($agent)->postJson('/scan/sync', [
            'scans' => [
                ['client_ref' => self::CLIENT_REF, 'campaign_id' => self::CAMPAIGN_UUID, 'code' => 'A'],
            ],
        ])->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('failed', 1)
            ->assertJsonPath('results.'.self::CLIENT_REF.'.status', 'error');
    }

    public function test_sync_whole_campaign_failure_marks_all_scans(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');
        Http::fake([
            '*/api/scans/sync' => Http::response(['message' => 'Service indisponible.'], 503),
        ]);

        $this->actingAs($agent)->postJson('/scan/sync', [
            'scans' => [
                ['client_ref' => self::CLIENT_REF, 'campaign_id' => self::CAMPAIGN_UUID, 'code' => 'A'],
            ],
        ])->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('failed', 1)
            ->assertJsonPath('results.'.self::CLIENT_REF.'.status', 'error');
    }

    public function test_sync_requires_inventory_scan_permission(): void
    {
        $this->seedRoles();
        // responsable_regional : inventory.view mais pas inventory.scan.
        $regional = $this->makeUser('responsable_regional');
        $this->fakeSync(['processed' => 0, 'duplicates' => 0, 'errors' => 0, 'details' => [], 'failures' => []]);

        $this->actingAs($regional)->postJson('/scan/sync', [
            'scans' => [
                ['client_ref' => self::CLIENT_REF, 'campaign_id' => self::CAMPAIGN_UUID, 'code' => 'A'],
            ],
        ])->assertForbidden();
    }

    public function test_sync_requires_client_ref_and_valid_payload(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');
        $this->fakeSync(['processed' => 0, 'duplicates' => 0, 'errors' => 0, 'details' => [], 'failures' => []]);

        $this->actingAs($agent)->postJson('/scan/sync', [
            'scans' => [
                ['campaign_id' => self::CAMPAIGN_UUID, 'code' => 'A'], // client_ref absent
            ],
        ])->assertStatus(422);

        $this->actingAs($agent)->postJson('/scan/sync', [
            'scans' => [
                ['client_ref' => 'pas-un-uuid', 'campaign_id' => self::CAMPAIGN_UUID, 'code' => 'A'],
            ],
        ])->assertStatus(422);
    }

    // ---------------- Anomalie par code brut ----------------

    public function test_anomalie_by_raw_code_resolves_server_side(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');
        $this->fakeSync([]);

        $response = $this->actingAs($agent)->postJson('/scan/anomalie', [
            'campaign_id' => self::CAMPAIGN_UUID,
            'code' => 'PAT-2026-99999',
            'client_ref' => self::CLIENT_REF,
            'type' => 'endommage',
            'description' => 'Coin éraflé',
        ]);

        $response->assertOk()->assertJsonPath('ok', true);

        // Le code a été résolu côté serveur : asset_uuid transmis au service.
        Http::assertSent(fn ($r) => str_contains($r->url(), '/api/discrepancies')
            && $r['asset_uuid'] === self::ASSET_UUID
            && $r['client_ref'] === self::CLIENT_REF
            && $r['type'] === 'endommage');
    }

    public function test_anomalie_unresolved_code_is_still_recorded(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');
        Http::fake([
            '*/api/discrepancies' => Http::response(['discrepancy' => ['id' => 'disc-1']], 201),
            '*/api/assets/lookup/*' => Http::response(['message' => 'Not found'], 404),
        ]);

        $this->actingAs($agent)->postJson('/scan/anomalie', [
            'campaign_id' => self::CAMPAIGN_UUID,
            'code' => 'CODE-INCONNU-42',
            'type' => 'localisation_douteuse',
        ])->assertOk()->assertJsonPath('ok', true);

        // Écart enregistré sans bien rattaché, code tracé dans la description.
        Http::assertSent(fn ($r) => str_contains($r->url(), '/api/discrepancies')
            && ! isset($r['asset_uuid'])
            && str_contains($r['description'] ?? '', 'CODE-INCONNU-42'));
    }

    public function test_anomalie_rejects_invalid_type_in_json(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');

        $this->actingAs($agent)->postJson('/scan/anomalie', [
            'campaign_id' => self::CAMPAIGN_UUID,
            'code' => 'PAT-2026-99999',
            'type' => 'type_invente',
        ])->assertStatus(422)->assertJsonPath('ok', false);
    }

    // ---------------- Relevé unitaire JSON ----------------

    public function test_releve_json_forwards_client_ref_and_scanned_at(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');
        Http::fake([
            '*/api/scans' => Http::response([
                'scan' => ['id' => 's-1'], 'result' => 'trouve',
                'item' => null, 'discrepancy' => null, 'duplicate' => false,
            ], 201),
        ]);

        $scannedAt = now()->subMinutes(15)->toIso8601String();
        $this->actingAs($agent)->postJson('/scan/releve', [
            'code' => 'PAT-2026-99999',
            'campaign_id' => self::CAMPAIGN_UUID,
            'client_ref' => self::CLIENT_REF,
            'scanned_at' => $scannedAt,
        ])->assertOk()->assertJsonPath('ok', true);

        Http::assertSent(fn ($r) => str_contains($r->url(), '/api/scans')
            && ! str_contains($r->url(), '/sync')
            && $r['client_ref'] === self::CLIENT_REF
            && $r['scanned_at'] === $scannedAt);
    }

    public function test_releve_json_rejects_bad_client_ref(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');

        $this->actingAs($agent)->postJson('/scan/releve', [
            'code' => 'PAT-2026-99999',
            'campaign_id' => self::CAMPAIGN_UUID,
            'client_ref' => 'pas-un-uuid',
        ])->assertStatus(422)->assertJsonPath('ok', false);
    }
}
