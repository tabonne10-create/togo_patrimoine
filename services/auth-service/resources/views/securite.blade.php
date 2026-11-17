<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>sécurité — TogoPatrim</title>
    <meta name="description" content="TogoPatrim : plateforme de gouvernance, d'inventaire et de suivi du patrimoine public togolais.">
    <style>
        :root {
            --vert: #006A4E;
            --vert-sombre: #073B32;
            --jaune: #F4C542;
            --rouge: #CE1126;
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
        .bandeau-nationale {
            height: 5px;
            background: linear-gradient(90deg, var(--vert) 0%, var(--vert) 34%, var(--jaune) 34%, var(--jaune) 67%, var(--rouge) 67%, var(--rouge) 100%);
        }

        /* ---------- En-tÃªte ---------- */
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
            gap: 1.3rem;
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
        @media (max-width: 900px) {
            .armoiries { height: 44px; }
            nav.principal { margin-left: 0; width: 100%; gap: .8rem; padding-bottom: .4rem; }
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
        .intro-section { max-width: 660px; color: var(--gris); }

        /* ---------- HÃ©ros ---------- */
        .hero {
            background:
                radial-gradient(1200px 420px at 85% -10%, #E4F0EB 0%, transparent 60%),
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
            font-size: clamp(1.8rem, 4vw, 2.7rem);
            line-height: 1.18;
            color: var(--vert-sombre);
            margin-bottom: 1.1rem;
        }
        .hero .description { color: var(--gris); max-width: 560px; margin-bottom: 1.8rem; font-size: 1.02rem; }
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

        /* ---------- Domaines ---------- */
        .domaines { background: var(--carte); }
        .grille-domaines {
            margin-top: 2.4rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.2rem;
        }
        .domaine {
            border: 1px solid var(--bordure);
            border-radius: 12px;
            padding: 1.3rem 1.4rem;
            background: var(--fond);
        }
        .domaine h3 { font-size: 1rem; color: var(--vert-sombre); margin-bottom: .4rem; display: flex; justify-content: space-between; align-items: center; gap: .6rem; }
        .domaine p { font-size: .87rem; color: var(--gris); }
        .statut {
            display: inline-block;
            font-size: .66rem;
            font-weight: 700;
            letter-spacing: .6px;
            text-transform: uppercase;
            border-radius: 999px;
            padding: .2rem .6rem;
            white-space: nowrap;
            border: 1px solid;
        }
        .statut.dispo { background: #EAF4F0; border-color: #CBE3DA; color: var(--vert-sombre); }
        .statut.prep { background: #FDF6E3; border-color: #EAD9A8; color: #7A5B00; }
        .statut.non { background: #F1F5F4; border-color: var(--bordure); color: var(--gris); }

        /* ---------- Territoire ---------- */
        .territoire .conteneur {
            display: grid;
            grid-template-columns: .75fr 1.25fr;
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
        .regions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: .8rem;
            margin-top: 1.4rem;
        }
        .region {
            border: 1px solid var(--bordure);
            border-radius: 10px;
            padding: .8rem 1rem;
            background: var(--carte);
        }
        .region strong { display: block; color: var(--vert-sombre); font-size: .95rem; }
        .region span { font-size: .78rem; color: var(--gris); }
        .note-limite {
            margin-top: 1rem;
            font-size: .8rem;
            color: var(--gris);
            font-style: italic;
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

        /* ---------- SÃ©curitÃ© ---------- */
        .securite .conteneur { max-width: 1000px; }
        .garanties {
            margin-top: 2rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.2rem;
        }
        .garantie {
            border: 1px solid var(--bordure);
            border-radius: 12px;
            padding: 1.4rem 1.5rem;
            background: var(--carte);
        }
        .garantie h3 { color: var(--vert-sombre); font-size: 1rem; margin-bottom: .5rem; }
        .garantie p { font-size: .9rem; color: var(--gris); }

        /* ---------- Ã€ propos ---------- */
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
    <div class="bandeau-nationale" role="presentation"></div>

    <header class="site">
        <div class="header-inner">
            <a class="brand" href="/">
                <img class="armoiries" src="/assets/symbols/armoiries-togo.svg" alt="Armoiries de la RÃ©publique togolaise">
                <span class="brand-texte">
                    <h1>TogoPatrim</h1>
                    <p>Le patrimoine public, visible, suivi et protÃ©gÃ©</p>
                </span>
            </a>
            <img class="drapeau" src="/assets/symbols/drapeau-togo.svg" alt="Drapeau de la RÃ©publique togolaise" width="54" height="33">
            <nav class="principal" aria-label="Navigation principale">
                <a class="lien" href="#solution">Solution</a>
                <a class="lien" href="#domaines">Domaines</a>
                <a class="lien" href="#territoire">Territoire</a>
                <a class="lien" href="#securite">SÃ©curitÃ©</a>
                <a class="lien" href="#apropos">Ã€ propos</a>
                <a class="lien" href="/credits">CrÃ©dits</a>
                <a class="btn" href="/login">AccÃ©der Ã  mon espace</a>
            </nav>
        </div>
    </header>

    <main>
        <section class="apropos" style="padding-top:3rem">
            <div class="conteneur">
                <p class="surtitre">Sécurité et confiance</p>
                <h2 class="titre-section">Nos engagements pour protéger le patrimoine et les personnes.</h2>
                <p>
                    TogoPatrim est conçu pour que chaque utilisateur n'accède qu'aux informations
                    et aux actions correspondant à son rôle. Voici les principes que nous appliquons.
                </p>

                <h3 style="color:var(--vert-sombre); margin:2rem 0 .6rem">Accès personnalisé</h3>
                <p>
                    Chaque utilisateur dispose d'un compte individuel. L'authentification est
                    personnelle : un compte désactivé ne peut plus se connecter ni poursuivre
                    une session en cours.
                </p>

                <h3 style="color:var(--vert-sombre); margin:2rem 0 .6rem">Droits adaptés au rôle</h3>
                <p>
                    Les droits sont attribués par rôle et par permission. Un agent de terrain,
                    un gestionnaire et un administrateur ne voient pas les mêmes informations
                    ni ne peuvent effectuer les mêmes actions. Les vérifications sont appliquées
                    par la plateforme, pas seulement par l'affichage.
                </p>

                <h3 style="color:var(--vert-sombre); margin:2rem 0 .6rem">Traçabilité des opérations</h3>
                <p>
                    Les opérations sensibles sont enregistrées dans un journal d'audit :
                    auteur, date, objet et résultat. Ce journal permet de reconstituer
                    qui a fait quoi, et quand. L'historique des biens et des mouvements
                    reste consultable selon les droits de chacun.
                </p>

                <h3 style="color:var(--vert-sombre); margin:2rem 0 .6rem">Protection des données</h3>
                <p>
                    Les informations opérationnelles et personnelles ne sont pas exposées
                    sur l'espace public. Elles ne sont accessibles qu'aux utilisateurs
                    habilités, dans le cadre de leurs missions.
                </p>

                <h3 style="color:var(--vert-sombre); margin:2rem 0 .6rem">Ce que cette page ne promet pas</h3>
                <p>
                    Ce document décrit des principes et non des certificats. TogoPatrim est
                    un projet académique de démonstration : il ne se substitue pas à un
                    audit de sécurité indépendant et ne constitue pas une garantie
                    contractuelle.
                </p>

                <p style="margin-top:2rem">
                    <a href="/" style="color: var(--vert); font-weight:600;">← Retour à l'accueil</a>
                </p>
            </div>
        </section>
    </main>

    <footer class="site">
        <div class="footer-inner">
            <div class="footer-marque">
                <img src="/assets/symbols/armoiries-togo.svg" alt="Armoiries de la RÃ©publique togolaise">
                <div>
                    <strong>TogoPatrim</strong>
                    <span>Projet acadÃ©mique indÃ©pendant â€” non affiliÃ© Ã  une administration</span>
                </div>
            </div>
            <nav class="footer-liens" aria-label="Liens de pied de page">
                <a href="#apropos">Ã€ propos du projet</a>
                <a href="/credits">CrÃ©dits et sources</a>
                <a href="/login">AccÃ©der Ã  mon espace</a>
            </nav>
        </div>
        <div class="footer-bas">
            <span>Â© {{ date('Y') }} TogoPatrim â€” Le patrimoine public, visible, suivi et protÃ©gÃ©.</span>
            <span>
                Armoiries : Wikimedia Commons, CC BY-SA 4.0 â€” Edem Fiadjoe Â·
                Carte et drapeau : domaine public (voir <a href="/credits">crÃ©dits</a>)
            </span>
        </div>
    </footer>
</body>
</html>

