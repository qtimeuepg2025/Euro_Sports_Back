<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Verificação de Email</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 100%;
            padding: 20px;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            max-width: 600px;
            margin: 20px auto;
        }
        .header {
            text-align: center;
            padding-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }
        .content {
            padding: 20px 0;
            line-height: 1.6;
            color: #555;
        }
        .button {
            display: inline-block;
            padding: 12px 24px;
            background-color: #28a745;
            color: #ffffff;
            text-decoration: none;
            border-radius: 5px;
            text-align: center;
        }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 12px;
            color: #888;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Confirme a sua Conta</h2>
        </div>
        <div class="content">
            <p>Olá, {{ $user->nome ?? $user->email }},</p>
            <p>Obrigado por se registar! Para começar a usar a sua conta, por favor, verifique o seu endereço de e-mail clicando no botão abaixo:</p>
            <p style="text-align: center;">
                <a href="{{ $verificationUrl }}" class="button">Verificar Email</a>
            </p>
            <p>Se você não consegue clicar no botão, copie e cole o seguinte URL no seu navegador:</p>
            <p>{{ $verificationUrl }}</p>
            <p>Este link de verificação irá expirar em 60 minutos.</p>
            <p>Se você não criou uma conta, pode ignorar este e-mail.</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} Todos os direitos reservados.</p>
        </div>
    </div>
</body>
</html>
