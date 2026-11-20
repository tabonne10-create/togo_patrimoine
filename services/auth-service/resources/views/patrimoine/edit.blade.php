@extends('layouts.app')

@section('titre', 'Modifier le bien')
@section('fil-ariane', 'Patrimoine / Modification')
@section('titre-page', 'Modifier la fiche')
@section('sous-titre', $asset['reference'] ?? '')

@section('content')
<a class="retour" href="/patrimoine/{{ $asset['id'] }}">← Retour à la fiche</a>
@include('patrimoine._form')
@endsection
