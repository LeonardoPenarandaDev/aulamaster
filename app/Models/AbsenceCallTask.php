<?php

namespace App\Models;

use Database\Factories\AbsenceCallTaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * "Llamar estudiante código…" (parte 16.3 del plan de mejoras): se crea
 * cuando el estudiante sigue faltando después de dos avisos seguidos.
 */
#[Fillable(['student_id', 'notices_count', 'status', 'outcome', 'notes', 'completed_by_id', 'completed_at'])]
class AbsenceCallTask extends Model
{
    /** @use HasFactory<AbsenceCallTaskFactory> */
    use HasFactory;

    /**
     * Resultado de la llamada.
     *
     * @var array<string, string>
     */
    public const OUTCOMES = [
        'contactado' => 'Contactado: retoma las clases',
        'contactado_retiro' => 'Contactado: quiere retirarse',
        'no_contesta' => 'No contesta',
        'numero_errado' => 'Número errado',
        'otro' => 'Otro',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by_id');
    }
}
