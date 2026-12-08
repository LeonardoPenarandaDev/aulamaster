<?php

namespace App\Http\Controllers;

use App\Actions\Academic\GetStudentTopicHistory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Mis temas" (parte 17.2 del plan de mejoras): el estudiante ve qué temas
 * de su nivel ya vio, cuántas veces y cuáles le faltan.
 */
class StudentTopicController extends Controller
{
    public function index(Request $request, GetStudentTopicHistory $getTopicHistory): Response
    {
        $student = $request->user()->student;
        abort_unless($student, 403);

        $enrollment = $student->currentEnrollment();

        return Inertia::render('StudentTopics/Index', [
            'level' => $enrollment ? trim("{$enrollment->level->course?->name} {$enrollment->level->name}") : null,
            'topics' => $enrollment ? $getTopicHistory->topicsOfLevel($student, $enrollment->level) : [],
            'history' => $getTopicHistory->handle($student)['topics'],
        ]);
    }
}
