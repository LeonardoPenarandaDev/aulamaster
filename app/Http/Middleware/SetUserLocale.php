<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Idioma de la petición (parte 20 del plan de mejoras): el portal de
 * estudiantes, teachers y titulares en inglés (o español, si lo eligen);
 * el personal administrativo y las pantallas públicas, en español.
 */
class SetUserLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($request->user()?->preferredLocale() ?? 'es');

        return $next($request);
    }
}
