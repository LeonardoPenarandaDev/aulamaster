<?php

namespace App\Notifications;

use App\Models\Announcement;

/**
 * Mensaje del administrador (parte 16.1 del plan de mejoras). Siempre queda
 * en el centro de notificaciones; por correo, solo si así se eligió.
 */
class AnnouncementNotification extends BaseNotification
{
    public function __construct(protected Announcement $announcement) {}

    public function title(): string
    {
        return $this->announcement->title;
    }

    public function lines(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', trim($this->announcement->body)) ?: [])));
    }

    /**
     * @return array<int, string>
     */
    public function via(mixed $notifiable): array
    {
        return $this->announcement->send_email ? ['database', 'mail'] : ['database'];
    }
}
