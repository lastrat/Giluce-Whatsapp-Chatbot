<!DOCTYPE html>
<html lang="fr">
<head>
    @include('partials.head')
    <title>@yield('title', 'Giluce - Votre bot WhatsApp, prêt en 2 minutes')</title>
    <meta name="description" content="@yield('description', 'Giluce transforme votre WhatsApp en bot : téléchargements, stickers, modération de groupes, rappels et réponses automatiques. Connectez votre numéro en scannant un QR code.')">
    @yield('styles')
</head>
<body>
    <header class="site-nav" id="siteNav">
        <div class="container">
            <a href="{{ route('home') }}" class="brand" aria-label="Giluce - accueil">
                <img src="{{ asset('images/logo/logo.png') }}" alt="Giluce">
            </a>

            <ul class="nav-links">
                <li><a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Accueil</a></li>
                <li><a href="{{ route('features') }}" class="{{ request()->routeIs('features') ? 'active' : '' }}">Fonctionnalités</a></li>
                <li><a href="{{ route('how-it-works') }}" class="{{ request()->routeIs('how-it-works') ? 'active' : '' }}">Comment ça marche</a></li>
                <li><a href="{{ route('pricing') }}" class="{{ request()->routeIs('pricing') ? 'active' : '' }}">Tarifs</a></li>
            </ul>

            <div class="nav-actions">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm"><i class="ph ph-squares-four"></i> Mon espace</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Connexion</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Créer un compte</a>
                @endauth
                <button class="nav-toggle" id="navToggle" aria-label="Menu" aria-expanded="false"><i class="ph ph-list"></i></button>
            </div>
        </div>
    </header>

    <main>
        @if (session('success') || session('error'))
            <div class="container" style="padding-top: 20px;">@include('partials.flash')</div>
        @endif
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="cols">
                <div>
                    <div class="footer-brand"><img src="{{ asset('images/logo/logo.png') }}" alt=""> </div>
                    <p>Votre WhatsApp devient un bot : médias, stickers, modération de groupes et automatisations, sans installer d'application.</p>
                </div>
                <div>
                    <h4>Produit</h4>
                    <ul>
                        <li><a href="{{ route('features') }}">Fonctionnalités</a></li>
                        <li><a href="{{ route('how-it-works') }}">Comment ça marche</a></li>
                        <li><a href="{{ route('pricing') }}">Tarifs</a></li>
                    </ul>
                </div>
                <div>
                    <h4>Compte</h4>
                    <ul>
                        @auth
                            <li><a href="{{ route('dashboard') }}">Mon espace</a></li>
                            <li><a href="{{ route('profile.edit') }}">Mon profil</a></li>
                        @else
                            <li><a href="{{ route('login') }}">Connexion</a></li>
                            <li><a href="{{ route('register') }}">Créer un compte</a></li>
                            <li><a href="{{ route('password.request') }}">Mot de passe oublié</a></li>
                        @endauth
                    </ul>
                </div>
                <div>
                    <h4>Contact</h4>
                    <ul>
                        <li><a href="mailto:contact@giluce.com">contact@giluce.com</a></li>
                    </ul>
                </div>
            </div>
            <div class="bottom">
                <span>&copy; {{ date('Y') }} Giluce. Tous droits réservés.</span>
                <span>Fait avec <i class="ph-fill ph-heart" style="color: var(--green);"></i> au Cameroun</span>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            const nav = document.getElementById('siteNav');
            const toggle = document.getElementById('navToggle');
            const onScroll = () => nav.classList.toggle('is-scrolled', window.scrollY > 8);
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();
            toggle.addEventListener('click', () => {
                const open = nav.classList.toggle('menu-open');
                toggle.setAttribute('aria-expanded', open);
                toggle.innerHTML = open ? '<i class="ph ph-x"></i>' : '<i class="ph ph-list"></i>';
            });
        })();
    </script>
    @yield('scripts')
</body>
</html>
