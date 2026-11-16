<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Location;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AssetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class]);
    }

    /**
     * Simule une réponse valide de l'auth-service (/api/auth/me).
     */
    private function fakeAuthService(array $permissions = ['assets.view', 'assets.create', 'assets.update', 'assets.delete'], array $roles = ['gestionnaire_patrimonial']): void
    {
        Http::fake([
            '*/api/auth/me' => Http::response([
                'user' => [
                    'id' => 'uuid-user-1',
                    'first_name' => 'Kossi',
                    'last_name' => 'Test',
                    'email' => 'gest@test.tg',
                    'region' => 'maritime',
                    'roles' => collect($roles)->map(fn ($r) => ['id' => 'r1', 'name' => $r, 'label' => $r])->all(),
                    'permissions' => collect($permissions)->map(fn ($p) => ['id' => 'p1', 'name' => $p, 'label' => $p])->all(),
                ],
            ], 200),
        ]);
    }

    private function headers(): array
    {
        return ['Authorization' => 'Bearer fake-token', 'Accept' => 'application/json'];
    }

    public function test_create_asset_generates_reference_and_qr(): void
    {
        $this->fakeAuthService();
        $category = Category::first();
        $location = Location::where('name', 'Lomé')->first();

        $response = $this->postJson('/api/assets', [
            'name' => 'Ordinateur portable Dell',
            'type' => 'meuble',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'serial_number' => 'DL-12345',
            'acquisition_value' => 650000,
        ], $this->headers());

        $response->assertCreated()
            ->assertJsonPath('asset.name', 'Ordinateur portable Dell');

        $asset = Asset::first();

        // Référence unique automatique
        $this->assertMatchesRegularExpression('/^PAT-\d{4}-\d{5}$/', $asset->reference);

        // QR code généré (payload interne)
        $this->assertNotNull($asset->qr_code);
        $this->assertStringContainsString('togopatrim://asset/', $asset->qr_code);

        // Historique de création enregistré
        $this->assertDatabaseHas('asset_histories', [
            'asset_id' => $asset->id,
            'event_type' => 'creation',
        ]);
    }

    public function test_list_assets_with_filters(): void
    {
        $this->fakeAuthService(['assets.view'], ['auditeur']);
        Asset::create([
            'reference' => 'PAT-2026-00001', 'name' => 'Véhicule test', 'type' => 'meuble',
            'status' => 'actif', 'qr_code' => 'togopatrim://asset/x',
        ]);

        $this->getJson('/api/assets?status=actif&type=meuble', $this->headers())
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_lookup_by_qr_code(): void
    {
        $this->fakeAuthService(['assets.view'], ['agent_inventaire']);
        $asset = Asset::create([
            'reference' => 'PAT-2026-00002', 'name' => 'Chaise', 'type' => 'meuble',
            'status' => 'actif', 'qr_code' => 'togopatrim://asset/abc123',
        ]);

        $this->getJson('/api/assets/lookup/togopatrim://asset/abc123', $this->headers())
            ->assertOk()
            ->assertJsonPath('asset.reference', 'PAT-2026-00002');
    }

    public function test_qrcode_endpoint_returns_svg(): void
    {
        $this->fakeAuthService(['assets.view'], ['gestionnaire_patrimonial']);
        $asset = Asset::create([
            'reference' => 'PAT-2026-00003', 'name' => 'Table', 'type' => 'meuble',
            'status' => 'actif', 'qr_code' => 'togopatrim://asset/qr1',
        ]);

        $response = $this->get("/api/assets/{$asset->id}/qrcode", $this->headers());

        $response->assertOk();
        $this->assertStringContainsString('svg', $response->headers->get('Content-Type'));
    }

    public function test_assign_and_transfer_are_tracked_in_history(): void
    {
        $this->fakeAuthService(['assets.view', 'assets.update', 'movements.create'], ['gestionnaire_patrimonial']);
        $asset = Asset::create([
            'reference' => 'PAT-2026-00004', 'name' => 'Imprimante', 'type' => 'meuble',
            'status' => 'actif', 'qr_code' => 'togopatrim://asset/t1',
        ]);
        $location = Location::where('name', 'Sokodé')->first();

        $this->postJson("/api/assets/{$asset->id}/assign", [
            'assigned_service' => 'Service Informatique',
            'responsible_name' => 'Agent Test',
        ], $this->headers())->assertOk();

        $this->postJson("/api/assets/{$asset->id}/transfer", [
            'location_id' => $location->id,
            'reason' => 'Mutation régionale',
        ], $this->headers())->assertOk();

        $this->assertDatabaseHas('asset_histories', ['asset_id' => $asset->id, 'event_type' => 'affectation']);
        $this->assertDatabaseHas('asset_histories', ['asset_id' => $asset->id, 'event_type' => 'transfert']);
        $this->assertEquals($location->id, $asset->fresh()->location_id);
    }

    public function test_forbidden_without_permission(): void
    {
        // Agent d'inventaire : peut voir mais pas créer
        $this->fakeAuthService(['assets.view'], ['agent_inventaire']);

        $this->postJson('/api/assets', [
            'name' => 'Test', 'type' => 'meuble',
        ], $this->headers())->assertForbidden();
    }

    public function test_unauthenticated_returns_401(): void
    {
        Http::fake();
        $this->getJson('/api/assets')->assertUnauthorized();
    }
}
