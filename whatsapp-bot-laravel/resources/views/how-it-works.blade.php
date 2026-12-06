@extends('layouts.app')

@section('title', 'Comment ça marche - Giluce')

@section('content')
    <section class="page-hero">
        <div class="container">
            <h1>Comment ça marche</h1>
            <p>Votre bot tourne sur nos serveurs, relié à votre WhatsApp comme un « appareil connecté ». Vous gardez votre téléphone et vos discussions.</p>
        </div>
    </section>

    <section class="section" style="padding-top: 40px;">
        <div class="container">
            <div class="grid grid-4 steps">
                <div class="step">
                    <h3>Créez votre compte</h3>
                    <p>Un nom, un email, un mot de passe. Gratuit, sans carte bancaire.</p>
                </div>
                <div class="step">
                    <h3>Ajoutez votre numéro</h3>
                    <p>Dans votre espace, cliquez sur « Connecter un WhatsApp » et nommez l'appareil.</p>
                </div>
                <div class="step">
                    <h3>Scannez le QR code</h3>
                    <p>WhatsApp → Appareils connectés → Connecter un appareil. Ou utilisez le code à 8 caractères.</p>
                </div>
                <div class="step">
                    <h3>Envoyez .menu</h3>
                    <p>Le bot répond aussitôt. Toutes les commandes sont disponibles pour vous et vos groupes.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="section alt">
        <div class="container split">
            <div>
                <div class="section-head" style="text-align: left; margin: 0 0 24px;">
                    <span class="kicker">Sans deuxième écran</span>
                    <h2>Connexion par code</h2>
                    <p>Vous êtes sur votre téléphone et ne pouvez pas scanner ? Entrez votre numéro, nous affichons un code à 8 caractères à taper dans WhatsApp.</p>
                </div>
                <ul class="checklist">
                    <li><i class="ph-fill ph-check-circle"></i> WhatsApp → Appareils connectés → Connecter un appareil</li>
                    <li><i class="ph-fill ph-check-circle"></i> Touchez « Connecter avec un numéro de téléphone »</li>
                    <li><i class="ph-fill ph-check-circle"></i> Tapez le code affiché dans votre espace Giluce</li>
                </ul>
            </div>
            <div class="feature" style="text-align: center; padding: 40px;">
                <span class="icon-tile tone-green" style="margin: 0 auto;"><i class="ph ph-key"></i></span>
                <h3>Votre code d'appairage</h3>
                <div class="pair-code"><span>K</span><span>7</span><span>Q</span><span>M</span><span class="sep">-</span><span>2</span><span>X</span><span>9</span><span>P</span></div>
                <p>Exemple. Le vrai code est généré pour votre numéro.</p>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <span class="kicker">Questions fréquentes</span>
                <h2>Bon à savoir</h2>
            </div>
            <div class="faq">
                <details>
                    <summary>Mon téléphone doit-il rester allumé ?</summary>
                    <p>Non. Comme WhatsApp Web avec les appareils connectés, le bot continue de fonctionner même si votre téléphone est éteint (WhatsApp peut demander de le reconnecter après une longue période d'inactivité).</p>
                </details>
                <details>
                    <summary>Le QR code a expiré, que faire ?</summary>
                    <p>Cliquez sur « Nouveau QR / reconnecter » dans la page de l'appareil : un nouveau QR code apparaît en quelques secondes.</p>
                </details>
                <details>
                    <summary>Puis-je connecter plusieurs numéros ?</summary>
                    <p>Oui, selon votre plan. Chaque numéro a son propre bot, indépendant des autres.</p>
                </details>
                <details>
                    <summary>Comment déconnecter le bot ?</summary>
                    <p>Supprimez l'appareil dans votre espace Giluce, ou dans WhatsApp : Appareils connectés → appareil → Déconnexion.</p>
                </details>
            </div>
        </div>
    </section>

    <section class="section" style="padding-top: 0;">
        <div class="container">
            <div class="cta-band">
                <h2>Prêt à démarrer ?</h2>
                <p>Créez votre compte, scannez, c'est parti.</p>
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Créer mon bot gratuitement <i class="ph ph-arrow-right"></i></a>
            </div>
        </div>
    </section>
@endsection
