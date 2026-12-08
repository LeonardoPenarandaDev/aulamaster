<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Con la política de tratamiento de datos publicada, quien no la ha aceptado
 * (o aceptó una versión anterior) solo puede leerla, aceptarla o cerrar
 * sesión (parte 15.1 del plan de mejoras). El administrador que ve la
 * plataforma como un estudiante no acepta por él.
 */
class EnsurePrivacyPolicyAccepted
{
    /**
     * @var list<string>
     */
    private const ALLOWED_ROUTES = [
        'privacy-consent.show',
        'privacy-consent.store',
        'policies.show',
        'password.change',
        'password.change.update',
        'logout',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user
            && ! $request->attributes->has(ImpersonateStudentInTab::ATTRIBUTE)
            && ! $request->routeIs(...self::ALLOWED_ROUTES)
            && $user->mustAcceptPrivacyPolicy()
        ) {
            if ($request->isMethod('GET') && ! $request->expectsJson()) {
                session()->put('url.intended', $request->fullUrl());
            }

            return to_route('privacy-consent.show');
        }

        return $next($request);
    }
}
