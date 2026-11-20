@extends('layouts.app')

@section('titre', 'Inventaires')
@section('fil-ariane', 'Inventaires')
@section('titre-page', 'Campagnes d\'inventaire')
@section('sous-titre', 'Campagnes, avancement et écarts — gestion du cycle de vie selon vos permissions.')

@section('content')

@php($statuts = ['brouillon' => 'Brouillon', 'en_cours' => 'En cours', 'terminee' => 'Terminée', 'cloturee' => 'Clôturée'])
@php($badgeStatut = fn($s) => match($s) { 'en_cours' => 'ok', 'terminee' => 'warn', 'cloturee' => '', default => '' })

@if(!$result['ok'])
    <div class="alerte erreur">
        {{ $result['message'] !== '' ? $result['message'] : 'Impossible de charger les campagnes.' }}
        @if($result['status'] === 403)
            Votre compte ne dispose pas de la permission de consultation des inventaires.
        @elseif(in_array($result['status'], [0, 502], true))
            Le service inventaire est injoignable pour le moment. Réessayez ultérieurement.
        @endif
    </div>
@else

<form class="recherche" method="GET" action="/inventaires" role="search">
    <input type="search" name="search" value="{{ $search }}" placeholder="Nom de la campagne…" aria-label="Rechercher une campagne" style="max-width:280px">
    <select name="status" style="padding:.6rem .9rem;border:1px solid var(--bordure);border-radius:8px;font-family:inherit">
        <option value="">Tous les statuts</option>
        @foreach($statuts as $code => $label)
            <option value="{{ $code }}" @selected($status === $code)>{{ $label }}</option>
        @endforeach
    </select>
    <button type="submit">Filtrer</button>
    <a href="/inventaires" class="btn-logout" style="text-decoration:none; display:inline-flex; align-items:center;">Effacer</a>
    @if(auth()->user()?->hasPermission('inventory.manage'))
        <a href="/inventaires/creer" class="btn" style="margin-left:auto">+ Nouvelle campagne</a>
    @endif
</form>

<div class="carte" style="padding:0; overflow-x:auto;">
    <table class="liste">
        <thead>
            <tr>
                <th>Campagne</th>
                <th>Région</th>
                <th>Période</th>
                <th>Biens suivis</th>
                <th>Présents</th>
                <th>Absents</th>
                <th>Avancement</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            @forelse($campaigns as $c)
                @php($total = (int)($c['items_count'] ?? 0))
                @php($fait = (int)($c['present_count'] ?? 0) + (int)($c['absent_count'] ?? 0))
                @php($pct = $total > 0 ? (int) round($fait / $total * 100) : 0)
                <tr>
                    <td><a class="fiche" href="/inventaires/{{ $c['id'] }}">{{ $c['name'] ?? '—' }}</a></td>
                    <td>{{ $c['region'] ?? '—' }}</td>
                    <td style="white-space:nowrap;font-size:.85rem">
                        {{ !empty($c['start_date']) ? \Illuminate\Support\Carbon::parse($c['start_date'])->format('d/m/Y') : '—' }}
                        → {{ !empty($c['end_date']) ? \Illuminate\Support\Carbon::parse($c['end_date'])->format('d/m/Y') : '—' }}
                    </td>
                    <td>{{ $total }}</td>
                    <td>{{ $c['present_count'] ?? 0 }}</td>
                    <td>{{ $c['absent_count'] ?? 0 }}</td>
                    <td style="min-width:110px">
                        <div style="background:var(--bordure);border-radius:999px;height:8px;overflow:hidden">
                            <div style="background:var(--vert);height:100%;width:{{ $pct }}%"></div>
                        </div>
                        <span style="font-size:.75rem;color:var(--gris)">{{ $pct }} %</span>
                    </td>
                    <td><span class="badge {{ $badgeStatut($c['status'] ?? '') }}">{{ $statuts[$c['status'] ?? ''] ?? ($c['status'] ?? '—') }}</span></td>
                </tr>
            @empty
                <tr><td colspan="8" class="vide" style="text-align:center; padding:2rem;">Aucune campagne trouvée.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('partials.pagination', ['paginator' => $paginator])

@endif
@endsection
