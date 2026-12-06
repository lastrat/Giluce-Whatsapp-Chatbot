<?php

namespace App\Http\Controllers;

use App\Services\BotApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile.edit', ['user' => Auth::user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9\s\-]{8,20}$/'],
        ], [
            'email.unique' => 'Cet email est déjà utilisé par un autre compte.',
            'phone.regex' => 'Numéro invalide. Exemple : +237 690 000 000.',
        ]);

        $user->update($validated);

        return back()->with('success', 'Profil mis à jour.');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers(), 'different:current_password'],
        ], [
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
            'password.different' => "Le nouveau mot de passe doit être différent de l'actuel.",
        ]);

        $user = $request->user();
        $user->update(['password' => $validated['password']]);

        // Log out the other devices where this account was open
        Auth::logoutOtherDevices($validated['password']);

        return back()->with('success', 'Mot de passe modifié. Vos autres appareils ont été déconnectés.');
    }

    public function destroy(Request $request, BotApi $bot)
    {
        $request->validateWithBag('deletion', [
            'delete_password' => ['required', 'current_password'],
        ], [
            'delete_password.current_password' => 'Mot de passe incorrect.',
        ]);

        $user = $request->user();

        // Stop and unlink every WhatsApp bot of this user
        foreach ($user->whatsappSessions as $session) {
            $bot->request('DELETE', '/sessions/' . $session->session_id);
        }

        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Votre compte a été supprimé.');
    }
}
