@extends('layouts.app')

@section('titre', 'Mouvements')
@section('fil-ariane', 'Mouvements')
@section('titre-page', 'Mouvements patrimoniaux')
@section('sous-titre', 'Affectations, transferts, réparations et sorties — création et validation selon vos permissions.')

@section('content')

@php($statuts = ['en_attente' => 'En attente', 'valide' => 'Validé', 'rejete' => 'Rejeté', 'confirme' => 'Confirmé'])
@php($badgeStatut = fn($s) => match($s) { 'valide', 'confirme' => 'ok', 'rejete' => 'bad', default => 'warn' })

@if(!$result['ok'])
    <div class="alerte erreur">
        {{ $result['message'] !== '' ? $result['message'] : 'Impossible de charger les mouvements.' }}
        @if($result['status'] === 403)
            Votre compte ne dispose pas de la permission de consultation des mouvements.
        @elseif(in_array($result['status'], [0, 502], true))
            Le service mouvements est injoignable pour le moment. Réessayez ultérieurement.
        @endif
    </div>
@else

<form class="recherche" method="GET" action="/mouvements" role="search">
    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Motif, service…" aria-label="Rechercher un mouvement" style="max-width:280px">
    <select name="status" style="padding:.6rem .9rem;border:1px solid var(--bordure);border-radius:8px;font-family:inherit">
        <option value="">Tous les statuts</option>
        @foreach($statuts as $code => $label)
            <option value="{{ $code }}" @selected(($filters['status'] ?? '') === $code)>{{ $label }}</option>
        @endforeach
    </select>
    <input type="text" name="region" value="{{ $filters['region'] ?? '' }}" placeholder="Région" style="max-width:140px;padding:.6rem .9rem;border:1px solid var(--bordure);border-radius:8px;font-family:inherit">
    <button type="submit">Filtrer</button>
    <a href="/mouvements" class="btn-logout" style="text-decoration:none; display:inline-flex; align-items:center;">Effacer</a>
    @if(auth()->user()?->hasPermission('movements.create'))
        <a href="/mouvements/creer" class="btn" style="margin-left:auto">+ Nouveau mouvement</a>
    @endif
</form>

<div class="carte" style="padding:0; overflow-x:auto;">
    <table class="liste">
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Motif</th>
                <th>Statut</th>
                <th>Région</th>
                <th>Services</th>
            </tr>
        </thead>
        <tbody>
            @forelse($movements as $m)
                <tr>
                    <td style="white-space:nowrap">{{ !empty($m['movement_date']) ? \Illuminate\Support\Carbon::parse($m['movement_date'])->format('d/m/Y') : '—' }}</td>
                    <td>{{ $m['type']['label'] ?? $m['type']['code'] ?? '—' }}</td>
                    <td><a class="fiche" href="/mouvements/{{ $m['id'] }}">{{ \Illuminate\Support\Str::limit($m['motif'] ?? '—', 60) }}</a></td>
                    <td><span class="badge {{ $badgeStatut($m['status'] ?? '') }}">{{ $statuts[$m['status'] ?? ''] ?? ($m['status'] ?? '—') }}</span></td>
                    <td>{{ $m['region'] ?? '—' }}</td>
                    <td style="font-size:.82rem">{{ $m['origin_service'] ?? '—' }} → {{ $m['destination_service'] ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="vide" style="text-align:center; padding:2rem;">Aucun mouvement trouvé.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('partials.pagination', ['paginator' => $paginator])

@endif
@endsection
