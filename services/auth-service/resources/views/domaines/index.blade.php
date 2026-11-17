@extends('layouts.app')

@section('titre', 'Domaines')
@section('fil-ariane', 'Domaines métier')
@section('titre-page', 'Domaines métier')
@section('sous-titre', 'Périmètre fonctionnel de la plateforme — état d\'avancement honnête.')

@section('content')

@php($labels = ['disponible' => 'Disponible', 'preparation' => 'En préparation', 'non_disponible' => 'Non disponible'])
@php($classes = ['disponible' => 'ok', 'preparation' => 'warn', 'non_disponible' => ''])

<p class="intro-section" style="color:var(--gris); max-width:640px; margin-bottom:1.4rem">
    TogoPatrim couvre l'ensemble des domaines du patrimoine public togolais.
    Chaque domaine affiche son état réel : disponible, en préparation ou non disponible.
</p>

<div class="grille-domaines">
    @foreach($domaines as $d)
        <article class="domaine">
            <h3>{{ $d['nom'] }} <span class="badge {{ $classes[$d['statut']] }}">{{ $labels[$d['statut']] }}</span></h3>
            <p>{{ $d['detail'] }}</p>
        </article>
    @endforeach
</div>

<div class="carte" style="margin-top:1.6rem">
    <h3>Accès aux modules disponibles</h3>
    <div class="chips">
        <a class="chip" href="/patrimoine" style="text-decoration:none">Patrimoine →</a>
        <a class="chip" href="/mouvements" style="text-decoration:none">Mouvements →</a>
        <a class="chip" href="/inventaires" style="text-decoration:none">Inventaires →</a>
    </div>
</div>
@endsection
