<?php

// O namespace deve ser o caminho até a pasta do arquivo.
namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * Mailable para o processo de verificação de email.
 *
 * Esta classe é responsável por criar o email de verificação,
 * gerando um link seguro e temporário que o usuário usará
 * para validar seu endereço de email.
 */
class VerifyMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * O usuário para o qual o email de verificação será enviado.
     *
     * @var \App\Models\User
     */
    public $user;

    /**
     * Cria uma nova instância da mensagem.
     *
     * @param \App\Models\User $user
     * @return void
     */
    public function __construct(User $user)
    {
        $this->user = $user;
    }

    /**
     * Obtém o envelope da mensagem.
     *
     * @return \Illuminate\Mail\Mailables\Envelope
     */
    public function envelope()
    {
        // Define o assunto do email.
        return new Envelope(
            subject: 'Verifique Seu Endereço de E-mail',
        );
    }

    /**
     * Obtém a definição do conteúdo da mensagem.
     *
     * @return \Illuminate\Mail\Mailables\Content
     */
    public function content()
    {
        // Gera uma URL assinada temporária que expira em 60 minutos.
        // O método 'signed' do middleware garante que a URL é segura e não pode ser adulterada.
        // A rota 'verification.verify' foi definida no arquivo routes/api.php.
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $this->user->getKey(), 'hash' => sha1($this->user->getEmailForVerification())]
        );

        return new Content(
            // Define o template Blade que será usado para o corpo do email.
            view: 'emails.verify',
            // Passa a URL gerada para a view.
            with: [
                'url' => $url,
            ],
        );
    }
}
