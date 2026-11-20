@extends('layouts.app')

@section('titre', 'Nouvelle campagne')
@section('fil-ariane', 'Inventaires / Création')
@section('titre-page', 'Créer une campagne d\'inventaire')
@section('sous-titre', 'La campagne démarre en brouillon : vous pourrez la lancer depuis sa fiche.')

@section('content')
<a class="retour" href="/inventaires">← Retour aux campagnes</a>

<form method="POST" action="/inventaires" class="carte">
    @csrf
    <h3>Campagne</h3>

    <div class="form">
        <div class="pleine">
            <label for="name">Nom de la campagne *</label>
            <input type="text" id="name" name="name" required maxlength="255" value="{{ old('name') }}" placeholder="Ex. Inventaire annuel 2026 — Maritime">
            @error('name')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div class="pleine">
            <label for="description">Description <span class="optionnel">(optionnel)</span></label>
            <textarea id="description" name="description" maxlength="2000">{{ old('description') }}</textarea>
            @error('description')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="region">Région concernée <span class="optionnel">(optionnel)</span></label>
            <select id="region" name="region">
                <option value="">— Toutes régions —</option>
                @foreach($regions as $k => $label)
                    <option value="{{ $k }}" @selected(old('region') === $k)>{{ $label }}</option>
                @endforeach
            </select>
            @error('region')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="start_date">Date de début <span class="optionnel">(optionnel)</span></label>
            <input type="date" id="start_date" name="start_date" value="{{ old('start_date') }}">
            @error('start_date')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="end_date">Date de fin <span class="optionnel">(optionnel)</span></label>
            <input type="date" id="end_date" name="end_date" value="{{ old('end_date') }}">
            <div class="aide-champ">La date de fin doit être postérieure ou égale à la date de début.</div>
            @error('end_date')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="actions">
        <button type="submit" class="btn">Créer la campagne</button>
        <a class="btn secondaire" href="/inventaires">Annuler</a>
    </div>
</form>
@endsection
