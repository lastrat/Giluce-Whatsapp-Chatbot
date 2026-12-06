<?php

namespace App\Providers;

use App\Models\WhatsAppSession;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Sidebar: session usage of the logged-in user
        View::composer('layouts.dashboard', function ($view) {
            $user = Auth::user();
            $count = $user ? WhatsAppSession::forUser($user->id)->count() : 0;
            $max = $user?->max_sessions ?? 1;

            $view->with([
                'navSessionCount' => $count,
                'navMaxSessions' => $max,
                'navCanCreate' => $count < $max,
            ]);
        });

        // Password reset email in French
        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()]);
            $minutes = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');

            return (new MailMessage)
                ->subject('Réinitialisation de votre mot de passe Giluce')
                ->greeting('Bonjour ' . $notifiable->name . ',')
                ->line('Vous avez demandé à réinitialiser le mot de passe de votre compte Giluce.')
                ->action('Choisir un nouveau mot de passe', $url)
                ->line("Ce lien expire dans {$minutes} minutes.")
                ->line("Si vous n'êtes pas à l'origine de cette demande, ignorez simplement cet email.")
                ->salutation("L'équipe Giluce");
        });
    }
}
