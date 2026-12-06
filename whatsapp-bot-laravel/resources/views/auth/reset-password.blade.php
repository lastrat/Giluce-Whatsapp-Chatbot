@extends('layouts.auth')

@section('title', 'Nouveau mot de passe - Giluce')
@section('aside_title', 'Un nouveau départ.')
@section('aside_text', 'Choisissez un mot de passe solide que vous n\'utilisez pas ailleurs.')

@section('content')
    <h1>Nouveau mot de passe</h1>
    <p class="sub">Choisissez votre nouveau mot de passe.</p>

    <form method="POST" action="{{ route('password.update') }}" data-loading novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="field">
            <label class="label" for="email">Email</label>
            <div class="input-wrap">
                <i class="ph ph-envelope-simple"></i>
                <input type="email" id="email" name="email" value="{{ old('email', $email) }}"
                       class="input @error('email') is-invalid @enderror" autocomplete="email" required>
            </div>
            @error('email')
                <div class="field-error"><i class="ph ph-warning-circle"></i> {{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label class="label" for="password">Nouveau mot de passe</label>
            <div class="input-wrap">
                <i class="ph ph-lock-simple"></i>
                <input type="password" id="password" name="password"
                       class="input @error('password') is-invalid @enderror"
                       placeholder="8 caractères min." autocomplete="new-password" required autofocus>
                <button type="button" class="input-action" data-toggle-password="password" aria-label="Afficher le mot de passe"><i class="ph ph-eye"></i></button>
            </div>
            <div class="strength" data-strength-for="password" data-score="0"><span></span><span></span><span></span><span></span></div>
            @error('password')
                <div class="field-error"><i class="ph ph-warning-circle"></i> {{ $message }}</div>
            @else
                <div class="field-hint">Au moins 8 caractères, avec des lettres et des chiffres.</div>
            @enderror
        </div>

        <div class="field">
            <label class="label" for="password_confirmation">Confirmation</label>
            <div class="input-wrap">
                <i class="ph ph-lock-simple"></i>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       class="input" placeholder="Retapez-le" autocomplete="new-password" required>
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block">
            <span class="spinner"></span> Enregistrer
        </button>
    </form>
@endsection
