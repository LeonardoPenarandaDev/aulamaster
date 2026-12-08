<?php

namespace App\Notifications;

use App\Models\DocumentRequest;

/**
 * Aviso al estudiante: su constancia o certificado está listo para
 * descargar, o la solicitud fue rechazada (parte 15.4 del plan de mejoras).
 */
class DocumentRequestReviewedNotification extends BaseNotification
{
    public function __construct(protected DocumentRequest $documentRequest) {}

    public function title(): string
    {
        return $this->documentRequest->isReady()
            ? "Tu {$this->documentRequest->typeLabel()} está lista"
            : "Tu solicitud de {$this->documentRequest->typeLabel()} fue rechazada";
    }

    public function lines(): array
    {
        if ($this->documentRequest->isReady()) {
            return ['Validamos tu pago. Ya puedes descargar el documento desde "Documentos" en tu portal.'];
        }

        return array_values(array_filter([
            'No pudimos validar el pago de tu solicitud.',
            $this->documentRequest->notes ? "Motivo: {$this->documentRequest->notes}" : null,
        ]));
    }

    public function actionText(): ?string
    {
        return 'Ver mis documentos';
    }

    public function actionUrl(): ?string
    {
        return route('student-documents.index');
    }
}
