<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\RegisterRequest;

class AuthController extends Controller
{
    /**
     * Registra um novo usuário com base no método de login (sistema ou Google).
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $user = User::createFromRequest($request->validated());

            // Login automático se for Google
            if ($user->metodo_login === 'google') {
                return $this->respondWithToken($user, 'Login com Google bem-sucedido.');
            }

            event(new Registered($user));

            return response()->json([
                'message' => 'Conta criada com sucesso! Por favor, verifique seu e-mail.'
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Erro de validação',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Erro ao registrar usuário: '.$e->getMessage());
            return response()->json([
                'message' => 'Erro interno, tente novamente mais tarde.'
            ], 500);
        }
    }

    /**
     * Lida com a autenticação do usuário (login com e-mail/senha ou Google ID).
     */
    public function login(Request $request): JsonResponse
    {
        $isGoogleLogin = $request->has('google_id');

        // Validação
        $request->validate(
            $isGoogleLogin
                ? ['email' => 'required|email', 'google_id' => 'required|string']
                : ['email' => 'required|email', 'senha' => 'required|string']
        );

        $user = $this->getUserForLogin($request, $isGoogleLogin);

        if (!$user) {
            return response()->json([
                'message' => $isGoogleLogin ? 'Credenciais do Google inválidas.' : 'Credenciais inválidas.'
            ], 401);
        }

        if (!$isGoogleLogin && !$this->verifyPasswordAndEmail($user, $request->senha)) {
            return response()->json([
                'message' => 'Credenciais inválidas ou e-mail não verificado.'
            ], 401);
        }

        return $this->respondWithToken($user);
    }

    /**
     * Marca o e-mail do usuário como verificado.
     */
    public function verifyEmail(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Usuário não autenticado.'], 401);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'E-mail já verificado.']);
        }

        $user->markEmailAsVerified();
        return response()->json(['message' => 'E-mail verificado com sucesso!']);
    }

    /**
     * Desloga o usuário atual.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user) {
            $user->tokens()->delete();
            return response()->json(['message' => 'Deslogado com sucesso.'], 200);
        }

        return response()->json(['message' => 'Usuário não autenticado.'], 401);
    }

    /**
     * Busca usuário com base no tipo de login.
     */
    private function getUserForLogin(Request $request, bool $isGoogleLogin): ?User
    {
        $query = User::where('email', $request->email);

        if ($isGoogleLogin) {
            $query->where('google_id', $request->google_id);
        }

        return $query->first();
    }

    /**
     * Verifica senha e e-mail verificado para login tradicional.
     */
    private function verifyPasswordAndEmail(User $user, string $senha): bool
    {
        return $user->hasVerifiedEmail() && Hash::check($senha, $user->password);
    }

    /**
     * Cria token e retorna resposta padrão para login.
     */
    private function respondWithToken(User $user, string $message = 'Login bem-sucedido.'): JsonResponse
    {
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'user'         => $user,
            'message'      => $message,
        ], 200);
    }
}
