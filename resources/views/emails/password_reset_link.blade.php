<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Redefinição de Senha</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0;">

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f4f4f4;">
        <tr>
            <td align="center" style="padding: 20px;">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                    <tr>
                        <td style="padding: 40px;">

                            <!-- Título do E-mail -->
                            <h1 style="color: #333333; font-size: 24px; text-align: center; margin-bottom: 20px;">Redefinição de Senha</h1>

                            <!-- Corpo da Mensagem -->
                            <p style="color: #555555; font-size: 16px; line-height: 1.6; text-align: left;">
                                Olá,
                            </p>
                            <p style="color: #555555; font-size: 16px; line-height: 1.6; text-align: left;">
                                Recebemos uma solicitação para redefinir a senha da sua conta. Se você não solicitou esta alteração, por favor, ignore este e-mail.
                            </p>

                            <!-- Botão de Ação -->
                            <div style="text-align: center; margin: 30px 0;">
                                <a href="{{ $url }}" style="background-color: #007bff; color: #fff; padding: 12px 24px; border-radius: 5px; display: inline-block;">
                                    Redefinir Senha
                                </a>
                            </div>

                            <!-- Link de Ação (URL completa para dispositivos que não suportam botões) -->
                            <p>
                                Se o botão não funcionar, copie e cole o link abaixo:
                                <br>
                                <a href="{{ $url }}">{{ $url }}</a>
                            </p>

                            <!-- Rodapé da Mensagem -->
                            <p style="color: #555555; font-size: 16px; line-height: 1.6; text-align: left; margin-top: 30px;">
                                Este link de redefinição de senha é válido por 60 minutos. Para sua segurança, não compartilhe este e-mail nem o link com ninguém.
                            </p>

                            <p style="color: #555555; font-size: 16px; line-height: 1.6; text-align: left;">
                                Atenciosamente,
                                <br>
                                A Equipe EuroFutSociety
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

</body>
</html>
