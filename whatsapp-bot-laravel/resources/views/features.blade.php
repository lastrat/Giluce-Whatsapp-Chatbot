@extends('layouts.app')

@section('title', 'Fonctionnalités et commandes - Giluce')

@php
    $categories = [
        [
            'icon' => 'ph-download-simple', 'tone' => 'tone-green', 'title' => 'Téléchargements',
            'text' => 'Envoyez un lien, recevez le média directement dans la discussion.',
            'cmds' => [
                ['tiktok', 'Vidéo TikTok sans filigrane'],
                ['video', 'Vidéo YouTube'],
                ['song', 'Musique YouTube en audio'],
                ['instagram', 'Photos, vidéos et reels Instagram'],
                ['facebook', 'Vidéos Facebook'],
                ['pinterest', 'Images et vidéos Pinterest'],
                ['lyrics', "Paroles d'une chanson"],
            ],
        ],
        [
            'icon' => 'ph-shield-check', 'tone' => 'tone-blue', 'title' => 'Gestion de groupes',
            'text' => 'Réservé aux admins du groupe. Le bot doit être admin pour agir.',
            'cmds' => [
                ['antilink', 'Supprime les liens (ou avertit / exclut)'],
                ['welcome', "Messages d'accueil et d'au revoir"],
                ['tagall', 'Mentionne tous les membres'],
                ['promote', 'Nommer un admin'],
                ['demote', 'Retirer un admin'],
                ['kick', 'Exclure un membre'],
                ['groupinfo', 'Informations du groupe'],
                ['groupstats', 'Statistiques du jour'],
                ['nouveaux', 'Liste des arrivées sur une période'],
            ],
        ],
        [
            'icon' => 'ph-robot', 'tone' => 'tone-yellow', 'title' => 'Automatisations',
            'text' => 'Votre WhatsApp répond et rappelle à votre place.',
            'cmds' => [
                ['autoreply', 'Réponse automatique par mot-clé'],
                ['schedule', 'Programmer un message'],
                ['reminder', 'Créer un rappel'],
            ],
        ],
        [
            'icon' => 'ph-eye', 'tone' => 'tone-red', 'title' => 'Confidentialité',
            'text' => 'Les contenus récupérés sont envoyés uniquement dans votre propre discussion.',
            'cmds' => [
                ['antidelete', 'Récupérer les messages supprimés'],
                ['antiviewonce', 'Révéler automatiquement les « vue unique »'],
                ['viewonce', 'Révéler un « vue unique » (en réponse)'],
                ['viewstatus', 'Voir et télécharger les statuts'],
                ['statut', 'Marquer tous les statuts comme vus'],
            ],
        ],
        [
            'icon' => 'ph-sticker', 'tone' => 'tone-green', 'title' => 'Stickers & outils',
            'text' => 'Créez, convertissez, traduisez.',
            'cmds' => [
                ['sticker', 'Image ou vidéo → sticker'],
                ['crop', 'Sticker carré recadré'],
                ['take', 'Renommer le pack d\'un sticker'],
                ['simage', 'Sticker → image'],
                ['attp', 'Texte animé en sticker'],
                ['igs', 'Post Instagram → sticker'],
                ['translate', 'Traduire un texte'],
                ['tts', 'Texte → message vocal'],
                ['qr', 'Générer un QR code'],
                ['ssweb', "Capture d'écran d'un site"],
                ['getpp', 'Photo de profil d\'un contact'],
            ],
        ],
        [
            'icon' => 'ph-game-controller', 'tone' => 'tone-blue', 'title' => 'Jeux & animation',
            'text' => 'Pour faire vivre vos groupes.',
            'cmds' => [
                ['quiz', 'Quiz anime en compétition'],
                ['tictactoe', 'Morpion à deux'],
                ['bomb', 'Évitez la bombe !'],
                ['truth', 'Action ou vérité : vérité'],
                ['dare', 'Action ou vérité : action'],
                ['joke', 'Une blague'],
                ['meme', 'Un meme'],
                ['ship', 'Compatibilité entre deux membres'],
                ['compliment', 'Un compliment'],
            ],
        ],
        [
            'icon' => 'ph-text-aa', 'tone' => 'tone-yellow', 'title' => 'Effets de texte',
            'text' => 'Transformez un texte en image stylée.',
            'cmds' => [
                ['neon', 'Néon'], ['fire', 'Feu'], ['glitch', 'Glitch'], ['matrix', 'Matrix'],
                ['thunder', 'Éclair'], ['ice', 'Glace'], ['snow', 'Neige'], ['hacker', 'Hacker'],
                ['blackpink', 'Blackpink'], ['metallic', 'Métal'],
            ],
        ],
        [
            'icon' => 'ph-books', 'tone' => 'tone-ink', 'title' => 'Webtoons & anime',
            'text' => 'Cherchez et lisez vos séries préférées.',
            'cmds' => [
                ['webtoon', 'Rechercher un webtoon'],
                ['webtoon-download', 'Télécharger des chapitres'],
                ['voiranime', 'Rechercher un anime'],
            ],
        ],
        [
            'icon' => 'ph-user-gear', 'tone' => 'tone-ink', 'title' => 'Votre bot',
            'text' => 'Commandes réservées au propriétaire du numéro.',
            'cmds' => [
                ['block', 'Bloquer un contact'],
                ['unblock', 'Débloquer un contact'],
                ['broadcast', 'Message à toutes vos discussions'],
                ['setbotpp', 'Changer la photo de profil'],
                ['menu', 'Afficher toutes les commandes'],
                ['ping', 'Tester le bot'],
            ],
        ],
    ];
@endphp

@section('content')
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow"><b>100+</b> commandes incluses</span>
            <h1 style="margin-top: 18px;">Tout ce que votre bot sait faire</h1>
            <p>Chaque commande commence par un point. Envoyez <code>.menu</code> à votre bot pour voir la liste à jour directement dans WhatsApp.</p>
        </div>
    </section>

    <section class="section" style="padding-top: 40px;">
        <div class="container">
            <div class="grid grid-2">
                @foreach ($categories as $cat)
                    <div class="feature">
                        <div style="display: flex; gap: 14px; align-items: center;">
                            <span class="icon-tile {{ $cat['tone'] }}"><i class="ph {{ $cat['icon'] }}"></i></span>
                            <div>
                                <h3 style="margin: 0;">{{ $cat['title'] }}</h3>
                                <p>{{ $cat['text'] }}</p>
                            </div>
                        </div>
                        <ul style="list-style: none; padding: 0; margin: 18px 0 0; display: grid; gap: 8px;">
                            @foreach ($cat['cmds'] as [$cmd, $desc])
                                <li style="display: flex; gap: 12px; align-items: baseline; font-size: 14.5px;">
                                    <code style="flex-shrink: 0; min-width: 132px; font-size: 13px; color: var(--green-700); font-weight: 600;">.{{ $cmd }}</code>
                                    <span class="text-muted">{{ $desc }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section" style="padding-top: 0;">
        <div class="container">
            <div class="cta-band">
                <h2>Essayez toutes ces commandes sur votre numéro.</h2>
                <p>Gratuit pour 1 numéro WhatsApp. Prêt en 2 minutes.</p>
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Créer mon bot <i class="ph ph-arrow-right"></i></a>
            </div>
        </div>
    </section>
@endsection
