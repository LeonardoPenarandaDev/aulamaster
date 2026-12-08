<?php

namespace App\Policies;

use App\Models\DocumentRequest;
use App\Models\User;

/**
 * Constancias y certificados (parte 15.4 del plan de mejoras): el admin y
 * el cajero validan el pago; la secretaria consulta las solicitudes; el
 * estudiante solicita y descarga las suyas.
 */
class DocumentRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['admin', 'cajero', 'secretaria']);
    }

    public function review(User $user, DocumentRequest $documentRequest): bool
    {
        return $user->hasRole(['admin', 'cajero']) && $documentRequest->status === 'solicitado';
    }

    public function viewReceipt(User $user, DocumentRequest $documentRequest): bool
    {
        return $this->viewAny($user) || $documentRequest->student->user_id === $user->id;
    }

    /**
     * El personal puede descargar el documento en cualquier momento (para
     * revisarlo); el estudiante, solo cuando el pago está validado.
     */
    public function download(User $user, DocumentRequest $documentRequest): bool
    {
        if ($user->hasRole(['admin', 'cajero', 'secretaria'])) {
            return $documentRequest->status !== 'rechazado';
        }

        return $documentRequest->student->user_id === $user->id && $documentRequest->isReady();
    }
}
