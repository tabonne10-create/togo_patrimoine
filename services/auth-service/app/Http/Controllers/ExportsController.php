<?php

namespace App\Http\Controllers;

use App\Exports\SimpleExport;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ServiceGateway;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exports de rapports — génération à la volée, aucun fichier persisté.
 *
 * Données réelles via ServiceGateway (mêmes filtres que /rapports).
 * Chaque export exige reports.export et est audité (report.exported),
 * y compris en cas d'échec de rendu.
 */
class ExportsController extends Controller
{
    /** Lignes max dans un PDF : au-delà, orienter vers Excel. */
    private const PDF_MAX_ROWS = 500;

    /** Plafond de sécurité pour Excel (par export). */
    private const EXCEL_MAX_ROWS = 5000;

    private const PER_PAGE = 100;

    private const PROJECT = 'TogoPatrim';

    public function biens(Request $request): Response
    {
        $this->authorizeExport($request);
        $format = $this->format($request, ['xlsx', 'pdf']);

        $filters = $request->only(['search', 'region', 'status', 'condition', 'type', 'assigned_service']);
        $rows = $this->fetchPaged($request, 'patrimoine', '/api/assets', $filters, $this->cap($format));

        $headings = ['Référence', 'Désignation', 'Type', 'Catégorie', 'N° série', 'État', 'Statut',
            'Service affecté', 'Responsable', 'Région', 'Localisation', 'Date acquisition', 'Valeur (€)', 'Dernier inventaire'];

        $data = array_map(fn ($a) => [
            $a['reference'] ?? '',
            $a['name'] ?? '',
            $a['type'] ?? '',
            $a['category']['name'] ?? '',
            $a['serial_number'] ?? '',
            $a['condition'] ?? '',
            $a['status'] ?? '',
            $a['assigned_service'] ?? '',
            $a['responsible_name'] ?? '',
            $a['location']['region'] ?? 'non localisé',
            $a['location']['name'] ?? '',
            $this->date($a['acquisition_date'] ?? null),
            $this->money($a['acquisition_value'] ?? null),
            $this->date($a['last_inventory_at'] ?? null),
        ], $rows);

        return $this->respond($request, 'biens', 'Inventaire des biens', $headings, $data, $filters, $format);
    }

    public function mouvements(Request $request): Response
    {
        $this->authorizeExport($request);
        $format = $this->format($request, ['xlsx', 'pdf']);

        $filters = $request->only(['from', 'to', 'service', 'status', 'type', 'region', 'search']);
        $rows = $this->fetchPaged($request, 'mouvements', '/api/movements', $filters, $this->cap($format));

        $headings = ['Date', 'Type', 'Statut', 'Service origine', 'Service destination',
            'Motif', 'Région', 'Bien (uuid)', 'Demandé par'];

        $data = array_map(fn ($m) => [
            $this->date($m['movement_date'] ?? null),
            $m['type']['label'] ?? $m['type']['code'] ?? '',
            $m['status'] ?? '',
            $m['origin_service'] ?? '',
            $m['destination_service'] ?? '',
            $m['motif'] ?? '',
            $m['region'] ?? '',
            $m['asset_uuid'] ?? '',
            $m['requested_by_name'] ?? '',
        ], $rows);

        return $this->respond($request, 'mouvements', 'Mouvements', $headings, $data, $filters, $format);
    }

    public function campagnes(Request $request): Response
    {
        $this->authorizeExport($request);

        $format = strtolower((string) $request->input('format', 'pdf'));
        abort_unless($format === 'pdf', 400, 'Export Excel non disponible pour les campagnes.');

        $filters = $request->only(['search', 'region', 'status']);

        // Campagnes
        $campaigns = $this->fetchPaged($request, 'inventaire', '/api/campaigns', $filters, self::EXCEL_MAX_ROWS);
        $campaignNames = [];
        foreach ($campaigns as $c) {
            $campaignNames[$c['id']] = $c['name'] ?? '';
        }

        // Écarts (toutes campagnes confondues, regroupés côté vue)
        $discrepancies = $this->fetchPaged($request, 'inventaire', '/api/discrepancies', [], self::EXCEL_MAX_ROWS);

        $sections = [];

        $headingsCampagnes = ['Campagne', 'Région', 'Statut', 'Début', 'Fin', 'Créée par',
            'Présents', 'Absents', 'En attente', 'Écarts ouverts'];
        $rowsCampagnes = array_map(fn ($c) => [
            $c['name'] ?? '',
            $c['region'] ?? 'Toutes régions',
            $c['status'] ?? '',
            $this->date($c['start_date'] ?? null),
            $this->date($c['end_date'] ?? null),
            $c['created_by_name'] ?? '',
            $c['present_count'] ?? 0,
            $c['absent_count'] ?? 0,
            $c['pending_count'] ?? 0,
            $c['open_discrepancies'] ?? 0,
        ], $campaigns);
        $sections[] = ['title' => 'Campagnes d\'inventaire', 'headings' => $headingsCampagnes, 'rows' => $rowsCampagnes];

        $headingsEcarts = ['Campagne', 'Type', 'Statut', 'Bien (uuid)', 'Déclaré par', 'Description', 'Résolu par'];
        $rowsEcarts = array_map(fn ($d) => [
            $campaignNames[$d['campaign_id'] ?? ''] ?? ($d['campaign']['name'] ?? ''),
            $d['type'] ?? '',
            $d['status'] ?? '',
            $d['asset_uuid'] ?? '',
            $d['reported_by_name'] ?? '',
            $d['description'] ?? '',
            $d['resolved_by_name'] ?? '',
        ], $discrepancies);
        $sections[] = ['title' => 'Écarts constatés', 'headings' => $headingsEcarts, 'rows' => $rowsEcarts];

        return $this->respondSections($request, 'campagnes', 'Campagnes et écarts', $sections, $filters);
    }

