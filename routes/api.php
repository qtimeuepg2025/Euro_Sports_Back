<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Auth\Events\Verified;

use App\Models\User;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ResetPasswordController;
use App\Http\Controllers\QuadraController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\MensalidadeController;
use App\Http\Controllers\PagamentoController;
use App\Http\Controllers\ListaEsperaController;
use App\Http\Controllers\AgendaBloqueioController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MercadoPagoController;

/*
|--------------------------------------------------------------------------
| Testes e Rotas Públicas Gerais
|--------------------------------------------------------------------------
*/
// Rota de teste da API
Route::get('/teste', fn () => 'API carregada');

// Rota para testar a conexão com o banco de dados
Route::get('/test-db', function () {
    try {
        DB::connection()->getPdo();
        return 'Conectado ao banco de dados!';
    } catch (\Exception $e) {
        return 'Erro ao conectar: ' . $e->getMessage();
    }
});

/*
|--------------------------------------------------------------------------
| Rotas de Autenticação
|--------------------------------------------------------------------------
*/
// Registro, Login e Logout
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Recuperação de Senha
Route::post('/forgot-password', [ResetPasswordController::class, 'forgotPassword']);
Route::post('/reset-password', [ResetPasswordController::class, 'resetPassword']);

// Verificação de E-mail
Route::get('/email/verify/{id}/{hash}', function ($id, $hash, Request $request) {
    $user = User::findOrFail($id);

    // Usa hash_equals para uma comparação segura de strings
    if (! hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
        return response()->json(['message' => 'Link de verificação inválido.'], 400);
    }

    if (! $user->hasVerifiedEmail()) {
        $user->markEmailAsVerified();
        event(new Verified($user));
    }

    // Redireciona para a URL do frontend
    return redirect('http://localhost:5173/email-verificado');
})->middleware(['signed'])->name('verification.verify');

/*
|--------------------------------------------------------------------------
| Rotas Públicas de Reserva
|--------------------------------------------------------------------------
| Essas rotas podem ser acessadas por qualquer pessoa, mesmo sem login.
*/
Route::get('/reservas/indisponiveis', [ReservaController::class, 'getIndisponiveisPorData']);
Route::get('/reservas/por-horario', [ReservaController::class, 'getReservaPorHorario']);
Route::get('/reservas/por-data', [ReservaController::class, 'getReservaPorData']);
Route::get('/agenda-bloqueios/bloqueados-por-data', [AgendaBloqueioController::class, 'getBloqueadosPorData']);

/*
|--------------------------------------------------------------------------
| Webhooks
|--------------------------------------------------------------------------
| Webhooks precisam ser acessíveis publicamente para serviços externos.
*/
Route::post('/mercado-pago/webhook', [MercadoPagoController::class, 'webhook']);
Route::get('mercado-pago/{id}/getPayment', [MercadoPagoController::class, 'getPayment']);

/*
|--------------------------------------------------------------------------
| Rotas Autenticadas (Requerem Token Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    // Rotas do Perfil do Usuário Logado
    Route::get('/user', fn (Request $request) => $request->user());
    Route::get('/user/bookings', [ProfileController::class, 'getUserBookings']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/email/verification-notification', function (Request $request) {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email já verificado.'], 400);
        }

        $request->user()->sendEmailVerificationNotification();
        return response()->json(['message' => 'Link de verificação reenviado!']);
    })->middleware('throttle:6,1')->name('verification.send');

    // CRUDs Principais
    Route::resource('quadras', QuadraController::class);
    Route::resource('reservas', ReservaController::class);
    Route::resource('mensalidades', MensalidadeController::class);
    Route::resource('pagamentos', PagamentoController::class);
    Route::resource('agenda-bloqueios', AgendaBloqueioController::class);

    // Ações de Reserva
    Route::post('/reservas/{id}/cancelar', [ReservaController::class, 'cancelarReserva']);
    Route::post('/reservas/{id}/confirmar-pagamento-restante', [ReservaController::class, 'confirmarPagamentoRestante']);
    Route::post('/reservas/agendar-admin', [ReservaController::class, 'agendarHorarioAdmin']);

    // Ações de Agendamento/Bloqueio
    Route::post('/agenda-bloqueios/desbloquear', [AgendaBloqueioController::class, 'desbloquear']);

    // Mensalidades
    Route::post('/mensalidades/check-disponibilidade', [MensalidadeController::class, 'checkAvailabilityForMensalidade']);

    // Lista de Espera
    Route::prefix('lista-espera')->group(function () {
        Route::get('/', [ListaEsperaController::class, 'index']);
        Route::post('/', [ListaEsperaController::class, 'store']);
        Route::delete('/{id}', [ListaEsperaController::class, 'destroy']);
    });

    // Mercado Pago
    Route::post('/mercado-pago/pagar', [MercadoPagoController::class, 'pagar']);

    /*
    |--------------------------------------------------------------------------
    | Rotas de Administração (Requerem Permissão de Admin)
    |--------------------------------------------------------------------------
    | Adicione um middleware 'admin' para proteger estas rotas
    */
    Route::prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'getDashboardData']);
        Route::get('/report/receitaMensal', [AdminController::class, 'getMonthlyRevenue']);
        Route::get('/report/ocupacaoQuadras', [AdminController::class, 'getMonthlyOccupancy']);
        Route::get('/report/generate', [AdminController::class, 'generateReport']);
        Route::get('/config', [AdminController::class, 'showConfig']);
        Route::post('/config', [AdminController::class, 'updateConfig']);
    });
});
