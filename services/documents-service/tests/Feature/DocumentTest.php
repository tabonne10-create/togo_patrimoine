<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    private const ASSET_UUID = '11111111-2222-3333-4444-555555555555';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');
    }

    /**
     * Simule l'auth-service (/auth/me) et le patrimoine-service (/assets/{uuid}).
     */
    private function fakeServices(array $permissions = ['documents.view', 'documents.manage'], array $roles = ['gestionnaire_patrimonial']): void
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
                    'status' => 'actif',
                    'location' => ['name' => 'Lomé', 'region' => 'maritime'],
                ],
            ], 200),
            '*/api/assets/*' => Http::response(['message' => 'Not found'], 404),
        ]);
    }

    private function headers(): array
    {
        return ['Authorization' => 'Bearer fake-token', 'Accept' => 'application/json'];
    }

    private function pdfBase64(): string
    {
        return base64_encode("%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF");
    }

    // ---------------- Upload ----------------

    public function test_upload_base64_document_for_asset(): void
    {
        $this->fakeServices();

        $response = $this->postJson('/api/documents', [
            'title' => 'Facture achat véhicule',
            'type' => 'facture',
            'asset_uuid' => self::ASSET_UUID,
            'expires_at' => now()->addYear()->toDateString(),
            'file_base64' => $this->pdfBase64(),
            'filename' => 'facture.pdf',
        ], $this->headers());

        $response->assertCreated()
            ->assertJsonPath('document.title', 'Facture achat véhicule')
            ->assertJsonPath('document.type', 'facture')
            ->assertJsonPath('document.asset_reference', 'PAT-2026-00001')
            ->assertJsonPath('document.region', 'maritime')
            ->assertJsonPath('document.mime_type', 'application/pdf');

        $this->assertNotNull($response->json('document.checksum'));
        Storage::disk('documents')->assertExists($response->json('document.file_path'));
    }

    public function test_upload_multipart_document(): void
    {
        $this->fakeServices();

        // Fichier texte réel → mime text/plain (autorisé)
        $file = UploadedFile::fake()->createWithContent(
            'note.txt', "Note de service\nContenu de test."
        );

        $response = $this->post('/api/documents', [
            'title' => 'Note de service',
            'type' => 'autre',
            'file' => $file,
        ], $this->headers());

        $response->assertCreated()->assertJsonPath('document.original_name', 'note.txt');
    }

    public function test_upload_requires_file(): void
    {
        $this->fakeServices();

        $this->postJson('/api/documents', [
            'title' => 'Sans fichier',
            'type' => 'autre',
        ], $this->headers())->assertStatus(422);
    }

    public function test_upload_unknown_asset_rejected(): void
    {
        // Pas de fake pour cet asset → 404 du patrimoine
        Http::fake([
            '*/api/auth/me' => Http::response([
                'user' => [
                    'id' => 'u', 'first_name' => 'A', 'last_name' => 'B',
                    'email' => 'a@b.tg', 'region' => null,
                    'roles' => [['id' => 'r', 'name' => 'admin', 'label' => 'Admin']],
                    'permissions' => [
                        ['id' => 'p', 'name' => 'documents.view', 'label' => 'v'],
                        ['id' => 'p', 'name' => 'documents.manage', 'label' => 'm'],
                    ],
                ],
            ], 200),
            '*/api/assets/*' => Http::response(['message' => 'Not found'], 404),
        ]);

        $this->postJson('/api/documents', [
            'title' => 'Doc',
            'type' => 'autre',
            'asset_uuid' => '99999999-9999-9999-9999-999999999999',
            'file_base64' => $this->pdfBase64(),
            'filename' => 'a.pdf',
        ], $this->headers())->assertStatus(422);
    }

    // ---------------- Consultation / téléchargement ----------------

    public function test_show_download_and_access_log(): void
    {
        $this->fakeServices();

        $document = Document::create([
            'title' => 'Contrat',
            'type' => 'contrat',
            'file_path' => 'documents/2026/02/contrat.pdf',
            'original_name' => 'contrat.pdf',
            'mime_type' => 'application/pdf',
            'size' => 100,
            'status' => 'actif',
            'uploaded_by_name' => 'Test',
        ]);
        Storage::disk('documents')->put($document->file_path, $this->pdfBase64());

        // show → log view
        $this->getJson("/api/documents/{$document->id}", $this->headers())->assertOk();

        // download → log download + fichier
        $response = $this->get("/api/documents/{$document->id}/download", $this->headers());
        $response->assertOk();

        $this->assertEquals(2, DocumentAccess::where('document_id', $document->id)->count());
        $this->assertDatabaseHas('document_accesses', [
            'document_id' => $document->id,
            'action' => 'download',
        ]);
    }

    // ---------------- Filtres / stats ----------------

    public function test_index_filters_by_asset_and_type(): void
    {
        $this->fakeServices();

        Document::create([
            'title' => 'Facture A', 'type' => 'facture',
            'asset_uuid' => self::ASSET_UUID, 'asset_reference' => 'PAT-1',
            'file_path' => 'a.pdf', 'original_name' => 'a.pdf',
            'mime_type' => 'application/pdf', 'status' => 'actif',
        ]);
        Document::create([
            'title' => 'Photo B', 'type' => 'photo',
            'file_path' => 'b.jpg', 'original_name' => 'b.jpg',
            'mime_type' => 'image/jpeg', 'status' => 'actif',
        ]);

        $this->getJson('/api/documents?asset_uuid='.self::ASSET_UUID, $this->headers())
            ->assertOk()->assertJsonPath('total', 1);

        $this->getJson('/api/documents?type=photo', $this->headers())
            ->assertOk()->assertJsonPath('total', 1);

        $this->getJson('/api/documents/stats', $this->headers())
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonStructure(['by_type', 'by_status', 'expiring_30d', 'expired']);
    }

    // ---------------- Cycle de vie ----------------

    public function test_update_archive_and_delete(): void
    {
        $this->fakeServices();

        $document = Document::create([
            'title' => 'Doc', 'type' => 'autre',
            'file_path' => 'doc.pdf', 'original_name' => 'doc.pdf',
            'mime_type' => 'application/pdf', 'status' => 'actif',
        ]);
        Storage::disk('documents')->put('doc.pdf', 'x');

        $this->patchJson("/api/documents/{$document->id}", [
            'status' => 'archive',
            'expires_at' => '2027-01-01',
        ], $this->headers())->assertOk()
            ->assertJsonPath('document.status', 'archive');

        $this->deleteJson("/api/documents/{$document->id}", [], $this->headers())
            ->assertOk();

        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
        Storage::disk('documents')->assertMissing('doc.pdf');
    }

    public function test_for_asset_endpoint(): void
    {
        $this->fakeServices();

        Document::create([
            'title' => 'Doc A', 'type' => 'photo', 'asset_uuid' => self::ASSET_UUID,
            'file_path' => 'a.jpg', 'original_name' => 'a.jpg',
            'mime_type' => 'image/jpeg', 'status' => 'actif',
        ]);

        $this->getJson('/api/documents/asset/'.self::ASSET_UUID, $this->headers())
            ->assertOk()->assertJsonPath('total', 1);
    }

    // ---------------- Permissions ----------------

    public function test_agent_without_documents_permission_gets_403(): void
    {
        // agent_inventaire n'a PAS documents.* dans la matrice auth
        $this->fakeServices(
            permissions: ['assets.view', 'inventory.view', 'inventory.scan'],
            roles: ['agent_inventaire']
        );

        $this->getJson('/api/documents', $this->headers())->assertForbidden();
        $this->postJson('/api/documents', ['title' => 'x', 'type' => 'autre'], $this->headers())->assertForbidden();
    }

    public function test_regional_sees_only_own_region(): void
    {
        // regional kara + documents.view
        Http::fake([
            '*/api/auth/me' => Http::response([
                'user' => [
                    'id' => 'u', 'first_name' => 'R', 'last_name' => 'G',
                    'email' => 'r@g.tg', 'region' => 'kara',
                    'roles' => [['id' => 'r', 'name' => 'responsable_regional', 'label' => 'Régional']],
                    'permissions' => [['id' => 'p', 'name' => 'documents.view', 'label' => 'v']],
                ],
            ], 200),
        ]);

        Document::create([
            'title' => 'Doc maritime', 'type' => 'autre', 'region' => 'maritime',
            'file_path' => 'm.pdf', 'original_name' => 'm.pdf',
            'mime_type' => 'application/pdf', 'status' => 'actif',
        ]);
        Document::create([
            'title' => 'Doc kara', 'type' => 'autre', 'region' => 'kara',
            'file_path' => 'k.pdf', 'original_name' => 'k.pdf',
            'mime_type' => 'application/pdf', 'status' => 'actif',
        ]);

        $response = $this->getJson('/api/documents', $this->headers())->assertOk();
        $this->assertEquals(1, $response->json('total'));
        $this->assertEquals('Doc kara', $response->json('data.0.title'));
    }

    public function test_no_token_returns_401(): void
    {
        $this->getJson('/api/documents')->assertUnauthorized();
    }
}
