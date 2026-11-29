<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titre', 'TogoPatrim') — Espace de gestion</title>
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
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--fond);
            color: var(--texte);
            min-height: 100vh;
        }
        a { color: inherit; }
        .layout { display: flex; min-height: 100vh; }

        /* ---------- Barre latérale ---------- */
        .sidebar {
            width: 240px;
            background: var(--vert-sombre);
            color: #DCEBE5;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            position: sticky;
            top: 0;
            height: 100vh;
        }
        .sidebar .marque {
            display: flex;
            align-items: center;
            gap: .7rem;
            padding: 1.1rem 1.2rem;
            border-bottom: 1px solid rgba(255,255,255,.1);
            text-decoration: none;
        }
        .sidebar .marque img { height: 40px; width: auto; }
        .sidebar .marque strong { color: #fff; font-size: 1rem; display: block; line-height: 1.1; }
        .sidebar .marque span { font-size: .68rem; color: #9DBFB4; letter-spacing: .4px; }
        nav.menu { flex: 1; padding: .8rem .7rem; display: flex; flex-direction: column; gap: .2rem; }
        nav.menu .groupe {
            font-size: .68rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #7FA396;
            padding: .9rem .7rem .3rem;
        }
        nav.menu a.item, nav.menu span.item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .6rem;
            padding: .6rem .8rem;
            border-radius: 8px;
            text-decoration: none;
            font-size: .9rem;
            color: #DCEBE5;
        }
        nav.menu a.item:hover, nav.menu a.item.actif { background: rgba(255,255,255,.09); color: #fff; }
        nav.menu a.item.actif { box-shadow: inset 3px 0 0 var(--jaune); }
        nav.menu span.item.desactive { opacity: .45; cursor: default; }
        nav.menu .bientot {
            font-size: .62rem;
            border: 1px solid rgba(255,255,255,.25);
            border-radius: 999px;
            padding: .1rem .5rem;
            color: #B9CCC4;
        }
        .sidebar .pied {
            padding: .9rem 1.2rem;
            border-top: 1px solid rgba(255,255,255,.1);
            font-size: .68rem;
            color: #8FA99F;
        }

        /* ---------- Zone principale ---------- */
        .main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .topbar {
            background: var(--carte);
            border-bottom: 1px solid var(--bordure);
            padding: .7rem 1.6rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
            position: sticky;
            top: 0;
            z-index: 5;
        }
        .topbar .fil-ariane { font-size: .85rem; color: var(--gris); }
        .topbar .fil-ariane strong { color: var(--texte); font-weight: 600; }
        .topbar .spacer { flex: 1; }
        .cloche { position: relative; display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 10px; color: var(--vert-sombre); text-decoration: none; }
        .cloche:hover { background: #EAF4F0; }
        .cloche-badge {
            position: absolute; top: 4px; right: 2px; min-width: 18px; height: 18px; padding: 0 5px;
            border-radius: 9px; background: #DC2626; color: #fff; font-size: .68rem; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
        }
        .utilisateur {
            display: flex;
            align-items: center;
            gap: .7rem;
            font-size: .85rem;
        }
        .utilisateur .avatar {
            width: 34px; height: 34px;
            border-radius: 50%;
            background: var(--vert);
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: .8rem;
        }
        .utilisateur .nom { font-weight: 600; }
        .utilisateur .role { font-size: .72rem; color: var(--gris); }
        .btn-logout {
            background: transparent;
            color: var(--vert);
            border: 1px solid var(--bordure);
            border-radius: 8px;
            padding: .4rem .9rem;
            font-size: .8rem;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
        }
        .btn-logout:hover { border-color: var(--vert); background: #EAF4F0; }
        .contenu { padding: 1.6rem; flex: 1; }
        .page-titre { margin-bottom: 1.3rem; }
        .page-titre h1 { font-size: 1.45rem; color: var(--vert-sombre); }
        .page-titre p { font-size: .88rem; color: var(--gris); margin-top: .2rem; }

        .carte {
            background: var(--carte);
            border: 1px solid var(--bordure);
            border-radius: 12px;
            padding: 1.2rem 1.4rem;
            box-shadow: 0 2px 10px rgba(7,59,50,.05);
            margin-bottom: 1.2rem;
        }
        .carte h3 { color: var(--vert-sombre); font-size: .95rem; margin-bottom: .8rem; }
        .cartes { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.4rem; }
        .carte .label { font-size: .72rem; text-transform: uppercase; letter-spacing: .8px; color: var(--gris); }
        .carte .valeur { font-size: 1.3rem; font-weight: 700; color: var(--vert); margin-top: .3rem; }
        .carte .valeur.petit { font-size: .95rem; font-weight: 600; }
        .chips { display: flex; flex-wrap: wrap; gap: .5rem; }
        .chip {
            background: #EAF4F0;
            color: var(--vert-sombre);
            border: 1px solid #CBE3DA;
            border-radius: 999px;
            padding: .3rem .85rem;
            font-size: .8rem;
            font-weight: 600;
        }
        .chip.perm { background: #FDF6E3; border-color: #EAD9A8; color: #7A5B00; }
        .chip.off { background: #F1F5F4; border-color: var(--bordure); color: var(--gris); font-weight: 500; }
        .vide { color: var(--gris); font-size: .85rem; }
        .alerte {
            border-radius: 10px;
            padding: .9rem 1.1rem;
            font-size: .88rem;
            margin-bottom: 1.2rem;
            border: 1px solid;
        }
        .alerte.info { background: #EFF6FF; border-color: #BFDBFE; color: #1E40AF; }
        .alerte.erreur { background: #FEF2F2; border-color: #FECACA; color: #991B1B; }
        .alerte.attente { background: #FFFBEB; border-color: #FDE68A; color: #92400E; }

        /* Tableaux */
        table.liste {
            width: 100%;
            border-collapse: collapse;
            font-size: .88rem;
            background: var(--carte);
        }
        table.liste th {
            text-align: left;
            font-size: .72rem;
            text-transform: uppercase;
            letter-spacing: .7px;
            color: var(--gris);
            border-bottom: 2px solid var(--bordure);
            padding: .7rem .9rem;
        }
        table.liste td { padding: .7rem .9rem; border-bottom: 1px solid var(--bordure); vertical-align: top; }
        table.liste tbody tr:hover { background: #F6FAF8; }
        table.liste a.fiche { color: var(--vert); font-weight: 600; text-decoration: none; }
        table.liste a.fiche:hover { text-decoration: underline; }
        .badge {
            display: inline-block;
            font-size: .72rem;
            font-weight: 600;
            border-radius: 999px;
            padding: .15rem .6rem;
            border: 1px solid var(--bordure);
            background: #F8FAFC;
            color: var(--texte);
            white-space: nowrap;
        }
        .badge.ok { background: #EAF4F0; border-color: #CBE3DA; color: var(--vert-sombre); }
        .badge.warn { background: #FDF6E3; border-color: #EAD9A8; color: #7A5B00; }
        .badge.bad { background: #FEF2F2; border-color: #FECACA; color: #991B1B; }

        .recherche { display: flex; gap: .6rem; margin-bottom: 1rem; flex-wrap: wrap; }
        .recherche input[type="search"] {
            flex: 1;
            min-width: 220px;
            padding: .6rem .9rem;
            border: 1px solid var(--bordure);
            border-radius: 8px;
            font-size: .9rem;
            font-family: inherit;
            background: #fff;
        }
        .recherche input[type="search"]:focus { outline: 2px solid var(--vert); outline-offset: -1px; border-color: var(--vert); }
        .recherche button {
            background: var(--vert);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: .6rem 1.2rem;
            font-size: .9rem;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
        }
        .recherche button:hover { background: var(--vert-sombre); }

        .pagination { display: flex; gap: .4rem; margin-top: 1rem; flex-wrap: wrap; align-items: center; }
        .pagination a, .pagination span {
            display: inline-block;
            padding: .35rem .75rem;
            border: 1px solid var(--bordure);
            border-radius: 8px;
            font-size: .85rem;
            text-decoration: none;
            color: var(--texte);
            background: #fff;
        }
        .pagination a:hover { border-color: var(--vert); color: var(--vert); }
        .pagination span.actif { background: var(--vert); border-color: var(--vert); color: #fff; font-weight: 600; }
        .pagination span.desactive { color: var(--gris); background: #F1F5F4; }
        .pagination .info { font-size: .82rem; color: var(--gris); margin-left: .5rem; }

        .grille-fiche { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; }
        .champ .k { font-size: .72rem; text-transform: uppercase; letter-spacing: .7px; color: var(--gris); margin-bottom: .2rem; }
        .champ .v { font-size: .95rem; font-weight: 600; }
        .historique { list-style: none; }
        .historique li {
            padding: .7rem 0;
            border-bottom: 1px solid var(--bordure);
            font-size: .88rem;
        }
        .historique li:last-child { border-bottom: none; }
        .historique .quand { color: var(--gris); font-size: .78rem; }
        .retour { display: inline-block; margin-bottom: 1rem; color: var(--vert); text-decoration: none; font-size: .88rem; font-weight: 600; }
        .retour:hover { text-decoration: underline; }

        /* ---------- Formulaires ---------- */
        .form { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: .9rem 1.2rem; }
        .form .pleine { grid-column: 1 / -1; }
        .form label, .form .lbl {
            display: block;
            font-size: .78rem;
            font-weight: 600;
            color: var(--texte);
            margin-bottom: .25rem;
        }
        .form label .optionnel { font-weight: 400; color: var(--gris); }
        .form input[type="text"], .form input[type="email"], .form input[type="password"],
        .form input[type="number"], .form input[type="date"], .form input[type="file"],
        .form input[type="search"], .form select, .form textarea {
            width: 100%;
            padding: .55rem .75rem;
            border: 1px solid var(--bordure);
            border-radius: 8px;
            font-size: .9rem;
            font-family: inherit;
            background: #fff;
            color: var(--texte);
        }
        .form input:focus, .form select:focus, .form textarea:focus {
            outline: 2px solid var(--vert); outline-offset: -1px; border-color: var(--vert);
        }
        .form textarea { min-height: 90px; resize: vertical; }
        .form .aide-champ { font-size: .76rem; color: var(--gris); margin-top: .25rem; }
        .form .erreur-champ { font-size: .78rem; color: #991B1B; margin-top: .25rem; }
        .btn {
            display: inline-block;
            background: var(--vert);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: .6rem 1.2rem;
            font-size: .9rem;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
            text-decoration: none;
        }
        .btn:hover { background: var(--vert-sombre); }
        .btn:disabled { opacity: .6; cursor: wait; }
        .btn.secondaire {
            background: #fff;
            color: var(--vert);
            border: 1px solid var(--bordure);
        }
        .btn.secondaire:hover { border-color: var(--vert); background: #EAF4F0; }
        .btn.danger { background: #fff; color: #991B1B; border: 1px solid #FECACA; }
        .btn.danger:hover { background: #FEF2F2; }
        .actions { display: flex; gap: .6rem; flex-wrap: wrap; margin-top: 1rem; }
        .actions form { display: inline; margin: 0; }
        .alerte.succes { background: #EAF4F0; border-color: #CBE3DA; color: var(--vert-sombre); }
        .liste-erreurs { margin: 0 0 1rem; padding: .8rem 1rem .8rem 2rem; }
        .liste-erreurs li { font-size: .85rem; margin: .15rem 0; }

        /* Domaines métier */
        .intro-section { color: var(--gris); max-width: 640px; }
        .grille-domaines { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.2rem; margin-top: 1.6rem; }
        .domaine { border: 1px solid var(--bordure); border-radius: 12px; padding: 1.2rem 1.3rem; background: var(--fond); }
        .domaine h3 { display: flex; justify-content: space-between; align-items: center; gap: .6rem; font-size: .98rem; }
        .domaine p { font-size: .85rem; color: var(--gris); margin-top: .4rem; }

        @media (max-width: 860px) {
            .layout { flex-direction: column; }
            .sidebar { width: 100%; height: auto; position: static; }
            .sidebar nav.menu { flex-direction: row; flex-wrap: wrap; padding: .6rem; }
            .sidebar nav.menu .groupe { width: 100%; padding: .4rem .5rem .1rem; }
            .sidebar .pied { display: none; }
            .contenu { padding: 1rem; }
        }
    </style>
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#0f766e">
    <style>
        #banniere-offline {
            display: none; position: sticky; top: 0; z-index: 50;
            background: #fffbeb; color: #92400e; border-bottom: 1px solid #fbbf24;
            padding: .5rem 1rem; font-size: .85rem; text-align: center;
        }
        #banniere-offline.visible { display: block; }
        #outbox-badge {
            display: none; align-items: center; gap: .35rem;
            background: #fef3c7; color: #92400e; border: 1px solid #fcd34d;
            border-radius: 999px; padding: .3rem .8rem;
            font-size: .78rem; font-weight: 700; white-space: nowrap;
        }
        #outbox-recap {
            display: none; border-radius: 10px; padding: .8rem 1rem;
            font-size: .88rem; margin-bottom: 1rem; border: 1px solid;
        }
        .outbox-liste { list-style: none; }
        .outbox-item {
            display: flex; align-items: center; gap: .5rem; flex-wrap: wrap;
            padding: .55rem 0; border-bottom: 1px solid var(--bordure);
            font-size: .85rem;
        }
        .outbox-item code { background: #F1F5F4; padding: .1rem .4rem; border-radius: 6px; }
        .outbox-kind { font-weight: 700; color: var(--vert-sombre); }
        .outbox-erreur { color: #991B1B; font-size: .8rem; }
        .outbox-tentatives { color: var(--gris); font-size: .78rem; }
        .outbox-actions { margin-left: auto; display: flex; gap: .4rem; }
        .btn-mini {
            font-size: .75rem; font-weight: 700; padding: .3rem .7rem;
            border-radius: 8px; border: 1px solid var(--bordure);
            background: #fff; color: var(--vert); cursor: pointer; font-family: inherit;
        }
        .btn-mini:hover { border-color: var(--vert); }
        .btn-mini-danger { color: #991B1B; }
        .outbox-toolbar { display: flex; align-items: center; gap: .8rem; margin-top: .8rem; }
        .outbox-info { font-size: .78rem; color: var(--gris); }

        /* ---------- Mode sombre ---------- */
        [data-theme="sombre"] {
            --fond: #0C1A16;
            --texte: #E2ECE8;
            --gris: #93ACA3;
            --bordure: #26403A;
            --carte: #122019;
            color-scheme: dark;
        }
        [data-theme="sombre"] .carte { box-shadow: 0 2px 10px rgba(0,0,0,.35); }
        [data-theme="sombre"] .cloche:hover,
        [data-theme="sombre"] .btn-logout:hover { background: #1E3A33; }
        [data-theme="sombre"] .chip { background: #1C352F; border-color: #2E5349; color: #BFE0D5; }
        [data-theme="sombre"] .chip.perm { background: #33290F; border-color: #5C4B17; color: #F4C542; }
        [data-theme="sombre"] .chip.off { background: #1B2A27; }
        [data-theme="sombre"] .alerte.info { background: #0E2438; border-color: #1E4B8C; color: #9CC3F5; }
        [data-theme="sombre"] .alerte.erreur { background: #331616; border-color: #7F2A2A; color: #F3A9A9; }
        [data-theme="sombre"] .alerte.attente { background: #33290F; border-color: #6B5A1E; color: #F4C542; }
        [data-theme="sombre"] .alerte.succes { background: #123527; border-color: #1F6B4E; color: #8FD6B9; }
        [data-theme="sombre"] table.liste tbody tr:hover { background: #182B26; }
        [data-theme="sombre"] .badge { background: #1B2A27; border-color: var(--bordure); color: var(--texte); }
        [data-theme="sombre"] .badge.ok { background: #123527; border-color: #1F6B4E; color: #8FD6B9; }
        [data-theme="sombre"] .badge.warn { background: #33290F; border-color: #6B5A1E; color: #F4C542; }
        [data-theme="sombre"] .badge.bad { background: #331616; border-color: #7F2A2A; color: #F3A9A9; }
        [data-theme="sombre"] .recherche input[type="search"],
        [data-theme="sombre"] .form input[type="text"], [data-theme="sombre"] .form input[type="email"],
        [data-theme="sombre"] .form input[type="password"], [data-theme="sombre"] .form input[type="number"],
        [data-theme="sombre"] .form input[type="date"], [data-theme="sombre"] .form input[type="file"],
        [data-theme="sombre"] .form input[type="search"], [data-theme="sombre"] .form select,
        [data-theme="sombre"] .form textarea,
        [data-theme="sombre"] .pagination a, [data-theme="sombre"] .pagination span,
        [data-theme="sombre"] .btn.secondaire {
            background: #0F1D19; color: var(--texte); border-color: var(--bordure);
        }
        [data-theme="sombre"] .pagination span.desactive { background: #16241F; }
        [data-theme="sombre"] .btn.secondaire:hover { background: #1C352F; }
        [data-theme="sombre"] .btn.danger { background: transparent; color: #F3A9A9; border-color: #7F2A2A; }
        [data-theme="sombre"] .btn.danger:hover { background: #331616; }
        [data-theme="sombre"] .form .erreur-champ { color: #F3A9A9; }
        [data-theme="sombre"] .outbox-item code { background: #1B2A27; }
        [data-theme="sombre"] .btn-mini { background: #0F1D19; color: var(--vert); }
        [data-theme="sombre"] .outbox-erreur { color: #F3A9A9; }
        .btn-theme { display: inline-flex; align-items: center; }
    </style>
    <script>
        // Applique le thème avant le premier rendu (évite le flash clair).
        (function () {
            var t = null;
            try { t = localStorage.getItem('togopatrim-theme'); } catch (e) {}
            if (t === 'sombre' || (t !== 'clair' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.dataset.theme = 'sombre';
            }
        })();
    </script>
</head>
<body>
<div id="banniere-offline">Mode hors ligne — les données affichées sont celles de votre dernière connexion.</div>
<div id="outbox-recap" role="status"></div>
@php($u = auth()->user())
@php($u = $u ? $u->loadMissing('roles') : null)
<div class="layout">
    <aside class="sidebar">
        <a class="marque" href="/">
            <img src="/assets/symbols/armoiries-togo.svg" alt="Armoiries de la République togolaise">
            <span>
                <strong>TogoPatrim</strong>
                <span>Gestion du patrimoine</span>
            </span>
        </a>
        <nav class="menu" aria-label="Menu principal">
            <div class="groupe">Pilotage</div>
            <a class="item @if(request()->routeIs('dashboard')) actif @endif" href="/dashboard">Tableau de bord</a>
            <a class="item @if(request()->routeIs('patrimoine.*')) actif @endif" href="/patrimoine">Patrimoine</a>
            <a class="item @if(request()->routeIs('mouvements.*')) actif @endif" href="/mouvements">Mouvements</a>
            <a class="item @if(request()->routeIs('inventaire.*')) actif @endif" href="/inventaires">Inventaires</a>
<a class="item @if(request()->routeIs('carte.*')) actif @endif" href="/carte">Carte</a>
            <a class="item @if(request()->routeIs('domaines.*')) actif @endif" href="/domaines">Domaines</a>
            <a class="item @if(request()->routeIs('scan.*')) actif @endif" href="/scan">Scanner</a>
            @php($u = auth()->user())
            @if($u && $u->hasPermission('reports.view'))
            <a class="item @if(request()->routeIs('rapports.*')) actif @endif" href="/rapports">Rapports</a>
            @endif
            @if($u && ($u->hasPermission('users.view') || $u->hasPermission('roles.view') || $u->hasPermission('audit.view')))
            <div class="groupe">Administration</div>
            <a class="item @if(request()->routeIs('admin.*')) actif @endif" href="/admin">Vue d'ensemble</a>
            <a class="item @if(request()->routeIs('admin.users')) actif @endif" href="/admin/utilisateurs">Utilisateurs</a>
            <a class="item @if(request()->routeIs('admin.roles')) actif @endif" href="/admin/roles">Rôles &amp; permissions</a>
            <a class="item @if(request()->routeIs('admin.audit')) actif @endif" href="/admin/audit">Journal d'audit</a>
            @endif
            <div class="groupe">Modules</div>
            <span class="item desactive">Documents <span class="bientot">bientôt</span></span>
        </nav>
        <div class="pied">Projet académique — Démonstration</div>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="fil-ariane">@yield('fil-ariane', 'Espace de gestion')</div>
            <div class="spacer"></div>
            <button type="button" class="btn-logout btn-theme" id="btn-theme" title="Basculer le thème clair / sombre" aria-label="Basculer le thème">
                <svg id="icone-theme" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            </button>
            <span id="outbox-badge" title="Relevés et écarts en attente de synchronisation"></span>
            @if($u && $u->hasPermission('notifications.view'))
            @php($unreadNotifications = $u->notifications()->whereNull('read_at')->count())
            <a class="cloche" href="/notifications" title="Notifications" aria-label="Notifications">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                @if($unreadNotifications > 0)
                    <span class="cloche-badge">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
                @endif
            </a>
            @endif
            @if($u)
            <div class="utilisateur">
                <div class="avatar">{{ strtoupper(mb_substr($u->first_name ?? 'U', 0, 1)) }}</div>
                <div>
                    <div class="nom">{{ trim(($u->first_name ?? '').' '.($u->last_name ?? '')) }}</div>
                    <div class="role">{{ $u->roles->pluck('label')->filter()->implode(', ') ?: 'Utilisateur' }}</div>
                </div>
            </div>
            <form method="POST" action="/logout" style="margin:0">
                @csrf
                <button type="submit" class="btn-logout">Déconnexion</button>
            </form>
            @endif
        </header>
        <main class="contenu">
            <div class="page-titre">
                <h1>@yield('titre-page', 'Tableau de bord')</h1>
                <p>@yield('sous-titre', '')</p>
            </div>
            @if(session('succes'))
                <div class="alerte succes">{{ session('succes') }}</div>
            @endif
            @if(session('erreur'))
                <div class="alerte erreur">{{ session('erreur') }}</div>
            @endif
            @if($errors->any())
                <div class="alerte erreur liste-erreurs">
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
<script>
(function () {
    var banner = document.getElementById('banniere-offline');
    function syncBanner() { banner.classList.toggle('visible', !navigator.onLine); }
    window.addEventListener('online', syncBanner);
    window.addEventListener('offline', syncBanner);
    syncBanner();

    // À la déconnexion : purge des caches de session côté SW.
    document.querySelectorAll('form[action="/logout"]').forEach(function (form) {
        form.addEventListener('submit', function () {
            if (navigator.serviceWorker && navigator.serviceWorker.controller) {
                navigator.serviceWorker.controller.postMessage({ type: 'LOGOUT' });
            }
        });
    });

    // Thème clair / sombre : persisté dans localStorage.
    var btnTheme = document.getElementById('btn-theme');
    if (btnTheme) {
        btnTheme.addEventListener('click', function () {
            var sombre = document.documentElement.dataset.theme !== 'sombre';
            document.documentElement.dataset.theme = sombre ? 'sombre' : 'clair';
            try { localStorage.setItem('togopatrim-theme', sombre ? 'sombre' : 'clair'); } catch (e) {}
        });
    }

    // Service worker : enregistrement unique, session transmise par message.
    if ('serviceWorker' in navigator) {
        var sessionId = @json(session()->getId());
        navigator.serviceWorker.register('/sw.js').then(function () {
            function sendSession() {
                if (navigator.serviceWorker.controller) {
                    navigator.serviceWorker.controller.postMessage({ type: 'SET_SESSION', sessionId: sessionId });
                }
            }
            if (navigator.serviceWorker.controller) { sendSession(); }
            navigator.serviceWorker.addEventListener('controllerchange', sendSession);
        }).catch(function () { /* SW indisponible : l'app reste utilisable en ligne */ });
    }
})();
</script>
<script>window.TOGOPATRIM = { userId: @json($u->id ?? null) };</script>
<script src="/outbox-core.js"></script>
<script src="/outbox.js"></script>
</body>
</html>
