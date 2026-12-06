@extends('layouts.app')

@section('content')
    {{-- ============ HERO ============ --}}
    <section class="hero">
        <div class="container">
            <div>
                <span class="eyebrow"><b>Nouveau</b> Connexion par code, sans scanner</span>
                <h1>Votre WhatsApp devient <span class="hl">un bot</span> qui travaille pour vous.</h1>
                <p class="lead">Téléchargez une vidéo TikTok, créez un sticker, protégez vos groupes ou programmez un rappel : tout se fait en envoyant un simple message. Connectez votre numéro en 2 minutes.</p>
                <div class="hero-actions">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-primary btn-lg"><i class="ph ph-squares-four"></i> Aller à mon espace</a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Créer mon bot gratuitement <i class="ph ph-arrow-right"></i></a>
                    @endauth
                    <a href="{{ route('how-it-works') }}" class="btn btn-outline btn-lg"><i class="ph ph-play-circle"></i> Comment ça marche</a>
                </div>
                <div class="hero-proof">
                    <span><i class="ph-fill ph-check-circle"></i> Gratuit pour 1 numéro</span>
                    <span><i class="ph-fill ph-check-circle"></i> Aucune application à installer</span>
                    <span><i class="ph-fill ph-check-circle"></i> 100+ commandes</span>
                </div>
            </div>

            <div class="hero-visual">
                <div class="phone">
                    <div class="phone-screen">
                        <div class="phone-head">
                            <span class="avatar"><img src="{{ asset('images/logo/logo.png') }}" alt="" style="width: 34px; object-fit: cover; object-position: left;"></span>
                            <div><b>Giluce Bot</b><small>en ligne</small></div>
                        </div>
                        <div class="chat">
                            <div class="bubble me"><code>.tiktok</code> https://vm.tiktok.com/…<span class="t">10:24 ✓✓</span></div>
                            <div class="bubble media"><div class="thumb"><i class="ph-fill ph-play-circle"></i></div><span class="t">Vidéo sans filigrane · 10:24</span></div>
                            <div class="bubble me"><code>.sticker</code> 😎<span class="t">10:25 ✓✓</span></div>
                            <div class="bubble">✅ Sticker créé !<span class="t">10:25</span></div>
                            <div class="bubble">👋 Bienvenue <b>@Marie</b> dans <b>Boutique VIP</b> !<span class="t">10:26</span></div>
                        </div>
                    </div>
                    <div class="float-card one"><i class="ph ph-shield-check"></i> Lien bloqué dans le groupe</div>
                    <div class="float-card two"><i class="ph ph-alarm"></i> Rappel envoyé à 18h00</div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ FEATURES ============ --}}
    <section class="section alt">
        <div class="container">
            <div class="section-head">
                <span class="kicker">Ce que fait votre bot</span>
                <h2>Tout ce dont vous avez besoin, dans WhatsApp</h2>
                <p>Pas de nouvelle application à apprendre : vous et vos contacts tapez une commande, le bot s'occupe du reste.</p>
            </div>
            <div class="grid grid-3">
                <div class="feature">
                    <span class="icon-tile tone-green"><i class="ph ph-download-simple"></i></span>
                    <h3>Téléchargements</h3>
                    <p>Vidéos et musiques depuis TikTok, YouTube, Instagram, Facebook ou Pinterest, envoyées directement dans la discussion.</p>
                    <div class="cmds"><code>.tiktok</code><code>.video</code><code>.song</code><code>.instagram</code></div>
                </div>
                <div class="feature">
                    <span class="icon-tile tone-blue"><i class="ph ph-shield-check"></i></span>
                    <h3>Modération de groupes</h3>
                    <p>Anti-liens, message d'accueil et d'au revoir, mention de tous les membres, promotion et exclusion en une commande.</p>
                    <div class="cmds"><code>.antilink</code><code>.welcome</code><code>.tagall</code><code>.kick</code></div>
                </div>
                <div class="feature">
                    <span class="icon-tile tone-yellow"><i class="ph ph-robot"></i></span>
                    <h3>Automatisations</h3>
                    <p>Réponses automatiques par mot-clé, messages programmés et rappels : votre WhatsApp répond même quand vous dormez.</p>
                    <div class="cmds"><code>.autoreply</code><code>.schedule</code><code>.reminder</code></div>
                </div>
                <div class="feature">
                    <span class="icon-tile tone-red"><i class="ph ph-eye"></i></span>
                    <h3>Anti-suppression & vue unique</h3>
                    <p>Récupérez les messages supprimés et les médias « vue unique » qu'on vous envoie, dans votre propre discussion.</p>
                    <div class="cmds"><code>.antidelete</code><code>.viewonce</code></div>
                </div>
                <div class="feature">
                    <span class="icon-tile tone-green"><i class="ph ph-sticker"></i></span>
                    <h3>Stickers & créations</h3>
                    <p>Transformez une image en sticker, générez des textes stylés, des QR codes ou des captures de sites web.</p>
                    <div class="cmds"><code>.sticker</code><code>.attp</code><code>.qr</code><code>.neon</code></div>
                </div>
                <div class="feature">
                    <span class="icon-tile tone-blue"><i class="ph ph-game-controller"></i></span>
                    <h3>Jeux & animation</h3>
                    <p>Quiz, morpion, action ou vérité, blagues : de quoi faire vivre vos groupes et fidéliser votre communauté.</p>
                    <div class="cmds"><code>.quiz</code><code>.tictactoe</code><code>.truth</code><code>.joke</code></div>
                </div>
            </div>
            <div class="text-center" style="margin-top: 40px;">
                <a href="{{ route('features') }}" class="btn btn-dark">Voir toutes les commandes <i class="ph ph-arrow-right"></i></a>
            </div>
        </div>
    </section>

    {{-- ============ HOW ============ --}}
    <section class="section">
        <div class="container split">
            <div>
                <div class="section-head" style="text-align: left; margin: 0 0 28px;">
                    <span class="kicker">Simple comme un scan</span>
                    <h2>Prêt en 3 étapes</h2>
                    <p>Pas de serveur, pas de code. Votre téléphone reste votre téléphone : le bot tourne sur nos serveurs, comme WhatsApp Web.</p>
                </div>
                <ul class="checklist">
                    <li><i class="ph-fill ph-check-circle"></i><div><b>Créez votre compte</b><br><span class="text-muted">Un email et un mot de passe, c'est tout.</span></div></li>
                    <li><i class="ph-fill ph-check-circle"></i><div><b>Scannez le QR code</b><br><span class="text-muted">Ou tapez un code à 8 caractères depuis votre téléphone.</span></div></li>
                    <li><i class="ph-fill ph-check-circle"></i><div><b>Envoyez <code>.menu</code></b><br><span class="text-muted">Votre bot répond. Vous gardez la main depuis votre espace.</span></div></li>
                </ul>
                <a href="{{ route('register') }}" class="btn btn-primary">Commencer maintenant <i class="ph ph-arrow-right"></i></a>
            </div>
            <div class="grid" style="gap: 16px;">
                <div class="feature" style="display: flex; gap: 16px; align-items: center;">
                    <span class="icon-tile tone-green"><i class="ph ph-lock-key"></i></span>
                    <div><h3 style="margin: 0 0 4px;">Votre bot, vos règles</h3><p>Vous êtes le seul propriétaire de votre bot : les commandes sensibles n'obéissent qu'à votre numéro.</p></div>
                </div>
                <div class="feature" style="display: flex; gap: 16px; align-items: center;">
                    <span class="icon-tile tone-blue"><i class="ph ph-arrows-clockwise"></i></span>
                    <div><h3 style="margin: 0 0 4px;">Reconnexion automatique</h3><p>Coupure réseau ? Le bot se reconnecte tout seul, sans rescanner.</p></div>
                </div>
                <div class="feature" style="display: flex; gap: 16px; align-items: center;">
                    <span class="icon-tile tone-yellow"><i class="ph ph-plugs"></i></span>
                    <div><h3 style="margin: 0 0 4px;">Déconnectable à tout moment</h3><p>Supprimez l'appareil depuis votre espace ou depuis WhatsApp : le bot s'arrête aussitôt.</p></div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ FAQ ============ --}}
    <section class="section alt">
        <div class="container">
            <div class="section-head">
                <span class="kicker">Questions fréquentes</span>
                <h2>Vous vous demandez sûrement…</h2>
            </div>
            <div class="faq">
                <details>
                    <summary>Est-ce que je garde l'usage normal de mon WhatsApp ?</summary>
                    <p>Oui. Le bot est un « appareil connecté », exactement comme WhatsApp Web. Vous continuez à utiliser votre téléphone normalement.</p>
                </details>
                <details>
                    <summary>Qui peut utiliser les commandes de mon bot ?</summary>
                    <p>Les commandes publiques (téléchargements, stickers, jeux) marchent pour vos contacts et vos groupes. Les commandes de gestion ne répondent qu'à vous.</p>
                </details>
                <details>
                    <summary>Comment arrêter le bot ?</summary>
                    <p>Supprimez l'appareil depuis votre espace Giluce, ou dans WhatsApp : Appareils connectés → sélectionnez l'appareil → Déconnexion.</p>
                </details>
                <details>
                    <summary>C'est vraiment gratuit ?</summary>
                    <p>Le plan gratuit inclut 1 numéro WhatsApp. Les plans payants permettent de connecter plusieurs numéros. <a href="{{ route('pricing') }}">Voir les tarifs</a>.</p>
                </details>
            </div>
        </div>
    </section>

    {{-- ============ CTA ============ --}}
    <section class="section">
        <div class="container">
            <div class="cta-band">
                <h2>Votre bot WhatsApp vous attend.</h2>
                <p>Créez votre compte et scannez le QR code : dans 2 minutes, envoyez <b>.menu</b> et découvrez tout ce qu'il sait faire.</p>
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Créer mon bot gratuitement <i class="ph ph-arrow-right"></i></a>
            </div>
        </div>
    </section>
@endsection
