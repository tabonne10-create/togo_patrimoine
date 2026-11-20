@extends('layouts.app')

@section('titre', 'Fiche bien')
@section('fil-ariane', 'Patrimoine / Fiche bien')
@section('titre-page', $asset['reference'] ?? 'Fiche bien')
@section('sous-titre', $asset['name'] ?? '')

@section('content')

<a class="retour" href="/patrimoine">← Retour à la liste des biens</a>

@if(!$result['ok'] || !$asset)
    <div class="alerte erreur">
        @if(($result['status'] ?? 0) === 404)
            Ce bien est introuvable ou a été retiré du registre.
        @else
            {{ $result['message'] !== '' ? $result['message'] : 'Impossible de charger la fiche.' }}
            Si le problème persiste, le service patrimoine est peut-être injoignable.
        @endif
    </div>
@else

@if($canUpdate ?? false)
<div class="actions" style="margin-top:0;margin-bottom:1.2rem">
    <a class="btn secondaire" href="/patrimoine/{{ $asset['id'] }}/modifier">Modifier la fiche</a>
</div>
@endif

<div class="carte">
    <h3>Identification</h3>
    <div class="grille-fiche">
        <div class="champ"><div class="k">Référence</div><div class="v">{{ $asset['reference'] ?? '—' }}</div></div>
        <div class="champ"><div class="k">Désignation</div><div class="v">{{ $asset['name'] ?? '—' }}</div></div>
        <div class="champ"><div class="k">Type</div><div class="v">{{ $asset['type'] ?? '—' }}</div></div>
        <div class="champ"><div class="k">Catégorie</div><div class="v">{{ $asset['category']['name'] ?? '—' }}</div></div>
        <div class="champ"><div class="k">N° de série</div><div class="v">{{ $asset['serial_number'] ?? '—' }}</div></div>
        <div class="champ"><div class="k">QR code</div><div class="v" style="font-size:.8rem;font-weight:500">{{ $asset['qr_code'] ?? '—' }}</div></div>
    </div>
</div>

<div class="carte">
    <h3>État et cycle de vie</h3>
    <div class="grille-fiche">
        <div class="champ"><div class="k">Statut</div><div class="v"><span class="badge">{{ $asset['status'] ?? '—' }}</span></div></div>
        <div class="champ"><div class="k">État</div><div class="v"><span class="badge {{ ($asset['condition'] ?? '') === 'bon' ? 'ok' : (($asset['condition'] ?? '') === 'hors_service' ? 'bad' : 'warn') }}">{{ $asset['condition'] ?? '—' }}</span></div></div>
        <div class="champ"><div class="k">Date d'acquisition</div><div class="v">{{ isset($asset['acquisition_date']) ? \Illuminate\Support\Carbon::parse($asset['acquisition_date'])->format('d/m/Y') : '—' }}</div></div>
        <div class="champ"><div class="k">Valeur d'acquisition</div><div class="v">{{ isset($asset['acquisition_value']) ? number_format((float) $asset['acquisition_value'], 0, ',', ' ').' FCFA' : '—' }}</div></div>
        <div class="champ"><div class="k">Dernier inventaire</div><div class="v">{{ !empty($asset['last_inventory_at']) ? \Illuminate\Support\Carbon::parse($asset['last_inventory_at'])->format('d/m/Y') : 'Jamais' }}</div></div>
    </div>
</div>

<div class="carte">
    <h3>Localisation et affectation</h3>
    <div class="grille-fiche">
        <div class="champ"><div class="k">Localisation</div><div class="v">{{ $asset['location']['name'] ?? 'Non localisé' }}</div></div>
        <div class="champ"><div class="k">Région</div><div class="v">{{ $asset['location']['region'] ?? '—' }}</div></div>
        <div class="champ"><div class="k">Service affecté</div><div class="v">{{ $asset['assigned_service'] ?? '—' }}</div></div>
        <div class="champ"><div class="k">Responsable</div><div class="v">{{ $asset['responsible_name'] ?? '—' }}</div></div>
        <div class="champ"><div class="k">Position GPS</div><div class="v" style="font-size:.8rem;font-weight:500">
            @if(isset($asset['latitude']) && isset($asset['longitude']))
                {{ $asset['latitude'] }}, {{ $asset['longitude'] }}
            @else
                —
            @endif
        </div></div>
    </div>
</div>

