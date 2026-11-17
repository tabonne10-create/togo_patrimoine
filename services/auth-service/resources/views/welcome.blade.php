<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TogoPatrim — Le patrimoine public, visible, suivi et protégé.</title>
    <meta name="description" content="TogoPatrim : gestion du patrimoine public togolais — inventaire, consultation des biens et suivi des opérations.">
    <style>
        :root {
            --vert: #006A4E;
            --vert-sombre: #073B32;
            --jaune: #F4C542;
            --fond: #F8FAFC;
            --texte: #172B26;
            --gris: #5B6B66;
            --bordure: #E2E8F0;
            --carte: #FFFFFF;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--fond);
            color: var(--texte);
            line-height: 1.6;
        }
        a { color: inherit; }
        .bandeau {
            height: 5px;
            background: linear-gradient(90deg, var(--vert) 0%, var(--vert) 34%, var(--jaune) 34%, var(--jaune) 67%, #CE1126 67%, #CE1126 100%);
        }

        /* ---------- En-tête ---------- */
        header.site {
            background: var(--carte);
            border-bottom: 1px solid var(--bordure);
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .header-inner {
            max-width: 1160px;
            margin: 0 auto;
            padding: .7rem 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: .8rem;
            text-decoration: none;
            min-width: 0;
        }
        .armoiries { height: 52px; width: auto; flex-shrink: 0; }
        .brand-texte h1 { font-size: 1.15rem; color: var(--vert-sombre); letter-spacing: .3px; line-height: 1.1; }
        .brand-texte p { font-size: .72rem; color: var(--gris); letter-spacing: .4px; }
        .drapeau { height: 26px; width: auto; border-radius: 2px; box-shadow: 0 0 0 1px var(--bordure); flex-shrink: 0; }
        nav.principal {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 1.4rem;
            flex-wrap: wrap;
        }
        nav.principal a.lien {
            text-decoration: none;
            font-size: .9rem;
            color: var(--texte);
            padding: .35rem 0;
            border-bottom: 2px solid transparent;
        }
        nav.principal a.lien:hover, nav.principal a.lien:focus-visible { border-bottom-color: var(--vert); color: var(--vert); }
        .btn {
            display: inline-block;
            background: var(--vert);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: .6rem 1.25rem;
            font-size: .92rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .btn:hover, .btn:focus-visible { background: var(--vert-sombre); }
        .btn-secondaire {
            background: transparent;
            color: var(--vert);
            border: 1.5px solid var(--vert);
        }
        .btn-secondaire:hover, .btn-secondaire:focus-visible { background: #EAF4F0; color: var(--vert-sombre); }
        @media (max-width: 760px) {
            .armoiries { height: 44px; }
            nav.principal { margin-left: 0; width: 100%; gap: .9rem; padding-bottom: .4rem; }
            .btn { padding: .55rem 1rem; }
        }

        /* ---------- Sections ---------- */
        main section { padding: 4rem 1.25rem; }
        .conteneur { max-width: 1160px; margin: 0 auto; }
        .surtitre {
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: 1.6px;
            text-transform: uppercase;
            color: var(--vert);
            margin-bottom: .8rem;
        }
        h2.titre-section {
            font-size: clamp(1.5rem, 3vw, 2.1rem);
            color: var(--vert-sombre);
            line-height: 1.2;
            margin-bottom: 1rem;
        }
        .intro-section { max-width: 640px; color: var(--gris); }

        /* ---------- Héros ---------- */
        .hero {
            background:
                radial-gradient(1200px 400px at 85% -10%, #E4F0EB 0%, transparent 60%),
                var(--fond);
            padding: 4.5rem 1.25rem 4rem;
        }
        .hero .conteneur {
            display: grid;
            grid-template-columns: 1.05fr .95fr;
            gap: 3rem;
            align-items: center;
        }
        .hero h2 {
            font-size: clamp(1.9rem, 4.2vw, 2.9rem);
            line-height: 1.15;
            color: var(--vert-sombre);
            margin-bottom: 1.1rem;
        }
        .hero .description { color: var(--gris); max-width: 540px; margin-bottom: 1.8rem; font-size: 1.02rem; }
        .hero-actions { display: flex; gap: .9rem; flex-wrap: wrap; }
        .hero-carte {
            background: var(--carte);
            border: 1px solid var(--bordure);
            border-radius: 16px;
            padding: 1.6rem;
            box-shadow: 0 8px 30px rgba(7, 59, 50, .07);
            position: relative;
        }
        .hero-carte .carte-visuelle {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 320px;
        }
        .hero-carte svg.togo {
            height: 300px;
            width: auto;
            color: var(--vert);
        }
        .hero-carte figcaption {
            text-align: center;
            font-size: .78rem;
            color: var(--gris);
            border-top: 1px solid var(--bordure);
            padding-top: .8rem;
            margin-top: .8rem;
        }
        .repere {
            position: absolute;
            font-size: .68rem;
            letter-spacing: .8px;
            text-transform: uppercase;
            color: var(--gris);
            display: flex;
            align-items: center;
            gap: .4rem;
        }
        .repere::before { content: ''; width: 14px; height: 1px; background: var(--jaune); display: inline-block; }
        .repere.haut { top: 1rem; left: 1.4rem; }
        .repere.bas { bottom: 3.2rem; right: 1.4rem; }
        @media (max-width: 900px) {
            .hero .conteneur { grid-template-columns: 1fr; gap: 2rem; }
            .hero-carte svg.togo { height: 240px; }
        }

        /* ---------- Fonctionnalités ---------- */
        .fonctionnalites { background: var(--carte); }
        .grille-fonctionnalites {
            margin-top: 2.4rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.4rem;
        }
        .bloc-fonctionnalite {
            border: 1px solid var(--bordure);
            border-radius: 12px;
            padding: 1.5rem;
            background: var(--fond);
        }
        .bloc-fonctionnalite .numero {
            display: inline-block;
            font-size: .72rem;
            font-weight: 700;
            color: var(--vert);
            letter-spacing: 1px;
            margin-bottom: .7rem;
        }
        .bloc-fonctionnalite h3 { font-size: 1.05rem; color: var(--vert-sombre); margin-bottom: .5rem; }
        .bloc-fonctionnalite p { font-size: .9rem; color: var(--gris); }
        .note-disponibilite {
            margin-top: 1.8rem;
            font-size: .85rem;
            color: var(--gris);
            border-left: 3px solid var(--jaune);
            padding: .6rem .9rem;
            background: #FDF8E7;
            border-radius: 0 8px 8px 0;
            max-width: 720px;
        }

        /* ---------- Territoire ---------- */
        .territoire .conteneur {
            display: grid;
            grid-template-columns: .8fr 1.2fr;
            gap: 3rem;
            align-items: center;
        }
        .territoire .visuel {
            background: var(--vert-sombre);
            border-radius: 16px;
            padding: 2rem;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 280px;
        }
        .territoire .visuel svg.togo { height: 250px; width: auto; color: #DCEBE5; }
        .territoire ul.points { list-style: none; margin-top: 1.2rem; }
        .territoire ul.points li {
            padding: .55rem 0 .55rem 1.6rem;
            position: relative;
            border-bottom: 1px solid var(--bordure);
            font-size: .95rem;
        }
        .territoire ul.points li::before {
            content: '';
            position: absolute;
            left: 0; top: .95rem;
            width: 8px; height: 8px;
            border-radius: 50%;
            background: var(--jaune);
        }
        @media (max-width: 900px) {
            .territoire .conteneur { grid-template-columns: 1fr; }
        }

        /* ---------- Parcours ---------- */
        .parcours { background: var(--vert-sombre); color: #EAF3EF; }
        .parcours .surtitre { color: var(--jaune); }
        .parcours h2.titre-section { color: #fff; }
        .etapes {
            margin-top: 2.4rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.4rem;
            counter-reset: etape;
        }
        .etape {
            border: 1px solid rgba(255,255,255,.14);
            border-radius: 12px;
            padding: 1.5rem;
            background: rgba(255,255,255,.04);
        }
        .etape::before {
            counter-increment: etape;
            content: counter(etape, decimal-leading-zero);
            display: block;
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--jaune);
            margin-bottom: .5rem;
        }
        .etape h3 { font-size: 1rem; margin-bottom: .4rem; color: #fff; }
        .etape p { font-size: .88rem; color: #B9CCC4; }

        /* ---------- À propos ---------- */
        .apropos .conteneur { max-width: 760px; }
        .apropos p { color: var(--gris); margin-bottom: 1rem; }
        .apropos p strong { color: var(--texte); }

        /* ---------- Pied de page ---------- */
        footer.site {
            background: var(--vert-sombre);
            color: #B9CCC4;
            padding: 2.2rem 1.25rem 1.4rem;
            font-size: .85rem;
        }
        .footer-inner {
            max-width: 1160px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem 3rem;
            align-items: flex-start;
            justify-content: space-between;
        }
        .footer-marque { display: flex; align-items: center; gap: .7rem; }
        .footer-marque img { height: 40px; width: auto; }
        .footer-marque strong { color: #fff; font-size: 1rem; display: block; }
        .footer-liens { display: flex; gap: 1.4rem; flex-wrap: wrap; }
        .footer-liens a { color: #B9CCC4; text-decoration: none; }
        .footer-liens a:hover, .footer-liens a:focus-visible { color: var(--jaune); }
        .footer-bas {
            max-width: 1160px;
            margin: 1.4rem auto 0;
            padding-top: 1rem;
            border-top: 1px solid rgba(255,255,255,.12);
            font-size: .78rem;
            color: #8FA9A1;
            display: flex;
            flex-wrap: wrap;
            gap: .5rem 1.5rem;
            justify-content: space-between;
        }
        .footer-bas a { color: #8FA9A1; }
        .footer-bas a:hover { color: var(--jaune); }
    </style>
</head>
<body>
    <div class="bandeau" role="presentation"></div>

    <header class="site">
        <div class="header-inner">
            <a class="brand" href="/">
                <img class="armoiries" src="/assets/symbols/armoiries-togo.svg" alt="Armoiries de la République togolaise">
                <span class="brand-texte">
                    <h1>TogoPatrim</h1>
                    <p>Patrimoine public togolais</p>
                </span>
            </a>
            <img class="drapeau" src="/assets/symbols/drapeau-togo.svg" alt="Drapeau de la République togolaise" width="54" height="33">
            <nav class="principal" aria-label="Navigation principale">
                <a class="lien" href="#solution">Solution</a>
                <a class="lien" href="#fonctionnalites">Fonctionnalités</a>
                <a class="lien" href="#territoire">Territoire</a>
                <a class="lien" href="#apropos">À propos</a>
                <a class="btn" href="/login">Accéder à mon espace</a>
            </nav>
        </div>
    </header>

    <main>
        <!-- ===== Section principale ===== -->
        <section class="hero">
            <div class="conteneur">
                <div>
                    <p class="surtitre">Gestion du patrimoine public togolais</p>
                    <h2>Une vision claire des biens publics.<br>Un suivi à chaque étape.</h2>
                    <p class="description">
                        TogoPatrim réunit l'inventaire, la consultation des biens et le suivi
                        des opérations patrimoniales dans un espace de travail structuré,
                        adapté aux acteurs de la gestion publique.
                    </p>
                    <div class="hero-actions">
                        <a class="btn" href="/login">Accéder à mon espace</a>
                        <a class="btn btn-secondaire" href="#fonctionnalites">Découvrir la solution</a>
                    </div>
                </div>
                <figure class="hero-carte">
                    <span class="repere haut">République togolaise</span>
                    <div class="carte-visuelle">
                        <svg class="togo" viewBox="0 0 250 550" role="img" aria-label="Silhouette de la République togolaise">
                            <use href="/assets/symbols/togo-map.svg#togo-path"/>
                        </svg>
                    </div>
                    <span class="repere bas">Contour national — échelle indicative</span>
                    <figcaption>Silhouette du territoire national, sans données de localisation de biens.</figcaption>
                </figure>
            </div>
        </section>

        <!-- ===== Fonctionnalités ===== -->
        <section class="fonctionnalites" id="fonctionnalites">
            <div class="conteneur">
                <p class="surtitre">Fonctionnalités</p>
                <h2 class="titre-section">Un cycle patrimonial complet, module par module.</h2>
                <p class="intro-section">
                    Chaque bien est identifié, localisé, suivi dans le temps et documenté.
                    Les accès sont différenciés selon les rôles et les permissions.
                </p>
                <div class="grille-fonctionnalites">
                    <article class="bloc-fonctionnalite">
                        <span class="numero">01</span>
                        <h3>Patrimoine</h3>
                        <p>Retrouvez chaque bien public dans une liste consultable : recherche, état, localisation et fiche détaillée en lecture seule.</p>
                    </article>
                    <article class="bloc-fonctionnalite">
                        <span class="numero">02</span>
                        <h3>Mouvements</h3>
                        <p>Affectations, transferts, réparations et sorties : chaque opération est tracée avec son auteur et son historique.</p>
                    </article>
                    <article class="bloc-fonctionnalite">
                        <span class="numero">03</span>
                        <h3>Inventaires</h3>
                        <p>Organisez des campagnes d'inventaire physique, relevez les écarts entre le registre et le terrain, puis faites valider les résultats.</p>
                    </article>
                    <article class="bloc-fonctionnalite">
                        <span class="numero">04</span>
                        <h3>Documents</h3>
                        <p>Associez à chaque bien les pièces utiles : factures, actes de propriété, assurances et justificatifs.</p>
                    </article>
                </div>
                <p class="note-disponibilite">
                    <strong>Disponibilité :</strong> l'espace de connexion et la consultation
                    des biens, mouvements et campagnes d'inventaire sont accessibles en
                    lecture seule. Le module Documents et les opérations d'écriture sont
                    encore en cours de déploiement.
                </p>
            </div>
        </section>

        <!-- ===== Territoire ===== -->
        <section class="territoire" id="territoire">
            <div class="conteneur">
                <div class="visuel" aria-hidden="true">
                    <svg class="togo" viewBox="0 0 250 550">
                        <use href="/assets/symbols/togo-map.svg#togo-path"/>
                    </svg>
                </div>
                <div>
                    <p class="surtitre">Territoire</p>
                    <h2 class="titre-section">Conçu pour les réalités du terrain togolais.</h2>
                    <p class="intro-section">
                        Le projet tient compte des contraintes observées sur le terrain :
                        connectivité intermittente, appareils modestes et besoin de procédures
                        compréhensibles par tous les agents.
                    </p>
                    <ul class="points">
                        <li>Mode hors ligne avec synchronisation, pour les zones à faible couverture.</li>
                        <li>Interface sobre et lisible, adaptée aux téléphones Android d'entrée de gamme.</li>
                        <li>Inventaire express pour les relevés terrain et les zones rurales.</li>
                        <li>Journal d'audit : chaque action sensible est enregistrée avec son auteur.</li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- ===== Solution / parcours ===== -->
        <section class="parcours" id="solution">
            <div class="conteneur">
                <p class="surtitre">Solution</p>
                <h2 class="titre-section">Un parcours simple, du bien à l'historique.</h2>
                <div class="etapes">
                    <article class="etape">
                        <h3>Identifier les biens</h3>
                        <p>Chaque bien reçoit une fiche unique : catégorie, état, localisation et responsable.</p>
                    </article>
                    <article class="etape">
                        <h3>Suivre les opérations</h3>
                        <p>Affectations, transferts et interventions sont enregistrés au fil de l'eau.</p>
                    </article>
                    <article class="etape">
                        <h3>Contrôler et consulter</h3>
                        <p>Inventaires, écarts et historique restent consultables pour le suivi et le contrôle.</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- ===== À propos ===== -->
        <section class="apropos" id="apropos">
            <div class="conteneur">
                <p class="surtitre">À propos</p>
                <h2 class="titre-section">Un projet académique indépendant.</h2>
                <p>
                    <strong>TogoPatrim</strong> est un projet académique de démonstration.
                    Il n'est affilié à aucune administration et ne prétend pas être mandaté
                    par l'État togolais. Les données présentées sont des données de test.
                </p>
                <p>
                    L'objectif est de montrer comment un outil de gestion patrimoniale
                    peut répondre aux besoins de transparence et de traçabilité
                    des acteurs publics, avec une architecture modulaire et sécurisée.
                </p>
                <p>
                    <a href="/credits" style="color: var(--vert); font-weight:600;">Crédits et sources des symboles</a>
                </p>
            </div>
        </section>
    </main>

    <footer class="site">
        <div class="footer-inner">
            <div class="footer-marque">
                <img src="/assets/symbols/armoiries-togo.svg" alt="Armoiries de la République togolaise">
                <div>
                    <strong>TogoPatrim</strong>
                    <span>Projet académique indépendant — non affilié à une administration</span>
                </div>
            </div>
            <nav class="footer-liens" aria-label="Liens de pied de page">
                <a href="#apropos">À propos du projet</a>
                <a href="/credits">Crédits et sources</a>
                <a href="/login">Accéder à mon espace</a>
            </nav>
        </div>
        <div class="footer-bas">
            <span>© {{ date('Y') }} TogoPatrim — Le patrimoine public, visible, suivi et protégé.</span>
            <span>
                Armoiries : Wikimedia Commons, CC BY-SA 4.0 — Edem Fiadjoe ·
                Carte et drapeau : domaine public (voir <a href="/credits">crédits</a>)
            </span>
        </div>
    </footer>
</body>
</html>
