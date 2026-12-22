<?php

namespace App\Http\Controllers;

use App\Actions\Notifications\NotifyStudent;
use App\Models\DocumentRequest;
use App\Models\Payment;
use App\Notifications\DocumentRequestReviewedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Solicitudes de constancias y certificados para el personal (parte 15.4
 * del plan de mejoras): al validar el pago se registra como pagado y el
 * estudiante ya puede descargar el documento.
 */
class DocumentRequestController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', DocumentRequest::class);

        $status = $request->query('status', 'solicitado');

        return Inertia::render('DocumentRequests/Index', [
            'requests' => DocumentRequest::query()
                ->with(['student:id,code,name', 'enrollment.level:id,name', 'payment:id,final_amount', 'reviewedBy:id,name'])
                ->when(array_key_exists($status, DocumentRequest::STATUSES), fn ($query) => $query->where('status', $status))
                ->latest()
                ->paginate(20)
                ->withQueryString()
                ->through(fn (DocumentRequest $documentRequest) => [
                    'id' => $documentRequest->id,
                    'type' => $documentRequest->type,
                    'addressed_to' => $documentRequest->addressed_to,
                    'status' => $documentRequest->status,
                    'student' => $documentRequest->student->only(['id', 'code', 'name']),
                    'level' => $documentRequest->enrollment?->level?->name,
                    'has_receipt' => (bool) $documentRequest->receipt_path,
                    'amount' => $documentRequest->payment?->final_amount,
                    'notes' => $documentRequest->notes,
                    'reviewed_by' => $documentRequest->reviewedBy?->name,
                    'reviewed_at' => $documentRequest->reviewed_at?->toDateString(),
                    'requested_at' => $documentRequest->created_at->toDateString(),
                    'can_review' => $request->user()->can('review', $documentRequest),
                ]),
            'types' => DocumentRequest::TYPES,
            'statuses' => DocumentRequest::STATUSES,
            'filters' => ['status' => $status],
        ]);
    }

    /**
     * Valida el pago: se registra como pagado (si tiene valor) y el
     * documento queda listo para que el estudiante lo descargue.
     */
    public function approve(Request $request, DocumentRequest $documentRequest, NotifyStudent $notifyStudent): RedirectResponse
    {
        Gate::authorize('review', $documentRequest);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'payment_method' => ['nullable', 'string', 'max:255'],
            'receipt_reference' => ['nullable', 'string', 'max:255'],
        ], [], ['amount' => 'valor', 'payment_method' => 'método de pago', 'receipt_reference' => 'referencia']);

        DB::transaction(function () use ($request, $documentRequest, $validated) {
            $payment = null;

            if ((float) $validated['amount'] > 0) {
                $payment = Payment::create([
                    'student_id' => $documentRequest->student_id,
                    'enrollment_id' => $documentRequest->enrollment_id,
                    'type' => 'otro',
                    'concept' => $documentRequest->typeLabel(),
                    'base_amount' => $validated['amount'],
                    'discount_amount' => 0,
                    'final_amount' => $validated['amount'],
                    'paid_at' => now()->toDateString(),
                    'payment_method' => $validated['payment_method'] ?? null,
                    'receipt_reference' => $validated['receipt_reference'] ?? null,
                    'status' => 'pagado',
                    'registered_by_id' => $request->user()->id,
                ]);
            }

            $documentRequest->update([
                'status' => 'validado',
                'payment_id' => $payment?->id,
                'reviewed_by_id' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        });

        $notifyStudent->handle($documentRequest->student, new DocumentRequestReviewedNotification($documentRequest));

        return back()->with('success', "Pago validado. {$documentRequest->student->name} ya puede descargar su {$documentRequest->typeLabel()}.");
    }

    public function reject(Request $request, DocumentRequest $documentRequest, NotifyStudent $notifyStudent): RedirectResponse
    {
        Gate::authorize('review', $documentRequest);

        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:1000'],
        ], [], ['notes' => 'motivo']);

        $documentRequest->update([
            'status' => 'rechazado',
            'notes' => $validated['notes'],
            'reviewed_by_id' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $notifyStudent->handle($documentRequest->student, new DocumentRequestReviewedNotification($documentRequest));

        return back()->with('success', 'Solicitud rechazada. Le avisamos al estudiante.');
    }
}
