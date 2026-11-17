@extends('layouts.app')

@section('titre', 'Utilisateurs')
@section('fil-ariane', 'Administration / Utilisateurs')
@section('titre-page', 'Utilisateurs')
@section('sous-titre', 'Comptes de la plateforme — lecture seule.')

@section('content')

<div class="carte" style="padding:0; overflow-x:auto;">
    <table class="liste">
        <thead><tr><th>Nom</th><th>Email</th><th>Rôles</th><th>Statut</th><th>Téléphone</th><th>Dernière connexion</th></tr></thead>
        <tbody>
            @forelse($users as $u)
                <tr>
                    <td>{{ trim(($u->first_name ?? '').' '.($u->last_name ?? '')) ?: '—' }}</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->roles->pluck('name')->implode(', ') ?: '—' }}</td>
                    <td><span class="badge {{ $u->is_active ? 'ok' : 'bad' }}">{{ $u->is_active ? 'Actif' : 'Inactif' }}</span></td>
                    <td>{{ $u->phone ?? '—' }}</td>
                    <td style="white-space:nowrap">{{ $u->last_login_at?->format('d/m/Y H:i') ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="vide" style="text-align:center;padding:1.5rem">Aucun utilisateur.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('partials.pagination', ['paginator' => $users->toArray()])
@endsection
