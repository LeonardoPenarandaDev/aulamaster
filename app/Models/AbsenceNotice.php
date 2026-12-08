<?php

namespace App\Models;

use Database\Factories\AbsenceNoticeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aviso semanal de inasistencia enviado a un estudiante (parte 16.3 del
 * plan de mejoras).
 */
#[Fillable(['student_id', 'week_start', 'absences_count', 'recipients'])]
class AbsenceNotice extends Model
{
    /** @use HasFactory<AbsenceNoticeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'recipients' => 'array',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
