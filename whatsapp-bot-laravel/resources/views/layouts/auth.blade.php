<!DOCTYPE html>
<html lang="fr">
<head>
    @include('partials.head')
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Giluce')</title>
</head>
<body>
    <div class="auth">
        <aside class="auth-aside">
            <a href="{{ route('home') }}" class="brand"><img src="{{ asset('images/logo/logo.png') }}" alt="Giluce"></a>

            <div>
                <h2>@yield('aside_title', 'Votre WhatsApp devient un vrai assistant.')</h2>
                <p>@yield('aside_text', 'Connectez votre numéro en scannant un QR code : votre bot répond, télécharge et modère pour vous, 24h/24.')</p>
                <ul class="points">
                    <li><i class="ph ph-qr-code"></i> Connexion en 2 minutes, sans installation</li>
                    <li><i class="ph ph-download-simple"></i> TikTok, YouTube, Instagram en un message</li>
                    <li><i class="ph ph-shield-check"></i> Anti-lien, anti-suppression, accueil des membres</li>
                </ul>
            </div>

            <small>&copy; {{ date('Y') }} Giluce</small>
        </aside>

        <main class="auth-main">
            <div class="auth-card">
                <a href="{{ route('home') }}" class="mobile-brand"><img src="{{ asset('images/logo/logo.png') }}" alt="Giluce"></a>
                <a href="{{ route('home') }}" class="auth-back"><i class="ph ph-arrow-left"></i> Retour au site</a>
                @include('partials.flash')
                @yield('content')
            </div>
        </main>
    </div>

    <script>
        // Show / hide password
        document.querySelectorAll('[data-toggle-password]').forEach(btn => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.togglePassword);
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.innerHTML = show ? '<i class="ph ph-eye-slash"></i>' : '<i class="ph ph-eye"></i>';
                btn.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
            });
        });

        // Password strength meter
        document.querySelectorAll('[data-strength-for]').forEach(meter => {
            const input = document.getElementById(meter.dataset.strengthFor);
            input.addEventListener('input', () => {
                const v = input.value;
                let score = 0;
                if (v.length >= 8) score++;
                if (/[a-zA-Z]/.test(v) && /\d/.test(v)) score++;
                if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
                if (/[^a-zA-Z0-9]/.test(v) || v.length >= 12) score++;
                meter.dataset.score = v ? Math.max(score, 1) : 0;
            });
        });

        // Loading state on submit (prevents double submit)
        document.querySelectorAll('form[data-loading]').forEach(form => {
            form.addEventListener('submit', () => {
                const btn = form.querySelector('button[type="submit"]');
                if (btn) { btn.classList.add('is-loading'); btn.disabled = true; }
            });
        });
    </script>
</body>
</html>
