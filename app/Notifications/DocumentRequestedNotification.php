<?php

namespace App\Notifications;

use App\Models\DocumentRequest;

/**
 * Aviso al personal: un estudiante pidió una constancia o un certificado y
 * hay que validar el pago (parte 15.4 del plan de mejoras).
 */
class DocumentRequestedNotification extends BaseNotification
{
    public function __construct(protected DocumentRequest $documentRequest)
    {
        $this->documentRequest->loadMissing('student:id,name');
    }

    public function title(): string
    {
        return "Solicitud de {$this->documentRequest->typeLabel()}";
    }

    public function lines(): array
    {
        return [
            "{$this->documentRequest->student->name} solicitó una {$this->documentRequest->typeLabel()}. Valida el pago para que pueda descargarla.",
        ];
    }

    public function actionText(): ?string
    {
        return 'Ver solicitudes';
    }

    public function actionUrl(): ?string
    {
        return route('document-requests.index');
    }
}
