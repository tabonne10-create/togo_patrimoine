<?php

namespace Tests\Feature;

use App\Models\Movement;
use App\Models\MovementType;
use App\Models\Repair;
use App\Models\WriteOff;
use Database\Seeders\MovementTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MovementTest extends TestCase
{
    use RefreshDatabase;

    private const ASSET_UUID = '11111111-2222-3333-4444-555555555555';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MovementTypeSeeder::class);
    }

    /**
     * Simule l'auth-service (/auth/me) et le patrimoine-service (/assets/{uuid}).
     */
    private function fakeServices(array $permissions = ['movements.view', 'movements.create', 'movements.validate'], array $roles = ['gestionnaire_patrimonial'], string $assetStatus = 'actif'): void
    {
        Http::fake([
            '*/api/auth/me' => Http::response([
                'user' => [
                    'id' => 'uuid-user-1',
                    'first_name' => 'Kossi',
                    'last_name' => 'Test',
                    'email' => 'gest@test.tg',
                    'region' => 'maritime',
                    'roles' => array_map(fn ($r) => ['id' => 'r', 'name' => $r, 'label' => $r], $roles),
                    'permissions' => array_map(fn ($p) => ['id' => 'p', 'name' => $p, 'label' => $p], $permissions),
                ],
            ], 200),
            '*/api/assets/'.self::ASSET_UUID => Http::response([
                'asset' => [
                    'id' => self::ASSET_UUID,
                    'reference' => 'PAT-2026-00001',
                    'name' => 'Véhicule test',
                    'status' => $assetStatus,
                    'assigned_service' => 'Service A',
                    'location' => ['id' => 'l1', 'name' => 'Lomé', 'region' => 'maritime'],
                ],
            ], 200),
        ]);
    }

    private function headers(): array
    {
        return ['Authorization' => 'Bearer fake-token', 'Accept' => 'application/json'];
    }

    public function test_create_assignment_requires_motif(): void
    {
        $this->fakeServices();

        $this->postJson('/api/assignments', [
            'asset_uuid' => self::ASSET_UUID,
            'to_service' => 'Service B',
        ], $this->headers())->assertStatus(422);
    }

    public function test_assignment_flow_create_validate_confirm(): void
    {
        $this->fakeServices();

        // Création : en attente
        $response = $this->postJson('/api/assignments', [
            'asset_uuid' => self::ASSET_UUID,
            'from_service' => 'Service A',
            'to_service' => 'Service B',
            'motif' => 'Réorganisation des services',
        ], $this->headers())->assertCreated();

        $movement = Movement::first();
        $this->assertEquals(Movement::STATUS_EN_ATTENTE, $movement->status);
        $this->assertEquals('maritime', $movement->region);
        $this->assertNotNull($movement->assignment);

        // Validation
        $this->postJson("/api/movements/{$movement->id}/validate", [], $this->headers())
            ->assertOk();
        $this->assertEquals(Movement::STATUS_VALIDE, $movement->fresh()->status);
        $this->assertNotNull($movement->fresh()->validated_by);

        // Confirmation d'arrivée
        $this->postJson("/api/movements/{$movement->id}/confirm", [], $this->headers())
            ->assertOk();
        $this->assertEquals(Movement::STATUS_CONFIRME, $movement->fresh()->status);
        $this->assertNotNull($movement->fresh()->assignment->confirmed_at);
    }

    public function test_transfer_blocked_when_asset_in_repair(): void
    {
        $this->fakeServices(assetStatus: 'actif');

        // Une réparation validée non retournée existe déjà
        $repairMovement = Movement::create([
            'asset_uuid' => self::ASSET_UUID,
            'movement_type_id' => MovementType::where('code', 'panne')->first()->id,
            'motif' => 'Panne moteur',
            'movement_date' => now(),
            'status' => Movement::STATUS_VALIDE,
        ]);
        Repair::create([
            'movement_id' => $repairMovement->id,
            'asset_uuid' => self::ASSET_UUID,
            'description' => 'Moteur hors service',
            'reported_at' => now()->subDays(5),
        ]);

        $this->postJson('/api/transfers', [
            'asset_uuid' => self::ASSET_UUID,
            'to_service' => 'Service C',
            'motif' => 'Mutation',
        ], $this->headers())->assertStatus(422);
    }

    public function test_transfer_blocked_when_asset_reforme(): void
    {
        $this->fakeServices(assetStatus: 'reforme');

        $this->postJson('/api/transfers', [
            'asset_uuid' => self::ASSET_UUID,
            'to_service' => 'Service C',
            'motif' => 'Mutation',
        ], $this->headers())->assertStatus(422);
    }

    public function test_repair_flow(): void
    {
        $this->fakeServices();

        $response = $this->postJson('/api/repairs', [
            'asset_uuid' => self::ASSET_UUID,
            'description' => 'Écran fissuré, ne s\'allume plus',
            'motif' => 'Constat de panne lors du service',
        ], $this->headers())->assertCreated();

        $movement = Movement::latest()->first();
        $this->assertEquals('panne', $movement->type->code);
        $this->assertEquals(Movement::STATUS_EN_ATTENTE, $movement->status);

        // Validation puis retour
        $this->postJson("/api/movements/{$movement->id}/validate", [], $this->headers())->assertOk();

        $repair = Repair::first();
        $this->postJson("/api/repairs/{$repair->id}/complete", [
            'return_condition' => 'bon',
        ], $this->headers())->assertCreated();

        $this->assertNotNull($repair->fresh()->returned_at);
        // Un mouvement retour_reparation validé est créé
        $this->assertDatabaseHas('movements', [
            'asset_uuid' => self::ASSET_UUID,
            'status' => Movement::STATUS_VALIDE,
        ]);
    }

    public function test_writeoff_reforme_and_duplicate_blocked(): void
    {
        $this->fakeServices(assetStatus: 'actif');

        $this->postJson('/api/write-offs', [
            'asset_uuid' => self::ASSET_UUID,
            'writeoff_type' => 'reforme',
            'decision_reference' => 'DEC-2026-001',
            'motif' => 'Fin de vie du matériel',
        ], $this->headers())->assertCreated();

        $movement = Movement::latest()->first();
        $this->assertEquals('reforme', $movement->type->code);
        $this->assertEquals(WriteOff::TYPE_REFORME, $movement->writeOff->writeoff_type);

        // Validation de la réforme
        $this->postJson("/api/movements/{$movement->id}/validate", [], $this->headers())->assertOk();

        // Doublon : une seconde réforme validée doit être refusée
        $this->postJson('/api/write-offs', [
            'asset_uuid' => self::ASSET_UUID,
            'writeoff_type' => 'reforme',
            'motif' => 'Tentative de doublon',
        ], $this->headers())->assertStatus(422);
    }

    public function test_movement_requires_validation_before_confirm(): void
    {
        $this->fakeServices();

        $this->postJson('/api/assignments', [
            'asset_uuid' => self::ASSET_UUID,
            'to_service' => 'Service B',
            'motif' => 'Affectation',
        ], $this->headers())->assertCreated();

        $movement = Movement::first();

        // Confirmation impossible tant que non validé
        $this->postJson("/api/movements/{$movement->id}/confirm", [], $this->headers())
            ->assertStatus(422);
    }

    public function test_forbidden_without_create_permission(): void
    {
        // agent_inventaire : consulte mais ne crée pas
        $this->fakeServices(permissions: ['movements.view'], roles: ['agent_inventaire']);

        $this->postJson('/api/assignments', [
            'asset_uuid' => self::ASSET_UUID,
            'to_service' => 'Service B',
            'motif' => 'Test',
        ], $this->headers())->assertForbidden();

        // ...mais peut consulter les mouvements
        $this->getJson('/api/movements', $this->headers())->assertOk();
    }

    public function test_unauthenticated_returns_401(): void
    {
        $this->getJson('/api/movements')->assertUnauthorized();
    }
}
