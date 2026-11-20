@extends('layouts.app')

@section('titre', 'Nouveau mouvement')
@section('fil-ariane', 'Mouvements / Création')
@section('titre-page', 'Enregistrer un mouvement')
@section('sous-titre', 'Affectation, transfert, réparation ou sortie du patrimoine. Le mouvement sera en attente de validation.')

@section('content')
<a class="retour" href="/mouvements">← Retour aux mouvements</a>

<form method="POST" action="/mouvements" class="carte">
    @csrf
    <h3>Opération</h3>

    <div class="form">
        <div>
            <label for="operation">Type d'opération *</label>
            <select id="operation" name="operation" required>
                <option value="">— Choisir —</option>
                <optgroup label="Mouvements entre services">
                    <option value="affectation" @selected(old('operation') === 'affectation')>Affectation à un service</option>
                    <option value="transfert" @selected(old('operation') === 'transfert')>Transfert entre services</option>
                </optgroup>
                <optgroup label="Maintenance">
                    <option value="reparation" @selected(old('operation') === 'reparation')>Déclaration de panne / réparation</option>
                </optgroup>
                <optgroup label="Sortie du patrimoine">
                    <option value="reforme" @selected(old('operation') === 'reforme')>Réforme</option>
                    <option value="cession" @selected(old('operation') === 'cession')>Cession</option>
                    <option value="destruction" @selected(old('operation') === 'destruction')>Destruction</option>
                    <option value="perte" @selected(old('operation') === 'perte')>Perte</option>
                    <option value="sortie_definitive" @selected(old('operation') === 'sortie_definitive')>Sortie définitive</option>
                </optgroup>
            </select>
            @error('operation')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="asset_code">Bien concerné *</label>
            <input type="text" id="asset_code" name="asset_code" required maxlength="200"
                   value="{{ old('asset_code') }}" placeholder="Référence, n° de série ou QR code">
            <div class="aide-champ">Ex. PAT-2026-00042 ou le contenu du QR code collé sur le bien.</div>
            @error('asset_code')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div data-op="affectation,transfert">
            <label for="from_service">Service d'origine <span class="optionnel">(optionnel)</span></label>
            <input type="text" id="from_service" name="from_service" maxlength="255" value="{{ old('from_service') }}">
            @error('from_service')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div data-op="affectation,transfert">
            <label for="to_service">Service de destination *</label>
            <input type="text" id="to_service" name="to_service" maxlength="255" value="{{ old('to_service') }}" placeholder="Ex. Direction des affaires sociales">
            @error('to_service')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div data-op="reparation">
            <label for="description">Description de la panne *</label>
            <textarea id="description" name="description" maxlength="2000">{{ old('description') }}</textarea>
            @error('description')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div data-op="reparation">
            <label for="cost">Coût estimé (FCFA) <span class="optionnel">(optionnel)</span></label>
            <input type="number" id="cost" name="cost" min="0" step="1" value="{{ old('cost') }}">
            @error('cost')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div data-op="reforme,cession,destruction,perte,sortie_definitive">
            <label for="decision_reference">Référence de la décision <span class="optionnel">(optionnel)</span></label>
            <input type="text" id="decision_reference" name="decision_reference" maxlength="255" value="{{ old('decision_reference') }}" placeholder="Ex. arrêté n° 2026-015">
            @error('decision_reference')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="movement_date">Date de l'opération <span class="optionnel">(optionnel)</span></label>
            <input type="date" id="movement_date" name="movement_date" value="{{ old('movement_date') }}">
            @error('movement_date')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div class="pleine">
            <label for="motif">Motif *</label>
            <textarea id="motif" name="motif" required maxlength="2000">{{ old('motif') }}</textarea>
            @error('motif')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div class="pleine">
            <label for="comment">Commentaire <span class="optionnel">(optionnel)</span></label>
            <textarea id="comment" name="comment" maxlength="2000">{{ old('comment') }}</textarea>
            @error('comment')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="actions">
        <button type="submit" class="btn">Créer le mouvement</button>
        <a class="btn secondaire" href="/mouvements">Annuler</a>
    </div>
</form>

<script>
// Affiche uniquement les champs utiles au type d'opération choisi.
(function () {
    var select = document.getElementById('operation');
    var fields = document.querySelectorAll('[data-op]');
    function sync() {
        var ops = (select.value || '').split(',');
        fields.forEach(function (el) {
            var allowed = (el.getAttribute('data-op') || '').split(',');
            var show = allowed.indexOf(select.value) !== -1;
            el.style.display = show ? '' : 'none';
            el.querySelectorAll('input, textarea, select').forEach(function (input) {
                input.disabled = !show;
            });
        });
    }
    select.addEventListener('change', sync);
    sync();
})();
</script>
@endsection
