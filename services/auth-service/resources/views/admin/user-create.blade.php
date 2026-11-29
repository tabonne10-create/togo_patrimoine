@extends('layouts.app')

@section('titre', 'Nouvel utilisateur')
@section('fil-ariane', 'Administration / Utilisateurs / Création')
@section('titre-page', 'Nouvel utilisateur')
@section('sous-titre', 'Créer un compte et lui attribuer un rôle.')

@section('content')

<form method="POST" action="/admin/utilisateurs" class="carte">
    @csrf
    <h3>Identité</h3>
    <div class="form">
        <div>
            <label for="first_name">Prénom *</label>
            <input type="text" id="first_name" name="first_name" required maxlength="100" value="{{ old('first_name') }}">
            @error('first_name')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>
        <div>
            <label for="last_name">Nom *</label>
            <input type="text" id="last_name" name="last_name" required maxlength="100" value="{{ old('last_name') }}">
            @error('last_name')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>
        <div>
            <label for="email">Email *</label>
            <input type="email" id="email" name="email" required maxlength="255" value="{{ old('email') }}">
            @error('email')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>
        <div>
            <label for="phone">Téléphone <span class="optionnel">(optionnel)</span></label>
            <input type="text" id="phone" name="phone" maxlength="30" value="{{ old('phone') }}">
            @error('phone')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>
        <div>
            <label for="password">Mot de passe initial *</label>
            <input type="password" id="password" name="password" required minlength="8">
            @error('password')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>
        <div>
            <label for="password_confirmation">Confirmation *</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8">
        </div>
        <div class="pleine">
            <label for="role">Rôle *</label>
            <select id="role" name="role" required>
                <option value="">— Choisir un rôle —</option>
                @foreach($roles as $r)
                    <option value="{{ $r->name }}" @selected(old('role') === $r->name)>{{ $r->label ?: $r->name }} ({{ $r->name }})</option>
                @endforeach
            </select>
            @error('role')<div class="erreur-champ">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="actions">
        <button type="submit" class="btn">Créer l'utilisateur</button>
        <a class="btn secondaire" href="/admin/utilisateurs">Annuler</a>
    </div>
</form>
@endsection
