<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 18mm 14mm 20mm 14mm; }
    body {
        font-family: 'DejaVu Sans', sans-serif;
        font-size: 8.5pt;
        color: #1f2937;
    }
    .header { border-bottom: 2px solid #0f766e; padding-bottom: 6px; margin-bottom: 10px; }
    .project { font-size: 9pt; color: #0f766e; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; }
    .title { font-size: 15pt; font-weight: bold; margin-top: 2px; }
    .meta { font-size: 8pt; color: #4b5563; margin-top: 4px; }
    .meta span { margin-right: 14px; }
    .section-title { font-size: 10.5pt; font-weight: bold; color: #0f766e; margin: 12px 0 4px 0; }
    table { width: 100%; border-collapse: collapse; }
    thead th {
        background: #0f766e; color: #ffffff; font-weight: bold;
        padding: 4px 5px; text-align: left; font-size: 8pt;
    }
    tbody td { padding: 3px 5px; border-bottom: 0.5px solid #d1d5db; font-size: 8pt; }
    tbody tr:nth-child(even) { background: #f0fdfa; }
    .empty { text-align: center; color: #6b7280; font-style: italic; padding: 10px 0; }
    .note { font-size: 7.5pt; color: #92400e; background: #fffbeb; border: 0.5px solid #fbbf24;
            padding: 4px 6px; margin-top: 8px; }
</style>
</head>
<body>
<div class="header">
    <div class="project">{{ $project }} — Gestion du patrimoine public</div>
    <div class="title">{{ $title }}</div>
    <div class="meta">
        <span>FILTRES : {{ strtoupper($filtersLabel) }}</span>
        <span>GÉNÉRÉ LE : {{ strtoupper($generatedAt) }}</span>
    </div>
</div>

@foreach($sections as $section)
    @if(!empty($section['title']))
        <div class="section-title">{{ $section['title'] }}</div>
    @endif
    @if($section['empty'])
        <div class="empty">Aucune donnée</div>
    @else
        <table>
            <thead>
                <tr>
                    @foreach($section['headings'] as $h)
                        <th>{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($section['rows'] as $row)
                    <tr>
                        @foreach($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endforeach

@if($truncated ?? false)
    <div class="note">Export limité aux {{ $rowLimit ?? 500 }} premières lignes.
        Utilisez le format Excel pour le jeu de données complet.</div>
@endif

<script type="text/php">
if (isset($pdf)) {
    $pdf->page_text(40, $pdf->get_height() - 25, "Page {PAGE_NUM} / {PAGE_COUNT}", null, 7, [0.4, 0.4, 0.4]);
}
</script>
</body>
</html>
