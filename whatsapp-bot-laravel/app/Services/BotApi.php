<?php

namespace App\Services;

use App\Models\WhatsAppSession;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Client for the Node multi-session bot API (see src/web.js in the bot).
 * Every method returns null when the bot is unreachable.
 */
class BotApi
{
    public function client(int $timeout = 10): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.node_api_url'), '/'))
            ->withHeaders(['X-Api-Key' => (string) config('services.node_api_key')])
            ->acceptJson()
            ->connectTimeout(2)
            ->timeout($timeout);
    }

    public function request(string $method, string $path, array $data = [], int $timeout = 10): ?Response
    {
        try {
            return $this->client($timeout)->send($method, $path, $data ? ['json' => $data] : []);
        } catch (\Throwable $e) {
            Log::warning('Bot API unreachable: ' . $e->getMessage());
            return null;
        }
    }

    /** All sessions known by the bot, keyed by id. Null if the bot is offline. */
    public function sessions(): ?Collection
    {
        $response = $this->request('GET', '/sessions');
        if (!$response || !$response->successful()) {
            return null;
        }
        return collect($response->json())->keyBy('id');
    }

    /**
     * Sessions of a user, merged with their live state from the bot.
     * Also refreshes the stored state in the database.
     *
     * @return array{0: Collection, 1: bool}  [sessions, botOnline]
     */
    public function sessionsForUser(int $userId): array
    {
        $live = $this->sessions();
        $online = $live !== null;

        $sessions = WhatsAppSession::forUser($userId)->latest()->get()->map(function (WhatsAppSession $db) use ($live, $online) {
            $api = $online ? $live->get($db->session_id) : null;
            if ($api) {
                $this->syncFromApi($db, $api);
            }

            return (object) [
                'id' => $db->session_id,
                'name' => $db->device_name,
                'phoneNumber' => $api['phoneNumber'] ?? $db->phone_number,
                'state' => $online ? ($api['state'] ?? 'missing') : 'offline',
                'lastSeen' => $api['lastSeen'] ?? $db->last_seen,
                'createdAt' => $db->created_at,
            ];
        });

        return [$sessions, $online];
    }

    public function syncFromApi(WhatsAppSession $session, array $api): void
    {
        $session->fill([
            'phone_number' => $api['phoneNumber'] ?? $session->phone_number,
            'state' => $api['state'] ?? $session->state,
            'last_seen' => !empty($api['lastSeen']) ? now() : $session->last_seen,
        ]);
        if ($session->isDirty()) {
            $session->save();
        }
    }

    /** Human label + badge color for a session state. */
    public static function stateBadge(?string $state): array
    {
        return match ($state) {
            'authenticated' => ['Connecté', 'green'],
            'waiting_qr' => ['En attente du scan', 'yellow'],
            'connecting' => ['Connexion…', 'blue'],
            'logged_out' => ['Déconnecté', 'red'],
            'qr_expired' => ['QR expiré', 'gray'],
            'error' => ['Erreur', 'red'],
            'offline' => ['Bot hors ligne', 'gray'],
            'missing' => ['Introuvable', 'gray'],
            default => [ucfirst((string) $state ?: 'Inconnu'), 'gray'],
        };
    }
}
