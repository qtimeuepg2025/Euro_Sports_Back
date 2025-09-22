<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\ResetPasswordMail;
use App\Http\Requests\ResetPasswordRequest;

class ResetPasswordController extends Controller
{
    /**
     * Envia um link de recuperação de senha por e-mail.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function forgotPassword(Request $request)
    {
        // Validação do e-mail
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        // Mensagem genérica de segurança
        $message = [
            'message' => 'Se o e-mail estiver cadastrado, um link de recuperação será enviado.'
        ];

        // Retorna mensagem genérica se usuário não existe ou login via Google
        if (!$user || $user->metodo_login === 'google' || !$user->email_verified_at) {
            return response()->json($message, 200);
        }

        // Gera token seguro
        $token = hash_hmac('sha256', Str::uuid(), config('app.key'));
        $user->update(['reset_token' => $token]);

        // Envia e-mail de recuperação de forma assíncrona
        try {
            Mail::to($user->email)->queue(new ResetPasswordMail($token, $user->email));
            Log::info("E-mail de recuperação enviado para {$user->email}");
        } catch (\Exception $e) {
            Log::error("Erro ao enviar e-mail de recuperação para {$user->email}: {$e->getMessage()}");
        }

        return response()->json($message, 200);
    }

    /**
     * Redefine a senha do usuário usando o token de recuperação.
     *
     * @param  \App\Http\Requests\ResetPasswordRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function resetPassword(ResetPasswordRequest $request)
    {
        // Busca usuário pelo token
        $user = User::where('reset_token', $request->token)->first();

        if (!$user) {
            return response()->json(['message' => 'O token ou e-mail é inválido.'], 404);
        }

        // Atualiza senha e remove token
        $user->update([
            'password' => Hash::make($request->password),
            'reset_token' => null,
        ]);

        Log::info("Senha redefinida para usuário {$user->email}");

        return response()->json(['message' => 'Senha redefinida com sucesso!'], 200);
    }
}
