@extends('layouts.auth')

@section('title', 'Mot de passe oublié - Giluce')
@section('aside_title', 'Ça arrive à tout le monde.')
@section('aside_text', 'Indiquez votre email : nous vous envoyons un lien pour choisir un nouveau mot de passe.')

@section('content')
    <h1>Mot de passe oublié ?</h1>
    <p class="sub">Entrez l'email de votre compte, nous vous envoyons un lien de réinitialisation.</p>

    <form method="POST" action="{{ route('password.email') }}" data-loading novalidate>
        @csrf
        <div class="field">
            <label class="label" for="email">Email</label>
            <div class="input-wrap">
                <i class="ph ph-envelope-simple"></i>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       class="input @error('email') is-invalid @enderror"
                       placeholder="vous@exemple.com" autocomplete="email" required autofocus>
            </div>
            @error('email')
                <div class="field-error"><i class="ph ph-warning-circle"></i> {{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block">
            <span class="spinner"></span> Envoyer le lien
        </button>
    </form>

    <p class="switch"><a href="{{ route('login') }}"><i class="ph ph-arrow-left"></i> Retour à la connexion</a></p>
@endsection
