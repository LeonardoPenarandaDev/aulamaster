<?php

namespace App\Actions\Documents;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Enrollment;
use App\Models\InstitutionSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Genera en PDF el certificado de nivel aprobado y la constancia de estudio
 * (parte 15.4 del plan de mejoras). Cada emisión queda en la auditoría.
 */
class RenderStudentDocument
{
    public function __construct(private RecordAuditEvent $recordAudit) {}

    public function download(string $type, Enrollment $enrollment): Response
    {
        abort_if($type === 'certificado' && $enrollment->status !== 'aprobada', 422, 'El certificado solo puede emitirse para matrículas aprobadas.');

        $enrollment->loadMissing(['student', 'level.course']);
        $institution = InstitutionSetting::current();

        $pdf = Pdf::loadView($type === 'certificado' ? 'certificates.enrollment' : 'certificates.constancia', [
            'enrollment' => $enrollment,
            'institution' => $institution,
            'logoPath' => $institution->logo_path ? Storage::disk('public')->path($institution->logo_path) : null,
        ]);

        $label = $type === 'certificado' ? 'Certificado' : 'Constancia de estudio';
        $this->recordAudit->handle(
            'emitido',
            'certificados',
            $enrollment,
            "{$label} de {$enrollment->student->name} ({$enrollment->level->name}) emitido",
        );

        $prefix = $type === 'certificado' ? '' : 'constancia-';

        return $pdf->download($prefix.Str::slug($enrollment->student->name).'-'.Str::slug($enrollment->level->name).'.pdf');
    }
}
