<?php

namespace App\Models;

use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mensaje del administrador a estudiantes o docentes (parte 16.1 del plan
 * de mejoras). Les llega a su centro de notificaciones y, si se elige,
 * también por correo.
 */
#[Fillable(['title', 'body', 'audience', 'level_id', 'send_email', 'recipients_count', 'created_by_id'])]
class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const AUDIENCES = [
        'estudiantes' => 'Todos los estudiantes',
        'docentes' => 'Todos los teachers',
        'todos' => 'Estudiantes y teachers',
        'nivel' => 'Estudiantes de un nivel',
        'personas' => 'Personas específicas',
    ];

    protected function casts(): array
    {
        return [
            'send_email' => 'boolean',
        ];
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }
}
