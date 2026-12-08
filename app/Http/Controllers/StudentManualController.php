<?php

namespace App\Http\Controllers;

use App\Models\InstitutionSetting;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Manual del estudiante en PDF (parte 15.2 del plan de mejoras). Lo ve
 * cualquier usuario que haya iniciado sesión.
 */
class StudentManualController extends Controller
{
    public function show(): StreamedResponse
    {
        $path = InstitutionSetting::current()->student_manual_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, 'manual-del-estudiante.pdf', [
            'Content-Type' => 'application/pdf',
        ], 'inline');
    }
}
