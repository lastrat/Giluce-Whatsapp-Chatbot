@extends('layouts.auth')

@section('title', 'Connexion - Giluce')

@section('content')
    <h1>Bon retour 👋</h1>
    <p class="sub">Connectez-vous pour gérer votre bot WhatsApp.</p>

    <form method="POST" action="{{ route('login') }}" data-loading novalidate>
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

        <div class="field">
            <label class="label" for="password">
                Mot de passe
                <a href="{{ route('password.request') }}">Mot de passe oublié ?</a>
            </label>
            <div class="input-wrap">
                <i class="ph ph-lock-simple"></i>
                <input type="password" id="password" name="password"
                       class="input @error('password') is-invalid @enderror"
                       placeholder="Votre mot de passe" autocomplete="current-password" required>
                <button type="button" class="input-action" data-toggle-password="password" aria-label="Afficher le mot de passe"><i class="ph ph-eye"></i></button>
            </div>
            @error('password')
                <div class="field-error"><i class="ph ph-warning-circle"></i> {{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label class="check">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                Rester connecté sur cet appareil
            </label>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block">
            <span class="spinner"></span> Se connecter
        </button>
    </form>

    <p class="switch">Pas encore de compte ? <a href="{{ route('register') }}">Créer un compte gratuit</a></p>
@endsection
