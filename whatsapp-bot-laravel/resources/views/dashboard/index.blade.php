@extends('layouts.dashboard')

@section('title', 'Tableau de bord')

@section('content')
    <section class="welcome">
        <div>
            <h1>Bonjour {{ \Illuminate\Support\Str::before($user->name, ' ') }} 👋</h1>
            @if ($sessions->isEmpty())
                <p>Votre compte est prêt. Il ne reste qu'à connecter votre WhatsApp pour activer votre bot.</p>
            @elseif ($connectedCount > 0)
                <p>Votre bot est actif sur {{ $connectedCount }} numéro(s). Envoyez <code style="background: rgba(255,255,255,.12); padding: 1px 6px; border-radius: 5px;">.menu</code> sur WhatsApp pour voir toutes les commandes.</p>
            @else
                <p>Votre WhatsApp n'est pas encore connecté. Scannez le QR code pour activer le bot.</p>
            @endif
        </div>
        @if ($canCreate)
            <a href="{{ route('sessions.create') }}" class="btn btn-light btn-lg"><i class="ph ph-plus"></i> Connecter un WhatsApp</a>
        @endif
    </section>

    <div class="stats">
        <div class="stat">
            <span class="icon-tile tone-green"><i class="ph ph-whatsapp-logo"></i></span>
            <div><b>{{ $connectedCount }}</b><span>Numéro(s) connecté(s)</span></div>
        </div>
        <div class="stat">
            <span class="icon-tile tone-blue"><i class="ph ph-devices"></i></span>
            <div><b>{{ $sessions->count() }} / {{ $maxSessions }}</b><span>Appareils de votre plan</span></div>
        </div>
        <div class="stat">
            <span class="icon-tile tone-yellow"><i class="ph ph-crown-simple"></i></span>
            <div><b>{{ $user->plan_label }}</b><span>Plan actuel</span></div>
        </div>
        <div class="stat">
            <span class="icon-tile {{ $botOnline ? 'tone-green' : 'tone-red' }}"><i class="ph ph-cpu"></i></span>
            <div><b>{{ $botOnline ? 'En ligne' : 'Hors ligne' }}</b><span>Serveur du bot</span></div>
        </div>
    </div>

    @unless ($botOnline)
        <div class="alert alert-warning">
            <i class="ph ph-warning"></i>
            <div>Le serveur du bot ne répond pas pour le moment. Vos numéros reprendront automatiquement dès son retour.</div>
        </div>
    @endunless

    <div class="card">
        <div class="card-head">
            <h2><i class="ph ph-devices"></i> Mes WhatsApp</h2>
            @if ($sessions->isNotEmpty())
                <a href="{{ route('sessions.index') }}" class="btn btn-ghost btn-sm">Tout voir <i class="ph ph-arrow-right"></i></a>
            @endif
        </div>
        @if ($sessions->isEmpty())
            <div class="empty">
                <span class="icon-tile tone-green"><i class="ph ph-qr-code"></i></span>
                <h3>Aucun WhatsApp connecté</h3>
                <p>Scannez un QR code depuis votre téléphone et votre bot sera actif en moins de 2 minutes.</p>
                <a href="{{ route('sessions.create') }}" class="btn btn-primary"><i class="ph ph-plus"></i> Connecter mon WhatsApp</a>
            </div>
        @else
            @include('partials.sessions-table', ['sessions' => $sessions->take(5)])
        @endif
    </div>

    <div class="card">
        <div class="card-head"><h2><i class="ph ph-lightning"></i> Pour bien démarrer</h2></div>
        <div class="card-body">
            <div class="quick">
                <a href="{{ route('sessions.create') }}">
                    <span class="icon-tile tone-green"><i class="ph ph-qr-code"></i></span>
                    <div><b>Connecter WhatsApp</b><small>QR code ou code à 8 caractères</small></div>
                </a>
                <a href="{{ route('features') }}" target="_blank" rel="noopener">
                    <span class="icon-tile tone-blue"><i class="ph ph-terminal-window"></i></span>
                    <div><b>Découvrir les commandes</b><small>.menu, .tiktok, .sticker…</small></div>
                </a>
                <a href="{{ route('profile.edit') }}">
                    <span class="icon-tile tone-yellow"><i class="ph ph-shield-check"></i></span>
                    <div><b>Sécuriser mon compte</b><small>Profil et mot de passe</small></div>
                </a>
            </div>
        </div>
    </div>
@endsection
