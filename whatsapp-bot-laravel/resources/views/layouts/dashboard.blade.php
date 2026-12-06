<!DOCTYPE html>
<html lang="fr">
<head>
    @include('partials.head')
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Mon espace') - Giluce</title>
    @yield('styles')
</head>
<body>
@php($authUser = auth()->user())
<div class="app">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <a href="{{ route('dashboard') }}"><img src="{{ asset('images/logo/logo.png') }}" alt="Giluce"></a>
        </div>

        <nav>
            <div class="nav-label">Principal</div>
            <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="ph ph-squares-four"></i> Tableau de bord
            </a>
            <a href="{{ route('sessions.index') }}" class="nav-item {{ request()->routeIs('sessions.*') ? 'active' : '' }}">
                <i class="ph ph-whatsapp-logo"></i> Mes WhatsApp
                @if ($navSessionCount === 0)
                    <span class="pill">Démarrer</span>
                @endif
            </a>

            <div class="nav-label">Bot</div>
            <a href="{{ route('features') }}" class="nav-item" target="_blank" rel="noopener">
                <i class="ph ph-terminal-window"></i> Commandes
                <i class="ph ph-arrow-square-out" style="margin-left: auto; font-size: 15px;"></i>
            </a>

            <div class="nav-label">Compte</div>
            <a href="{{ route('profile.edit') }}" class="nav-item {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                <i class="ph ph-user-circle"></i> Profil & sécurité
            </a>
            <a href="{{ route('pricing') }}" class="nav-item" target="_blank" rel="noopener">
                <i class="ph ph-crown-simple"></i> Changer de plan
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-item" style="width: 100%; border: 0; background: none; cursor: pointer; font: inherit;">
                    <i class="ph ph-sign-out"></i> Déconnexion
                </button>
            </form>
        </nav>

        <div class="sidebar-plan">
            <b>Plan {{ $authUser->plan_label }}</b>
            {{ $navSessionCount }} / {{ $navMaxSessions }} numéro(s) WhatsApp utilisé(s)
            <div class="bar"><span style="width: {{ min(100, $navMaxSessions ? ($navSessionCount / $navMaxSessions) * 100 : 0) }}%"></span></div>
            <a href="{{ route('pricing') }}">Voir les plans <i class="ph ph-arrow-right"></i></a>
        </div>
    </aside>
    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="btn btn-ghost btn-icon menu-btn" id="menuBtn" aria-label="Menu"><i class="ph ph-list"></i></button>
                @isset($botOnline)
                    <span class="bot-status {{ $botOnline ? 'online' : 'offline' }}" title="État du serveur du bot">
                        <span class="dot"></span>
                        <span class="label">{{ $botOnline ? 'Serveur du bot en ligne' : 'Serveur du bot hors ligne' }}</span>
                    </span>
                @endisset
            </div>

            <div class="user-menu">
                <button class="user-btn" id="userBtn" aria-haspopup="true" aria-expanded="false">
                    <span class="avatar-initials">{{ $authUser->initials }}</span>
                    <span class="name">{{ \Illuminate\Support\Str::limit($authUser->name, 18) }}</span>
                    <i class="ph ph-caret-down"></i>
                </button>
                <div class="dropdown" id="userDropdown">
                    <div class="who">
                        <b>{{ $authUser->name }}</b>
                        <small>{{ $authUser->email }}</small>
                    </div>
                    <a href="{{ route('profile.edit') }}"><i class="ph ph-user-circle"></i> Profil & sécurité</a>
                    <a href="{{ route('sessions.index') }}"><i class="ph ph-whatsapp-logo"></i> Mes WhatsApp</a>
                    <a href="{{ route('home') }}"><i class="ph ph-globe"></i> Site public</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="danger"><i class="ph ph-sign-out"></i> Déconnexion</button>
                    </form>
                </div>
            </div>
        </header>

        <div class="content">
            @include('partials.flash')
            @yield('content')
        </div>
    </div>
</div>

<div class="toasts" id="toasts"></div>

<script>
    window.Giluce = {
        csrf: document.querySelector('meta[name="csrf-token"]').content,
        toast(message, type = 'success') {
            const el = document.createElement('div');
            el.className = 'toast ' + type;
            el.innerHTML = '<i class="ph ' + (type === 'success' ? 'ph-check-circle' : 'ph-warning-circle') + '"></i><span></span>';
            el.querySelector('span').textContent = message;
            document.getElementById('toasts').appendChild(el);
            setTimeout(() => el.remove(), 4500);
        },
        async post(url, data = {}) {
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                body: JSON.stringify(data)
            });
            if (res.status === 419 || res.status === 401) { location.reload(); throw new Error('session'); }
            const json = await res.json().catch(() => ({}));
            if (!res.ok) {
                const msg = json.message || (json.errors && Object.values(json.errors)[0][0]) || 'Une erreur est survenue.';
                throw new Error(msg);
            }
            return json;
        }
    };

    (function () {
        // Mobile sidebar
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        const toggle = (open) => { sidebar.classList.toggle('open', open); overlay.classList.toggle('open', open); };
        document.getElementById('menuBtn').addEventListener('click', () => toggle(true));
        overlay.addEventListener('click', () => toggle(false));

        // User dropdown
        const btn = document.getElementById('userBtn');
        const dd = document.getElementById('userDropdown');
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const open = dd.classList.toggle('open');
            btn.setAttribute('aria-expanded', open);
        });
        document.addEventListener('click', (e) => { if (!dd.contains(e.target)) dd.classList.remove('open'); });

        // Confirmation before destructive actions: <form data-confirm="...">
        document.querySelectorAll('form[data-confirm]').forEach(form => {
            form.addEventListener('submit', (e) => { if (!confirm(form.dataset.confirm)) e.preventDefault(); });
        });
    })();
</script>
@yield('scripts')
</body>
</html>
