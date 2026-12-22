<?php

namespace App\Http\Controllers;

use App\Actions\Scheduling\GetDailyProgramming;
use App\Models\ClassSession;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Programación del día en el formato de la institución: por aula
 * (presencial y virtual; mañana, tarde y noche) y por teacher y hora.
 * Admin y coordinador.
 */
class ProgrammingController extends Controller
{
    public function index(Request $request, GetDailyProgramming $getProgramming): Response
    {
        Gate::authorize('create', ClassSession::class);

        $validated = $request->validate(['date' => ['nullable', 'date']]);
        $date = Carbon::parse($validated['date'] ?? today())->startOfDay();

        return Inertia::render('Programming/Index', [
            'date' => $date->toDateString(),
            'dateLabel' => $date->locale('es')->translatedFormat('l j \d\e F \d\e Y'),
            'skills' => ClassSession::SKILLS,
            ...$getProgramming->handle($date),
        ]);
    }
}
