<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;

/**
 * Guarda el último inicio de sesión de cada usuario (parte 18.4 del plan de
 * mejoras). "Ver como el estudiante" no inicia sesión, así que no cuenta.
 */
class RecordLastLogin
{
    public function handle(Login $event): void
    {
        if ($event->user instanceof User) {
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
        }
    }
}
