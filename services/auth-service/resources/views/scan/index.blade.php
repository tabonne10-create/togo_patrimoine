@extends('layouts.app')

@section('titre', 'Scanner')
@section('fil-ariane', 'Scanner')
@section('titre-page', 'Scanner un bien')
@section('sous-titre', 'Relevé de terrain — mobile-first.')

@section('content')

<div class="scan-page">
    <div id="outbox-panel" class="carte" style="display:none"></div>

    <p class="intro-section" style="margin-bottom:1.2rem">
        Scannez le QR code d'un bien ou saisissez sa référence, son numéro de série
        ou son identifiant. Le scan enregistre une déclaration — il ne constitue
        pas une preuve physique de présence.
    </p>

    @if(!$canScan)
        <div class="alerte info">
            Votre compte peut consulter les fiches mais ne dispose pas de la permission
            d'enregistrer des relevés d'inventaire.
        </div>
    @endif

    <form class="scan-form" method="POST" action="/scan/verifier">
        @csrf
        <label for="code" class="scan-label">Code du bien</label>
        <input id="code" name="code" type="text" inputmode="text" autocomplete="off" autocapitalize="characters"
               placeholder="QR code, référence, n° de série ou identifiant…"
               maxlength="200" required autofocus>
        <button type="submit" class="btn-primaire">Vérifier le bien</button>
    </form>

    @if(count($campaigns))
        <div class="carte" style="margin-top:1.4rem">
            <h3>Campagnes ouvertes</h3>
            <div class="chips">
                @foreach($campaigns as $c)
                    <span class="chip">{{ $c['name'] ?? 'Campagne' }} — {{ $c['region'] ?? '' }}</span>
                @endforeach
            </div>
            <p class="vide" style="margin-top:.6rem;font-size:.82rem">
                Le relevé s'effectue après vérification du bien, en choisissant la campagne concernée.
            </p>
        </div>
    @elseif($canScan)
        <div class="alerte attente" style="margin-top:1.2rem">
            Aucune campagne d'inventaire ouverte pour le moment : la consultation des fiches
            est possible, mais l'enregistrement d'un relevé sera disponible dès l'ouverture
            d'une campagne.
        </div>
    @endif

    @if($canScan && count($campaigns))
        <div class="carte" style="margin-top:1.4rem">
            <details>
                <summary style="cursor:pointer;font-size:.9rem;font-weight:600;color:var(--vert)">
                    Signaler un écart sans vérification préalable
                </summary>
                <p class="vide" style="margin:.6rem 0 .9rem;font-size:.82rem">
                    Pour un bien endommagé ou déplacé dont vous connaissez le code :
                    le signalement est enregistré même hors ligne et le bien est
                    résolu côté serveur à la synchronisation.
                </p>
                <form method="POST" action="/scan/anomalie" class="scan-actions">
                    @csrf
                    <input type="text" name="code" placeholder="Code du bien (QR, référence, n° de série…)" maxlength="200" required>
                    <select name="campaign_id" required>
                        <option value="">Campagne…</option>
                        @foreach($campaigns as $c)
                            <option value="{{ $c['id'] }}">{{ $c['name'] ?? 'Campagne' }}{{ !empty($c['region']) ? ' — '.$c['region'] : '' }}</option>
                        @endforeach
                    </select>
                    <select name="type" required>
                        <option value="">Type d'écart…</option>
                        <option value="endommage">Endommagé</option>
                        <option value="localisation_douteuse">Localisation douteuse</option>
                    </select>
                    <textarea name="description" rows="2" placeholder="Description de l'écart (facultatif)" style="padding:.6rem;border:1px solid var(--bordure);border-radius:8px;font-family:inherit"></textarea>
                    <button type="submit" class="btn-primaire">Envoyer le signalement</button>
                </form>
            </details>
        </div>
    @endif

    <div class="carte" style="margin-top:1.4rem">
        <h3>Comment ça marche</h3>
        <ul class="etapes-liste">
            <li>Vérifiez le bien → la fiche autorisée s'affiche.</li>
            <li>En campagne ouverte, enregistrez un relevé (présent / absent / déplacé / anomalie).</li>
            <li>Signalez un écart si nécessaire — il sera tracé dans la campagne.</li>
        </ul>
    </div>
</div>

<style>
    .scan-page { max-width: 560px; }
    .scan-form { display: flex; flex-direction: column; gap: .8rem; }
    .scan-label { font-size: .85rem; font-weight: 600; color: var(--vert-sombre); }
    .scan-form input {
        padding: .9rem 1rem; font-size: 1.05rem; font-family: inherit;
        border: 1.5px solid var(--bordure); border-radius: 10px; width: 100%;
    }
    .scan-form input:focus { outline: none; border-color: var(--vert); }
    .btn-primaire {
        padding: .95rem 1.2rem; font-size: 1rem; font-weight: 700;
        background: var(--vert); color: #fff; border: none; border-radius: 10px;
        cursor: pointer; font-family: inherit;
    }
    .btn-primaire:hover { background: var(--vert-sombre); }
    .etapes-liste { list-style: none; margin-top: .6rem; }
    .etapes-liste li { padding: .45rem 0 .45rem 1.4rem; position: relative; font-size: .9rem; color: var(--gris); }
    .etapes-liste li::before { content: '→'; position: absolute; left: 0; color: var(--vert); font-weight: 700; }
    .scan-actions { display: flex; flex-direction: column; gap: .7rem; margin-top: .4rem; }
    .scan-actions select, .scan-actions input[type="text"], .scan-actions textarea {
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
