<?php

namespace App\Actions\Notifications;

use App\Models\Student;
use Illuminate\Notifications\Notification;

/**
 * Avisa a los titulares con acceso activo de un estudiante (parte 19 del
 * plan de mejoras).
 */
class NotifyAccountHolders
{
    public function handle(Student $student, Notification $notification): void
    {
        $student->accountHolders()
            ->where('is_active', true)
            ->get()
            ->each(fn ($holder) => $holder->notify($notification));
    }
}
