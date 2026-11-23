@extends('layouts.app')

@section('titre', 'Résultat du scan')
@section('fil-ariane', 'Scanner / Résultat')
@section('titre-page', 'Résultat du scan')

@section('content')

<a class="retour" href="/scan">← Nouveau scan</a>

@if($error)
    <div class="alerte erreur">{{ $error }}</div>
@endif

@php($status = $lookup['status'] ?? null)

@if($status === 'not_found')
    <div class="alerte attente">
        <strong>Code non reconnu.</strong> Aucun bien ne correspond à ce code dans le registre.
        Vérifiez le code ou saisissez la référence du bien.
    </div>
@elseif($status === 'forbidden')
    <div class="alerte erreur">
        Vous n'êtes pas autorisé à consulter ce bien. Contactez le gestionnaire concerné.
    </div>
@elseif($status === 'unavailable')
    <div class="alerte erreur">
        Le registre des biens est injoignable pour le moment. Réessayez dans quelques instants.
    </div>
@endif

@if($asset)
    @php($labels = ['creation'=>'Création','modification'=>'Modification','affectation'=>'Affectation','transfert'=>'Transfert','etat'=>'État','localisation'=>'Localisation','inventaire'=>'Inventaire','document'=>'Document','alerte'=>'Alerte'])
    @php($etatBadge = fn($c) => match($c) { 'bon' => 'ok', 'hors_service' => 'bad', 'moyen' => 'warn', default => '' })

    <div class="carte">
        <h3>{{ $asset['reference'] ?? 'Bien' }} — {{ $asset['name'] ?? '' }}</h3>
        <div class="grille-fiche">
            <div class="champ"><div class="k">Type</div><div class="v">{{ $asset['type'] ?? '—' }}</div></div>
            <div class="champ"><div class="k">Catégorie</div><div class="v">{{ $asset['category']['name'] ?? '—' }}</div></div>
            <div class="champ"><div class="k">État</div><div class="v"><span class="badge {{ $etatBadge($asset['condition'] ?? '') }}">{{ $asset['condition'] ?? '—' }}</span></div></div>
            <div class="champ"><div class="k">Statut</div><div class="v"><span class="badge">{{ $asset['status'] ?? '—' }}</span></div></div>
            <div class="champ"><div class="k">Responsable</div><div class="v">{{ $asset['responsible_name'] ?? '—' }}</div></div>
            <div class="champ"><div class="k">Localisation</div><div class="v">{{ $asset['location']['name'] ?? 'Non localisé' }}{{ !empty($asset['location']['region']) ? ' ('.$asset['location']['region'].')' : '' }}</div></div>
        </div>
        @if(!empty($asset['assigned_service']))
            <p style="margin-top:.8rem;font-size:.88rem;color:var(--gris)">Service affecté : {{ $asset['assigned_service'] }}</p>
        @endif
    </div>

    @php($history = $asset['history'] ?? [])
    <div class="carte">
        <h3>Historique récent</h3>
        @if(count($history))
            <ul class="historique">
                @foreach(array_slice($history, 0, 5) as $h)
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

    @if($canScan && count($campaigns))
        <div class="carte">
            <h3>Enregistrer un relevé</h3>
            <p class="vide" style="margin-bottom:1rem;font-size:.85rem">
                Le relevé est une déclaration rattachée à une campagne ouverte.
                Il ne constitue pas une preuve physique de présence.
            </p>
            <form method="POST" action="/scan/releve" class="scan-actions">
                @csrf
                <input type="hidden" name="code" value="{{ $extra['code'] ?? request()->input('code') }}">
                <input type="hidden" name="asset_uuid" value="{{ $asset['id'] }}">
                <select name="campaign_id" required>
                    <option value="">Choisir la campagne…</option>
                    @foreach($campaigns as $c)
                        <option value="{{ $c['id'] }}">{{ $c['name'] ?? 'Campagne' }}{{ !empty($c['region']) ? ' — '.$c['region'] : '' }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-primaire">Enregistrer le relevé</button>
            </form>

            <details style="margin-top:1rem">
                <summary style="cursor:pointer;font-size:.88rem;font-weight:600;color:var(--vert)">Signaler un écart</summary>
                <form method="POST" action="/scan/anomalie" class="scan-actions" style="margin-top:.8rem">
                    @csrf
                    <input type="hidden" name="asset_uuid" value="{{ $asset['id'] }}">
                    <input type="hidden" name="code" value="{{ $extra['code'] ?? request()->input('code') }}">
                    <select name="campaign_id" required>
                        <option value="">Campagne…</option>
                        @foreach($campaigns as $c)
                            <option value="{{ $c['id'] }}">{{ $c['name'] ?? 'Campagne' }}</option>
                        @endforeach
                    </select>
                    <select name="type" required>
                        <option value="">Type d'écart…</option>
                        <option value="endommage">Endommagé</option>
                        <option value="localisation_douteuse">Localisation douteuse</option>
                    </select>
                    <textarea name="description" rows="2" placeholder="Description de l'écart (facultatif)" style="padding:.6rem;border:1px solid var(--bordure);border-radius:8px;font-family:inherit"></textarea>
                    <button type="submit" class="btn-secondaire" style="border:1.5px solid var(--vert);background:transparent;color:var(--vert);padding:.7rem 1rem;border-radius:10px;font-weight:700;cursor:pointer">Envoyer le signalement</button>
                </form>
            </details>
        </div>
    @elseif($canScan)
        <div class="alerte attente">
            Aucune campagne d'inventaire ouverte : le relevé n'est pas possible pour le moment.
        </div>
    @endif
@endif

@if(isset($extra['releve']))
    @php($r = $extra['releve'])
    @php($scanResult = $r['ok'] ? ($r['data']['result'] ?? null) : null)
    <div class="alerte {{ $r['ok'] ? 'info' : 'erreur' }}">
        @if($r['ok'])
            @if($scanResult === 'trouve')<strong>Bien trouvé.</strong> Le scan a été rapproché du bien enregistré.@endif
            @if($scanResult === 'absent')<strong>Bien non trouvé sur place.</strong> Le code est connu mais le bien n'a pas été localisé.@endif
            @if($scanResult === 'inconnu')<strong>Code inconnu.</strong> Ce code n'est pas reconnu par le registre.@endif
        @else
            {{ $r['message'] !== '' ? $r['message'] : 'Relevé refusé par le service.' }}
            @if($r['status'] === 403)Votre compte ne dispose pas de la permission d'enregistrer des relevés.@endif
        @endif
    </div>
@endif

@if(isset($extra['anomalie']))
    @php($a = $extra['anomalie'])
    <div class="alerte {{ $a['ok'] ? 'info' : 'erreur' }}">
        @if($a['ok'])<strong>Écart enregistré.</strong> Le signalement a été ajouté à la campagne pour traitement.@endif
        @if(!$a['ok']){{ $a['message'] !== '' ? $a['message'] : 'Signalement refusé.' }}@endif
    </div>
@endif

<style>
    .scan-actions { display: flex; flex-direction: column; gap: .7rem; }
    .scan-actions select, .scan-actions input[type="text"] {
        padding: .7rem .9rem; font-size: .95rem; font-family: inherit;
        border: 1.5px solid var(--bordure); border-radius: 10px; width: 100%;
    }
    .scan-actions .btn-primaire {
        padding: .9rem; font-size: 1rem; font-weight: 700;
        background: var(--vert); color: #fff; border: none; border-radius: 10px; cursor: pointer;
    }
    details summary::-webkit-details-marker { display: none; }
</style>
@endsection
