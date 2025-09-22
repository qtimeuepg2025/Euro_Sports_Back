<?php

namespace App\Services;

use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exceptions\MPApiException;
use Exception;
use Illuminate\Support\Facades\Log;

class MercadoPagoService
{
    protected $preferenceClient;
    protected $paymentClient;

    public function __construct()
    {
        // Define o token de acesso para o ambiente de teste
        MercadoPagoConfig::setAccessToken(env('MP_ACCESS_TOKEN'));

        // Cria os clientes para diferentes operações
        $this->preferenceClient = new PreferenceClient();
        $this->paymentClient = new PaymentClient();
    }

    public function createPreference($quadra, $horario, $valor, $agendamentoId, $emailCliente)
    {
        $items = [
            [
                "title" => "Agendamento: $quadra, Horário: $horario",
                "quantity" => 1,
                "unit_price" => (float) 0.01, // Valor para testes
                "description" => "Reserva de quadra no EuroSociety"
            ]
        ];

        $request = [
            "items" => $items,
            "payer" => ["email" => $emailCliente],
            "external_reference" => (string) $agendamentoId,
            "notification_url" => "https://eurosociety-back-production-c350.up.railway.app/api/mercado-pago/webhook",
            "back_urls" => [
                "success" => "https://euro-society-front.vercel.app/resultado-pagamento",
                "failure" => "https://euro-society-front.vercel.app/resultado-pagamento",
                "pending" => "https://euro-society-front.vercel.app/resultado-pagamento",
            ],
            "auto_return" => "approved",
        ];

        try {
            return $this->preferenceClient->create($request);
        } catch (MPApiException $e) {
            Log::error("Erro na API do Mercado Pago ao criar preferência: " . json_encode($e->getApiResponse()));
            throw new Exception("Falha ao criar preferência de pagamento.");
        }
    }


    /**
     * Busca os detalhes de um pagamento pelo ID.
     * @param string $paymentId
     * @return array|null Retorna os detalhes do pagamento como um array ou null em caso de falha.
     */
    public function getPaymentDetails(string $paymentId): ?array
    {
        try {
            $payment = $this->paymentClient->get($paymentId);

            // Converte o objeto retornado diretamente em array
            return json_decode(json_encode($payment), true);
        } catch (MPApiException $e) {
            Log::error("Erro da API do Mercado Pago: " . json_encode($e->getApiResponse()));
            return null;
        } catch (Exception $e) {
            Log::error("Erro inesperado ao buscar detalhes de pagamento: " . $e->getMessage());
            return null;
        }
    }

}
