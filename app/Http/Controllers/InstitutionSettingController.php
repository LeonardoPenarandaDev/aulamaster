<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateInstitutionSettingRequest;
use App\Models\InstitutionSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class InstitutionSettingController extends Controller
{
    /**
     * Show the singleton institution configuration form (logo + datos usados
     * en los certificados, Fase 16 del checklist).
     */
    public function edit(): Response
    {
        $settings = InstitutionSetting::current();

        return Inertia::render('InstitutionSettings/Edit', [
            'settings' => [
                ...$settings->toArray(),
                'logo_url' => $settings->logoUrl(),
                'student_manual_url' => $settings->student_manual_path ? route('student-manual.show') : null,
            ],
        ]);
    }

    /**
     * Update the institution configuration. The logo file (if any) is
     * stored separately from the rest of the fields.
     */
    public function update(UpdateInstitutionSettingRequest $request): RedirectResponse
    {
        $settings = InstitutionSetting::current();
        $data = $request->safe()->except(['logo', 'student_manual', 'remove_student_manual']);

        if ($request->hasFile('logo')) {
            if ($settings->logo_path) {
                Storage::disk('public')->delete($settings->logo_path);
            }

            $data['logo_path'] = $request->file('logo')->store('institution', 'public');
        }

        if ($request->hasFile('student_manual') || $request->boolean('remove_student_manual')) {
            if ($settings->student_manual_path) {
                Storage::disk('local')->delete($settings->student_manual_path);
            }

            $data['student_manual_path'] = $request->hasFile('student_manual')
                ? $request->file('student_manual')->storeAs('institution', 'manual-del-estudiante-'.now()->format('YmdHis').'.pdf', 'local')
                : null;
        }

        // Si cambia la política de datos, todos deben aceptarla de nuevo.
        if (array_key_exists('privacy_policy', $data) && trim((string) $data['privacy_policy']) !== trim((string) $settings->privacy_policy)) {
            $data['privacy_policy_updated_at'] = filled($data['privacy_policy']) ? now() : null;
        }

        $settings->update($data);
        InstitutionSetting::forgetBranding();

        return to_route('institution-settings.edit')->with('success', 'Configuración institucional actualizada.');
    }
}
