<?php

use App\Http\Middleware\AjouterEntetesSecurite;
use App\Http\Middleware\DeconnecterSiInactif;
use App\Http\Middleware\ExigerAffectation;
use App\Http\Middleware\ExigerRole;
use App\Http\Middleware\VerifierCompteActif;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Authentification
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
        $middleware->web(append: [
            AjouterEntetesSecurite::class,
            DeconnecterSiInactif::class,
            VerifierCompteActif::class,
        ]);

        $middleware->alias([
            'affectation' => ExigerAffectation::class,
            'role' => ExigerRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
