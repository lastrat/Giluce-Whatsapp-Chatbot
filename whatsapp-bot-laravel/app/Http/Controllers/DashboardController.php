<?php

namespace App\Http\Controllers;

use App\Services\BotApi;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __invoke(BotApi $bot)
    {
        $user = Auth::user();
        [$sessions, $botOnline] = $bot->sessionsForUser($user->id);
        $maxSessions = $user->max_sessions ?? 1;

        return view('dashboard.index', [
            'user' => $user,
            'sessions' => $sessions,
            'botOnline' => $botOnline,
            'maxSessions' => $maxSessions,
            'connectedCount' => $sessions->where('state', 'authenticated')->count(),
            'canCreate' => $sessions->count() < $maxSessions,
        ]);
    }
}
