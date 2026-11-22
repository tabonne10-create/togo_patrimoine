<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Écritures web contrôlées — environnement isolé.
 *
 * SQLite :memory: pour auth ; les services aval (patrimoine,
 * mouvements, inventaire, documents) sont simulés par Http::fake
 * avec les contrats JSON réels. Aucune base ni fichier de travail
 * n'est touché.
 */
class WebWriteFlowTest extends TestCase
{
    use RefreshDatabase;

    private const ASSET_UUID = '11111111-2222-3333-4444-555555555555';
    private const MOVEMENT_UUID = '22222222-3333-4444-5555-666666666666';
    private const CAMPAIGN_UUID = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';
    private const DOC_UUID = '99999999-8888-7777-6666-555555555555';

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
            'email' => 'write_'.uniqid().'@test.tg',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
        $user->assignRole(Role::where('name', $roleName)->firstOrFail());

        return $user;
    }

    private function fakeAsset(array $overrides = []): array
    {
        return array_merge([
            'id' => self::ASSET_UUID,
            'reference' => 'PAT-2026-99999',
            'name' => 'Bien de test',
            'type' => 'equipement',
            'condition' => 'bon',
            'status' => 'actif',
            'history' => [],
        ], $overrides);
    }

    // ----------------------------- BIENS -----------------------------

    public function test_guest_is_redirected_from_write_forms(): void
    {
        $this->get('/patrimoine/creer')->assertRedirect(route('login'));
        $this->get('/mouvements/creer')->assertRedirect(route('login'));
        $this->get('/inventaires/creer')->assertRedirect(route('login'));
    }

    public function test_agent_cannot_create_or_update_asset(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire'); // assets.view seulement

        $this->actingAs($agent)->get('/patrimoine/creer')->assertForbidden();
        $this->actingAs($agent)->get('/patrimoine/'.self::ASSET_UUID.'/modifier')->assertForbidden();

        Http::fake();
        $this->actingAs($agent)->post('/patrimoine', [
            'name' => 'Test', 'type' => 'meuble',
        ])->assertForbidden();
        $this->actingAs($agent)->patch('/patrimoine/'.self::ASSET_UUID, [
            'name' => 'Test',
        ])->assertForbidden();

        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/api/assets'));
    }

    public function test_gestionnaire_can_create_asset_and_it_is_audited(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial');

        Http::fake([
            '*/api/assets' => Http::response([
                'message' => 'Bien créé avec succès.',
                'asset' => $this->fakeAsset(['reference' => 'PAT-2026-00001']),
            ], 201),
        ]);

        $response = $this->actingAs($gest)->post('/patrimoine', [
            'name' => 'Ordinateur portable',
            'type' => 'meuble',
            'serial_number' => 'SN-001',
            'assigned_service' => 'Direction informatique',
        ]);

        $response->assertRedirect('/patrimoine/'.self::ASSET_UUID);

        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && str_ends_with($r->url(), '/api/assets')
            && $r['name'] === 'Ordinateur portable'
            && $r['type'] === 'meuble');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $gest->id,
            'action' => 'asset.created',
            'entity_id' => self::ASSET_UUID,
        ]);
    }

    public function test_asset_create_requires_name(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial');

        Http::fake();
        $this->actingAs($gest)->post('/patrimoine', ['type' => 'meuble'])
            ->assertSessionHasErrors('name');

        Http::assertNothingSent();
    }

    public function test_asset_update_keeps_old_and_new_values_in_audit(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial');

        Http::fake([
            '*/api/assets/'.self::ASSET_UUID => Http::sequence()
                ->push(['asset' => $this->fakeAsset(['name' => 'Ancien nom'])], 200)   // GET avant
                ->push(['asset' => $this->fakeAsset(['name' => 'Nouveau nom'])], 200), // PATCH après
        ]);

        $this->actingAs($gest)->patch('/patrimoine/'.self::ASSET_UUID, [
            'name' => 'Nouveau nom',
        ])->assertRedirect('/patrimoine/'.self::ASSET_UUID);

        Http::assertSent(fn ($r) => $r->method() === 'PATCH'
            && str_contains($r->url(), '/api/assets/'.self::ASSET_UUID)
            && $r['name'] === 'Nouveau nom');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $gest->id,
            'action' => 'asset.updated',
            'entity_id' => self::ASSET_UUID,
        ]);

        $log = \App\Models\AuditLog::where('action', 'asset.updated')->latest()->first();
        $this->assertSame('Ancien nom', $log->old_values['name'] ?? null);
        $this->assertSame('Nouveau nom', $log->new_values['changes']['name'] ?? null);
    }

    // --------------------------- MOUVEMENTS ---------------------------

    private function fakeMovementServices(): void
    {
        Http::fake([
            '*/api/assets/lookup/*' => Http::response(['asset' => $this->fakeAsset()], 200),
            '*/api/assignments' => Http::response([
                'message' => 'Affectation créée et en attente de validation.',
                'movement' => ['id' => self::MOVEMENT_UUID, 'status' => 'en_attente'],
            ], 201),
            '*/api/transfers' => Http::response([
                'message' => 'Transfert créé et en attente de validation.',
                'movement' => ['id' => self::MOVEMENT_UUID, 'status' => 'en_attente'],
            ], 201),
            '*/api/repairs' => Http::response([
                'message' => 'Panne déclarée.',
                'movement' => ['id' => self::MOVEMENT_UUID, 'status' => 'en_attente'],
            ], 201),
            '*/api/write-offs' => Http::response([
                'message' => 'Sortie enregistrée.',
                'movement' => ['id' => self::MOVEMENT_UUID, 'status' => 'en_attente'],
            ], 201),
            '*/api/movements/*/validate' => Http::response([
                'message' => 'Mouvement validé avec succès.',
                'movement' => ['id' => self::MOVEMENT_UUID, 'status' => 'valide'],
            ], 200),
            '*/api/movements/*/reject' => Http::response([
                'message' => 'Mouvement rejeté.',
                'movement' => ['id' => self::MOVEMENT_UUID, 'status' => 'rejete'],
            ], 200),
        ]);
    }

    public function test_create_affectation_resolves_asset_and_posts_assignment(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial');
        $this->fakeMovementServices();

        $this->actingAs($gest)->post('/mouvements', [
            'operation' => 'affectation',
            'asset_code' => 'PAT-2026-99999',
            'to_service' => 'Direction des finances',
            'motif' => 'Réorganisation des services',
        ])->assertRedirect('/mouvements/'.self::MOVEMENT_UUID);

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/api/assignments')
            && $r['asset_uuid'] === self::ASSET_UUID
            && $r['to_service'] === 'Direction des finances');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $gest->id,
            'action' => 'movement.created',
        ]);
    }

    public function test_create_perte_routes_to_write_offs(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial');
        $this->fakeMovementServices();

        $this->actingAs($gest)->post('/mouvements', [
            'operation' => 'perte',
            'asset_code' => self::ASSET_UUID,
            'motif' => 'Bien égaré lors du déménagement',
            'decision_reference' => 'PV-2026-042',
        ])->assertRedirect('/mouvements/'.self::MOVEMENT_UUID);

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/api/write-offs')
            && $r['writeoff_type'] === 'perte'
            && $r['asset_uuid'] === self::ASSET_UUID);
    }

    public function test_movement_with_unknown_asset_is_rejected_without_call(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial');

        Http::fake([
            '*/api/assets/lookup/*' => Http::response(['message' => 'Aucun bien trouvé pour ce code.'], 404),
        ]);

        $this->actingAs($gest)->post('/mouvements', [
            'operation' => 'affectation',
            'asset_code' => 'INCONNU',
            'to_service' => 'Service X',
            'motif' => 'Test',
        ])->assertSessionHasErrors('asset_code');

        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/api/assignments'));
    }

    public function test_agent_cannot_create_movement(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire'); // pas movements.create

        $this->actingAs($agent)->get('/mouvements/creer')->assertForbidden();

        Http::fake();
        $this->actingAs($agent)->post('/mouvements', [
            'operation' => 'affectation',
            'asset_code' => 'X',
            'to_service' => 'Y',
            'motif' => 'Motif valide',
        ])->assertForbidden();
    }

    public function test_comptable_can_validate_and_reject_movements(): void
    {
        $this->seedRoles();
        $comptable = $this->makeUser('comptable_matieres'); // movements.validate, PAS movements.create
        $this->fakeMovementServices();

        $this->actingAs($comptable)->post('/mouvements/'.self::MOVEMENT_UUID.'/valider', [
            'comment' => 'Pièces conformes',
        ])->assertRedirect('/mouvements/'.self::MOVEMENT_UUID);

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/api/movements/'.self::MOVEMENT_UUID.'/validate'));

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $comptable->id,
            'action' => 'movement.validated',
            'entity_id' => self::MOVEMENT_UUID,
        ]);

        $this->actingAs($comptable)->post('/mouvements/'.self::MOVEMENT_UUID.'/rejeter', [
            'comment' => 'Motif insuffisant',
        ])->assertRedirect('/mouvements/'.self::MOVEMENT_UUID);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $comptable->id,
            'action' => 'movement.rejected',
        ]);
    }

    public function test_agent_cannot_validate_movement(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire');

        Http::fake();
        $this->actingAs($agent)->post('/mouvements/'.self::MOVEMENT_UUID.'/valider')
            ->assertForbidden();
    }

    // --------------------------- CAMPAGNES ---------------------------

    public function test_comptable_can_create_campaign_and_it_is_audited(): void
    {
        $this->seedRoles();
        $comptable = $this->makeUser('comptable_matieres'); // inventory.manage

        Http::fake([
            '*/api/campaigns' => Http::response([
                'message' => 'Campagne créée.',
                'campaign' => ['id' => self::CAMPAIGN_UUID, 'name' => 'Inventaire 2026', 'status' => 'brouillon'],
            ], 201),
        ]);

        $this->actingAs($comptable)->post('/inventaires', [
            'name' => 'Inventaire 2026',
            'region' => 'maritime',
            'start_date' => '2026-01-05',
            'end_date' => '2026-01-30',
        ])->assertRedirect('/inventaires/'.self::CAMPAIGN_UUID);

        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && str_ends_with($r->url(), '/api/campaigns')
            && $r['name'] === 'Inventaire 2026');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $comptable->id,
            'action' => 'campaign.created',
        ]);
    }

    public function test_campaign_close_is_proxied_and_audited(): void
    {
        $this->seedRoles();
        $comptable = $this->makeUser('comptable_matieres');

        Http::fake([
            '*/api/campaigns/'.self::CAMPAIGN_UUID.'/close' => Http::response([
                'message' => 'Campagne clôturée. Écarts générés pour les biens non trouvés.',
                'campaign' => ['id' => self::CAMPAIGN_UUID, 'status' => 'terminee'],
            ], 200),
        ]);

        $this->actingAs($comptable)->post('/inventaires/'.self::CAMPAIGN_UUID.'/cloturer')
            ->assertRedirect('/inventaires/'.self::CAMPAIGN_UUID);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $comptable->id,
            'action' => 'campaign.closed',
            'entity_id' => self::CAMPAIGN_UUID,
        ]);
    }

    public function test_campaign_item_is_added_and_audited(): void
    {
        $this->seedRoles();
        $comptable = $this->makeUser('comptable_matieres'); // inventory.manage

        Http::fake([
            '*/api/campaigns/'.self::CAMPAIGN_UUID.'/items' => Http::response([
                'message' => 'Bien ajouté à la campagne.',
                'item' => ['id' => 'item-1', 'asset_uuid' => self::ASSET_UUID, 'status' => 'en_attente'],
            ], 201),
        ]);

        $this->actingAs($comptable)->post('/inventaires/'.self::CAMPAIGN_UUID.'/items', [
            'asset_uuid' => self::ASSET_UUID,
            'expected_service' => 'Direction des finances',
            'notes' => 'Ajout de test',
        ])->assertRedirect('/inventaires/'.self::CAMPAIGN_UUID);

        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && str_ends_with($r->url(), '/api/campaigns/'.self::CAMPAIGN_UUID.'/items')
            && $r['asset_uuid'] === self::ASSET_UUID
            && $r['expected_service'] === 'Direction des finances');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $comptable->id,
            'action' => 'campaign.item.added',
            'entity_id' => self::CAMPAIGN_UUID,
        ]);
    }

    public function test_campaign_item_requires_valid_uuid(): void
    {
        $this->seedRoles();
        $comptable = $this->makeUser('comptable_matieres');

        Http::fake();
        $this->actingAs($comptable)->post('/inventaires/'.self::CAMPAIGN_UUID.'/items', [
            'asset_uuid' => 'pas-un-uuid',
        ])->assertSessionHasErrors('asset_uuid');

        Http::assertNothingSent();
    }

    public function test_agent_cannot_add_campaign_item(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire'); // inventory.scan seulement

        Http::fake();
        $this->actingAs($agent)->post('/inventaires/'.self::CAMPAIGN_UUID.'/items', [
            'asset_uuid' => self::ASSET_UUID,
        ])->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_agent_cannot_create_campaign(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire'); // inventory.scan seulement

        $this->actingAs($agent)->get('/inventaires/creer')->assertForbidden();

        Http::fake();
        $this->actingAs($agent)->post('/inventaires', ['name' => 'Test'])
            ->assertForbidden();
    }

    // ---------------------------- DOCUMENTS ----------------------------

    public function test_document_is_uploaded_and_linked_to_asset(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial'); // documents.manage

        Http::fake([
            '*/api/documents' => Http::response([
                'message' => 'Document téléversé.',
                'document' => ['id' => self::DOC_UUID, 'title' => 'Facture test'],
            ], 201),
        ]);

        $file = UploadedFile::fake()->create('facture.pdf', 120, 'application/pdf');

        $this->actingAs($gest)->post('/documents', [
            'title' => 'Facture test',
            'type' => 'facture',
            'asset_uuid' => self::ASSET_UUID,
            'file' => $file,
        ])->assertRedirect('/patrimoine/'.self::ASSET_UUID);

        Http::assertSent(function ($r) {
            return $r->method() === 'POST'
                && str_ends_with($r->url(), '/api/documents')
                && str_contains($r->body(), 'facture.pdf');
        });

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $gest->id,
            'action' => 'document.upload',
            'entity_id' => self::DOC_UUID,
        ]);
    }

    public function test_agent_cannot_upload_document(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire'); // pas documents.manage

        $file = UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf');

        Http::fake();
        $this->actingAs($agent)->post('/documents', [
            'title' => 'Test',
            'type' => 'autre',
            'asset_uuid' => self::ASSET_UUID,
            'file' => $file,
        ])->assertForbidden();
    }

    public function test_disabled_user_is_blocked_from_write_routes(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial');
        $gest->update(['is_active' => false]);

        Http::fake();
        $this->actingAs($gest)->post('/patrimoine', ['name' => 'X', 'type' => 'meuble'])
            ->assertRedirect(route('login'));

        Http::assertNothingSent();
    }
}
