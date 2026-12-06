<?php

namespace App\Http\Controllers;

use App\Models\WhatsAppSession;
use App\Services\BotApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WhatsAppSessionController extends Controller
{
    public function __construct(private BotApi $bot)
    {
    }

    /** Session of the logged-in user, or 403. */
    private function ownedSession(string $id): WhatsAppSession
    {
        $session = WhatsAppSession::forUser(Auth::id())->where('session_id', $id)->first();
        abort_unless($session, 403, 'Cette session ne vous appartient pas.');
        return $session;
    }

    public function index()
    {
        [$sessions, $botOnline] = $this->bot->sessionsForUser(Auth::id());
        $user = Auth::user();

        return view('sessions.index', [
            'sessions' => $sessions,
            'botOnline' => $botOnline,
            'maxSessions' => $user->max_sessions ?? 1,
            'canCreate' => $sessions->count() < ($user->max_sessions ?? 1),
        ]);
    }

    public function create()
    {
        $user = Auth::user();
        $count = $user->whatsappSessions()->count();

        return view('sessions.create', [
            'currentSessions' => $count,
            'maxSessions' => $user->max_sessions ?? 1,
            'canAddMore' => $count < ($user->max_sessions ?? 1),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'device_name' => ['required', 'string', 'max:100'],
        ], [], ['device_name' => "nom de l'appareil"]);

        $user = Auth::user();
        $maxSessions = $user->max_sessions ?? 1;
        if ($user->whatsappSessions()->count() >= $maxSessions) {
            return back()->with('error', "Vous avez atteint la limite de {$maxSessions} session(s) de votre plan.");
        }

        $response = $this->bot->request('POST', '/sessions', ['device_name' => $request->input('device_name')]);
        if (!$response || !$response->successful() || empty($response->json('sessionId'))) {
            return back()->withInput()->with('error', 'Le serveur du bot est injoignable. Réessayez dans un instant.');
        }

        $sessionId = $response->json('sessionId');
        $user->whatsappSessions()->create([
            'session_id' => $sessionId,
            'device_name' => $request->input('device_name'),
            'state' => 'waiting_qr',
        ]);

        return redirect()->route('sessions.show', ['session' => $sessionId]);
    }

    public function show($id)
    {
        $db = $this->ownedSession($id);

        $response = $this->bot->request('GET', '/sessions/' . $id);
        $api = ($response && $response->successful()) ? $response->json() : [];
        if ($api) {
            $this->bot->syncFromApi($db, $api);
        }

        $session = (object) [
            'id' => $db->session_id,
            'name' => $db->device_name,
            'phoneNumber' => $api['phoneNumber'] ?? $db->phone_number,
            'state' => $api['state'] ?? ($response ? 'missing' : 'offline'),
            'qr' => $api['qr'] ?? null,
            'pairingCode' => $api['pairingCode'] ?? null,
            'createdAt' => $db->created_at,
        ];

        return view('sessions.show', ['session' => $session, 'botOnline' => $response !== null]);
    }

    /** Polled by the connect page every few seconds. */
    public function getQrCode($id)
    {
        $db = $this->ownedSession($id);

        $response = $this->bot->request('GET', '/sessions/' . $id);
        if (!$response) {
            return response()->json(['qr' => null, 'state' => 'offline', 'phoneNumber' => null]);
        }
        if (!$response->successful()) {
            return response()->json(['qr' => null, 'state' => 'missing', 'phoneNumber' => null]);
        }

        $api = $response->json();
        $this->bot->syncFromApi($db, $api);
        $connected = ($api['state'] ?? null) === 'authenticated';

        return response()->json([
            'qr' => $api['qr'] ?? null,
            'state' => $api['state'] ?? 'unknown',
            'phoneNumber' => $connected ? ($api['phoneNumber'] ?? null) : null,
            'pairingCode' => $api['pairingCode'] ?? null,
        ]);
    }

    public function reconnect($id)
    {
        $db = $this->ownedSession($id);

        $response = $this->bot->request('POST', '/sessions/' . $id . '/reconnect');
        if (!$response || !$response->successful()) {
            return response()->json(['message' => 'Le serveur du bot est injoignable.'], 503);
        }

        $db->update(['state' => $response->json('session.state') ?? 'connecting']);

        return response()->json(['message' => 'Reconnexion lancée']);
    }

    /** Link with an 8-character code (WhatsApp > Linked devices > Link with phone number). */
    public function pairingCode(Request $request, $id)
    {
        $this->ownedSession($id);

        $request->validate([
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s\-]{8,20}$/'],
        ], ['phone.regex' => 'Numéro invalide. Utilisez le format international, ex : 237690000000.']);

        $response = $this->bot->request('POST', '/sessions/' . $id . '/pairing-code', [
            'phone' => preg_replace('/\D/', '', $request->input('phone')),
        ], 30);

        if (!$response) {
            return response()->json(['success' => false, 'message' => 'Le serveur du bot est injoignable.'], 503);
        }
        if (!$response->successful()) {
            return response()->json([
                'success' => false,
                'message' => $response->json('error') ?? 'Impossible de générer le code.',
            ], 422);
        }

        return response()->json(['success' => true, 'code' => $response->json('pairingCode')]);
    }

    public function destroy($id)
    {
        $db = $this->ownedSession($id);

        $this->bot->request('DELETE', '/sessions/' . $id);
        $db->delete();

        return redirect()->route('sessions.index')->with('success', "L'appareil « {$db->device_name} » a été supprimé.");
    }
}
