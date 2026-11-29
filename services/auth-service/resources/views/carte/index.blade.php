@extends('layouts.app')

@section('titre', 'Carte du patrimoine')
@section('fil-ariane', 'Carte')
@section('titre-page', 'Carte nationale du patrimoine')
@section('sous-titre', 'Répartition réelle des biens localisés par région — lecture seule.')

@section('content')

@if(!$result['ok'])
    <div class="alerte erreur">
        {{ $result['message'] !== '' ? $result['message'] : 'Impossible de charger les données cartographiques.' }}
        @if(in_array($result['status'], [0, 502], true))
            Le service patrimoine est injoignable pour le moment. Réessayez ultérieurement.
        @endif
    </div>
@else

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<div class="grille-carte">
    <div class="carte">
        <h3>Territoire national</h3>
        <div id="carte-interactive" style="height:420px;border-radius:10px;overflow:hidden"></div>
        <noscript>
            <figure style="margin:0;text-align:center">
                <img src="/assets/symbols/togo-adm.svg" alt="Carte administrative du Togo en cinq régions" style="max-height:340px;width:auto">
            </figure>
        </noscript>
        <div id="carte-fallback" style="display:none;text-align:center">
            <figure style="margin:0">
                <img src="/assets/symbols/togo-adm.svg" alt="Carte administrative du Togo en cinq régions" style="max-height:340px;width:auto">
                <figcaption style="font-size:.78rem;color:var(--gris);margin-top:.5rem">
                    Découpage administratif du Togo — source : Togo adm location map (colored).svg,
                    Wikimedia Commons, CC BY 4.0 (voir <a href="/credits">crédits</a>).
                </figcaption>
            </figure>
            <p class="vide" style="font-size:.8rem;margin-top:.5rem">
                Carte interactive indisponible (connexion requise pour les fonds de carte) —
                le découpage régional statique est affiché à la place.
            </p>
        </div>
        <p class="vide" style="font-size:.82rem;margin-top:.8rem">
            Marqueurs : localisations géolocalisées du registre (villes, communes, sites).
            La taille du marqueur reflète le nombre de biens rattachés au lieu.
            Position indicative — aucun relevé GPS sur le terrain.
        </p>
    </div>

    <div class="carte">
        <h3>Cinq régions</h3>
        <div class="regions">
            <a class="region {{ $region === null ? 'actif' : '' }}" href="/carte">
                <span class="r-nom">Toutes les régions</span>
                <span class="r-count">{{ array_sum($counts) }}{{ $nonLocalises ? ' + '.$nonLocalises.' non localisé(s)' : '' }}</span>
            </a>
            @foreach($regions as $code => $nom)
                <a class="region {{ $region === $code ? 'actif' : '' }}" href="/carte?region={{ $code }}">
                    <span class="r-nom">{{ $nom }}</span>
                    <span class="r-count">{{ $counts[$code] }} bien(s)</span>
                </a>
            @endforeach
            @if($nonLocalises > 0)
                <div class="region desactive">
                    <span class="r-nom">Non localisé(s)</span>
                    <span class="r-count">{{ $nonLocalises }} bien(s)</span>
                </div>
            @endif
        </div>
        @if($partial)
            <p class="vide" style="font-size:.78rem;margin-top:.6rem">
                Affichage partiel : le registre contient plus de biens que la page chargée ;
                les compteurs régionaux peuvent être incomplets.
            </p>
        @endif
    </div>
</div>

