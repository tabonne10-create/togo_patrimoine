@extends('layouts.app')

@section('titre', 'Patrimoine')
@section('fil-ariane', 'Patrimoine')
@section('titre-page', 'Biens du patrimoine')
@section('sous-titre', 'Registre des biens — création et modification selon vos permissions.')

@section('content')

@if(!$result['ok'])
    <div class="alerte erreur">
        {{ $result['message'] !== '' ? $result['message'] : 'Impossible de charger les biens.' }}
        @if($result['status'] === 403)
            Votre compte ne dispose pas de la permission de consultation des biens.
        @elseif(in_array($result['status'], [0, 502], true))
            Le service patrimoine est injoignable pour le moment. Réessayez ultérieurement.
        @endif
    </div>
@else

<form class="recherche" method="GET" action="/patrimoine" role="search">
    <input type="search" name="search" value="{{ $search }}" placeholder="Rechercher : nom, référence ou n° de série…" aria-label="Rechercher un bien">
    <button type="submit">Rechercher</button>
    @if($search !== '')
        <a href="/patrimoine" class="btn-logout" style="text-decoration:none; display:inline-flex; align-items:center;">Effacer</a>
    @endif
    @if(auth()->user()?->hasPermission('assets.create'))
        <a href="/patrimoine/creer" class="btn" style="margin-left:auto">+ Nouveau bien</a>
    @endif
</form>

<div class="carte" style="padding:0; overflow-x:auto;">
    <table class="liste">
        <thead>
            <tr>
                <th>Référence</th>
                <th>Désignation</th>
                <th>Catégorie</th>
                <th>Localisation</th>
                <th>État</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            @forelse($assets as $a)
                <tr>
                    <td><a class="fiche" href="/patrimoine/{{ $a['id'] }}">{{ $a['reference'] ?? '—' }}</a></td>
                    <td>{{ $a['name'] ?? '—' }}</td>
                    <td>{{ $a['category']['name'] ?? '—' }}</td>
                    <td>
                        {{ $a['location']['name'] ?? 'Non localisé' }}
                        @if(!empty($a['location']['region']))
                            <div style="font-size:.75rem;color:var(--gris)">{{ $a['location']['region'] }}</div>
                        @endif
                    </td>
                    <td><span class="badge {{ ($a['condition'] ?? '') === 'bon' ? 'ok' : (($a['condition'] ?? '') === 'hors_service' ? 'bad' : 'warn') }}">{{ $a['condition'] ?? '—' }}</span></td>
                    <td><span class="badge">{{ $a['status'] ?? '—' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="vide" style="text-align:center; padding:2rem;">
                    Aucun bien trouvé{{ $search !== '' ? ' pour « '.$search.' »' : '' }}.
                </td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if(($paginator['last_page'] ?? 1) > 1)
<nav class="pagination" aria-label="Pagination">
    @php($links = collect($paginator['links'] ?? [])->filter(fn($l) => trim($l['label']) !== ''))
    @foreach($links as $l)
        @php($label = trim($l['label']))
        @if($label === 'pagination.previous')
            @if($l['url'])<a href="{{ $l['url'] }}" rel="prev">← Précédent</a>@else<span class="desactive">← Précédent</span>@endif
        @elseif($label === 'pagination.next')
            @if($l['url'])<a href="{{ $l['url'] }}" rel="next">Suivant →</a>@else<span class="desactive">Suivant →</span>@endif
        @elseif(is_numeric($label))
            @if($l['active'])<span class="actif">{{ $label }}</span>
            @elseif($l['url'])<a href="{{ $l['url'] }}">{{ $label }}</a>
            @else<span class="desactive">{{ $label }}</span>@endif
        @endif
    @endforeach
    <span class="info">{{ $paginator['total'] ?? count($assets) }} bien(s) — page {{ $paginator['current_page'] ?? 1 }}/{{ $paginator['last_page'] ?? 1 }}</span>
</nav>
@endif

@endif
@endsection
