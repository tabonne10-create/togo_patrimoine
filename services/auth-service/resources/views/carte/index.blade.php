@extends('layouts.app')

@section('titre', 'Carte du patrimoine')
@section('fil-ariane', 'Carte')
@section('titre-page', 'Carte nationale du patrimoine')
@section('sous-titre', 'Répartition réelle des biens localisés par région — lecture seule.')

@section('content')

@if(!$result['ok'])
    <div class="alerte erreur">
        {{ $result['message'] !== '' ? $result['message'] : 'Impossible de charger les données cartographiques.' }}
        @if(in_array($result['status'], [0, 502], true))
            Le service patrimoine est injoignable pour le moment. Réessayez ultérieurement.
        @endif
    </div>
@else

<div class="grille-carte">
    <div class="carte">
        <h3>Territoire national</h3>
        <figure style="margin:0;text-align:center">
            <img src="/assets/symbols/togo-regions-admin.svg" alt="Découpage administratif du Togo en cinq régions" style="max-height:340px;width:auto">
            <figcaption style="font-size:.78rem;color:var(--gris);margin-top:.5rem">
                Limites des cinq régions — source : Carte des limites administratives régionales du Togo
                (données HDX, produit avec QGIS), Wikimedia Commons, CC BY-SA 4.0 (voir <a href="/credits">crédits</a>).
            </figcaption>
        </figure>
        <p class="vide" style="font-size:.82rem;margin-top:.8rem">
            La carte affiche le découpage régional de référence. Aucun marqueur n'est positionné :
            la sélection ci-contre repose sur les données réelles des biens localisés.
        </p>
    </div>

    <div class="carte">
        <h3>Cinq régions</h3>
        <div class="regions">
            <a class="region {{ $region === null ? 'actif' : '' }}" href="/carte">
                <span class="r-nom">Toutes les régions</span>
                <span class="r-count">{{ array_sum($counts) }}{{ $nonLocalises ? ' + '.$nonLocalises.' non localisé(s)' : '' }}</span>
            </a>
            @foreach($regions as $code => $nom)
                <a class="region {{ $region === $code ? 'actif' : '' }}" href="/carte?region={{ $code }}">
                    <span class="r-nom">{{ $nom }}</span>
                    <span class="r-count">{{ $counts[$code] }} bien(s)</span>
                </a>
            @endforeach
            @if($nonLocalises > 0)
                <div class="region desactive">
                    <span class="r-nom">Non localisé(s)</span>
                    <span class="r-count">{{ $nonLocalises }} bien(s)</span>
                </div>
            @endif
        </div>
        @if($partial)
            <p class="vide" style="font-size:.78rem;margin-top:.6rem">
                Affichage partiel : le registre contient plus de biens que la page chargée ;
                les compteurs régionaux peuvent être incomplets.
            </p>
        @endif
    </div>
</div>

<div class="carte" style="padding:0; overflow-x:auto;">
    <table class="liste">
        <thead>
            <tr>
                <th>Référence</th>
                <th>Désignation</th>
                <th>Catégorie</th>
                <th>Localisation</th>
                <th>Région</th>
                <th>État</th>
            </tr>
        </thead>
        <tbody>
            @forelse($assets as $a)
                <tr>
                    <td><a class="fiche" href="/patrimoine/{{ $a['id'] }}">{{ $a['reference'] ?? '—' }}</a></td>
                    <td>{{ $a['name'] ?? '—' }}</td>
                    <td>{{ $a['category']['name'] ?? '—' }}</td>
                    <td>{{ $a['location']['name'] ?? 'Non localisé' }}</td>
                    <td>{{ $regions[$a['location']['region'] ?? ''] ?? ($a['location']['region'] ?? '—') }}</td>
                    <td><span class="badge {{ ($a['condition'] ?? '') === 'bon' ? 'ok' : (($a['condition'] ?? '') === 'hors_service' ? 'bad' : 'warn') }}">{{ $a['condition'] ?? '—' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="vide" style="text-align:center; padding:2rem;">
                    Aucun bien localisé{{ $region ? ' dans la région '.$regions[$region] : '' }}.
                </td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@endif

<style>
    .grille-carte { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem; }
    @media (max-width: 900px) { .grille-carte { grid-template-columns: 1fr; } }
    .regions { display: flex; flex-direction: column; gap: .5rem; }
    .region {
        display: flex; justify-content: space-between; align-items: center;
        padding: .8rem 1rem; border: 1.5px solid var(--bordure); border-radius: 10px;
        text-decoration: none; color: inherit; transition: border-color .15s, background .15s;
    }
    .region:hover { border-color: var(--vert); }
    .region.actif { border-color: var(--vert); background: rgba(27,107,74,.06); }
    .region.desactive { opacity: .6; cursor: default; }
    .r-nom { font-weight: 600; font-size: .95rem; }
    .r-count { font-size: .82rem; color: var(--gris); }
    .region.actif .r-count { color: var(--vert); font-weight: 700; }
</style>
@endsection
