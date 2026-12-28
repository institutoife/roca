<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventStaleForms
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Conservar el catálogo sin conexión, sin cachear formularios administrativos.
        if (! $request->routeIs('himnos.*', 'iglesias.index', 'coros.index', 'estudios.index', 'actividades')) {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
