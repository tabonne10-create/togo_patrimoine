@extends('layouts.app')

@section('titre', 'Tableau de bord')
@section('fil-ariane', 'Tableau de bord')
@section('titre-page', 'Tableau de bord')
@section('sous-titre', 'Vue d\'ensemble de votre espace de gestion.')

@section('content')

@php($u = auth()->user()->loadMissing('roles.permissions'))

<div class="cartes">
    <div class="carte"><div class="label">Utilisateur</div><div class="valeur petit">{{ trim($u->first_name.' '.$u->last_name) }}</div></div>
    <div class="carte"><div class="label">Rôle(s)</div><div class="valeur petit">{{ $u->roles->pluck('label')->filter()->implode(', ') ?: '—' }}</div></div>
    <div class="carte"><div class="label">Permissions</div><div class="valeur">{{ $u->roles->flatMap->permissions->unique('id')->count() }}</div></div>
</div>

<div class="carte">
    <h3>Accès rapide</h3>
    <div class="chips">
        <a class="chip" href="/patrimoine" style="text-decoration:none">Consulter les biens →</a>
    </div>
</div>

<div class="carte">
    <h3>Rôles</h3>
    <div class="chips">
        @forelse($u->roles as $r)
            <span class="chip">{{ $r->label ?: $r->name }}</span>
        @empty
            <span class="vide">Aucun rôle</span>
        @endforelse
    </div>
</div>
<div class="carte">
    <h3>Permissions</h3>
    <div class="chips">
        @forelse($u->roles->flatMap->permissions->unique('id') as $p)
            <span class="chip perm">{{ $p->name }}</span>
        @empty
            <span class="vide">Aucune permission</span>
        @endforelse
    </div>
</div>

<div class="carte">
    <h3>Modules</h3>
    <div class="chips">
        <span class="chip">Patrimoine — consultation</span>
        <span class="chip">Mouvements — consultation</span>
        <span class="chip">Inventaires — consultation</span>
        <span class="chip off">Documents — bientôt</span>
    </div>
</div>
@endsection
