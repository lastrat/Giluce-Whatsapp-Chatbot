@extends('layouts.dashboard')

@section('title', 'Profil & sécurité')

@section('content')
    <div class="page-header">
        <div>
            <h1>Profil & sécurité</h1>
            <p>Membre depuis {{ $user->created_at?->translatedFormat('F Y') }} · Plan {{ $user->plan_label }}</p>
        </div>
    </div>

    <div class="settings">
        <div class="card">
            <div class="card-head"><h2><i class="ph ph-user-circle"></i> Informations personnelles</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.update') }}" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="field">
                        <label class="label" for="name">Nom complet</label>
                        <div class="input-wrap">
                            <i class="ph ph-user"></i>
                            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}"
                                   class="input @error('name') is-invalid @enderror" autocomplete="name" required maxlength="100">
                        </div>
                        @error('name') <div class="field-error"><i class="ph ph-warning-circle"></i> {{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="email">Email</label>
                        <div class="input-wrap">
                            <i class="ph ph-envelope-simple"></i>
                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}"
                                   class="input @error('email') is-invalid @enderror" autocomplete="email" required>
                        </div>
                        @error('email') <div class="field-error"><i class="ph ph-warning-circle"></i> {{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="phone">Téléphone</label>
                        <div class="input-wrap">
                            <i class="ph ph-phone"></i>
                            <input type="tel" id="phone" name="phone" value="{{ old('phone', $user->phone) }}"
                                   class="input @error('phone') is-invalid @enderror" placeholder="+237 690 000 000" autocomplete="tel">
                        </div>
                        @error('phone')
                            <div class="field-error"><i class="ph ph-warning-circle"></i> {{ $message }}</div>
                        @else
                            <div class="field-hint">Pré-rempli pour la connexion par code à 8 caractères.</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary"><i class="ph ph-floppy-disk"></i> Enregistrer</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h2><i class="ph ph-lock-key"></i> Mot de passe</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.password') }}" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="field">
                        <label class="label" for="current_password">Mot de passe actuel</label>
                        <div class="input-wrap">
                            <i class="ph ph-lock-simple"></i>
                            <input type="password" id="current_password" name="current_password"
                                   class="input {{ $errors->password->has('current_password') ? 'is-invalid' : '' }}" autocomplete="current-password" required>
                        </div>
                        @if ($errors->password->has('current_password'))
                            <div class="field-error"><i class="ph ph-warning-circle"></i> {{ $errors->password->first('current_password') }}</div>
                        @endif
                    </div>

                    <div class="field">
                        <label class="label" for="new_password">Nouveau mot de passe</label>
                        <div class="input-wrap">
                            <i class="ph ph-lock-simple"></i>
                            <input type="password" id="new_password" name="password"
                                   class="input {{ $errors->password->has('password') ? 'is-invalid' : '' }}" autocomplete="new-password" required>
                        </div>
                        @if ($errors->password->has('password'))
                            <div class="field-error"><i class="ph ph-warning-circle"></i> {{ $errors->password->first('password') }}</div>
                        @else
                            <div class="field-hint">Au moins 8 caractères, avec des lettres et des chiffres.</div>
                        @endif
                    </div>

                    <div class="field">
                        <label class="label" for="password_confirmation">Confirmation</label>
                        <div class="input-wrap">
                            <i class="ph ph-lock-simple"></i>
                            <input type="password" id="password_confirmation" name="password_confirmation" class="input" autocomplete="new-password" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-dark"><i class="ph ph-key"></i> Changer le mot de passe</button>
                </form>
            </div>
        </div>
    </div>

    <div class="card danger-zone" style="margin-top: 24px;">
        <div class="card-head"><h2><i class="ph ph-warning-octagon"></i> Supprimer mon compte</h2></div>
        <div class="card-body">
            <p class="text-muted">Tous vos numéros WhatsApp seront déconnectés du bot et vos données supprimées. Cette action est définitive.</p>
            <form method="POST" action="{{ route('profile.destroy') }}" data-confirm="Supprimer définitivement votre compte Giluce ?"
                  style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-start;">
                @csrf
                @method('DELETE')
                <div style="flex: 1; min-width: 220px; max-width: 340px;">
                    <input type="password" name="delete_password" class="input {{ $errors->deletion->any() ? 'is-invalid' : '' }}"
                           placeholder="Votre mot de passe pour confirmer" autocomplete="current-password" required>
                    @if ($errors->deletion->any())
                        <div class="field-error"><i class="ph ph-warning-circle"></i> {{ $errors->deletion->first() }}</div>
                    @endif
                </div>
                <button type="submit" class="btn btn-danger"><i class="ph ph-trash"></i> Supprimer mon compte</button>
            </form>
        </div>
    </div>
@endsection
