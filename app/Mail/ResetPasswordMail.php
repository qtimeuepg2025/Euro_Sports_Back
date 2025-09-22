<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ResetPasswordMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $url; // A URL completa que o usuário vai clicar

    /**
     * Cria uma nova instância da mensagem.
     *
     * @param string $token
     * @param string $email
     */
    public function __construct($token, $email)
    {
        // Monta a URL completa para redefinir a senha
        $this->url = config('app.frontend_url') . '/redefinir-senha/' . $token . '?email=' . urlencode($email);
    }

    /**
     * Constrói a mensagem.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('Recuperação de Senha')
                    ->view('emails.password_reset_link')
                    ->with(['url' => $this->url]);
    }
}

