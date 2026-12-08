<?php

namespace App\Models;

use Database\Factories\ClassPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Planeación de una clase hecha por el teacher (parte 17.4 del plan de
 * mejoras).
 */
#[Fillable(['teacher_id', 'level_id', 'level_topic_id', 'date', 'title', 'objectives', 'activities', 'resources', 'notes'])]
class ClassPlan extends Model
{
    /** @use HasFactory<ClassPlanFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(LevelTopic::class, 'level_topic_id');
    }
}
