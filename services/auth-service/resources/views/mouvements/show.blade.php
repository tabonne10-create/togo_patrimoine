@extends('layouts.app')

@section('titre', 'Mouvement')
@section('fil-ariane', 'Mouvements / Détail')
@section('titre-page', 'Détail du mouvement')
@section('sous-titre', $movement['type']['label'] ?? '')

@section('content')

<a class="retour" href="/mouvements">← Retour aux mouvements</a>

@php($statuts = ['en_attente' => 'En attente', 'valide' => 'Validé', 'rejete' => 'Rejeté', 'confirme' => 'Confirmé'])
@php($badgeStatut = fn($s) => match($s) { 'valide', 'confirme' => 'ok', 'rejete' => 'bad', default => 'warn' })

@if(!$result['ok'] || !$movement)
    <div class="alerte erreur">
        @if(($result['status'] ?? 0) === 404 || ($result['status'] ?? 0) === 403)
            Ce mouvement est introuvable ou ne vous est pas accessible.
        @else
            {{ $result['message'] !== '' ? $result['message'] : 'Impossible de charger le mouvement.' }}
        @endif
    </div>
@else

@if(($canValidate ?? false) && ($movement['status'] ?? '') === 'en_attente')
<div class="carte">
    <h3>Décision</h3>
    <p class="vide" style="margin-bottom:.8rem">Ce mouvement est en attente de validation.</p>
    <form method="POST" action="/mouvements/{{ $movement['id'] }}/valider" class="form" style="margin-bottom:1rem">
        @csrf
        <div class="pleine">
            <label for="comment_valider">Commentaire <span class="optionnel">(optionnel)</span></label>
            <input type="text" id="comment_valider" name="comment" maxlength="2000" placeholder="Motif de la validation…">
        </div>
        <div class="pleine">
            <button type="submit" class="btn">Valider le mouvement</button>
        </div>
    </form>
    <form method="POST" action="/mouvements/{{ $movement['id'] }}/rejeter">
        @csrf
        <div class="form">
            <div class="pleine">
                <label for="comment_rejeter">Motif du rejet <span class="optionnel">(optionnel)</span></label>
                <input type="text" id="comment_rejeter" name="comment" maxlength="2000" placeholder="Raison du rejet…">
            </div>
            <div class="pleine">
                <button type="submit" class="btn danger">Rejeter le mouvement</button>
            </div>
        </div>
    </form>
</div>
@endif

<div class="carte">
    <h3>Opération</h3>
    <div class="grille-fiche">
        <div class="champ"><div class="k">Type</div><div class="v">{{ $movement['type']['label'] ?? $movement['type']['code'] ?? '—' }}</div></div>
        <div class="champ"><div class="k">Statut</div><div class="v"><span class="badge {{ $badgeStatut($movement['status'] ?? '') }}">{{ $statuts[$movement['status'] ?? ''] ?? ($movement['status'] ?? '—') }}</span></div></div>
        <div class="champ"><div class="k">Date</div><div class="v">{{ !empty($movement['movement_date']) ? \Illuminate\Support\Carbon::parse($movement['movement_date'])->format('d/m/Y H:i') : '—' }}</div></div>
        <div class="champ"><div class="k">Région</div><div class="v">{{ $movement['region'] ?? '—' }}</div></div>
        <div class="champ"><div class="k">Bien concerné</div><div class="v" style="font-size:.8rem;font-weight:500">{{ $movement['asset_uuid'] ?? '—' }}</div></div>
    </div>
    <div style="margin-top:1rem">
        <div class="k" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.7px;color:var(--gris);margin-bottom:.3rem">Motif</div>
        <p style="font-size:.95rem">{{ $movement['motif'] ?? '—' }}</p>
        @if(!empty($movement['comment']))
            <p style="font-size:.88rem;color:var(--gris);margin-top:.5rem">Commentaire : {{ $movement['comment'] }}</p>
        @endif
    </div>
</div>

<div class="carte">
    <h3>Services et circuit</h3>
    <div class="grille-fiche">
        <div class="champ"><div class="k">Service d'origine</div><div class="v">{{ $movement['origin_service'] ?? '—' }}</div></div>
        <div class="champ"><div class="k">Service de destination</div><div class="v">{{ $movement['destination_service'] ?? '—' }}</div></div>
    </div>
</div>

<div class="carte">
    <h3>Acteurs</h3>
    <div class="grille-fiche">
        <div class="champ"><div class="k">Demandé par</div><div class="v">{{ $movement['requested_by_name'] ?? '—' }}</div></div>
        <div class="champ"><div class="k">Validé par</div><div class="v">{{ $movement['validated_by_name'] ?? '—' }}{{ !empty($movement['validated_at']) ? ' le '.\Illuminate\Support\Carbon::parse($movement['validated_at'])->format('d/m/Y') : '' }}</div></div>
        <div class="champ"><div class="k">Confirmé par</div><div class="v">{{ $movement['confirmed_by_name'] ?? '—' }}{{ !empty($movement['confirmed_at']) ? ' le '.\Illuminate\Support\Carbon::parse($movement['confirmed_at'])->format('d/m/Y') : '' }}</div></div>
    </div>
</div>

@php($extra = collect($movement)->only(['assignment','repair','writeOff'])->filter())
@if($extra->isNotEmpty())
<div class="carte">
    <h3>Détails liés</h3>
    <div class="grille-fiche">
        @foreach($extra as $k => $v)
            <div class="champ"><div class="k">{{ ucfirst($k) }}</div><div class="v" style="font-size:.85rem;font-weight:500">{{ is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v }}</div></div>
        @endforeach
    </div>
</div>
@endif

@endif
@endsection
