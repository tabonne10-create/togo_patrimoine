@extends('layouts.app')

@section('titre', 'Rôles & permissions')
@section('fil-ariane', 'Administration / Rôles')
@section('titre-page', 'Rôles & permissions')
@section('sous-titre', 'Modèle d\'autorisation — lecture seule.')

@section('content')

@foreach($roles as $role)
    <div class="carte">
        <h3>{{ $role->label ?: $role->name }} <span class="badge">{{ $role->name }}</span></h3>
        @if($role->description)<p class="vide" style="margin-bottom:.6rem">{{ $role->description }}</p>@endif
        <div class="chips">
            @forelse($role->permissions as $p)
                <span class="chip perm">{{ $p->name }}</span>
            @empty
                <span class="vide">Aucune permission</span>
            @endforelse
        </div>
    </div>
@endforeach
@endsection
