<?php

namespace App\Console\Commands;

use App\Actions\Scheduling\SuggestLevelCodes;
use App\Models\Level;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Asigna a los niveles los códigos del «ARCHIVO UNIFICADO PARA
 * PROGRAMACIÓN» (parte 21 del plan de mejoras). Muestra primero lo que va a
 * cambiar y solo guarda si se confirma (o con --force).
 */
#[Signature('levels:assign-codes {--force : Guardar sin preguntar}')]
#[Description('Asigna a cada nivel el código de la programación (E1, E1B, E1V, I2, A…).')]
class AssignLevelCodes extends Command
{
    private const STATUS_LABELS = [
        'asignar' => 'Se asigna',
        'sin_cambio' => 'Ya lo tiene',
        'repetido' => 'Repetido: revisar a mano',
        'sin_codigo' => 'Sin código: revisar a mano',
    ];

    public function handle(SuggestLevelCodes $suggestCodes): int
    {
        $proposals = $suggestCodes->handle();

        if ($proposals->isEmpty()) {
            $this->info('No hay niveles.');

            return self::SUCCESS;
        }

        $this->table(
            ['Curso', 'Nivel', 'Código actual', 'Código nuevo', 'Estado', 'En la programación'],
            $proposals->map(fn (array $proposal) => [
                $proposal['course'] ?? '—',
                $proposal['level'],
                $proposal['current'] ?? '—',
                $proposal['suggested'] ?? '—',
                self::STATUS_LABELS[$proposal['status']],
                $proposal['suggested'] === null ? '—' : ($proposal['in_programming'] ? 'Sí' : 'No'),
            ])->all(),
        );

        $toAssign = $proposals->where('status', 'asignar');

        if ($toAssign->isEmpty()) {
            $this->info('No hay códigos para cambiar.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("¿Guardar {$toAssign->count()} código(s) nuevo(s)?")) {
            $this->warn('No se guardó nada.');

            return self::SUCCESS;
        }

        // En dos pasos, para que dos niveles puedan intercambiar códigos sin chocar con el índice único.
        DB::transaction(function () use ($toAssign) {
            foreach ($toAssign as $proposal) {
                Level::query()->whereKey($proposal['level_id'])->update(['code' => "TMP-{$proposal['level_id']}"]);
            }

            foreach ($toAssign as $proposal) {
                Level::query()->whereKey($proposal['level_id'])->update(['code' => $proposal['suggested']]);
            }
        });

        $this->info("Se asignaron {$toAssign->count()} código(s).");

        $pending = $proposals->whereIn('status', ['repetido', 'sin_codigo'])->count();
        if ($pending > 0) {
            $this->warn("{$pending} nivel(es) quedan por revisar a mano en Académico → Niveles.");
        }

        return self::SUCCESS;
    }
}
