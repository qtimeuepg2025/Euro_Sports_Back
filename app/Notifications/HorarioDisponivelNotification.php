<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Models\Reserva;

class HorarioDisponivelNotification extends Notification implements ShouldQueue
{
    protected $reserva;

    public function __construct(Reserva $reserva)
    {
        $this->reserva = $reserva;
    }

    public function via($notifiable)
    {
        return ['mail']; // envia email
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Horário disponível na quadra')
            ->greeting("Olá {$notifiable->name}!")
            ->line("O horário {$this->reserva->slot} na quadra {$this->reserva->quadra->nome} está disponível.")
            ->action('Agendar agora', 'http://localhost:5173/agendamento')
            ->line('Aproveite antes que outra pessoa reserve!');
    }
}

