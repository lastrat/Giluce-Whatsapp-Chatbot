@extends('layouts.auth')

@section('title', 'Créer un compte - Giluce')
@section('aside_title', 'Votre bot WhatsApp, prêt en 2 minutes.')
@section('aside_text', 'Créez votre compte gratuit, scannez le QR code, et votre numéro répond déjà aux commandes.')

@section('content')
    <h1>Créer un compte</h1>
    <p class="sub">Gratuit, sans carte bancaire. 1 numéro WhatsApp inclus.</p>

    @if ($errors->any() && !$errors->hasAny(['name', 'email', 'phone', 'password', 'terms']))
        <div class="alert alert-error"><i class="ph ph-warning-circle"></i><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ route('register') }}" data-loading novalidate>
        @csrf

        <div class="field">
            <label class="label" for="name">Nom complet</label>
            <div class="input-wrap">
                <i class="ph ph-user"></i>
                <input type="text" id="name" name="name" value="{{ old('name') }}"
                       class="input @error('name') is-invalid @enderror"
                       placeholder="Jean Dupont" autocomplete="name" required autofocus maxlength="100">
            </div>
            @error('name')
                <div class="field-error"><i class="ph ph-warning-circle"></i> {{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label class="label" for="email">Email</label>
            <div class="input-wrap">
                <i class="ph ph-envelope-simple"></i>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       class="input @error('email') is-invalid @enderror"
                       placeholder="vous@exemple.com" autocomplete="email" required>
            </div>
            @error('email')
                <div class="field-error"><i class="ph ph-warning-circle"></i> {{ $message }}
                    @if (str_contains($message, 'existe déjà')) <a href="{{ route('login') }}">&nbsp;Se connecter</a> @endif
                </div>
            @enderror
        </div>

        <div class="field">
            <label class="label" for="phone">Téléphone <span class="text-muted" style="font-weight: 500;">optionnel</span></label>
            <div class="input-wrap">
                <i class="ph ph-phone"></i>
                <input type="tel" id="phone" name="phone" value="{{ old('phone') }}"
                       class="input @error('phone') is-invalid @enderror"
                       placeholder="+237 690 000 000" autocomplete="tel">
            </div>
            @error('phone')
                <div class="field-error"><i class="ph ph-warning-circle"></i> {{ $message }}</div>
            @enderror
        </div>

        <div class="form-row">
            <div class="field">
                <label class="label" for="password">Mot de passe</label>
                <div class="input-wrap">
                    <i class="ph ph-lock-simple"></i>
                    <input type="password" id="password" name="password"
                           class="input @error('password') is-invalid @enderror"
                           placeholder="8 caractères min." autocomplete="new-password" required minlength="8">
                    <button type="button" class="input-action" data-toggle-password="password" aria-label="Afficher le mot de passe"><i class="ph ph-eye"></i></button>
                </div>
            </div>
            <div class="field">
                <label class="label" for="password_confirmation">Confirmation</label>
                <div class="input-wrap">
                    <i class="ph ph-lock-simple"></i>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                           class="input" placeholder="Retapez-le" autocomplete="new-password" required>
                </div>
            </div>
        </div>
        <div class="strength" data-strength-for="password" data-score="0" style="margin-top: -8px;"><span></span><span></span><span></span><span></span></div>
        @error('password')
            <div class="field-error"><i class="ph ph-warning-circle"></i> {{ $message }}</div>
        @else
            <div class="field-hint">Au moins 8 caractères, avec des lettres et des chiffres.</div>
        @enderror

        <div class="field" style="margin-top: 18px;">
            <label class="check">
                <input type="checkbox" name="terms" value="1" @checked(old('terms')) required>
                <span>J'accepte les conditions d'utilisation et je m'engage à utiliser le bot de façon responsable (pas de spam).</span>
            </label>
            @error('terms')
                <div class="field-error"><i class="ph ph-warning-circle"></i> {{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block">
            <span class="spinner"></span> Créer mon compte
        </button>
    </form>

    <p class="switch">Déjà un compte ? <a href="{{ route('login') }}">Se connecter</a></p>
@endsection
