<?php

namespace App\Models;

use Database\Factories\DocumentRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Solicitud de una constancia de estudio o de un certificado (parte 15.4 del
 * plan de mejoras). El documento se genera solo, pero el estudiante puede
 * descargarlo únicamente cuando el personal valida el pago.
 */
#[Fillable([
    'student_id',
    'enrollment_id',
    'type',
    'addressed_to',
    'status',
    'receipt_path',
    'payment_id',
    'notes',
    'reviewed_by_id',
    'reviewed_at',
])]
class DocumentRequest extends Model
{
    /** @use HasFactory<DocumentRequestFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const TYPES = [
        'constancia' => 'Constancia de estudio',
        'certificado' => 'Certificado de nivel aprobado',
    ];

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        'solicitado' => 'Pendiente de validar el pago',
        'validado' => 'Listo para descargar',
        'rechazado' => 'Rechazado',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_id');
    }

    public function isReady(): bool
    {
        return $this->status === 'validado';
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
