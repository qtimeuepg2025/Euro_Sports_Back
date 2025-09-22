<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Reserva;
use App\Models\Pagamento;
use Illuminate\Support\Facades\Log;
use App\Services\MercadoPagoService;
use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Payment\PaymentClient;

class MercadoPagoController extends Controller
{
    /**
     * Cria a preferência de pagamento para o Mercado Pago.
     * Este método não foi alterado pois o problema está no webhook.
     */
    public function pagar(Request $request)
    {
        $reserva = Reserva::findOrFail($request->reserva_id);
        $mpService = new MercadoPagoService();


        $preference = $mpService->createPreference(
            $reserva->quadra->nome,
            $reserva->slot,
            $request->quantidade_pagamento,
            $reserva->id,
            $reserva->user->email,
        );

        Log::info("Criando preferência MP", ["reserva_id" => $reserva->id]);

        return response()->json([
            'preferenceId' => $preference->id,
            'init_point' => $preference->init_point
        ]);
    }

    /**
     * Recebe e processa notificações do Mercado Pago
     * Agora com tratamento de erro mais robusto para capturar
     * qualquer exceção e logar o erro detalhado.
     */
   public function webhook(Request $request)
    {
        try {
            $rawContent = file_get_contents('php://input');
            Log::info('Corpo bruto do webhook: ' . $rawContent);

            try {
                $payload = json_decode($rawContent, true);
            } catch (\Exception $e) {
                Log::error("Falha ao converter payload do Mercado Pago: " . $e->getMessage());
                return response()->json([], 200); // responde OK pro MP mesmo assim
            }

            if ($payload === null) {
                Log::warning("Payload convertido é nulo. Conteúdo: " . $rawContent);
                return response()->json([], 200);
            }

            // Log de segurança pra entender o formato
            Log::info("Payload convertido: " . json_encode($payload));

            // Só processa se for realmente do tipo esperado
            if (isset($payload['type']) && $payload['type'] === 'payment') {
                $this->processarReservaComPagamento($payload);
            }

            return response()->json([], 200);

        } catch (\Exception $e) {
            Log::error('Erro no processamento do webhook: ' . $e->getMessage());
            return response()->json([], 200);
        }
    }


    /**
     * Função auxiliar para processar reserva com base no payload do webhook
     */
    protected function processarReservaComPagamento(array $payload)
    {
        $pagamentoId = $payload['data']['id'];
        MercadoPagoConfig::setAccessToken(env("MP_ACCESS_TOKEN"));

        $client = new PaymentClient();
        $payment = $client->get($pagamentoId);

        if (!$payment) {
            Log::warning("Detalhes do pagamento não encontrados. ID: $pagamentoId");
            return;
        }

        $reservaId = $payment->external_reference;

        $reserva = Reserva::find($reservaId);
        if (!$reserva) {
            Log::warning("Reserva não encontrada para o ID: $reservaId");
            return;
        }

        $valorPago = $payment->transaction_amount ?? 0;
        $statusPagamento = $payment->status ?? 'pending';

        Log::info("Processando pagamento ID: $pagamentoId, Status: $statusPagamento, Reserva ID: $reservaId");

        if ($statusPagamento === 'approved') {
            // Cria o pagamento online
            $pagamento = Pagamento::create([
                'user_id' => $reserva->user_id,
                'valor' => $valorPago,
                'status' => 'pago',
                'metodo' => $payment->payment_type_id ?? 'online',
                'id_mp' => $pagamentoId,
            ]);

            if ($reserva->mensalidade_id) {
                // Busca todas as reservas da mensalidade, ordenadas pela data
                $reservasMensalidade = Reserva::where('mensalidade_id', $reserva->mensalidade_id)
                    ->orderBy('data', 'asc')
                    ->get();

                foreach ($reservasMensalidade as $index => $r) {
                    // Marca as duas primeiras reservas como confirmadas
                    if ($index < 2) {
                        $r->status = 'confirmada';
                        $r->expires_at = null;

                        // Apenas a primeira reserva recebe o pagamento online
                        if ($index === 0) {
                            $r->pagamento_id = $pagamento->id;
                            $r->pagamento_faltante = max(0, $r->pagamento_faltante - $valorPago);
                        }

                        $r->save();
                    }
                }

                Log::info("Mensalidade ID {$reserva->mensalidade_id}: primeiras duas reservas confirmadas, primeira reserva com pagamento online.");
            } else {
                // Caso seja reserva única
                $reserva->pagamento_id = $pagamento->id;
                $reserva->pagamento_faltante -= $valorPago;
                $reserva->status = 'confirmada';
                $reserva->expires_at = null;
                $reserva->save();

                Log::info("Pagamento aprovado e reserva confirmada. Reserva ID: " . $reserva->id);
            }
            } elseif ($statusPagamento === null || $statusPagamento === 'null' || in_array($statusPagamento, ['rejected', 'cancelled', 'expired'], true)) {
                $reserva->delete();
                Log::info("Reserva excluída. Status do pagamento: $statusPagamento, Reserva ID: " . $reserva->id);
            }
            else {
                Log::info("Pagamento ainda não aprovado. Status: $statusPagamento, Reserva ID: " . $reserva->id);
            }
    }


    public function getPayment($id)
    {
        try {
            $mpService = new MercadoPagoService();
            $payment = $mpService->getPaymentDetails($id);

            if (!$payment) {
                return response()->json([
                    "success" => false,
                    "message" => "Pagamento não encontrado"
                ], 404);
            }

            return response()->json([
                "success" => true,
                "payment" => $payment
            ]);
        } catch (\Exception $e) {
            Log::error("Erro ao buscar pagamento $id: " . $e->getMessage());
            return response()->json([
                "success" => false,
                "message" => "Erro interno ao buscar pagamento"
            ], 500);
        }
    }

}
