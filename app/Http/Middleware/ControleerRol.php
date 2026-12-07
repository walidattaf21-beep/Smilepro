<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laat alleen gebruikers met de juiste rol door.
 * Gebruik in routes/web.php: ->middleware('rol:tandarts') of 'rol:tandarts,assistent'.
 */
class ControleerRol
{
    public function handle(Request $request, Closure $next, string ...$rollen): Response
    {
        $gebruiker = $request->user();

        // 403 = wel ingelogd, maar niet de juiste rol. De pagina errors/403 toont een Nederlandse melding.
        if ($gebruiker === null || $gebruiker->heeftRol(...$rollen) === false) {
            abort(403, 'U heeft geen toegang tot deze pagina.');
        }

        return $next($request);
    }
}
