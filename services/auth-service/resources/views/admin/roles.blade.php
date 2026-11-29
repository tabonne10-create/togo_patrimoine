@extends('layouts.app')

@section('titre', 'Rôles & permissions')
@section('fil-ariane', 'Administration / Rôles')
@section('titre-page', 'Rôles & permissions')
@section('sous-titre', 'Modèle d\'autorisation — lecture seule.')

@section('content')

@php
// Regroupement des permissions par domaine fonctionnel.
$groupes = [
    'users'         => 'Utilisateurs',
    'roles'         => 'Rôles',
    'permissions'   => 'Permissions',
    'audit'         => 'Journal d\'audit',
    'assets'        => 'Biens patrimoniaux',
    'inventory'     => 'Inventaires',
    'movements'     => 'Mouvements',
    'documents'     => 'Documents',
    'notifications' => 'Notifications',
    'alerts'        => 'Alertes',
    'reports'       => 'Rapports',
    'dashboard'     => 'Tableau de bord',
];

$actions = [
    'view'     => 'Consulter',
    'create'   => 'Créer',
    'update'   => 'Modifier',
    'delete'   => 'Supprimer',
    'manage'   => 'Gérer',
    'scan'     => 'Scanner',
    'validate' => 'Valider',
    'export'   => 'Exporter',
];

$libelle = function (string $name) use ($groupes, $actions) {
    [$domaine, $action] = array_pad(explode('.', $name, 2), 2, '');
    $g = $groupes[$domaine] ?? ucfirst($domaine);
    $a = $actions[$action] ?? $action;
    return $g.' · '.$a;
};
@endphp

<style>
.role-carte { margin-bottom: 1.4rem; }
.role-entete { display: flex; align-items: flex-start; gap: .9rem; flex-wrap: wrap; margin-bottom: .9rem; }
.role-icône {
    width: 42px; height: 42px; border-radius: 10px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.15rem; font-weight: 700; color: #fff;
    background: linear-gradient(135deg, var(--vert), var(--vert-sombre));
}
.role-titre { flex: 1; min-width: 180px; }
.role-titre h3 { margin: 0; color: var(--vert-sombre); font-size: 1rem; }
.role-titre .nom-tech { font-size: .75rem; color: var(--gris); font-family: ui-monospace, monospace; }
.role-meta { display: flex; gap: .5rem; align-items: center; flex-wrap: wrap; }
.perm-groupes { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: .7rem 1.2rem; }
.perm-groupe h4 {
    font-size: .72rem; text-transform: uppercase; letter-spacing: .7px;
    color: var(--gris); margin: 0 0 .35rem; font-weight: 700;
}
.perm-groupe .actions { display: flex; flex-wrap: wrap; gap: .3rem; }
.perm-action {
    font-size: .74rem; padding: .18rem .55rem; border-radius: 999px;
    background: #EAF4F0; border: 1px solid #CBE3DA; color: var(--vert-sombre);
    white-space: nowrap;
}
[data-theme="sombre"] .perm-action { background: #123527; border-color: #1F6B4E; color: #8FD6B9; }
.role-compteur { font-size: .75rem; color: var(--gris); }
</style>

@foreach($roles as $role)
@php
    $parDomaine = $role->permissions->groupBy(fn ($p) => explode('.', $p->name)[0]);
    $initiale = mb_strtoupper(mb_substr($role->label ?: $role->name, 0, 1));
@endphp
<div class="carte role-carte">
    <div class="role-entete">
        <div class="role-icône">{{ $initiale }}</div>
        <div class="role-titre">
            <h3>{{ $role->label ?: $role->name }}</h3>
            <span class="nom-tech">{{ $role->name }}</span>
            @if($role->description)<div class="vide" style="margin-top:.25rem">{{ $role->description }}</div>@endif
        </div>
        <div class="role-meta">
            <span class="role-compteur">{{ $role->permissions->count() }} droit(s)</span>
            <span class="badge ok">Actif</span>
        </div>
    </div>

    @if($role->permissions->isEmpty())
        <span class="vide">Aucune permission</span>
    @else
    <div class="perm-groupes">
        @foreach($groupes as $cle => $libelleGroupe)
            @php($domPerms = $parDomaine->get($cle))
            @if($domPerms && $domPerms->isNotEmpty())
            <div class="perm-groupe">
                <h4>{{ $libelleGroupe }}</h4>
                <div class="actions">
                    @foreach($domPerms->sortBy('name') as $p)
                        <span class="perm-action" title="{{ $p->name }}">{{ $actions[explode('.', $p->name)[1] ?? ''] ?? $p->name }}</span>
                    @endforeach
                </div>
            </div>
            @endif
        @endforeach
        {{-- Domaines non listés explicitement --}}
        @foreach($parDomaine as $domaine => $domPerms)
            @if(!isset($groupes[$domaine]))
            <div class="perm-groupe">
                <h4>{{ ucfirst($domaine) }}</h4>
                <div class="actions">
                    @foreach($domPerms->sortBy('name') as $p)
                        <span class="perm-action" title="{{ $p->name }}">{{ $libelle($p->name) }}</span>
                    @endforeach
                </div>
            </div>
            @endif
        @endforeach
    </div>
    @endif
</div>
@endforeach
@endsection