<div class="carte" style="padding:0; overflow-x:auto;">
    <table class="liste">
        <thead>
            <tr>
                <th>Référence</th>
                <th>Désignation</th>
                <th>Catégorie</th>
                <th>Localisation</th>
                <th>Région</th>
                <th>État</th>
            </tr>
        </thead>
        <tbody>
            @forelse($assets as $a)
                <tr>
                    <td><a class="fiche" href="/patrimoine/{{ $a['id'] }}">{{ $a['reference'] ?? '—' }}</a></td>
                    <td>{{ $a['name'] ?? '—' }}</td>
                    <td>{{ $a['category']['name'] ?? '—' }}</td>
                    <td>{{ $a['location']['name'] ?? 'Non localisé' }}</td>
                    <td>{{ $regions[$a['location']['region'] ?? ''] ?? ($a['location']['region'] ?? '—') }}</td>
                    <td><span class="badge {{ ($a['condition'] ?? '') === 'bon' ? 'ok' : (($a['condition'] ?? '') === 'hors_service' ? 'bad' : 'warn') }}">{{ $a['condition'] ?? '—' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="vide" style="text-align:center; padding:2rem;">
                    Aucun bien localisé{{ $region ? ' dans la région '.$regions[$region] : '' }}.
                </td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@endif

<style>
    .grille-carte { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem; }
    @media (max-width: 900px) { .grille-carte { grid-template-columns: 1fr; } }
    .regions { display: flex; flex-direction: column; gap: .5rem; }
    .region {
        display: flex; justify-content: space-between; align-items: center;
        padding: .8rem 1rem; border: 1.5px solid var(--bordure); border-radius: 10px;
        text-decoration: none; color: inherit; transition: border-color .15s, background .15s;
    }
    .region:hover { border-color: var(--vert); }
    .region.actif { border-color: var(--vert); background: rgba(27,107,74,.06); }
    .region.desactive { opacity: .6; cursor: default; }
    .r-nom { font-weight: 600; font-size: .95rem; }
    .r-count { font-size: .82rem; color: var(--gris); }
    .region.actif .r-count { color: var(--vert); font-weight: 700; }
    .leaflet-popup-content { font-size: .85rem; }
    .leaflet-popup-content ul { margin: .3rem 0 0; padding-left: 1.1rem; }
    .leaflet-popup-content a { color: var(--vert); }
</style>

<script>
(function () {
    var conteneur = document.getElementById('carte-interactive');
    if (!conteneur) return;

    function repli() {
        conteneur.style.display = 'none';
        document.getElementById('carte-fallback').style.display = 'block';
    }

    if (typeof L === 'undefined') { repli(); return; }

    var REGION_LABELS = @json($regions);
    var REGION_COULEURS = {
        maritime: '#66C2A5', plateaux: '#FC8D62', centrale: '#8DA0CB',
        kara: '#E78AC3', savanes: '#A6D854'
    };
    var regionActive = @json($region);

    // Localisations géolocalisées (contexte)
    var locations = (@json($locations) || []).filter(function (l) {
        return l.latitude !== null && l.longitude !== null;
    }).map(function (l) {
        return {
            id: l.id, name: l.name, type: l.type, region: l.region,
            lat: parseFloat(l.latitude), lng: parseFloat(l.longitude)
        };
    });

    // Regroupement des biens par lieu de localisation
    var parLieu = {};
    var sansLieu = [];
    (@json($mapAssets) || []).forEach(function (a) {
        var loc = a.location || null;
        var item = {
            id: a.id, reference: a.reference || '—', name: a.name || '—',
            url: '/patrimoine/' + a.id
        };
        if (loc && loc.id) {
            (parLieu[loc.id] = parLieu[loc.id] || []).push(item);
        } else {
            sansLieu.push(item);
        }
    });
    // Biens sans location_id mais avec coordonnées propres
    var coordsPropres = (@json($mapAssets) || []).filter(function (a) {
        return (!a.location_id || !a.location) && a.latitude !== null && a.longitude !== null;
    });

    var carte = L.map(conteneur, { scrollWheelZoom: false }).setView([8.6, 1.1], 7);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(carte);

    var marqueurs = [];
    function ajouterMarqueur(lat, lng, opts, html, region) {
        var m = L.circleMarker([lat, lng], opts).addTo(carte).bindPopup(html);
        m.region = region || null;
        marqueurs.push(m);
        return m;
    }

    // Points de contexte : toutes les localisations géolocalisées
    locations.forEach(function (l) {
        var aDesBiens = parLieu[l.id] && parLieu[l.id].length;
        ajouterMarqueur(l.lat, l.lng, {
            radius: aDesBiens ? 5 + Math.min(aDesBiens, 8) : 3,
            color: '#ffffff',
            weight: 1.5,
            fillColor: aDesBiens
                ? (REGION_COULEURS[l.region] || '#0B3D91')
                : '#94A3B8',
            fillOpacity: aDesBiens ? 0.95 : 0.55
        },
            '<strong>' + l.name + '</strong><br>' +
            (REGION_LABELS[l.region] || l.region || '') +
            (aDesBiens ? '<ul>' + parLieu[l.id].map(function (b) {
                return '<li><a href="' + b.url + '">' + b.reference + '</a> — ' + b.name + '</li>';
            }).join('') + '</ul>' : '<br><em>Aucun bien rattaché</em>'),
            l.region
        );
        delete parLieu[l.id];
    });

    // Marqueurs résiduels : biens localisés hors liste /api/locations
    Object.keys(parLieu).forEach(function (locId) {
        var liste = parLieu[locId];
        var premier = (@json($mapAssets) || []).find(function (a) {
            return a.location && a.location.id === locId;
        });
        if (!premier || !premier.location) return;
        var loc = premier.location;
        if (loc.latitude === null || loc.longitude === null) return;
        ajouterMarqueur(parseFloat(loc.latitude), parseFloat(loc.longitude), {
            radius: 6, color: '#ffffff', weight: 1.5,
            fillColor: REGION_COULEURS[loc.region] || '#0B3D91', fillOpacity: 0.95
        },
            '<strong>' + loc.name + '</strong><br>' +
            (REGION_LABELS[loc.region] || '') + '<ul>' +
            liste.map(function (b) {
                return '<li><a href="' + b.url + '">' + b.reference + '</a> — ' + b.name + '</li>';
            }).join('') + '</ul>',
            loc.region
        );
    });

    // Biens avec coordonnées GPS propres
    coordsPropres.forEach(function (a) {
        ajouterMarqueur(parseFloat(a.latitude), parseFloat(a.longitude), {
            radius: 6, color: '#ffffff', weight: 1.5,
            fillColor: REGION_COULEURS[a.location ? a.location.region : null] || '#0B3D91',
            fillOpacity: 0.95
        },
            '<strong>' + (a.reference || '—') + '</strong><br>' + (a.name || '—') +
            '<br><a href="' + '/patrimoine/' + a.id + '">Voir la fiche</a>',
            a.location ? a.location.region : null
        );
    });

    // Filtre région : estompe les marqueurs hors région sélectionnée
    if (regionActive) {
        marqueurs.forEach(function (m) {
            if (m.region !== regionActive) {
                m.setStyle({ fillOpacity: 0.15, opacity: 0.4 });
            }
        });
    }

    var bounds = [];
    locations.forEach(function (l) { bounds.push([l.lat, l.lng]); });
    coordsPropres.forEach(function (a) { bounds.push([parseFloat(a.latitude), parseFloat(a.longitude)]); });
    if (bounds.length) {
        carte.fitBounds(bounds, { padding: [30, 30], maxZoom: 9 });
    } else {
        carte.setView([8.6, 1.1], 7);
    }
    setTimeout(function () { carte.invalidateSize(); }, 100);
})();
</script>
@endsection