<div class="carte">
    <h3>Historique récent</h3>
    @php($history = $asset['history'] ?? [])
    @if(count($history))
        <ul class="historique">
            @php($labels = ['creation'=>'Création','modification'=>'Modification','affectation'=>'Affectation','transfert'=>'Transfert','etat'=>'État','localisation'=>'Localisation','inventaire'=>'Inventaire','document'=>'Document','alerte'=>'Alerte'])
            @foreach(array_slice($history, 0, 10) as $h)
                <li>
                    <strong>{{ $labels[$h['event_type'] ?? ''] ?? ($h['event_type'] ?? 'Événement') }}</strong>
                    @if(!empty($h['description'])) — {{ $h['description'] }}@endif
                    <div class="quand">
                        {{ !empty($h['created_at']) ? \Illuminate\Support\Carbon::parse($h['created_at'])->format('d/m/Y H:i') : '' }}
                        @if(!empty($h['performed_by_name'])) · {{ $h['performed_by_name'] }}@endif
                    </div>
                </li>
            @endforeach
        </ul>
    @else
        <p class="vide">Aucun événement enregistré pour ce bien.</p>
    @endif
</div>

<div class="carte">
    <h3>Documents associés</h3>
    @php($docs = $asset['documents'] ?? [])
    @if(count($docs))
        <ul class="historique">
            @foreach($docs as $d)
                <li>
                    <strong>{{ $d['original_name'] ?? $d['name'] ?? 'Document' }}</strong>
                    @if(!empty($d['type'])) — {{ $d['type'] }}@endif
                    <div class="quand">{{ !empty($d['created_at']) ? \Illuminate\Support\Carbon::parse($d['created_at'])->format('d/m/Y') : '' }}</div>
                </li>
            @endforeach
        </ul>
    @else
        <p class="vide">Aucun document associé.</p>
    @endif

    @if(!empty($serviceDocs))
        <h3 style="margin-top:1.2rem">Documents téléchargeables</h3>
        <ul class="historique">
            @foreach($serviceDocs as $d)
                <li>
                    <strong>{{ $d['title'] ?? $d['original_name'] ?? 'Document' }}</strong>
                    @if(!empty($d['type'])) — {{ $d['type'] }}@endif
                    @if(!empty($d['size'])) <span class="quand">({{ number_format($d['size']/1024, 0, ',', ' ') }} Ko)</span>@endif
                    <div class="quand">
                        {{ !empty($d['expires_at']) ? 'Valable jusqu\'au '.\Illuminate\Support\Carbon::parse($d['expires_at'])->format('d/m/Y').' · ' : '' }}
                        <a href="/documents/{{ $d['id'] }}/telecharger">Télécharger</a>
                    </div>
                </li>
            @endforeach
        </ul>
    @elseif(isset($docsAvailable) && !$docsAvailable)
        <p class="vide" style="margin-top:.8rem;font-size:.82rem">
            @if(($docsStatus ?? 0) === 403)
                Votre compte ne dispose pas de la permission de consultation des documents.
            @else
                Le service documents est injoignable — liste des fichiers indisponible.
            @endif
        </p>
    @endif

    @if($canManageDocs ?? false)
    <h3 style="margin-top:1.2rem">Associer un document</h3>
    <form method="POST" action="/documents" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="asset_uuid" value="{{ $asset['id'] }}">
        <div class="form" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
            <div>
                <label for="doc_title">Titre *</label>
                <input type="text" id="doc_title" name="title" required maxlength="255" placeholder="Ex. Facture d'achat">
            </div>
            <div>
                <label for="doc_type">Type *</label>
                <select id="doc_type" name="type" required>
                    <option value="">— Choisir —</option>
                    <option value="photo">Photo</option>
                    <option value="facture">Facture</option>
                    <option value="contrat">Contrat</option>
                    <option value="pv">Procès-verbal</option>
                    <option value="garantie">Garantie</option>
                    <option value="justificatif">Justificatif</option>
                    <option value="autre">Autre</option>
                </select>
            </div>
            <div>
                <label for="doc_file">Fichier * <span class="optionnel">(10 Mo max)</span></label>
                <input type="file" id="doc_file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.txt">
            </div>
        </div>
        <div class="actions">
            <button type="submit" class="btn">Associer le document</button>
        </div>
    </form>
    @endif
</div>

@endif
@endsection
