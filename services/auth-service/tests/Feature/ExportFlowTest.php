<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Exports PDF/Excel — environnement isolé.
 *
 * SQLite :memory: pour auth ; les services aval sont simulés par
 * Http::fake avec les contrats JSON réels (paginators Laravel).
 * Aucun fichier n'est persisté : les exports sont streamés.
 */
class ExportFlowTest extends TestCase
{
    use RefreshDatabase;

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
            'email' => 'export_'.uniqid().'@test.tg',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
        $user->assignRole(Role::where('name', $roleName)->firstOrFail());

        return $user;
    }

    private function page(array $items, int $total = null, int $lastPage = 1): array
    {
        return [
            'data' => $items,
            'total' => $total ?? count($items),
            'per_page' => 100,
            'current_page' => 1,
            'last_page' => $lastPage,
        ];
    }

    private function fakeAssets(array $items, int $lastPage = 1): void
    {
        Http::fake([
            '*/api/assets*' => Http::response($this->page($items, count($items), $lastPage), 200),
        ]);
    }

    // ------------------------- AUTORISATION -------------------------

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/exports/biens')->assertRedirect(route('login'));
    }

    public function test_user_without_reports_export_gets_403(): void
    {
        $this->seedRoles();
        // gestionnaire_patrimonial : reports.view oui, reports.export non
        $gest = $this->makeUser('gestionnaire_patrimonial');

        Http::fake();
        $this->actingAs($gest)->get('/exports/biens')->assertForbidden();
        $this->actingAs($gest)->get('/exports/mouvements?format=xlsx')->assertForbidden();
        $this->actingAs($gest)->get('/exports/campagnes')->assertForbidden();
        Http::assertNothingSent();
    }

    // --------------------------- BIENS ------------------------------

    public function test_assets_pdf_export_streams_file_and_audits(): void
    {
        $this->seedRoles();
        $comptable = $this->makeUser('comptable_matieres');

        $this->fakeAssets([
            [
                'id' => 'a1', 'reference' => 'PAT-2026-00001', 'name' => 'Ordinateur portable',
                'type' => 'equipement', 'serial_number' => 'SN-1', 'condition' => 'bon',
                'status' => 'actif', 'assigned_service' => 'DSI', 'responsible_name' => 'Kossi',
                'acquisition_value' => 1500000, 'acquisition_date' => '2024-03-15',
                'category' => ['name' => 'Informatique'],
                'location' => ['name' => 'Siège', 'region' => 'Lomé'],
            ],
        ]);

        $response = $this->actingAs($comptable)->get('/exports/biens?format=pdf&region=Lomé');

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('export_biens_', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.pdf', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $audit = AuditLog::where('action', 'report.exported')->latest()->first();
        $this->assertNotNull($audit);
        $this->assertSame('biens', $audit->new_values['type']);
        $this->assertSame('pdf', $audit->new_values['format']);
        $this->assertTrue($audit->new_values['success']);
        $this->assertSame(1, $audit->new_values['rows']);
    }

    public function test_assets_xlsx_export_streams_file(): void
    {
        $this->seedRoles();
        $comptable = $this->makeUser('comptable_matieres');

        $this->fakeAssets([
            ['id' => 'a1', 'reference' => 'PAT-2026-00002', 'name' => 'Table', 'status' => 'actif'],
        ]);

        $response = $this->actingAs($comptable)->get('/exports/biens?format=xlsx');

        $response->assertOk();
        $disposition = $response->headers->get('content-disposition');
        // Nom de fichier sanitizé : uniquement [A-Za-z0-9_-] + extension
        $this->assertMatchesRegularExpression('/export_biens_\d{8}_\d{6}\.xlsx/', $disposition);
    }

    public function test_empty_export_does_not_crash(): void
    {
        $this->seedRoles();
        $comptable = $this->makeUser('comptable_matieres');

        $this->fakeAssets([]);

        $pdf = $this->actingAs($comptable)->get('/exports/biens?format=pdf');
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $xlsx = $this->actingAs($comptable)->get('/exports/biens?format=xlsx');
        $xlsx->assertOk();
    }

    public function test_filters_returning_no_results_still_export(): void
    {
        $this->seedRoles();
        $comptable = $this->makeUser('comptable_matieres');

        Http::fake(function ($request) {
            // Les filtres demandés sont bien transmis au service aval
            $this->assertStringContainsString('search=inexistant', $request->url());
            $this->assertStringContainsString('status=actif', $request->url());

            return Http::response($this->page([], 0, 1), 200);
        });

        $response = $this->actingAs($comptable)
            ->get('/exports/biens?format=pdf&search=inexistant&status=actif');

        $response->assertOk();
    }

    public function test_pagination_fetches_multiple_pages(): void
    {
        $this->seedRoles();
        $comptable = $this->makeUser('comptable_matieres');

        $item = fn (int $i) => ['id' => "a$i", 'reference' => "PAT-2026-".str_pad((string) $i, 5, '0', STR_PAD_LEFT), 'name' => "Bien $i"];

        Http::fake([
            '*/api/assets*' => Http::sequence()
                ->push($this->page([$item(1), $item(2)], 3, 2))
                ->push($this->page([$item(3)], 3, 2)),
        ]);

        $response = $this->actingAs($comptable)->get('/exports/biens?format=pdf');
        $response->assertOk();

        $audit = AuditLog::where('action', 'report.exported')->latest()->first();
        $this->assertSame(3, $audit->new_values['rows']);
    }

    // ------------------------- MOUVEMENTS ---------------------------

    public function test_movements_pdf_with_period_filters(): void
    {
        $this->seedRoles();
        $comptable = $this->makeUser('comptable_matieres');

        Http::fake(function ($request) {
            $this->assertStringContainsString('/api/movements', $request->url());
            $this->assertStringContainsString('from=2026-01-01', $request->url());
            $this->assertStringContainsString('to=2026-12-31', $request->url());

            return Http::response($this->page([
                [
                    'id' => 'm1', 'asset_uuid' => 'uuid-bien', 'status' => 'valide',
                    'origin_service' => 'DGI', 'destination_service' => 'DGI',
                    'motif' => 'Affectation', 'region' => 'Lomé',
                    'movement_date' => '2026-03-10 09:30:00',
                    'type' => ['code' => 'affectation', 'label' => 'Affectation'],
                    'requested_by_name' => 'Kossi A.',
                ],
            ]), 200);
        });

        $response = $this->actingAs($comptable)
            ->get('/exports/mouvements?format=pdf&from=2026-01-01&to=2026-12-31');

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $audit = AuditLog::where('action', 'report.exported')->latest()->first();
        $this->assertSame('mouvements', $audit->new_values['type']);
        $this->assertSame('pdf', $audit->new_values['format']);
    }

    // ------------------------- CAMPAGNES ----------------------------

    public function test_campaigns_pdf_only(): void
    {
        $this->seedRoles();
        $comptable = $this->makeUser('comptable_matieres');

        Http::fake([
            '*/api/campaigns*' => Http::response($this->page([
                [
                    'id' => 'c1', 'name' => 'Inventaire annuel 2026', 'region' => 'Lomé',
                    'status' => 'cloturee', 'start_date' => '2026-01-05', 'end_date' => '2026-01-30',
                    'created_by_name' => 'Kossi', 'present_count' => 10, 'absent_count' => 2,
                    'pending_count' => 0, 'open_discrepancies' => 2,
                ],
            ]), 200),
            '*/api/discrepancies*' => Http::response($this->page([
                [
                    'id' => 'd1', 'campaign_id' => 'c1', 'type' => 'manquant', 'status' => 'ouvert',
                    'asset_uuid' => 'uuid-x', 'reported_by_name' => 'Agent',
                    'description' => 'Non retrouvé', 'resolved_by_name' => null,
                ],
            ]), 200),
        ]);

        // xlsx refusé pour les campagnes
        $this->actingAs($comptable)->get('/exports/campagnes?format=xlsx')->assertStatus(400);

        $response = $this->actingAs($comptable)->get('/exports/campagnes?format=pdf');
        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $audit = AuditLog::where('action', 'report.exported')->latest()->first();
        $this->assertSame('campagnes', $audit->new_values['type']);
        $this->assertTrue($audit->new_values['success']);
    }

    // --------------------- RENDU / AUDIT ÉCHEC ---------------------

    public function test_pdf_view_renders_accents_euro_and_empty_state(): void
    {
        // Le PDF Dompdf sous-enchasse les glyphes : on vérifie le rendu
        // de la vue (données + libellés français) et la structure du PDF.
        $html = view('exports.pdf', [
            'project' => 'TogoPatrim',
            'title' => 'Inventaire des biens',
            'generatedAt' => '22/11/2026 10:00',
            'filtersLabel' => 'Aucun filtre',
            'sections' => [[
                'title' => null,
                'headings' => ['Référence', 'Désignation'],
                'rows' => [['PAT-1', 'Caisse enregistreuse été — 12 500 €']],
                'empty' => false,
            ]],
            'truncated' => false,
            'rowLimit' => 500,
        ])->render();

        $this->assertStringContainsString('Caisse enregistreuse été — 12 500 €', $html);
        $this->assertStringContainsString('DejaVu Sans', $html);
        $this->assertStringContainsString('Page {PAGE_NUM}', $html);

        $empty = view('exports.pdf', [
            'project' => 'TogoPatrim',
            'title' => 'Test',
            'generatedAt' => '22/11/2026 10:00',
            'filtersLabel' => 'Aucun filtre',
            'sections' => [[
                'title' => null,
                'headings' => ['A'],
                'rows' => [['Aucune donnée']],
                'empty' => true,
            ]],
            'truncated' => false,
            'rowLimit' => 500,
        ])->render();

        $this->assertStringContainsString('Aucune donnée', $empty);
    }

    public function test_audit_written_even_when_rendering_fails(): void
    {
        $this->seedRoles();
        $comptable = $this->makeUser('comptable_matieres');

        $this->fakeAssets([
            ['id' => 'a1', 'reference' => 'PAT-1', 'name' => 'Bien'],
        ]);

        Pdf::shouldReceive('loadView')->once()->andThrow(new \RuntimeException('dompdf en échec'));

        $this->actingAs($comptable)->get('/exports/biens?format=pdf')->assertStatus(500);

        $audit = AuditLog::where('action', 'report.exported')->latest()->first();
        $this->assertNotNull($audit);
        $this->assertFalse($audit->new_values['success']);
        $this->assertSame('pdf', $audit->new_values['format']);
    }

    public function test_invalid_format_is_rejected(): void
    {
        $this->seedRoles();
        $comptable = $this->makeUser('comptable_matieres');

        $this->actingAs($comptable)->get('/exports/biens?format=csv')->assertStatus(400);
    }
}
