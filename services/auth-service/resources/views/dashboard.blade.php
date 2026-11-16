<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord — TogoPatrim</title>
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
        .brand { flex: 1; }
        .brand h1 { font-size: 1.4rem; letter-spacing: .5px; }
        .brand .sous-titre { font-size: .8rem; opacity: .85; }
        .devise {
            font-size: .72rem;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--jaune);
            margin-top: .15rem;
        }
        .actions { display: flex; align-items: center; gap: .8rem; }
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
        .btn-logout {
            background: transparent;
            color: #fff;
            border: 1px solid rgba(255,255,255,.5);
            border-radius: 8px;
            padding: .5rem 1rem;
            font-size: .85rem;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
        }
        .btn-logout:hover { background: rgba(255,255,255,.12); }
        main { flex: 1; padding: 2rem; max-width: 1000px; width: 100%; margin: 0 auto; }
        .cartes { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.6rem; }
        .carte {
            background: #fff;
            border-radius: 12px;
            padding: 1.2rem 1.4rem;
            box-shadow: 0 2px 10px rgba(0,0,0,.05);
        }
        .carte .label { font-size: .75rem; text-transform: uppercase; letter-spacing: .8px; color: #9ca3af; }
        .carte .valeur { font-size: 1.5rem; font-weight: 700; color: var(--vert); margin-top: .3rem; }
        .section {
            background: #fff;
            border-radius: 12px;
            padding: 1.4rem 1.6rem;
            box-shadow: 0 2px 10px rgba(0,0,0,.05);
            margin-bottom: 1.2rem;
        }
        .section h3 { color: var(--vert); font-size: 1rem; margin-bottom: .8rem; }
        .chips { display: flex; flex-wrap: wrap; gap: .5rem; }
        .chip {
            background: #ecfdf5;
            color: var(--vert-fonce);
            border: 1px solid #a7f3d0;
            border-radius: 999px;
            padding: .3rem .85rem;
            font-size: .8rem;
            font-weight: 600;
        }
        .chip.perm { background: #fffbeb; border-color: #fde68a; color: #92400e; }
        .vide { color: #9ca3af; font-size: .85rem; }
        .alert-info {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e40af;
            border-radius: 10px;
            padding: .9rem 1.1rem;
            font-size: .85rem;
            margin-bottom: 1.2rem;
        }
        footer {
            text-align: center;
            padding: 1rem;
            font-size: .75rem;
            color: #9ca3af;
        }
        @media (max-width: 640px) {
            header { flex-wrap: wrap; padding: .8rem 1rem; }
            .armoiries { height: 48px; }
            main { padding: 1rem; }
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
        <div class="actions">
            <span class="badge-demo">Projet académique — Démonstration</span>
            <form method="POST" action="/logout" style="margin:0">
                @csrf
                <button type="submit" class="btn-logout">Se déconnecter</button>
            </form>
        </div>
    </header>
    <main>
        <div class="alert-info">
            Tableau de bord de démonstration — seules les données du service d'authentification
            sont disponibles pour le moment. Les modules Patrimoine, Inventaire, Mouvements et
            Documents seront branchés progressivement.
        </div>

        @php($u = auth()->user()->loadMissing('roles.permissions'))
        <div class="cartes">
            <div class="carte"><div class="label">Utilisateur</div><div class="valeur">{{ trim($u->first_name.' '.$u->last_name) }}</div></div>
            <div class="carte"><div class="label">Email</div><div class="valeur" style="font-size:1rem">{{ $u->email }}</div></div>
            <div class="carte"><div class="label">Rôle(s)</div><div class="valeur">{{ $u->roles->count() }}</div></div>
            <div class="carte"><div class="label">Permissions</div><div class="valeur">{{ $u->roles->flatMap->permissions->unique('id')->count() }}</div></div>
        </div>

        <div class="section">
            <h3>Rôles</h3>
            <div class="chips">
                @forelse($u->roles as $r)
                    <span class="chip">{{ $r->label ?: $r->name }}</span>
                @empty
                    <span class="vide">Aucun rôle</span>
                @endforelse
            </div>
        </div>
        <div class="section">
            <h3>Permissions</h3>
            <div class="chips">
                @forelse($u->roles->flatMap->permissions->unique('id') as $p)
                    <span class="chip perm">{{ $p->name }}</span>
                @empty
                    <span class="vide">Aucune permission</span>
                @endforelse
            </div>
        </div>

        <div class="section">
            <h3>Modules</h3>
            <div class="chips">
                <span class="chip perm">Authentification — actif</span>
                <span class="chip perm">Patrimoine — indisponible</span>
                <span class="chip perm">Inventaire — indisponible</span>
                <span class="chip perm">Mouvements — indisponible</span>
                <span class="chip perm">Documents — indisponible</span>
            </div>
        </div>
    </main>
    <footer>Projet académique — Démonstration · TogoPatrim auth-service</footer>

    <script>
        // Nettoyage de compatibilité : aucun token n'est plus utilisé par
        // l'interface web. Ne révoque rien côté serveur.
        ['tp_token', 'tp_user'].forEach(k => localStorage.removeItem(k));
    </script>
</body>
</html>
