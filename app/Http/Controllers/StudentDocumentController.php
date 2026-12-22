<?php

namespace App\Http\Controllers;

use App\Actions\Documents\RenderStudentDocument;
use App\Actions\Notifications\NotifyStaff;
use App\Models\DocumentRequest;
use App\Models\Enrollment;
use App\Models\InstitutionSetting;
use App\Notifications\DocumentRequestedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "Documentos" del estudiante: el manual, sus contratos y las constancias y
 * certificados, que se descargan cuando el personal valida el pago (partes
 * 15.2 y 15.4 del plan de mejoras).
 */
class StudentDocumentController extends Controller
{
    public function index(Request $request): Response
    {
        $student = $request->user()->student;
        abort_unless($student, 403);

        $enrollments = $student->enrollments()
            ->where('status', '!=', 'cancelada')
            ->with('level.course:id,name')
            ->latest('start_date')
            ->get();

        return Inertia::render('StudentDocuments/Index', [
            'hasManual' => (bool) InstitutionSetting::current()->student_manual_path,
            'types' => DocumentRequest::TYPES,
            'statuses' => DocumentRequest::STATUSES,
            'enrollments' => $enrollments->map(fn (Enrollment $enrollment) => [
                'id' => $enrollment->id,
                'label' => trim("{$enrollment->level->course?->name} {$enrollment->level->name}"),
                'approved' => $enrollment->status === 'aprobada',
            ])->values(),
            'requests' => $student->documentRequests()
                ->with('enrollment.level:id,name')
                ->latest()
                ->get()
                ->map(fn (DocumentRequest $documentRequest) => [
                    'id' => $documentRequest->id,
                    'type' => $documentRequest->type,
                    'level' => $documentRequest->enrollment?->level?->name,
                    'status' => $documentRequest->status,
                    'notes' => $documentRequest->notes,
                    'requested_at' => $documentRequest->created_at->toDateString(),
                ]),
        ]);
    }

    public function store(Request $request, NotifyStaff $notifyStaff): RedirectResponse
    {
        $student = $request->user()->student;
        abort_unless($student, 403);

        $validated = $request->validate([
            'type' => ['required', Rule::in(array_keys(DocumentRequest::TYPES))],
            'enrollment_id' => ['required', Rule::exists('enrollments', 'id')->where('student_id', $student->id)->whereNot('status', 'cancelada')],
            'addressed_to' => ['nullable', 'string', 'max:255'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [], ['type' => 'documento', 'enrollment_id' => 'nivel', 'addressed_to' => 'dirigido a', 'receipt' => 'comprobante de pago']);

        $enrollment = Enrollment::findOrFail($validated['enrollment_id']);

        if ($validated['type'] === 'certificado' && $enrollment->status !== 'aprobada') {
            throw ValidationException::withMessages(['enrollment_id' => __('El certificado solo se puede pedir para un nivel aprobado.')]);
        }

        $alreadyRequested = $student->documentRequests()
            ->where('type', $validated['type'])
            ->where('enrollment_id', $enrollment->id)
            ->where('status', 'solicitado')
            ->exists();

        if ($alreadyRequested) {
            throw ValidationException::withMessages(['type' => __('Ya tienes una solicitud igual pendiente de validar.')]);
        }

        $documentRequest = $student->documentRequests()->create([
            'enrollment_id' => $enrollment->id,
            'type' => $validated['type'],
            'addressed_to' => $validated['type'] === 'constancia' ? ($validated['addressed_to'] ?? null) : null,
            'status' => 'solicitado',
            'receipt_path' => $request->file('receipt')?->store('document-requests/receipts', 'local'),
        ]);

        $notifyStaff->handle(['admin', 'cajero'], new DocumentRequestedNotification($documentRequest));

        return back()->with('success', __('Recibimos tu solicitud. Te avisaremos cuando validemos el pago y el documento esté listo.'));
    }

    public function download(DocumentRequest $documentRequest, RenderStudentDocument $renderDocument): HttpResponse
    {
        Gate::authorize('download', $documentRequest);
        abort_unless($documentRequest->enrollment, 404);

        return $renderDocument->download($documentRequest->type, $documentRequest->enrollment, $documentRequest->addressed_to);
    }

    public function receipt(DocumentRequest $documentRequest): StreamedResponse
    {
        Gate::authorize('viewReceipt', $documentRequest);
        abort_unless($documentRequest->receipt_path && Storage::disk('local')->exists($documentRequest->receipt_path), 404);

        return Storage::disk('local')->response($documentRequest->receipt_path, null, [], 'inline');
    }
}
