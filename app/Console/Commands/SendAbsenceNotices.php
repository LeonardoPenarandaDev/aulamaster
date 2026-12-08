<?php

namespace App\Console\Commands;

use App\Actions\Attendance\SendWeeklyAbsenceNotices;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Corre cada lunes (routes/console.php) con las faltas de la semana
 * anterior (parte 16.3 del plan de mejoras).
 */
#[Signature('app:send-absence-notices {--week= : Cualquier fecha de la semana a revisar (por defecto, la semana anterior)}')]
#[Description('Envía los avisos semanales de inasistencia y crea las llamadas pendientes (parte 16.3 del plan de mejoras).')]
class SendAbsenceNotices extends Command
{
    public function handle(SendWeeklyAbsenceNotices $sendNotices): int
    {
        $week = $this->option('week') ? Carbon::parse($this->option('week')) : now()->subWeek();

        $result = $sendNotices->handle($week);

        $this->info("Avisos de inasistencia enviados: {$result['notices']}");
        $this->info("Llamadas pendientes creadas: {$result['call_tasks']}");

        return self::SUCCESS;
    }
}
