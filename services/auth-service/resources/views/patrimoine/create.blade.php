@extends('layouts.app')

@section('titre', 'Nouveau bien')
@section('fil-ariane', 'Patrimoine / Création')
@section('titre-page', 'Enregistrer un bien')
@section('sous-titre', 'Le bien recevra automatiquement sa référence et son QR code.')

@section('content')
<a class="retour" href="/patrimoine">← Retour à la liste des biens</a>
@include('patrimoine._form')
@endsection
