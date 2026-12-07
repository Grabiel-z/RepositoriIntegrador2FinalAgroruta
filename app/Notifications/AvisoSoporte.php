<?php

namespace App\Notifications;

use App\Enums\RolUsuario;
use App\Models\User;
use App\Support\CorreosSinteticos;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AvisoSoporte extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(public int $solicitudId, public string $codigo, public string $texto) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        if ($notifiable instanceof User && CorreosSinteticos::esSintetico($notifiable->email)) {
            return ['database'];
        }

        return ['database', 'mail'];
    }

    /** @return array<string, string> */
    public function viaConnections(): array
    {
        return [
            'database' => 'sync',
            'mail' => config()->string('queue.default'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = $notifiable instanceof User
            ? route(match ($notifiable->rol) {
                RolUsuario::Agricultor => 'ayuda.solicitudes.show',
                RolUsuario::Asesor => 'soporte.casos.show',
                RolUsuario::Administrador => 'administracion.casos.show',
            }, $this->solicitudId)
            : url('/notificaciones');

        return (new MailMessage)
            ->subject('[AgroRuta] Actualización en solicitud '.$this->codigo)
            ->greeting($notifiable instanceof User ? 'Hola '.$notifiable->name.',' : 'Hola,')
            ->line($this->texto)
            ->line('Código de solicitud: '.$this->codigo)
            ->action('Ver solicitud', $url)
            ->line('Por privacidad, este correo no incluye mensajes privados ni documentos del expediente.');
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return ['solicitud_id' => $this->solicitudId, 'codigo' => $this->codigo, 'texto' => $this->texto];
    }
}
