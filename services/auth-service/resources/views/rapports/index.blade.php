@extends('layouts.app')

@section('titre', 'Rapports')
@section('fil-ariane', 'Rapports')
@section('titre-page', 'Rapports et indicateurs')
@section('sous-titre', 'Agrégats calculés sur les données réelles des services — lecture seule.')

@section('content')

<div class="carte">
    <h3>Patrimoine — {{ $nbBiens }} bien(s) répertorié(s)</h3>
    @if($patrimoinePartial)
        <p class="vide" style="font-size:.82rem">Comptage partiel : le registre contient plus de biens que la page chargée.</p>
    @endif
    @if(!$patrimoineOk)
        <p class="vide">Source patrimoine indisponible — chiffres non affichés.</p>
    @else
        <div class="grille-carte" style="margin-bottom:0">
            <div>
                <h3 style="font-size:.9rem">Par région</h3>
                <ul class="historique">
                    @forelse($parRegion as $region => $n)
                        <li><strong>{{ $region === 'non_localise' ? 'Non localisé(s)' : $region }}</strong> — {{ $n }} bien(s)</li>
                    @empty
                        <li class="vide">Aucun bien.</li>
                    @endforelse
                </ul>
            </div>
            <div>
                <h3 style="font-size:.9rem">Par état</h3>
                <ul class="historique">
                    @forelse($parEtat as $etat => $n)
                        <li><strong>{{ $etat }}</strong> — {{ $n }} bien(s)</li>
                    @empty
                        <li class="vide">Aucun bien.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    @endif
</div>

<div class="carte">
    <h3>Mouvements — {{ $nbMouvements }} enregistrement(s)</h3>
    @if(!$mouvementsOk)
        <p class="vide">Source mouvements indisponible — chiffres non affichés.</p>
    @else
        <ul class="historique">
            @forelse($parStatutMvt as $statut => $n)
                <li><strong>{{ $statut }}</strong> — {{ $n }} mouvement(s)</li>
            @empty
                <li class="vide">Aucun mouvement.</li>
            @endforelse
        </ul>
        <p class="vide" style="font-size:.82rem;margin-top:.6rem">Détail : <a href="/mouvements">liste des mouvements</a>.</p>
    @endif
</div>

<div class="carte">
    <h3>Inventaires — {{ count($campagnes) }} campagne(s)</h3>
    @if(!$inventaireOk)
        <p class="vide">Source inventaire indisponible — chiffres non affichés.</p>
    @else
        <ul class="historique">
            @forelse($parStatutCampagne as $statut => $n)
                <li><strong>{{ $statut }}</strong> — {{ $n }} campagne(s)</li>
            @empty
                <li class="vide">Aucune campagne.</li>
            @endforelse
        </ul>
        <table class="liste" style="margin-top:.8rem">
            <thead><tr><th>Campagne</th><th>Région</th><th>Statut</th><th>Début</th><th>Fin</th></tr></thead>
            <tbody>
                @foreach($campagnes as $c)
                    <tr>
                        <td><a class="fiche" href="/inventaires/{{ $c['id'] }}">{{ $c['name'] ?? '—' }}</a></td>
                        <td>{{ $c['region'] ?? '—' }}</td>
                        <td><span class="badge">{{ $c['status'] ?? '—' }}</span></td>
                        <td>{{ !empty($c['start_date']) ? \Illuminate\Support\Carbon::parse($c['start_date'])->format('d/m/Y') : '—' }}</td>
                        <td>{{ !empty($c['end_date']) ? \Illuminate\Support\Carbon::parse($c['end_date'])->format('d/m/Y') : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

@if($canExport)
<div class="carte" style="margin-bottom:16px">
    <h3 style="font-size:1rem">Exports</h3>
    <p class="vide" style="font-size:.85rem;margin-bottom:10px">
        Génération à la volée — aucun fichier n'est conservé sur le serveur.
        Le PDF est limité à 500 lignes ; utilisez Excel pour les volumes importants.
    </p>
    <div style="display:flex;flex-wrap:wrap;gap:8px">
        <a class="btn" href="{{ route('exports.biens', ['format' => 'xlsx']) }}">Biens — Excel</a>
        <a class="btn" href="{{ route('exports.biens', ['format' => 'pdf']) }}">Biens — PDF</a>
        <a class="btn" href="{{ route('exports.mouvements', ['format' => 'xlsx']) }}">Mouvements — Excel</a>
        <a class="btn" href="{{ route('exports.mouvements', ['format' => 'pdf']) }}">Mouvements — PDF</a>
        <a class="btn" href="{{ route('exports.campagnes', ['format' => 'pdf']) }}">Campagnes + écarts — PDF</a>
    </div>
</div>
@endif

<div class="alerte info" style="font-size:.85rem">
    Rapport généré à partir des données en base à l'instant de la consultation.
    Aucun graphique n'est affiché sans donnée réelle.
</div>

@endsection
