<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetAlert;
use App\Services\AssetAlertService;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class]);

        Http::fake([
            '*/api/auth/me' => Http::response([
                'user' => [
                    'id' => 'uuid-admin',
                    'first_name' => 'Admin',
                    'last_name' => 'Test',
                    'email' => 'admin@test.tg',
                    'roles' => [['id' => 'r', 'name' => 'admin', 'label' => 'Admin']],
                    'permissions' => [
                        ['id' => 'p1', 'name' => 'assets.view', 'label' => ''],
                        ['id' => 'p2', 'name' => 'assets.update', 'label' => ''],
                        ['id' => 'p3', 'name' => 'assets.create', 'label' => ''],
                    ],
                ],
            ], 200),
        ]);
    }

    private function headers(): array
    {
        return ['Authorization' => 'Bearer fake-token', 'Accept' => 'application/json'];
    }

    public function test_scan_detects_non_localized_and_faulty_assets(): void
    {
        // Bien en panne : déclenche l'alerte pannes_frequentes
        Asset::create([
            'reference' => 'PAT-2026-00010', 'name' => 'Groupe électrogène', 'type' => 'meuble',
            'status' => 'en_panne', 'qr_code' => 'togopatrim://asset/a1',
        ]);

        // Bien actif problématique : pas de localisation, jamais inventorié,
        // pas de responsable, pas de document
        Asset::create([
            'reference' => 'PAT-2026-00014', 'name' => 'Climatiseur', 'type' => 'meuble',
            'status' => 'actif', 'qr_code' => 'togopatrim://asset/a5',
        ]);

        // Bien sain : tout est en ordre
        Asset::create([
            'reference' => 'PAT-2026-00011', 'name' => 'Bureau', 'type' => 'meuble',
            'status' => 'actif', 'qr_code' => 'togopatrim://asset/a2',
            'responsible_user_uuid' => 'uuid-resp', 'responsible_name' => 'Agent',
            'location_id' => \App\Models\Location::first()->id,
            'last_inventory_at' => now()->subMonth(),
        ]);
        // Ajoute un document au bien sain pour éviter l'alerte sans_document
        \App\Models\AssetDocument::create([
            'asset_id' => Asset::where('reference', 'PAT-2026-00011')->first()->id,
            'type' => 'facture', 'file_path' => 'test.pdf', 'original_name' => 'facture.pdf',
        ]);

        $service = new AssetAlertService();
        $result = $service->scan();

        $this->assertGreaterThan(0, $result['created']);

        $alertTypes = AssetAlert::where('is_resolved', false)->pluck('type')->unique()->all();

        $this->assertContains(AssetAlert::TYPE_NON_LOCALISE, $alertTypes);
        $this->assertContains(AssetAlert::TYPE_INVENTAIRE_RETARD, $alertTypes);
        $this->assertContains(AssetAlert::TYPE_PANNES_FREQUENTES, $alertTypes);
        $this->assertContains(AssetAlert::TYPE_SANS_RESPONSABLE, $alertTypes);
        $this->assertContains(AssetAlert::TYPE_SANS_DOCUMENT, $alertTypes);
    }

    public function test_alert_api_scan_and_resolve(): void
    {
        Asset::create([
            'reference' => 'PAT-2026-00012', 'name' => 'Projecteur', 'type' => 'meuble',
            'status' => 'actif', 'qr_code' => 'togopatrim://asset/a3',
        ]);

        $this->postJson('/api/alerts/scan', [], $this->headers())->assertOk();

        $alert = AssetAlert::first();
        $this->assertNotNull($alert);

        $this->postJson("/api/alerts/{$alert->id}/resolve", [], $this->headers())
            ->assertOk();

        $this->assertTrue($alert->fresh()->is_resolved);
    }

    public function test_alert_stats_endpoint(): void
    {
        Asset::create([
            'reference' => 'PAT-2026-00013', 'name' => 'Imprimante', 'type' => 'meuble',
            'status' => 'actif', 'qr_code' => 'togopatrim://asset/a4',
        ]);
        (new AssetAlertService())->scan();

        $this->getJson('/api/alerts/stats', $this->headers())
            ->assertOk()
            ->assertJsonStructure(['by_type', 'by_severity', 'total_unresolved']);
    }
}
