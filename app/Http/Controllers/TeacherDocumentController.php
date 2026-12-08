<?php

namespace App\Http\Controllers;

use App\Models\Level;
use App\Models\TeacherDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Documentos académicos internos (parte 17.4 del plan de mejoras): los
 * teachers, el coordinador y el admin los suben y los consultan; los
 * estudiantes no tienen acceso. Cada quien borra los suyos; el admin y el
 * coordinador, cualquiera.
 */
class TeacherDocumentController extends Controller
{
    public function index(Request $request): Response
    {
        $levelId = $request->integer('level_id') ?: null;

        return Inertia::render('TeacherDocuments/Index', [
            'documents' => TeacherDocument::query()
                ->with(['uploadedBy:id,name', 'level:id,name'])
                ->when($levelId, fn ($query) => $query->where('level_id', $levelId))
                ->when($request->input('search'), fn ($query, $search) => $query->where('title', 'like', "%{$search}%"))
                ->latest()
                ->paginate(20)
                ->withQueryString()
                ->through(fn (TeacherDocument $document) => [
                    'id' => $document->id,
                    'title' => $document->title,
                    'description' => $document->description,
                    'level' => $document->level?->name,
                    'file_name' => $document->file_name,
                    'file_size' => $document->file_size,
                    'uploaded_by' => $document->uploadedBy?->name,
                    'created_at' => $document->created_at->toDateString(),
                    'can_delete' => $this->canDelete($request, $document),
                ]),
            'levels' => Level::query()->with('course:id,name')->inRouteOrder()->get(['id', 'name', 'course_id']),
            'extensions' => TeacherDocument::EXTENSIONS,
            'maxMb' => TeacherDocument::MAX_KB / 1024,
            'filters' => ['level_id' => $levelId, 'search' => $request->input('search', '')],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'level_id' => ['nullable', 'exists:levels,id'],
            'file' => ['required', 'file', 'mimes:'.implode(',', TeacherDocument::EXTENSIONS), 'max:'.TeacherDocument::MAX_KB],
        ], [
            'file.max' => 'El archivo pesa más de '.(TeacherDocument::MAX_KB / 1024).' MB. Comprímelo o compártelo por Google Drive.',
        ], ['title' => 'título', 'description' => 'descripción', 'level_id' => 'nivel', 'file' => 'archivo']);

        $file = $request->file('file');

        TeacherDocument::create([
            'uploaded_by_id' => $request->user()->id,
            'level_id' => $validated['level_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'file_path' => $file->store('teacher-documents', 'local'),
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
        ]);

        return back()->with('success', __('Documento subido.'));
    }

    public function download(TeacherDocument $teacherDocument): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($teacherDocument->file_path), 404);

        return Storage::disk('local')->download($teacherDocument->file_path, $teacherDocument->file_name);
    }

    public function destroy(Request $request, TeacherDocument $teacherDocument): RedirectResponse
    {
        abort_unless($this->canDelete($request, $teacherDocument), 403);

        Storage::disk('local')->delete($teacherDocument->file_path);
        $teacherDocument->delete();

        return back()->with('success', __('Documento eliminado.'));
    }

    private function canDelete(Request $request, TeacherDocument $document): bool
    {
        return $request->user()->hasRole(['admin', 'coordinador']) || $document->uploaded_by_id === $request->user()->id;
    }
}
