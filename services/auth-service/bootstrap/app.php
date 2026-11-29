<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        // Alias de middleware personnalisés
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
            'permission' => \App\Http\Middleware\EnsurePermission::class,
            'active' => \App\Http\Middleware\EnsureActiveUser::class,
        ]);

        // CORS : autorise le frontend (Blade/PWA) sur un autre port
        $middleware->statefulApi();

        // Redirections de navigation web (session)
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Les erreurs d'authentification renvoient du JSON (API)
        $exceptions->shouldRenderJsonWhen(
            fn ($request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Jeton CSRF expiré (419) : retour à la connexion au lieu
        // de la page d'erreur brute — fréquent sur mobile/PWA.
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Session expirée.'], 419);
            }

            return redirect('/login')->with('erreur',
                'Votre session a expiré. Veuillez vous reconnecter.');
        });
    })->create();
