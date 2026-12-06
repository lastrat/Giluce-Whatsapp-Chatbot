<!DOCTYPE html>
<html lang="fr">
<head>
    @include('partials.head')
    <meta name="robots" content="noindex">
    <title>@yield('code') - Giluce</title>
</head>
<body style="background: var(--bg);">
    <main style="min-height: 100vh; display: grid; place-items: center; padding: 24px;">
        <div class="card" style="max-width: 480px; width: 100%; text-align: center; padding: 48px 32px;">
            <a href="{{ url('/') }}"><img src="{{ asset('images/logo/logo.png') }}" alt="Giluce" style="height: 34px; margin: 0 auto 28px;"></a>
            <span class="icon-tile @yield('tone', 'tone-ink')" style="width: 72px; height: 72px; font-size: 36px; border-radius: 22px; margin: 0 auto 18px;"><i class="ph @yield('icon')"></i></span>
            <p class="text-muted" style="font-weight: 700; letter-spacing: .08em; margin-bottom: 6px;">ERREUR @yield('code')</p>
            <h1 style="font-size: 1.6rem;">@yield('title')</h1>
            <p class="text-muted">@yield('message')</p>
            <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; margin-top: 24px;">
                @yield('actions')
                <a href="{{ url('/') }}" class="btn btn-outline"><i class="ph ph-house"></i> Accueil</a>
            </div>
        </div>
    </main>
</body>
</html>
