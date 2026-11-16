<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — TogoPatrim</title>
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
        .armoiries { height: 64px; width: auto; flex-shrink: 0; }
        .brand h1 { font-size: 1.4rem; letter-spacing: .5px; }
        .brand .sous-titre { font-size: .8rem; opacity: .85; }
        .devise {
            font-size: .72rem;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--jaune);
            margin-top: .15rem;
        }
        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }
        .carte {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 8px 30px rgba(0,0,0,.08);
            padding: 2.2rem 2rem;
            width: 100%;
            max-width: 420px;
        }
        .carte h2 { color: var(--vert); font-size: 1.3rem; margin-bottom: .3rem; }
        .carte .intro { font-size: .85rem; color: #6b7280; margin-bottom: 1.4rem; }
        label { display: block; font-size: .82rem; font-weight: 600; margin: .9rem 0 .3rem; color: #374151; }
        input {
            width: 100%;
            padding: .65rem .8rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: .95rem;
            font-family: inherit;
        }
        input:focus { outline: 2px solid var(--vert); border-color: var(--vert); }
        .btn {
            width: 100%;
            margin-top: 1.4rem;
            padding: .75rem;
            background: var(--vert);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
        }
        .btn:hover { background: var(--vert-fonce); }
        .btn:disabled { opacity: .6; cursor: wait; }
        .erreur {
            display: none;
            margin-top: 1rem;
            padding: .7rem .9rem;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 8px;
            color: var(--rouge);
            font-size: .85rem;
        }
        .aide {
            margin-top: 1.2rem;
            font-size: .78rem;
            color: #9ca3af;
            text-align: center;
            line-height: 1.5;
        }
        .retour { display: inline-block; margin-top: 1rem; font-size: .82rem; color: var(--vert); text-decoration: none; }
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
        <div class="brand">
            <h1>TogoPatrim</h1>
            <p class="sous-titre">Inventaire et suivi du patrimoine public togolais</p>
            <p class="devise">Travail — Liberté — Patrie</p>
        </div>
    </header>
    <main>
        <div class="carte">
            <h2>Connexion</h2>
            <p class="intro">Accédez à votre espace de gestion du patrimoine public.</p>
            <form method="POST" action="/login">
                @csrf
                <label for="email">Adresse email</label>
                <input type="email" id="email" name="email" required autocomplete="username" placeholder="nom@exemple.tg" value="{{ old('email') }}">
                @error('email')<p class="erreur" style="display:block;margin-top:.4rem">{{ $message }}</p>@enderror
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
                <button type="submit" class="btn">Se connecter</button>
            </form>
            <a class="retour" href="/">← Retour à l'accueil</a>
            <p class="aide">
                Projet académique — Démonstration.<br>
                Comptes de test : admin@togopatrim.tg, gestionnaire@togopatrim.tg, agent@togopatrim.tg
            </p>
        </div>
    </main>
    <footer>Projet académique — Démonstration · TogoPatrim auth-service</footer>

    <script>
        // Nettoyage de compatibilité : retire d'anciens tokens localStorage
        // laissés par la version précédente. Ne révoque rien côté serveur.
        ['tp_token', 'tp_user'].forEach(k => localStorage.removeItem(k));
    </script>
</body>
</html>
