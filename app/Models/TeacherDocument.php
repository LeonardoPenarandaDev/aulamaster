<?php

namespace App\Models;

use Database\Factories\TeacherDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Documento académico interno (parte 17.4 del plan de mejoras): lo ven los
 * teachers y el área académica, nunca los estudiantes.
 */
#[Fillable(['uploaded_by_id', 'level_id', 'title', 'description', 'file_path', 'file_name', 'file_size', 'mime_type'])]
class TeacherDocument extends Model
{
    /** @use HasFactory<TeacherDocumentFactory> */
    use HasFactory;

    /**
     * Tamaño máximo del archivo, en kilobytes.
     */
    public const MAX_KB = 5120;

    /**
     * @var list<string>
     */
    public const EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }
}
