<?php

namespace App\Actions\Documents;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\InstitutionSetting;
use App\Models\Level;
use App\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Genera en PDF el certificado de nivel aprobado y la constancia de estudio
 * (parte 15.4 del plan de mejoras). Cada emisión queda en la auditoría.
 */
class RenderStudentDocument
{
    public function __construct(private RecordAuditEvent $recordAudit) {}

    public function download(string $type, Enrollment $enrollment, ?string $addressedTo = null): Response
    {
        abort_if($type === 'certificado' && $enrollment->status !== 'aprobada', 422, 'El certificado solo puede emitirse para matrículas aprobadas.');

        $enrollment->loadMissing(['student', 'level.course']);
        $institution = InstitutionSetting::current();

        $data = [
            'enrollment' => $enrollment,
            'institution' => $institution,
            'logoPath' => $institution->logo_path ? Storage::disk('public')->path($institution->logo_path) : null,
        ];

        if ($type === 'constancia') {
            $data += $this->constanciaData($enrollment, $institution, $addressedTo);
        }

        $pdf = Pdf::loadView($type === 'certificado' ? 'certificates.enrollment' : 'certificates.constancia', $data)->setPaper('letter');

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

    /**
     * Datos del formato de constancia de la institución: programa y niveles,
     * modalidad, jornada, fechas y la fecha de expedición en letras.
     *
     * @return array<string, mixed>
     */
    private function constanciaData(Enrollment $enrollment, InstitutionSetting $institution, ?string $addressedTo): array
    {
        $level = $enrollment->level;
        $sessions = $this->sessionsFor($enrollment);
        $issuedAt = now();

        return [
            'documentTypeLabel' => Student::DOCUMENT_TYPES[$enrollment->student->document_type] ?? 'documento',
            'programName' => $institution->academic_program_name ?: $level->course?->name,
            'programLevels' => Level::query()
                ->where('course_id', $level->course_id)
                ->inRouteOrder()
                ->get(['id', 'course_id', 'name', 'class_group', 'position'])
                ->map(fn (Level $courseLevel) => $courseLevel->class_group ?: $courseLevel->name)
                ->unique()
                ->values(),
            'modality' => $this->modalityLabel($sessions, $level->course?->program),
            'schedule' => $this->scheduleLabel($sessions),
            'weeklyHours' => rtrim(rtrim((string) ($enrollment->weekly_hours ?: $level->weekly_hours), '0'), '.'),
            'endDate' => $enrollment->actual_end_date ?? $enrollment->estimated_end_date,
            'issuedAtText' => $this->dateInWords($issuedAt),
            'addressedTo' => $addressedTo,
            'letterheadLines' => collect(preg_split('/\r\n|\r|\n/', (string) $institution->letterhead_text))->map(fn (string $line) => trim($line))->filter()->values(),
            'brandColor' => $institution->primary_color ?: InstitutionSetting::DEFAULT_PRIMARY_COLOR,
            'accentColor' => $institution->accent_color ?: InstitutionSetting::DEFAULT_ACCENT_COLOR,
        ];
    }

    /**
     * Clases del estudiante en ese nivel (sus reservas); si aún no tiene,
     * los horarios activos del nivel.
     *
     * @return Collection<int, array{modality: string, start_time: string, days: list<int>}>
     */
    private function sessionsFor(Enrollment $enrollment): Collection
    {
        $booked = ClassSession::query()
            ->whereHas('bookings', fn ($query) => $query->where('enrollment_id', $enrollment->id))
            ->get(['modality', 'start_time', 'date'])
            ->map(fn (ClassSession $session) => [
                'modality' => (string) $session->modality,
                'start_time' => (string) $session->start_time,
                'days' => [(int) $session->date->dayOfWeekIso],
            ]);

        if ($booked->isNotEmpty()) {
            return $booked;
        }

        return ClassSchedule::query()
            ->where('level_id', $enrollment->level_id)
            ->where('status', 'activo')
            ->get(['modality', 'start_time', 'days_of_week'])
            ->map(fn (ClassSchedule $schedule) => [
                'modality' => (string) $schedule->modality,
                'start_time' => (string) $schedule->start_time,
                'days' => array_map('intval', $schedule->days_of_week ?? []),
            ]);
    }

    /**
     * @param  Collection<int, array{modality: string, start_time: string, days: list<int>}>  $sessions
     */
    private function modalityLabel(Collection $sessions, ?string $program): string
    {
        $modalities = $sessions->pluck('modality')->filter()->unique();

        if ($modalities->isEmpty()) {
            return $program === 'online' ? 'Virtual' : 'Presencial';
        }

        return $modalities->count() > 1 ? 'Presencial y virtual' : Str::ucfirst($modalities->first());
    }

    /**
     * Diurna, nocturna (desde las 6 p. m.) o fin de semana.
     *
     * @param  Collection<int, array{modality: string, start_time: string, days: list<int>}>  $sessions
     */
    private function scheduleLabel(Collection $sessions): ?string
    {
        if ($sessions->isEmpty()) {
            return null;
        }

        $days = $sessions->pluck('days')->flatten()->unique();

        if ($days->isNotEmpty() && $days->every(fn (int $day) => $day >= 6)) {
            return $days->every(fn (int $day) => $day === 6) ? 'Sabatina' : 'Fin de semana';
        }

        $shifts = $sessions->map(fn (array $session) => (int) substr($session['start_time'], 0, 2) >= 18 ? 'Nocturna' : 'Diurna')->unique();

        return $shifts->count() > 1 ? 'Diurna y nocturna' : $shifts->first();
    }

    /**
     * "a los 27 días del mes de noviembre del año 2026".
     */
    private function dateInWords(Carbon $date): string
    {
        $month = $date->copy()->locale('es')->translatedFormat('F');
        $day = $date->day === 1 ? 'al primer día' : "a los {$date->day} días";

        return "{$day} del mes de {$month} del año {$date->year}";
    }
}
