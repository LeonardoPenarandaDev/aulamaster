<?php

namespace App\Notifications\Concerns;

use App\Models\ContractSignature;
use App\Models\Enrollment;
use App\Models\InstitutionSetting;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Adjunta al correo los contratos firmados de la matrícula (incluida la
 * ficha de matrícula) y el manual del estudiante (parte 15.3 del plan de
 * mejoras).
 */
trait AttachesEnrollmentDocuments
{
    protected function attachEnrollmentDocuments(MailMessage $mail, Enrollment $enrollment): MailMessage
    {
        $signatures = ContractSignature::query()
            ->where('status', 'firmado')
            ->whereNotNull('pdf_path')
            ->where(fn ($query) => $query
                ->where('enrollment_id', $enrollment->id)
                ->orWhere(fn ($query) => $query
                    ->where('student_id', $enrollment->student_id)
                    ->whereHas('template', fn ($query) => $query->where('scope', 'alumno'))))
            ->with('template:id,name')
            ->get();

        foreach ($signatures as $signature) {
            if (Storage::disk('local')->exists($signature->pdf_path)) {
                $mail->attach(Storage::disk('local')->path($signature->pdf_path), [
                    'as' => Str::slug($signature->template->name).'.pdf',
                    'mime' => 'application/pdf',
                ]);
            }
        }

        $manual = InstitutionSetting::current()->student_manual_path;
        if ($manual && Storage::disk('local')->exists($manual)) {
            $mail->attach(Storage::disk('local')->path($manual), [
                'as' => 'manual-del-estudiante.pdf',
                'mime' => 'application/pdf',
            ]);
        }

        return $mail;
    }
}
