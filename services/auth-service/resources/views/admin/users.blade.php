@extends('layouts.app')

@section('titre', 'Utilisateurs')
@section('fil-ariane', 'Administration / Utilisateurs')
@section('titre-page', 'Utilisateurs')
@section('sous-titre', 'Comptes de la plateforme — gestion des accès.')

@section('content')

@php($peutGerer = auth()->user()->hasPermission('users.update'))
@php($peutCreer = auth()->user()->hasPermission('users.create'))

<div style="display:flex;justify-content:flex-end;margin-bottom:1rem">
    @if($peutCreer)
        <a class="btn" href="/admin/utilisateurs/creer">+ Nouvel utilisateur</a>
    @endif
</div>

<div class="carte" style="padding:0; overflow-x:auto;">
    <table class="liste">
        <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Téléphone</th><th>Dernière connexion</th>@if($peutGerer)<th>Actions</th>@endif</tr></thead>
        <tbody>
            @forelse($users as $u)
                <tr>
                    <td>{{ trim(($u->first_name ?? '').' '.($u->last_name ?? '')) ?: '—' }}</td>
                    <td>{{ $u->email }}</td>
                    <td>
                        @if($peutGerer && $u->id !== auth()->id())
                            <form method="POST" action="/admin/utilisateurs/{{ $u->id }}/role" style="display:flex;gap:.4rem;align-items:center">
                                @csrf
                                <select name="role" onchange="this.form.submit()" style="padding:.3rem .5rem;font-size:.82rem;border:1.5px solid var(--bordure);border-radius:8px;background:var(--carte);color:var(--texte)">
                                    @foreach($roles as $r)
                                        <option value="{{ $r->name }}" @selected($u->roles->contains('name', $r->name))>{{ $r->label ?: $r->name }}</option>
                                    @endforeach
                                </select>
                            </form>
                        @else
                            {{ $u->roles->pluck('label')->filter()->implode(', ') ?: $u->roles->pluck('name')->implode(', ') ?: '—' }}
                        @endif
                    </td>
                    <td><span class="badge {{ $u->is_active ? 'ok' : 'bad' }}">{{ $u->is_active ? 'Actif' : 'Inactif' }}</span></td>
                    <td>{{ $u->phone ?? '—' }}</td>
                    <td style="white-space:nowrap">{{ $u->last_login_at?->format('d/m/Y H:i') ?? '—' }}</td>
                    @if($peutGerer)
                    <td style="white-space:nowrap">
                        @if($u->id !== auth()->id())
                            <form method="POST" action="/admin/utilisateurs/{{ $u->id }}/statut" style="display:inline">
                                @csrf
                                <button type="submit" class="btn {{ $u->is_active ? 'secondaire' : '' }}" style="padding:.3rem .7rem;font-size:.78rem">
                                    {{ $u->is_active ? 'Désactiver' : 'Activer' }}
                                </button>
                            </form>
                        @else
                            <span class="vide" style="font-size:.75rem">(vous)</span>
                        @endif
                    </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="7" class="vide" style="text-align:center;padding:1.5rem">Aucun utilisateur.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('partials.pagination', ['paginator' => $users->toArray()])
@endsection
