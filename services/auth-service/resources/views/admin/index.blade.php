@extends('layouts.app')

@section('titre', 'Administration')
@section('fil-ariane', 'Administration')
@section('titre-page', 'Administration')
@section('sous-titre', 'Pilotage, utilisateurs, rôles et audit — lecture seule.')

@section('content')

<div class="cartes">
    <div class="carte"><div class="label">Utilisateurs</div><div class="valeur">{{ $stats['utilisateurs'] }}</div></div>
    <div class="carte"><div class="label">Comptes actifs</div><div class="valeur">{{ $stats['actifs'] }}</div></div>
    <div class="carte"><div class="label">Rôles</div><div class="valeur">{{ $stats['roles'] }}</div></div>
    <div class="carte"><div class="label">Permissions</div><div class="valeur">{{ $stats['permissions'] }}</div></div>
    <div class="carte"><div class="label">Actions auditées</div><div class="valeur">{{ $stats['actions_audit'] }}</div></div>
</div>

<div class="carte">
    <h3>Navigation admin</h3>
    <div class="chips">
        <a class="chip" href="/admin/utilisateurs" style="text-decoration:none">Utilisateurs →</a>
        <a class="chip" href="/admin/roles" style="text-decoration:none">Rôles &amp; permissions →</a>
        <a class="chip" href="/admin/audit" style="text-decoration:none">Journal d'audit →</a>
    </div>
</div>

<div class="carte" style="padding:0; overflow-x:auto;">
    <h3 style="padding:1rem 1rem 0">Dernières actions auditées</h3>
    <table class="liste" style="margin-top:.6rem">
        <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Objet</th><th>IP</th></tr></thead>
        <tbody>
            @forelse($derniersAudits as $a)
                <tr>
                    <td style="white-space:nowrap">{{ $a->created_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ $a->user?->email ?? '—' }}</td>
                    <td>{{ $a->action }}</td>
                    <td style="font-size:.8rem">{{ $a->entity_type }}{{ $a->entity_id ? ' #'.\Illuminate\Support\Str::limit($a->entity_id, 8) : '' }}</td>
                    <td style="font-size:.78rem">{{ $a->ip_address ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="vide" style="text-align:center;padding:1.5rem">Aucune action enregistrée.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
