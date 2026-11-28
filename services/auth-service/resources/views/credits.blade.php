<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crédits et sources — TogoPatrim</title>
    <style>
        :root {
            --vert: #006A4E;
            --vert-sombre: #073B32;
            --jaune: #F4C542;
            --fond: #F8FAFC;
            --texte: #172B26;
            --gris: #5B6B66;
            --bordure: #E2E8F0;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--fond);
            color: var(--texte);
            line-height: 1.65;
        }
        .bandeau {
            height: 5px;
            background: linear-gradient(90deg, var(--vert) 0%, var(--vert) 34%, var(--jaune) 34%, var(--jaune) 67%, #CE1126 67%, #CE1126 100%);
        }
        header {
            background: #fff;
            border-bottom: 1px solid var(--bordure);
        }
        .header-inner {
            max-width: 860px;
            margin: 0 auto;
            padding: .9rem 1.25rem;
            display: flex;
            align-items: center;
            gap: .8rem;
        }
        .header-inner img { height: 44px; width: auto; }
        .header-inner a { color: var(--vert); text-decoration: none; font-size: .9rem; font-weight: 600; }
        main { max-width: 860px; margin: 0 auto; padding: 2.5rem 1.25rem 3rem; }
        h1 { font-size: 1.7rem; color: var(--vert-sombre); margin-bottom: .4rem; }
        .surtitre { font-size: .78rem; font-weight: 700; letter-spacing: 1.4px; text-transform: uppercase; color: var(--vert); margin-bottom: .6rem; }
        .intro { color: var(--gris); margin-bottom: 2rem; }
        .carte {
            background: #fff;
            border: 1px solid var(--bordure);
            border-radius: 12px;
            padding: 1.4rem 1.6rem;
            margin-bottom: 1.2rem;
        }
        .carte h2 { font-size: 1.05rem; color: var(--vert-sombre); margin-bottom: .6rem; }
        .carte dl { display: grid; grid-template-columns: 140px 1fr; gap: .3rem 1rem; font-size: .9rem; }
        .carte dt { color: var(--gris); font-weight: 600; }
        .carte dd a { color: var(--vert); }
        .apercu { display: flex; align-items: center; gap: 1rem; margin-bottom: .8rem; }
        .apercu img, .apercu svg { height: 64px; width: auto; }
        .note { font-size: .85rem; color: var(--gris); border-left: 3px solid var(--jaune); padding: .5rem .8rem; background: #FDF8E7; border-radius: 0 8px 8px 0; }
        footer {
            border-top: 1px solid var(--bordure);
            padding: 1.2rem 1.25rem;
            text-align: center;
            font-size: .8rem;
            color: var(--gris);
        }
        footer a { color: var(--vert); text-decoration: none; }
        @media (max-width: 560px) {
            .carte dl { grid-template-columns: 1fr; }
            .carte dt { margin-top: .4rem; }
        }
    </style>
</head>
<body>
    <div class="bandeau" role="presentation"></div>
    <header>
        <div class="header-inner">
            <img src="/assets/symbols/armoiries-togo.svg" alt="Armoiries de la République togolaise">
            <a href="/">← Retour à TogoPatrim</a>
        </div>
    </header>
    <main>
        <p class="surtitre">Provenance des ressources</p>
        <h1>Crédits et sources</h1>
        <p class="intro">
            TogoPatrim est un projet académique indépendant, non affilié à une administration.
            Cette page documente l'origine et la licence des symboles et images utilisés.
            Le fichier de référence détaillé est disponible à <a href="/SOURCES.md" style="color:var(--vert)">/SOURCES.md</a>.
        </p>

        <section class="carte">
            <h2>Armoiries de la République togolaise</h2>
            <div class="apercu">
                <img src="/assets/symbols/armoiries-togo.svg" alt="Armoiries de la République togolaise" style="height:72px">
            </div>
            <dl>
                <dt>Fichier</dt><dd><code>public/assets/symbols/armoiries-togo.svg</code></dd>
                <dt>Source</dt><dd><a href="https://commons.wikimedia.org/wiki/File:Armoiries_du_Togo.svg" rel="noopener">Wikimedia Commons — « Armoiries du Togo.svg »</a></dd>
                <dt>Auteur</dt><dd>Edem Fiadjoe (reprises de sites et publications gouvernementaux)</dd>
                <dt>Licence</dt><dd>Creative Commons <a href="https://creativecommons.org/licenses/by-sa/4.0/" rel="noopener">BY-SA 4.0</a></dd>
                <dt>Utilisation</dt><dd>Reproduction conforme, avec attribution visible en pied de page. Aucune modification du fichier.</dd>
                <dt>Réserve</dt><dd>Cette licence ne constitue pas une autorisation officielle de l'État togolais.</dd>
            </dl>
        </section>

        <section class="carte">
            <h2>Silhouette cartographique du Togo</h2>
            <div class="apercu">
                <svg viewBox="0 0 250 550" style="height:72px;color:var(--vert)" role="img" aria-label="Silhouette du Togo">
                    <use href="/assets/symbols/togo-map.svg#togo-path"/>
                </svg>
            </div>
            <dl>
                <dt>Fichier</dt><dd><code>public/assets/symbols/togo-map.svg</code></dd>
                <dt>Source</dt><dd><a href="https://commons.wikimedia.org/wiki/File:SVG-Koort_Togo.svg" rel="noopener">Wikimedia Commons — « SVG-Koort Togo.svg »</a> (Slomox, 2008)</dd>
                <dt>Licence</dt><dd>Domaine public</dd>
                <dt>Utilisation</dt><dd>Contour national repris tel quel ; seule la couleur de remplissage est adaptée au style du site (attribut <code>fill="currentColor"</code>).</dd>
                <dt>Usage</dt><dd>Décoration de la vitrine. Ne représente ni des frontières administratives récentes ni des localisation de biens.</dd>
            </dl>
        </section>

        <section class="carte">
            <h2>Carte administrative du Togo (contexte ouest-africain)</h2>
            <div class="apercu">
                <img src="/assets/symbols/togo-adm.svg" alt="Carte administrative du Togo" style="height:90px">
            </div>
            <dl>
                <dt>Fichier</dt><dd><code>public/assets/symbols/togo-adm.svg</code></dd>
                <dt>Source</dt><dd><a href="https://commons.wikimedia.org/wiki/File:Togo_adm_location_map_(colored).svg" rel="noopener">Wikimedia Commons — « Togo adm location map (colored).svg »</a></dd>
                <dt>Auteur</dt><dd>Milenioscuro</dd>
                <dt>Licence</dt><dd>Creative Commons <a href="https://creativecommons.org/licenses/by/4.0/" rel="noopener">BY 4.0</a></dd>
                <dt>Utilisation</dt><dd>Reproduction conforme, sans modification. Usage décoratif sur la page d'accueil — ne représente ni des biens localisés ni des frontières administratives récentes.</dd>
            </dl>
        </section>

        <section class="carte">
            <h2>Limites administratives régionales du Togo</h2>
            <div class="apercu">
                <img src="/assets/symbols/togo-regions-admin.svg" alt="Limites des cinq régions du Togo" style="height:90px">
            </div>
            <dl>
                <dt>Fichier</dt><dd><code>public/assets/symbols/togo-regions-admin.svg</code></dd>
                <dt>Source</dt><dd><a href="https://commons.wikimedia.org/wiki/File:Carte_des_limites_administratives_regionales_du_Togo_02.svg" rel="noopener">Wikimedia Commons — « Carte des limites administratives régionales du Togo 02.svg »</a> (Akouete)</dd>
                <dt>Données</dt><dd>Limites issues de Humanitarian Data Exchange (HDX), carte produite avec le logiciel libre QGIS</dd>
                <dt>Licence</dt><dd>Creative Commons <a href="https://creativecommons.org/licenses/by-sa/4.0/" rel="noopener">BY-SA 4.0</a></dd>
                <dt>Utilisation</dt><dd>Reproduction conforme, sans modification, avec attribution visible. Limites à titre indicatif ; la répartition des biens repose sur les données du registre, pas sur la géométrie de la carte.</dd>
            </dl>
        </section>

        <section class="carte">
            <h2>Drapeau de la République togolaise</h2>
            <div class="apercu">
                <img src="/assets/symbols/drapeau-togo.svg" alt="Drapeau de la République togolaise" style="height:44px">
            </div>
            <dl>
                <dt>Fichier</dt><dd><code>public/assets/symbols/drapeau-togo.svg</code></dd>
                <dt>Source</dt><dd><a href="https://commons.wikimedia.org/wiki/File:Flag_of_Togo.svg" rel="noopener">Wikimedia Commons — « Flag of Togo.svg »</a></dd>
                <dt>Licence</dt><dd>Domaine public</dd>
                <dt>Utilisation</dt><dd>Reproduction conforme, sans modification.</dd>
            </dl>
        </section>

        <p class="note">
            Aucune image n'est générée par intelligence artificielle. Aucun sceau, cachet
            ou emblème officiel supplémentaire n'est utilisé. La charte graphique du site
            (teintes vert, jaune/or, blanc cassé) est propre au projet et ne reprend pas
            de codes chromatiques officiels.
        </p>
    </main>
    <footer>
        <a href="/">TogoPatrim</a> — projet académique indépendant ·
        <a href="/login">Accéder à mon espace</a>
    </footer>
</body>
</html>
