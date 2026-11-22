@extends('layouts.app')

@section('titre', 'Campagne d\'inventaire')
@section('fil-ariane', 'Inventaires / Campagne')
@section('titre-page', $campaign['name'] ?? 'Campagne d\'inventaire')
@section('sous-titre', $campaign['description'] ?? '')

@section('content')

@php($statuts = ['brouillon' => 'Brouillon', 'en_cours' => 'En cours', 'terminee' => 'Terminée', 'cloturee' => 'Clôturée'])
@php($statutItem = ['en_attente' => ['En attente',''], 'present' => ['Présent','ok'], 'absent' => ['Absent','bad'], 'endommage' => ['Endommagé','warn'], 'non_concerne' => ['Non concerné','']])

<a class="retour" href="/inventaires">← Retour aux campagnes</a>

@if(!$result['ok'] || !$campaign)
    <div class="alerte erreur">
        @if(in_array($result['status'] ?? 0, [403, 404], true))
            Cette campagne est introuvable ou ne vous est pas accessible.
        @else
            {{ $result['message'] !== '' ? $result['message'] : 'Impossible de charger la campagne.' }}
        @endif
    </div>
@else

@php($campagneStatut = $campaign['status'] ?? '')
@if(($campagneStatut === 'brouillon' && ($canManage ?? false))
    || ($campagneStatut === 'en_cours' && ($canManage ?? false))
    || ($campagneStatut === 'terminee' && ($canValidate ?? false)))
<div class="actions" style="margin-top:0;margin-bottom:1.2rem">
    @if($campagneStatut === 'brouillon' && ($canManage ?? false))
        <form method="POST" action="/inventaires/{{ $campaign['id'] }}/demarrer">
            @csrf
            <button type="submit" class="btn">Démarrer la campagne</button>
        </form>
    @endif
    @if($campagneStatut === 'en_cours' && ($canManage ?? false))
        <form method="POST" action="/inventaires/{{ $campaign['id'] }}/cloturer" onsubmit="return confirm('Clôturer la campagne ? Les écarts des biens non scannés seront générés.');">
            @csrf
            <button type="submit" class="btn">Clôturer la campagne</button>
        </form>
        <a class="btn secondaire" href="/scan">Ouvrir le scanner</a>
    @endif
    @if($campagneStatut === 'terminee' && ($canValidate ?? false))
        <form method="POST" action="/inventaires/{{ $campaign['id'] }}/valider" onsubmit="return confirm('Valider définitivement cette campagne ?');">
            @csrf
            <button type="submit" class="btn">Valider la campagne</button>
        </form>
    @endif
</div>
@endif

@if($campagneStatut === 'brouillon' && ($canManage ?? false))
<div class="carte">
    <h3>Ajouter un bien à la campagne</h3>
    <form method="POST" action="/inventaires/{{ $campaign['id'] }}/items">
        @csrf
        <div class="form">
            <div class="pleine">
                <label for="asset_uuid">Bien *</label>
                <select id="asset_uuid" name="asset_uuid" required>
                    <option value="">— Choisir un bien —</option>
                    @foreach($assets as $a)
                        <option value="{{ $a['id'] ?? '' }}" @selected(old('asset_uuid') === ($a['id'] ?? ''))>
                            {{ $a['reference'] ?? '—' }} — {{ $a['name'] ?? 'Bien' }}
                        </option>
                    @endforeach
                </select>
                @error('asset_uuid')<div class="erreur-champ">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="expected_service">Service attendu <span class="optionnel">(optionnel)</span></label>
                <input type="text" id="expected_service" name="expected_service" maxlength="255" value="{{ old('expected_service') }}">
                @error('expected_service')<div class="erreur-champ">{{ $message }}</div>@enderror
            </div>
            <div class="pleine">
                <label for="notes">Notes <span class="optionnel">(optionnel)</span></label>
                <textarea id="notes" name="notes" maxlength="2000">{{ old('notes') }}</textarea>
                @error('notes')<div class="erreur-champ">{{ $message }}</div>@enderror
            </div>
        </div>
        @error('item')<div class="alerte erreur">{{ $message }}</div>@enderror
        <div class="actions">
            <button type="submit" class="btn">Ajouter le bien</button>
        </div>
    </form>
</div>
@endif

<div class="carte">
    <h3>Campagne</h3>
    <div class="grille-fiche">
        <div class="champ"><div class="k">Statut</div><div class="v"><span class="badge">{{ $statuts[$campaign['status'] ?? ''] ?? ($campaign['status'] ?? '—') }}</span></div></div>
        <div class="champ"><div class="k">Région</div><div class="v">{{ $campaign['region'] ?? '—' }}</div></div>
        <div class="champ"><div class="k">Début</div><div class="v">{{ !empty($campaign['start_date']) ? \Illuminate\Support\Carbon::parse($campaign['start_date'])->format('d/m/Y') : '—' }}</div></div>
        <div class="champ"><div class="k">Fin</div><div class="v">{{ !empty($campaign['end_date']) ? \Illuminate\Support\Carbon::parse($campaign['end_date'])->format('d/m/Y') : '—' }}</div></div>
        <div class="champ"><div class="k">Biens suivis</div><div class="v">{{ $campaign['items_count'] ?? count($items) }}</div></div>
        <div class="champ"><div class="k">Écarts ouverts</div><div class="v">{{ $campaign['open_discrepancies'] ?? $campaign['discrepancies_count'] ?? '—' }}</div></div>
    </div>
    <div class="chips" style="margin-top:1rem">
        <span class="chip">Présents : {{ $campaign['present_count'] ?? 0 }}</span>
        <span class="chip perm">Absents : {{ $campaign['absent_count'] ?? 0 }}</span>
        <span class="chip">En attente : {{ $campaign['pending_count'] ?? 0 }}</span>
    </div>
</div>

<div class="carte" style="padding:0; overflow-x:auto;">
    <h3 style="padding:1rem 1rem 0">Biens de la campagne</h3>
    @if(!$itemsResult['ok'])
        <p class="vide" style="padding:1rem">Impossible de charger la liste des biens suivis.</p>
    @else
    <table class="liste" style="margin-top:.6rem">
        <thead>
            <tr>
                <th>Référence</th>
                <th>Désignation</th>
                <th>Service attendu</th>
                <th>Statut</th>
                <th>Relevé par</th>
                <th>Date du relevé</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $it)
                <tr>
                    <td>{{ $it['asset_reference'] ?? '—' }}</td>
                    <td>{{ $it['asset_name'] ?? '—' }}</td>
                    <td>{{ $it['expected_service'] ?? '—' }}</td>
                    <td><span class="badge {{ $statutItem[$it['status'] ?? ''][1] ?? '' }}">{{ $statutItem[$it['status'] ?? ''][0] ?? ($it['status'] ?? '—') }}</span></td>
                    <td>{{ $it['scanned_by_name'] ?? '—' }}</td>
                    <td style="white-space:nowrap">{{ !empty($it['scanned_at']) ? \Illuminate\Support\Carbon::parse($it['scanned_at'])->format('d/m/Y H:i') : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="vide" style="text-align:center; padding:2rem;">Aucun bien suivi dans cette campagne.</td></tr>
            @endforelse
        </tbody>
    </table>
    @endif
</div>

@endif
@endsection
