<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TogoPatrim — Le patrimoine public, visible, suivi et protégé.</title>
    <style>
        :root {
            --vert: #006A4E;
            --vert-fonce: #004d38;
            --jaune: #FFCE00;
            --rouge: #CE1126;
            --gris: #F4F6F8;
            --texte: #1f2937;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--gris);
            color: var(--texte);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .bandeau {
            height: 6px;
            background: linear-gradient(90deg, var(--vert) 0%, var(--vert) 33%, var(--jaune) 33%, var(--jaune) 66%, var(--rouge) 66%, var(--rouge) 100%);
        }
        header {
            background: var(--vert);
            color: #fff;
            padding: .8rem 2rem;
            display: flex;
            align-items: center;
            gap: 1.2rem;
        }
        .armoiries {
            height: 64px;
            width: auto;
            flex-shrink: 0;
        }
        .identite { flex: 1; min-width: 0; }
        .brand h1 { font-size: 1.4rem; letter-spacing: .5px; }
        .brand .sous-titre { font-size: .8rem; opacity: .85; }
        .devise {
            font-size: .72rem;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--jaune);
            margin-top: .15rem;
        }
        .actions { display: flex; align-items: center; gap: .8rem; flex-shrink: 0; }
        .btn-connexion {
            background: var(--jaune);
            color: var(--vert-fonce);
            border: none;
            border-radius: 8px;
            padding: .55rem 1.2rem;
            font-size: .9rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-connexion:hover { filter: brightness(1.08); }
        .badge-demo {
            display: inline-block;
            padding: .3rem .8rem;
            border: 1px solid var(--jaune);
            border-radius: 999px;
            background: rgba(255,206,0,.12);
            color: var(--jaune);
            font-size: .72rem;
            font-weight: 600;
            white-space: nowrap;
        }
        @media (max-width: 640px) {
            header { flex-wrap: wrap; padding: .8rem 1rem; gap: .8rem; }
            .armoiries { height: 48px; }
            .actions { width: 100%; justify-content: space-between; }
        }
        main {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 3rem 1.5rem;
        }
        .slogan {
            font-size: clamp(1.4rem, 3.5vw, 2.2rem);
            font-weight: 700;
            color: var(--vert);
            max-width: 720px;
            line-height: 1.3;
        }
        .slogan .accent { color: var(--jaune); -webkit-text-stroke: 1px var(--vert); }
        .description {
            margin-top: 1.2rem;
            max-width: 560px;
            color: #4b5563;
            line-height: 1.6;
        }
        .badge-demo-main {
            display: inline-block;
            margin-top: 1.8rem;
            padding: .45rem 1rem;
            border: 1px solid var(--jaune);
            border-radius: 999px;
            background: #fff8e1;
            color: #7a5b00;
            font-size: .85rem;
            font-weight: 600;
        }
        .services {
            margin-top: 2.2rem;
            display: flex;
            flex-wrap: wrap;
            gap: .6rem;
            justify-content: center;
        }
        .services span {
            background: #fff;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: .4rem .9rem;
            font-size: .8rem;
            color: #374151;
        }
        .services span.actif { border-color: var(--vert); color: var(--vert); font-weight: 600; }
        .services span.inactif { opacity: .55; }
        footer {
            text-align: center;
            padding: 1rem;
            font-size: .75rem;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <div class="bandeau"></div>
    <header>
        <img class="armoiries" src="/assets/symbols/armoiries-togo.svg" alt="Armoiries de la République Togolaise">
        <div class="identite">
            <div class="brand">
                <h1>TogoPatrim</h1>
                <p class="sous-titre">Inventaire et suivi du patrimoine public togolais</p>
                <p class="devise">Travail — Liberté — Patrie</p>
            </div>
        </div>
        <div class="actions">
            <span class="badge-demo">Projet académique — Démonstration</span>
            <a class="btn-connexion" href="/login">Se connecter</a>
        </div>
    </header>
    <main>
        <p class="slogan">Le patrimoine public, <span class="accent">visible</span>, suivi et protégé.</p>
        <p class="description">
            Plateforme académique d'inventaire, de suivi et de sécurisation des biens publics
            au Togo : véhicules, mobilier, équipements et infrastructures.
        </p>
        <span class="badge-demo-main">Projet académique — Démonstration</span>
        <div class="services">
            <span class="actif">Authentification</span>
            <span class="inactif">Patrimoine</span>
            <span class="inactif">Inventaire</span>
            <span class="inactif">Mouvements</span>
            <span class="inactif">Documents</span>
        </div>
    </main>
    <footer>
        TogoPatrim — API d'authentification (auth-service) · interface de démonstration<br>
        Armoiries : Wikimedia Commons, CC BY-SA 4.0 — Edem Fiadjoe ·
        <a href="/SOURCES.md" style="color:#9ca3af">Sources des symboles</a>
    </footer>
</body>
</html>