    // ---------------------------------------------------------------

    private function authorizeExport(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('reports.export'), 403);
    }

    private function format(Request $request, array $allowed): string
    {
        $format = strtolower((string) $request->input('format', 'pdf'));
        abort_unless(in_array($format, $allowed, true), 400, 'Format d\'export non supporté.');

        return $format;
    }

    private function cap(string $format): int
    {
        // PDF : on récupère une ligne de plus que la limite pour savoir
        // qu'on a tronqué ; Excel : plafond de sécurité.
        return $format === 'pdf' ? self::PDF_MAX_ROWS + 1 : self::EXCEL_MAX_ROWS;
    }

    /**
     * Récupère les pages d'un endpoint paginé jusqu'au plafond.
     * Jamais de get() global non borné : on s'arrête à $cap lignes.
     */
    private function fetchPaged(Request $request, string $service, string $path, array $filters, int $cap): array
    {
        $rows = [];
        $page = 1;

        while (count($rows) < $cap) {
            $res = ServiceGateway::for($service)->get(
                $request->user(), $request, $path,
                $filters + ['per_page' => self::PER_PAGE, 'page' => $page]
            );

            if (! ($res['ok'] ?? false)) {
                break;
            }

            $payload = $res['data'] ?? [];
            $items = $payload['data'] ?? (array) $payload;
            if (! is_array($items) || $items === []) {
                break;
            }

            foreach ($items as $item) {
                $rows[] = $item;
                if (count($rows) >= $cap) {
                    break 2;
                }
            }

            $lastPage = (int) ($payload['last_page'] ?? 1);
            if ($page >= $lastPage) {
                break;
            }
            $page++;
        }

        return $rows;
    }

    private function respond(Request $request, string $type, string $title, array $headings, array $rows, array $filters, string $format): Response
    {
        $limit = $format === 'pdf' ? self::PDF_MAX_ROWS : self::EXCEL_MAX_ROWS;
        $truncated = count($rows) > $limit;
        $rows = array_slice($rows, 0, $limit);

        if ($rows === []) {
            $rows = [['Aucune donnée']];
        }

        $filename = $this->filename($type);
        $filtersLabel = $this->filtersLabel($filters);

        try {
            if ($format === 'xlsx') {
                $response = Excel::download(
                    new SimpleExport($headings, $rows, $title),
                    $filename.'.xlsx'
                );
            } else {
                $response = Pdf::loadView('exports.pdf', [
                    'project' => self::PROJECT,
                    'title' => $title,
                    'generatedAt' => now()->format('d/m/Y H:i'),
                    'filtersLabel' => $filtersLabel,
                    'sections' => [[
                        'title' => null,
                        'headings' => $headings,
                        'rows' => $rows,
                        'empty' => $rows === [['Aucune donnée']],
                    ]],
                    'truncated' => $truncated,
                    'rowLimit' => self::PDF_MAX_ROWS,
                ])->setPaper('a4', 'landscape')
                  ->setOptions(['isPhpEnabled' => true])
                  ->download($filename.'.pdf');
            }

            $this->audit($request, $type, $format, $filters, count($rows), true);

            return $response;
        } catch (\Throwable $e) {
            $this->audit($request, $type, $format, $filters, count($rows), false);
            throw $e;
        }
    }

    private function respondSections(Request $request, string $type, string $title, array $sections, array $filters): Response
    {
        $filename = $this->filename($type);
        $filtersLabel = $this->filtersLabel($filters);
        $totalRows = array_sum(array_map(fn ($s) => count($s['rows']), $sections));
        $empty = $totalRows === 0;

        foreach ($sections as &$s) {
            $s['rows'] = $s['rows'] === [] ? [['Aucune donnée']] : $s['rows'];
            $s['empty'] = $s['rows'] === [['Aucune donnée']];
        }
        unset($s);

        try {
            $response = Pdf::loadView('exports.pdf', [
                'project' => self::PROJECT,
                'title' => $title,
                'generatedAt' => now()->format('d/m/Y H:i'),
                'filtersLabel' => $filtersLabel,
                'sections' => $sections,
                'truncated' => false,
            ])->setPaper('a4', 'landscape')
              ->setOptions(['isPhpEnabled' => true])
              ->download($filename.'.pdf');

            $this->audit($request, $type, 'pdf', $filters, $totalRows, true);

            return $response;
        } catch (\Throwable $e) {
            $this->audit($request, $type, 'pdf', $filters, $totalRows, false);
            throw $e;
        }
    }

    private function audit(Request $request, string $type, string $format, array $filters, int $rows, bool $ok): void
    {
        try {
            AuditLogger::log('report.exported', $request->user(), 'Report', $type, null, [
                'type' => $type,
                'format' => $format,
                'filters' => $filters,
                'rows' => $rows,
                'success' => $ok,
            ], $request);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('audit report.exported échoué', ['error' => $e->getMessage()]);
        }
    }

    private function filename(string $type): string
    {
        $base = 'export_'.$type.'_'.now()->format('Ymd_His');

        return preg_replace('/[^A-Za-z0-9_-]+/', '_', $base);
    }

    private function filtersLabel(array $filters): string
    {
        $filters = array_filter($filters, fn ($v) => $v !== null && $v !== '');

        return $filters === [] ? 'Aucun filtre' : collect($filters)->map(fn ($v, $k) => "$k=$v")->implode(' · ');
    }

    private function date(?string $value): string
    {
        if (! $value) {
            return '';
        }
        try {
            return \Illuminate\Support\Carbon::parse($value)->format('d/m/Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    }

    private function money($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return number_format((float) $value, 0, ',', ' ').' €';
    }
}
