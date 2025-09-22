<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Horário Disponível</title>
</head>
<body>
    <p>Olá {{ $user->name }}!</p>
    <p>O horário {{ $reserva->slot }} na quadra {{ $reserva->quadra->nome }} está disponível.</p>
    <p><a href="{{ $url }}">Agendar agora</a></p>
    <p>Aproveite antes que outra pessoa reserve!</p>
</body>
</html>
