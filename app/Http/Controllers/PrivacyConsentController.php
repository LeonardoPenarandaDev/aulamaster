<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\InstitutionSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Aceptación de la política de tratamiento de datos (Habeas Data, Ley 1581
 * de 2012) con una casilla de verificación, al primer ingreso y cada vez que
 * la institución publica una versión nueva (parte 15.1 del plan de mejoras).
 */
class PrivacyConsentController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->mustAcceptPrivacyPolicy()) {
            return to_route('dashboard');
        }

        $settings = InstitutionSetting::current();

        return Inertia::render('Policies/Accept', [
            'paragraphs' => PolicyController::paragraphs($settings->privacy_policy),
            'updatedAt' => $settings->privacy_policy_updated_at?->toDateString(),
            'isUpdate' => $request->user()->privacy_policy_accepted_at !== null,
        ]);
    }

    public function store(Request $request, RecordAuditEvent $recordAudit): RedirectResponse
    {
        $request->validate(['accepted' => ['accepted']], [
            'accepted.accepted' => 'Para continuar debes marcar la casilla y aceptar la política de tratamiento de datos.',
        ]);

        $user = $request->user();
        $user->forceFill(['privacy_policy_accepted_at' => now()])->save();

        $recordAudit->handle(
            'aceptado',
            'politicas',
            $user,
            "{$user->name} aceptó la política de tratamiento de datos personales",
            ['version' => InstitutionSetting::privacyPolicyVersion()?->toIso8601String(), 'ip' => $request->ip()],
        );

        return redirect()->intended(route('dashboard'));
    }
}
