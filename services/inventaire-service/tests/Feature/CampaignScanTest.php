<?php

namespace Tests\Feature;

use App\Models\InventoryCampaign;
use App\Models\InventoryDiscrepancy;
use App\Models\InventoryItem;
use App\Models\InventoryScan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CampaignScanTest extends TestCase
{
    use RefreshDatabase;

    private const ASSET_UUID = '11111111-2222-3333-4444-555555555555';
    private const ASSET_UUID_2 = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';

    /**
     * Simule l'auth-service (/auth/me) et le patrimoine-service
     * (/assets/{uuid} et /assets/lookup/{code}).
     */
    private function fakeServices(array $permissions = [
        'inventory.view', 'inventory.manage', 'inventory.scan', 'inventory.validate',
    ], array $roles = ['admin']): void
    {
        Http::fake([
            '*/api/auth/me' => Http::response([
                'user' => [
                    'id' => 'uuid-admin',
                    'first_name' => 'Admin',
                    'last_name' => 'Test',
                    'email' => 'admin@test.tg',
                    'region' => 'maritime',
                    'roles' => array_map(fn ($r) => ['id' => 'r', 'name' => $r, 'label' => $r], $roles),
                    'permissions' => array_map(fn ($p) => ['id' => 'p', 'name' => $p, 'label' => $p], $permissions),
                ],
            ], 200),
            '*/api/assets/lookup/*' => Http::response([
                'asset' => [
                    'id' => self::ASSET_UUID,
                    'reference' => 'PAT-2026-00001',
                    'name' => 'Ordinateur portable',
                    'status' => 'actif',
                    'assigned_service' => 'Direction',
                    'location' => ['name' => 'Lomé', 'region' => 'maritime'],
                ],
            ], 200),
            '*/api/assets/'.self::ASSET_UUID => Http::response([
                'asset' => [
                    'id' => self::ASSET_UUID,
                    'reference' => 'PAT-2026-00001',
                    'name' => 'Ordinateur portable',
                    'status' => 'actif',
                    'assigned_service' => 'Direction',
                ],
            ], 200),
            '*/api/assets/'.self::ASSET_UUID_2 => Http::response([
                'asset' => [
                    'id' => self::ASSET_UUID_2,
                    'reference' => 'PAT-2026-00002',
                    'name' => 'Véhicule pickup',
                    'status' => 'actif',
                    'assigned_service' => 'Logistique',
                ],
            ], 200),
        ]);
    }

    private function headers(): array
    {
        return ['Authorization' => 'Bearer fake-token', 'Accept' => 'application/json'];
    }

    private function createCampaign(array $overrides = []): InventoryCampaign
    {
        return InventoryCampaign::create([
            'name' => 'Inventaire annuel 2026',
            'region' => 'maritime',
            'status' => InventoryCampaign::STATUS_BROUILLON,
            'created_by_name' => 'Admin Test',
            ...$overrides,
        ]);
    }

    // ---------------- Cycle de vie ----------------

    public function test_campaign_lifecycle(): void
    {
        $this->fakeServices();
        $campaign = $this->createCampaign();

        // Démarrage
        $this->postJson("/api/campaigns/{$campaign->id}/start", [], $this->headers())
            ->assertOk()
            ->assertJsonPath('campaign.status', 'en_cours');

        // Clôture : génère les écarts « manquant »
        $item = InventoryItem::create([
            'campaign_id' => $campaign->id,
            'asset_uuid' => self::ASSET_UUID,
            'asset_reference' => 'PAT-2026-00001',
            'asset_name' => 'Ordinateur portable',
            'status' => InventoryItem::STATUS_EN_ATTENTE,
        ]);

        $this->postJson("/api/campaigns/{$campaign->id}/close", [], $this->headers())
            ->assertOk();

        $this->assertDatabaseHas('inventory_discrepancies', [
            'campaign_id' => $campaign->id,
            'type' => 'manquant',
            'asset_uuid' => self::ASSET_UUID,
        ]);
        $this->assertEquals('absent', $item->fresh()->status);
        $this->assertEquals('terminee', $campaign->fresh()->status);

        // Validation
        $this->postJson("/api/campaigns/{$campaign->id}/validate", [], $this->headers())
            ->assertOk()
            ->assertJsonPath('campaign.status', 'cloturee');
    }

    // ---------------- Scan live ----------------

    public function test_scan_marks_item_present(): void
    {
        $this->fakeServices();
        $campaign = $this->createCampaign(['status' => InventoryCampaign::STATUS_EN_COURS]);

        InventoryItem::create([
            'campaign_id' => $campaign->id,
            'asset_uuid' => self::ASSET_UUID,
            'asset_reference' => 'PAT-2026-00001',
            'asset_name' => 'Ordinateur portable',
            'status' => InventoryItem::STATUS_EN_ATTENTE,
        ]);

        $response = $this->postJson('/api/scans', [
            'campaign_id' => $campaign->id,
            'code' => 'togopatrim://asset/'.self::ASSET_UUID,
            'latitude' => 6.1256,
            'longitude' => 1.2254,
        ], $this->headers());

        $response->assertCreated()->assertJsonPath('result', 'trouve');

        $this->assertDatabaseHas('inventory_items', [
            'campaign_id' => $campaign->id,
            'asset_uuid' => self::ASSET_UUID,
            'status' => 'present',
        ]);
        $this->assertDatabaseHas('inventory_scans', [
            'campaign_id' => $campaign->id,
            'result' => 'trouve',
            'source' => 'live',
        ]);
    }

    public function test_scan_unknown_asset_creates_inconnu(): void
    {
        Http::fake([
            '*/api/auth/me' => Http::response([
                'user' => [
                    'id' => 'u', 'first_name' => 'A', 'last_name' => 'B',
                    'email' => 'a@b.tg', 'region' => null,
                    'roles' => [['id' => 'r', 'name' => 'agent_inventaire', 'label' => 'Agent']],
                    'permissions' => [
                        ['id' => 'p', 'name' => 'inventory.view', 'label' => 'v'],
                        ['id' => 'p', 'name' => 'inventory.scan', 'label' => 's'],
                    ],
                ],
            ], 200),
            '*/api/assets/lookup/*' => Http::response(['message' => 'Not found'], 404),
        ]);

        $campaign = $this->createCampaign(['status' => InventoryCampaign::STATUS_EN_COURS]);

        $response = $this->postJson('/api/scans', [
            'campaign_id' => $campaign->id,
            'code' => 'CODE-INCONNU-123',
        ], $this->headers());

        $response->assertCreated()->assertJsonPath('result', 'inconnu');
        $this->assertDatabaseHas('inventory_scans', ['result' => 'inconnu']);
    }

    public function test_scan_asset_not_in_campaign_creates_hors_campagne_discrepancy(): void
    {
        $this->fakeServices();
        $campaign = $this->createCampaign(['status' => InventoryCampaign::STATUS_EN_COURS]);

        // Asset 2 n'est PAS dans la campagne
        $response = $this->postJson('/api/scans', [
            'campaign_id' => $campaign->id,
            'code' => self::ASSET_UUID_2,
        ], $this->headers());

        $response->assertCreated()->assertJsonPath('result', 'trouve');

        $this->assertDatabaseHas('inventory_discrepancies', [
            'campaign_id' => $campaign->id,
            'type' => 'hors_campagne',
            'asset_uuid' => self::ASSET_UUID_2,
        ]);
    }

    // ---------------- Scan hors ligne (sync) ----------------

    public function test_offline_sync_is_idempotent(): void
    {
        $this->fakeServices();
        $campaign = $this->createCampaign(['status' => InventoryCampaign::STATUS_EN_COURS]);

        InventoryItem::create([
            'campaign_id' => $campaign->id,
            'asset_uuid' => self::ASSET_UUID,
            'asset_reference' => 'PAT-2026-00001',
            'asset_name' => 'Ordinateur portable',
            'status' => InventoryItem::STATUS_EN_ATTENTE,
        ]);

        $payload = [
            'campaign_id' => $campaign->id,
            'scans' => [
                [
                    'client_ref' => '11111111-aaaa-bbbb-cccc-dddddddddddd',
                    'code' => self::ASSET_UUID,
                    'scanned_at' => now()->toIso8601String(),
                    'device_id' => 'android-001',
                ],
            ],
        ];

        // Premier sync : traité
        $this->postJson('/api/scans/sync', $payload, $this->headers())
            ->assertOk()
            ->assertJsonPath('processed', 1)
            ->assertJsonPath('duplicates', 0);

        // Rejoué (retry réseau) : ignoré
        $this->postJson('/api/scans/sync', $payload, $this->headers())
            ->assertOk()
            ->assertJsonPath('processed', 1)
            ->assertJsonPath('duplicates', 1);

        $this->assertEquals(1, InventoryScan::where('source', 'offline')->count());
    }

    // ---------------- Horodatage terrain ----------------

    public function test_scan_with_future_scanned_at_is_rejected(): void
    {
        $this->fakeServices();
        $campaign = $this->createCampaign(['status' => InventoryCampaign::STATUS_EN_COURS]);

        $this->postJson('/api/scans', [
            'campaign_id' => $campaign->id,
            'code' => self::ASSET_UUID,
            'scanned_at' => now()->addDay()->toIso8601String(),
        ], $this->headers())->assertStatus(422);

        $this->assertEquals(0, InventoryScan::count());
    }

    public function test_scan_before_campaign_opening_is_rejected(): void
    {
        $this->fakeServices();
        $campaign = $this->createCampaign(['status' => InventoryCampaign::STATUS_EN_COURS]);

        $this->postJson('/api/scans', [
            'campaign_id' => $campaign->id,
            'code' => self::ASSET_UUID,
            'scanned_at' => $campaign->created_at->subDay()->toIso8601String(),
        ], $this->headers())->assertStatus(422);

        $this->assertEquals(0, InventoryScan::count());
    }

    public function test_offline_sync_future_scanned_at_lands_in_failures(): void
    {
        $this->fakeServices();
        $campaign = $this->createCampaign(['status' => InventoryCampaign::STATUS_EN_COURS]);

        $this->postJson('/api/scans/sync', [
            'campaign_id' => $campaign->id,
            'scans' => [[
                'client_ref' => '22222222-aaaa-bbbb-cccc-dddddddddddd',
                'code' => self::ASSET_UUID,
                'scanned_at' => now()->addDay()->toIso8601String(),
            ]],
        ], $this->headers())
            ->assertOk()
            ->assertJsonPath('processed', 0)
            ->assertJsonPath('errors', 1);

        $this->assertEquals(0, InventoryScan::count());
    }

    // ---------------- Écarts ----------------

    public function test_discrepancy_client_ref_is_idempotent(): void
    {
        $this->fakeServices();
        $campaign = $this->createCampaign(['status' => InventoryCampaign::STATUS_EN_COURS]);
        $ref = '33333333-aaaa-bbbb-cccc-dddddddddddd';

        $payload = [
            'campaign_id' => $campaign->id,
            'client_ref' => $ref,
            'asset_uuid' => self::ASSET_UUID,
            'type' => 'endommage',
            'description' => 'Écran fissuré.',
        ];

        $this->postJson('/api/discrepancies', $payload, $this->headers())
            ->assertCreated()
            ->assertJsonPath('duplicate', false);

        // Rejeu : même client_ref → doublon, pas de seconde ligne.
        $this->postJson('/api/discrepancies', $payload, $this->headers())
            ->assertOk()
            ->assertJsonPath('duplicate', true);

        $this->assertEquals(1, InventoryDiscrepancy::where('client_ref', $ref)->count());
    }

    public function test_single_scan_client_ref_is_idempotent(): void
    {
        $this->fakeServices();
        $campaign = $this->createCampaign(['status' => InventoryCampaign::STATUS_EN_COURS]);
        $ref = '44444444-aaaa-bbbb-cccc-dddddddddddd';

        $payload = [
            'campaign_id' => $campaign->id,
            'client_ref' => $ref,
            'code' => self::ASSET_UUID,
        ];

        $this->postJson('/api/scans', $payload, $this->headers())->assertCreated();
        $this->postJson('/api/scans', $payload, $this->headers())
            ->assertOk()
            ->assertJsonPath('duplicate', true);

        $this->assertEquals(1, InventoryScan::where('client_ref', $ref)->count());
    }

    public function test_discrepancy_report_and_resolve(): void
    {
        $this->fakeServices();
        $campaign = $this->createCampaign(['status' => InventoryCampaign::STATUS_EN_COURS]);

        $response = $this->postJson('/api/discrepancies', [
            'campaign_id' => $campaign->id,
            'asset_uuid' => self::ASSET_UUID,
            'type' => 'endommage',
            'description' => 'Écran fissuré constaté sur place.',
        ], $this->headers());

        $response->assertCreated();
        $id = $response->json('discrepancy.id');

        // Mise en cours (view suffit)
        $this->patchJson("/api/discrepancies/{$id}/status", [
            'status' => 'en_cours',
        ], $this->headers())->assertOk();

        // Résolution (manage requis — admin l'a)
        $this->patchJson("/api/discrepancies/{$id}/status", [
            'status' => 'resolu',
            'resolution_notes' => 'Réparé et remis en service.',
        ], $this->headers())->assertOk();

        $this->assertDatabaseHas('inventory_discrepancies', [
            'id' => $id,
            'status' => 'resolu',
        ]);
    }

    public function test_invalid_discrepancy_type_rejected(): void
    {
        $this->fakeServices();
        $campaign = $this->createCampaign(['status' => InventoryCampaign::STATUS_EN_COURS]);

        $this->postJson('/api/discrepancies', [
            'campaign_id' => $campaign->id,
            'type' => 'type_inexistant',
        ], $this->headers())->assertStatus(422);
    }

    // ---------------- Permissions ----------------

    public function test_agent_can_scan_but_not_manage_campaign(): void
    {
        $this->fakeServices(
            permissions: ['inventory.view', 'inventory.scan'],
            roles: ['agent_inventaire']
        );

        $campaign = $this->createCampaign();

        // Consultation OK
        $this->getJson("/api/campaigns/{$campaign->id}", $this->headers())->assertOk();

        // Création de campagne refusée
        $this->postJson('/api/campaigns', ['name' => 'X'], $this->headers())->assertForbidden();

        // Scan refusé : campagne pas en cours (policy scan → 403)
        $this->postJson('/api/scans', [
            'campaign_id' => $campaign->id,
            'code' => 'TEST',
        ], $this->headers())->assertForbidden();
    }

    public function test_no_token_returns_401(): void
    {
        $this->getJson('/api/campaigns')->assertUnauthorized();
    }

    public function test_scan_blocked_when_campaign_not_open(): void
    {
        $this->fakeServices();
        $campaign = $this->createCampaign(); // brouillon

        $this->postJson('/api/scans', [
            'campaign_id' => $campaign->id,
            'code' => 'TEST',
        ], $this->headers())->assertForbidden();
    }
}
