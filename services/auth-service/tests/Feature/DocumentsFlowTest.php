<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Vérification finale 2 — documents en lecture seule, environnement isolé.
 * documents-service est simulé par Http::fake (contrats JSON réels) ;
 * SQLite :memory: pour auth. Aucune base ni fichier de travail touché.
 */
class DocumentsFlowTest extends TestCase
{
    use RefreshDatabase;

    private const ASSET_UUID = '11111111-2222-3333-4444-555555555555';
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
            'email' => 'doc_'.uniqid().'@test.tg',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
        $user->assignRole(Role::where('name', $roleName)->firstOrFail());

        return $user;
    }

    private function fakeAssetAndDocs(array $docsOverrides = []): void
    {
        $asset = [
            'id' => self::ASSET_UUID,
            'reference' => 'PAT-2026-99999',
            'name' => 'Bien de test',
            'type' => 'equipement',
            'condition' => 'bon',
            'status' => 'actif',
            'history' => [],
        ];

        $docs = $docsOverrides['docs'] ?? [[
            'id' => self::DOC_UUID,
            'title' => 'PV de réception (test)',
            'type' => 'pv',
            'original_name' => 'pv-test.txt',
            'size' => 42,
            'status' => 'actif',
            'asset_uuid' => self::ASSET_UUID,
        ]];

        // Les motifs « extra » passent EN PREMIER : first-match gagne,
        // ce qui permet de simuler un refus du service aval.
        Http::fake(array_merge($docsOverrides['extra'] ?? [], [
            '*/api/assets/'.self::ASSET_UUID => Http::response(['asset' => $asset], 200),
            '*/api/documents?*' => Http::response(['data' => $docs], 200),
            '*/api/documents/*/download' => $docsOverrides['download']
                ?? Http::response('CONTENU-FICHIER-TEST', 200, [
                    'Content-Type' => 'text/plain',
                    'Content-Disposition' => 'attachment; filename="pv-test.txt"',
                ]),
        ]));
    }

    private function csrfToken($response): string
    {
        return (string) preg_replace('/.*name="_token"[^>]*value="([^"]+)".*/s', '$1', $response->getContent());
    }

    public function test_fiche_lists_authorized_documents_without_storage_paths(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial'); // documents.view
        $this->fakeAssetAndDocs();

        $response = $this->actingAs($gest)->get('/patrimoine/'.self::ASSET_UUID);
        $response->assertOk();
        $response->assertSee('PV de réception');
        $response->assertSee('/documents/'.self::DOC_UUID.'/telecharger', false);

        // Aucun chemin de stockage ni URL de service ne doit fuiter.
        $response->assertDontSee('storage/app', false);
        $response->assertDontSee('8005', false);
        $response->assertDontSee('file_path', false);
    }

    public function test_download_is_proxied_with_safe_headers_and_audited(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial');
        $this->fakeAssetAndDocs();

        $response = $this->actingAs($gest)->get('/documents/'.self::DOC_UUID.'/telecharger');

        $response->assertOk();
        $this->assertSame('CONTENU-FICHIER-TEST', $response->streamedContent());
        $this->assertStringContainsString('pv-test.txt', (string) $response->headers->get('content-disposition'));

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $gest->id,
            'action' => 'document.download',
        ]);
    }

    public function test_agent_without_permission_gets_no_documents_and_no_download(): void
    {
        $this->seedRoles();
        $agent = $this->makeUser('agent_inventaire'); // PAS documents.view
        $this->fakeAssetAndDocs([
            'extra' => [
                // Le service refuse : policy documents.view côté aval.
                '*/api/documents*' => Http::response(['message' => 'Forbidden'], 403),
            ],
        ]);

        $fiche = $this->actingAs($agent)->get('/patrimoine/'.self::ASSET_UUID);
        $fiche->assertOk();
        $fiche->assertSee('permission de consultation des documents');
        $fiche->assertDontSee(self::DOC_UUID);

        $dl = $this->actingAs($agent)->get('/documents/'.self::DOC_UUID.'/telecharger');
        $dl->assertNotFound();
    }

    public function test_nonexistent_document_returns_404_and_audits_attempt(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial');
        Http::fake([
            '*/api/documents/*/download' => Http::response(['message' => 'Not found'], 404),
        ]);

        $this->actingAs($gest)->get('/documents/00000000-0000-0000-0000-000000000000/telecharger')
            ->assertNotFound();

        $this->assertDatabaseHas('audit_logs', ['action' => 'document.download']);
    }

    public function test_download_never_exposes_service_url_or_token(): void
    {
        $this->seedRoles();
        $gest = $this->makeUser('gestionnaire_patrimonial');
        $this->fakeAssetAndDocs();

        Http::fake([
            '*/api/documents/*/download' => Http::response('X', 200),
        ]);

        $response = $this->actingAs($gest)->get('/documents/'.self::DOC_UUID.'/telecharger');
        $response->assertOk();

        Http::assertSent(function ($request) {
            // Le jeton part bien côté serveur…
            return str_starts_with($request->header('Authorization')[0] ?? '', 'Bearer ');
        });

        // …mais la réponse ne contient ni jeton ni URL du service.
        $body = $response->getContent() . json_encode($response->headers->all());
        $this->assertStringNotContainsString('8005', $body);
        $this->assertStringNotContainsString('Bearer ', $body);
    }
}
