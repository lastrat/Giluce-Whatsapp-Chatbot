@extends('layouts.app')

@section('title', 'Tarifs - Giluce')

@php
    // Monthly price in FCFA; yearly = -20 %
    $plans = [
        [
            'name' => 'Gratuit', 'desc' => 'Pour découvrir le bot sur votre numéro.',
            'monthly' => 0, 'numbers' => '1 numéro WhatsApp', 'featured' => false,
            'features' => [
                [true, 'Toutes les commandes publiques'],
                [true, 'Téléchargements & stickers'],
                [true, 'Gestion de groupes'],
                [true, 'Anti-suppression & vue unique'],
                [false, 'Plusieurs numéros'],
                [false, 'Support prioritaire'],
            ],
            'cta' => 'Commencer gratuitement',
        ],
        [
            'name' => 'Pro', 'desc' => 'Pour les commerçants et community managers.',
            'monthly' => 19000, 'numbers' => '5 numéros WhatsApp', 'featured' => true,
            'features' => [
                [true, 'Tout le plan Gratuit'],
                [true, '5 bots indépendants'],
                [true, 'Réponses automatiques & rappels'],
                [true, 'Messages programmés'],
                [true, 'Support prioritaire'],
                [false, 'Numéros illimités'],
            ],
            'cta' => 'Choisir Pro',
        ],
        [
            'name' => 'Business', 'desc' => 'Pour les agences et les grandes équipes.',
            'monthly' => 65000, 'numbers' => 'Numéros illimités', 'featured' => false,
            'features' => [
                [true, 'Tout le plan Pro'],
                [true, 'Numéros WhatsApp illimités'],
                [true, 'Accompagnement à la mise en place'],
                [true, 'Interlocuteur dédié'],
                [true, 'Support 7j/7'],
            ],
            'cta' => 'Nous contacter',
        ],
    ];
@endphp

@section('content')
    <section class="page-hero">
        <div class="container">
            <h1>Des tarifs simples</h1>
            <p>Commencez gratuitement. Passez à un plan supérieur quand vous voulez connecter plus de numéros.</p>
            <div class="billing-toggle" role="group" aria-label="Période de facturation">
                <button class="active" data-billing="monthly">Mensuel</button>
                <button data-billing="yearly">Annuel <small>-20 %</small></button>
            </div>
        </div>
    </section>

    <section class="section" style="padding-top: 48px;">
        <div class="container">
            <div class="grid grid-3" style="align-items: stretch;">
                @foreach ($plans as $plan)
                    <div class="plan {{ $plan['featured'] ? 'featured' : '' }}">
                        @if ($plan['featured']) <span class="tag">Le plus choisi</span> @endif
                        <h3>{{ $plan['name'] }}</h3>
                        <p class="desc">{{ $plan['desc'] }}</p>
                        <div class="price">
                            <b data-monthly="{{ number_format($plan['monthly'], 0, ',', ' ') }}"
                               data-yearly="{{ number_format(round($plan['monthly'] * 0.8 / 100) * 100, 0, ',', ' ') }}">{{ number_format($plan['monthly'], 0, ',', ' ') }}</b>
                            <span>FCFA / mois</span>
                        </div>
                        <div class="billed" data-billed>
                            {{ $plan['monthly'] ? 'Facturé chaque mois' : 'Gratuit, sans carte bancaire' }}
                        </div>
                        <ul>
                            <li><i class="ph-fill ph-device-mobile"></i> <b>{{ $plan['numbers'] }}</b></li>
                            @foreach ($plan['features'] as [$on, $label])
                                <li class="{{ $on ? '' : 'off' }}"><i class="ph {{ $on ? 'ph-check-circle' : 'ph-minus-circle' }}"></i> {{ $label }}</li>
                            @endforeach
                        </ul>
                        @if ($plan['name'] === 'Business')
                            <a href="mailto:contact@giluce.com?subject=Plan%20Business" class="btn btn-outline btn-block">{{ $plan['cta'] }}</a>
                        @elseif ($plan['monthly'] === 0)
                            <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="btn btn-outline btn-block">{{ auth()->check() ? 'Mon espace' : $plan['cta'] }}</a>
                        @else
                            <a href="{{ auth()->check() ? 'mailto:contact@giluce.com?subject=Passer%20au%20plan%20' . $plan['name'] : route('register') }}"
                               class="btn btn-primary btn-block">{{ $plan['cta'] }}</a>
                        @endif
                    </div>
                @endforeach
            </div>
            <p class="text-center text-muted" style="margin-top: 28px; font-size: 14px;">
                <i class="ph ph-info"></i> Utilisation responsable : l'envoi de spam est interdit et peut entraîner le blocage de votre numéro par WhatsApp.
            </p>
        </div>
    </section>

    <section class="section alt">
        <div class="container">
            <div class="section-head"><h2>Questions sur les tarifs</h2></div>
            <div class="faq">
                <details>
                    <summary>Puis-je changer de plan plus tard ?</summary>
                    <p>Oui, à tout moment. Vos numéros déjà connectés restent actifs.</p>
                </details>
                <details>
                    <summary>Comment payer ?</summary>
                    <p>Contactez-nous à <a href="mailto:contact@giluce.com">contact@giluce.com</a> : nous activons votre plan dès réception du paiement.</p>
                </details>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
<script>
    document.querySelectorAll('[data-billing]').forEach(btn => btn.addEventListener('click', () => {
        const yearly = btn.dataset.billing === 'yearly';
        document.querySelectorAll('[data-billing]').forEach(b => b.classList.toggle('active', b === btn));
        document.querySelectorAll('.plan').forEach(plan => {
            const price = plan.querySelector('[data-monthly]');
            const billed = plan.querySelector('[data-billed]');
            const free = price.dataset.monthly === '0';
            price.textContent = yearly ? price.dataset.yearly : price.dataset.monthly;
            if (!free) billed.textContent = yearly ? 'Facturé annuellement' : 'Facturé chaque mois';
        });
    }));
</script>
@endsection
