<?php

namespace App\Models;

use Database\Factories\StudentObservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Observación interna del personal administrativo sobre un estudiante
 * (parte 18.2 del plan de mejoras).
 */
#[Fillable(['student_id', 'user_id', 'area', 'body'])]
class StudentObservation extends Model
{
    /** @use HasFactory<StudentObservationFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const AREAS = [
        'cartera' => 'Cartera',
        'programacion' => 'Programación',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
