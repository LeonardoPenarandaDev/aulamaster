<?php

namespace App\Http\Controllers;

use App\Models\InstitutionSetting;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Páginas públicas de las políticas de la institución (parte 15.1 del plan
 * de mejoras). Se pueden leer sin iniciar sesión.
 */
class PolicyController extends Controller
{
    /**
     * @var array<string, array{field: string, title: string}>
     */
    public const POLICIES = [
        'datos-personales' => ['field' => 'privacy_policy', 'title' => 'Política de tratamiento de datos personales'],
        'cookies' => ['field' => 'cookies_policy', 'title' => 'Política de cookies'],
    ];

    public function show(string $policy): Response
    {
        abort_unless(isset(self::POLICIES[$policy]), 404);

        $settings = InstitutionSetting::current();
        $text = $settings->{self::POLICIES[$policy]['field']};
        abort_unless(filled($text), 404);

        return Inertia::render('Policies/Show', [
            'title' => self::POLICIES[$policy]['title'],
            'paragraphs' => self::paragraphs($text),
            'updatedAt' => $policy === 'datos-personales' ? $settings->privacy_policy_updated_at?->toDateString() : null,
        ]);
    }

    /**
     * Texto plano en párrafos: cada bloque separado por una línea en blanco.
     *
     * @return list<string>
     */
    public static function paragraphs(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', trim((string) $text)) ?: [])));
    }
}
