<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes HTTP de sécurité ajoutés à toutes les pages.
 *
 * - X-Frame-Options / frame-ancestors : l'application ne s'affiche pas dans une iframe
 *   d'un autre site (protection contre le détournement de clic) ;
 * - X-Content-Type-Options : le navigateur ne devine pas le type des fichiers servis ;
 * - Referrer-Policy : l'adresse complète des pages (avec les identifiants de demande)
 *   n'est pas transmise aux sites externes ;
 * - Permissions-Policy : caméra, micro et géolocalisation désactivés ;
 * - Strict-Transport-Security : uniquement si la requête arrive en HTTPS.
 *
 * Pas de Content-Security-Policy complète : Alpine.js (build standard) évalue les
 * expressions des attributs x-* et exigerait 'unsafe-eval'.
 */
class AjouterEntetesSecurite
{
    public function handle(Request $request, Closure $next): Response
    {
        $reponse = $next($request);

        $reponse->headers->set('X-Frame-Options', 'DENY');
        $reponse->headers->set('Content-Security-Policy', "frame-ancestors 'none'");
        $reponse->headers->set('X-Content-Type-Options', 'nosniff');
        $reponse->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $reponse->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $reponse->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $reponse;
    }
}
