{{-- Formulaire partagé création / modification d'un bien.
     Attend : $asset (array, optionnel pour préremplir), $categories, $locations, $optionsOk --}}
@php
    $asset = $asset ?? [];
    $isEdit = !empty($asset['id']);
    $val = fn (string $field, $default = '') => old($field, $isEdit ? ($asset[$field] ?? $default) : $default);
    $dateVal = function (string $field) use ($isEdit, $asset) {
        $raw = old($field, $isEdit ? ($asset[$field] ?? '') : '');
        if (! $raw) return '';
        try { return \Illuminate\Support\Carbon::parse($raw)->format('Y-m-d'); }
        catch (\Throwable) { return ''; }
    };
    $types = ['meuble' => 'Meuble', 'immeuble' => 'Immeuble'];
    $conditions = ['bon' => 'Bon état', 'usage' => 'Usagé', 'abime' => 'Abîmé', 'hors_service' => 'Hors service'];
    $statuts = ['actif' => 'Actif', 'en_panne' => 'En panne', 'reforme' => 'Réformé', 'perdu' => 'Perdu', 'sorti' => 'Sorti'];
    if ($isEdit) { $statuts['archive'] = 'Archivé'; }

    // Aplati des catégories (parents puis enfants indentés)
    $flatCats = [];
    foreach ($categories as $c) {
        $flatCats[] = ['id' => $c['id'], 'label' => $c['name']];
        foreach ($c['children'] ?? [] as $enfant) {
            $flatCats[] = ['id' => $enfant['id'], 'label' => '— '.$enfant['name']];
        }
    }
@endphp

@if(!$optionsOk)
    <div class="alerte info">Le service patrimoine est injoignable : les listes de catégories et localisations peuvent être incomplètes. Vous pouvez tout de même saisir les champs texte.</div>
@endif

<form method="POST" action="{{ $isEdit ? '/patrimoine/'.$asset['id'] : '/patrimoine' }}" class="carte">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <h3>{{ $isEdit ? 'Modifier la fiche' : 'Nouveau bien' }}</h3>

    <div class="form">
        <div>
            <label for="name">Désignation (nom du bien) *</label>
            <input type="text" id="name" name="name" required maxlength="255" value="{{ $val('name') }}">
            @error('name')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="type">Type de bien *</label>
            <select id="type" name="type" required>
                <option value="">— Choisir —</option>
                @foreach($types as $k => $label)
                    <option value="{{ $k }}" @selected(old('type', $isEdit ? ($asset['type'] ?? '') : '') === $k)>{{ $label }}</option>
                @endforeach
            </select>
            @error('type')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="category_id">Catégorie <span class="optionnel">(optionnel)</span></label>
            <select id="category_id" name="category_id">
                <option value="">— Aucune —</option>
                @foreach($flatCats as $cat)
                    <option value="{{ $cat['id'] }}" @selected((string) old('category_id', $isEdit ? ($asset['category_id'] ?? '') : '') === (string) $cat['id'])>{{ $cat['label'] }}</option>
                @endforeach
            </select>
            @error('category_id')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="serial_number">N° de série <span class="optionnel">(optionnel)</span></label>
            <input type="text" id="serial_number" name="serial_number" maxlength="100" value="{{ $val('serial_number') }}">
            @error('serial_number')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="acquisition_date">Date d'acquisition <span class="optionnel">(optionnel)</span></label>
            <input type="date" id="acquisition_date" name="acquisition_date" value="{{ $dateVal('acquisition_date') }}">
            @error('acquisition_date')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="acquisition_value">Valeur d'acquisition (FCFA) <span class="optionnel">(optionnel)</span></label>
            <input type="number" id="acquisition_value" name="acquisition_value" min="0" step="1" value="{{ $val('acquisition_value') }}">
            @error('acquisition_value')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="condition">État</label>
            <select id="condition" name="condition">
                <option value="">— Inchangé —</option>
                @foreach($conditions as $k => $label)
                    <option value="{{ $k }}" @selected(old('condition', $isEdit ? ($asset['condition'] ?? '') : '') === $k)>{{ $label }}</option>
                @endforeach
            </select>
            @error('condition')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="status">Statut</label>
            <select id="status" name="status">
                <option value="">— Inchangé —</option>
                @foreach($statuts as $k => $label)
                    <option value="{{ $k }}" @selected(old('status', $isEdit ? ($asset['status'] ?? '') : 'actif') === $k)>{{ $label }}</option>
                @endforeach
            </select>
            @error('status')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="location_id">Localisation <span class="optionnel">(optionnel)</span></label>
            <select id="location_id" name="location_id">
                <option value="">— Non localisé —</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc['id'] }}" @selected((string) old('location_id', $isEdit ? ($asset['location_id'] ?? '') : '') === (string) $loc['id'])>
                        {{ $loc['name'] }}@if(!empty($loc['region'])) — {{ $loc['region'] }}@endif
                    </option>
                @endforeach
            </select>
            @error('location_id')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="assigned_service">Service affecté <span class="optionnel">(optionnel)</span></label>
            <input type="text" id="assigned_service" name="assigned_service" maxlength="150" value="{{ $val('assigned_service') }}" placeholder="Ex. Direction des finances">
            @error('assigned_service')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="responsible_name">Responsable de garde <span class="optionnel">(optionnel)</span></label>
            <input type="text" id="responsible_name" name="responsible_name" maxlength="150" value="{{ $val('responsible_name') }}">
            @error('responsible_name')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="latitude">Latitude <span class="optionnel">(optionnel)</span></label>
            <input type="number" id="latitude" name="latitude" step="any" min="-90" max="90" value="{{ $val('latitude') }}">
            @error('latitude')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>

        <div>
            <label for="longitude">Longitude <span class="optionnel">(optionnel)</span></label>
            <input type="number" id="longitude" name="longitude" step="any" min="-180" max="180" value="{{ $val('longitude') }}">
            @error('longitude')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="actions">
        <button type="submit" class="btn">{{ $isEdit ? 'Enregistrer les modifications' : 'Créer le bien' }}</button>
        <a class="btn secondaire" href="{{ $isEdit ? '/patrimoine/'.$asset['id'] : '/patrimoine' }}">Annuler</a>
    </div>
</form>
