<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Déconnexion automatique après une période d'inactivité (config session.inactivite, 30 min par défaut).
 *
 * Garantie côté serveur : même si la page reste ouverte ou si le JavaScript est désactivé,
 * la première requête après le délai déconnecte l'utilisateur. La surveillance côté navigateur
 * (resources/js/components/inactivite.js) prévient l'utilisateur et signale son activité.
 */
class DeconnecterSiInactif
{
    public const CLE = 'derniere_activite';

    public const MESSAGE = 'Votre session a expiré après :minutes minutes d\'inactivité. Reconnectez-vous.';

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $minutes = max(1, (int) config('session.inactivite', 30));
        $derniere = (int) $request->session()->get(self::CLE, 0);

        if ($derniere > 0 && now()->getTimestamp() - $derniere > $minutes * 60) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = str_replace(':minutes', (string) $minutes, self::MESSAGE);

            return $request->expectsJson()
                ? response()->json(['message' => $message, 'redirect' => route('login')], 401)
                : redirect()->route('login')->withErrors(['identifiant' => $message]);
        }

        $request->session()->put(self::CLE, now()->getTimestamp());

        return $next($request);
    }
}
