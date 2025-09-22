<?php

// O namespace deve ser o caminho até a pasta do arquivo.
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\URL;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Controlador responsável pela verificação de email para a API.
 * Retorna respostas JSON para feedback de sucesso ou erro.
 */
class VerifyEmail extends Controller
{
    /**
     * Verifica o email do usuário e retorna uma resposta JSON.
     * Este método é chamado quando o usuário clica no link de verificação.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function verify(Request $request): JsonResponse
    {
        // 1. Verifica se a URL é válida e não expirou.
        // O método hasValidSignature() verifica se o link assinado é autêntico.
        if (!URL::hasValidSignature($request)) {
            // Se a URL não for válida, lança uma exceção de autorização.
            throw new AuthorizationException('O link de verificação é inválido ou expirou.');
        }

        // 2. Encontra o usuário pelo ID.
        // O ID do usuário está incluído na URL do link assinado.
        $user = User::findOrFail($request->route('id'));

        // 3. Verifica se o email já foi verificado.
        if ($user->hasVerifiedEmail()) {
            // Se o email já estiver verificado, retorna uma resposta JSON de sucesso.
            return response()->json([
                'status' => 'success',
                'message' => 'Seu e-mail já foi verificado!',
            ]);
        }

        // 4. Marca o email do usuário como verificado.
        if ($user->markEmailAsVerified()) {
            // Dispara o evento 'Verified' após a verificação bem-sucedida.
            event(new Verified($user));
        }

        // 5. Retorna uma resposta JSON de sucesso.
        return response()->json([
            'status' => 'success',
            'message' => 'Seu e-mail foi verificado com sucesso!',
        ]);
    }
}
