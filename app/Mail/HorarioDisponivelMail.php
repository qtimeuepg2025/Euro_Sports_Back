<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\Reserva;

class HorarioDisponivelMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $reserva;
    public $user;

    /**
     * Construtor
     */
    public function __construct($user, Reserva $reserva)
    {
        $this->user = $user;
        $this->reserva = $reserva;
    }

    /**
     * Constrói a mensagem
     */
    public function build()
    {
        return $this->subject('Horário disponível na quadra')
                    ->view('emails.horario_disponivel') // crie esta view
                    ->with([
                        'user' => $this->user,
                        'reserva' => $this->reserva,
                        'url' => config('app.frontend_url') . '/agendamento',
                    ]);
    }
}
