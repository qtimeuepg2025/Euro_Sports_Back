<?php

namespace App\Http\Controllers;

use App\Models\Reserva;
use App\Models\User;
use App\Models\Quadra;
use App\Models\Pagamento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\MercadoPagoService;
use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Payment\PaymentRefundClient;
use Illuminate\Support\Facades\Log;
use App\Models\ListaEspera; // Modelo da fila de espera
use App\Mail\HorarioDisponivelMail;
use Illuminate\Support\Facades\Mail;

class ReservaController extends Controller
{
    /**
     * Exibe a lista de todas as reservas.
     * Pode ser otimizado com paginação em grandes bases de dados.
     */
    public function index()
    {
        // Obtém todas as reservas e retorna a view com os dados
        $reservas = Reserva::all();
        return view('reservas.index', compact('reservas'));
    }

    /**
     * Mostra o formulário para criar uma nova reserva.
     */
    public function create()
    {
        // Obtém dados necessários para preencher o formulário de criação
        $users = User::all();
        $quadras = Quadra::all();
        return view('reservas.create', compact('users', 'quadras'));
    }

    /**
     * Armazena uma nova reserva no banco de dados, com validação e verificação de conflito.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'user_id' => 'required|exists:users,id',
            'quadra_id' => 'required|exists:quadras,id',
            'data' => 'required|date',
            'slot' => 'required|string|max:5',
            'valor' => 'required|numeric|min:0',
            'tipo_reserva' => 'required|in:unica,mensal',
        ]);

        DB::beginTransaction();
        if($validatedData['tipo_reserva'] === 'unica') {
            try {
            $exists = Reserva::where('quadra_id', $validatedData['quadra_id'])
                ->where('data', $validatedData['data'])
                ->where('slot', $validatedData['slot'])
                ->whereIn('status', ['pendente', 'confirmada'])
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                DB::rollBack();
                return response()->json(['error' => 'Horário já reservado'], 409);
            }

            $reserva = Reserva::create([
                'user_id' => $validatedData['user_id'],
                'quadra_id' => $validatedData['quadra_id'],
                'data' => $validatedData['data'],
                'slot' => $validatedData['slot'],
                'status' => 'pendente',
                'pagamento_faltante' => $validatedData['valor'],
                'tipo_reserva' => $validatedData['tipo_reserva'],
                'expires_at' => now()->addMinutes(5), // <--- expira em 5 minutos (mudar para 30 depois)
            ]);

            DB::commit();
            return response()->json($reserva, 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    } else {
        try {
            $dataInicial = \Carbon\Carbon::parse($validatedData['data']);
            $reservasCriadas = [];

            // 1. Cria a mensalidade primeiro
            $mensalidade = \App\Models\Mensalidade::create([
                'user_id' => $validatedData['user_id'],
                'quadra_id' => $validatedData['quadra_id'],
                'data_inicio' => $dataInicial,
                'slot' => $validatedData['slot'],
                'status' => 'ativo',
                'valor_total' => $validatedData['valor'] * 4,
            ]);

            // 2. Cria as 4 reservas semanais vinculadas à mensalidade
            for ($i = 0; $i < 4; $i++) {
                $data = $dataInicial->copy()->addWeeks($i)->format('Y-m-d');

                if ($i === 0) {
                    $pagamentoFaltante = $validatedData['valor'];
                    $expiresAt = now()->addMinutes(30);
                } elseif ($i === 1) {
                    $pagamentoFaltante = $validatedData['valor'] * 3;
                    $expiresAt = now()->addMinutes(30);
                } elseif ($i === 2 || $i === 3) {
                    $pagamentoFaltante = 0; // saldo admin
                    $segundaReservaData = $dataInicial->copy()->addWeeks(1);
                    $expiresAt = $segundaReservaData->addHours(24);
                }

                $reserva = Reserva::create([
                    'user_id' => $validatedData['user_id'],
                    'quadra_id' => $validatedData['quadra_id'],
                    'data' => $data,
                    'slot' => $validatedData['slot'],
                    'status' => 'pendente',
                    'pagamento_faltante' => $pagamentoFaltante,
                    'tipo_reserva' => 'mensal',
                    'mensalidade_id' => $mensalidade->id,
                    'expires_at' => $expiresAt,
                ]);
            }


            DB::commit();
            return response()->json($reservasCriadas, 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}

    public function cancelarReserva(Request $request, $id)
    {
        $reserva = Reserva::find($id);
        if (!$reserva) {
            return response()->json(['error' => 'Reserva não encontrada'], 404);
        }

        $reembolso = filter_var($request->query('reembolso', false), FILTER_VALIDATE_BOOLEAN);

        // Cancela a reserva
        $reserva->update(['status' => 'cancelada']);

        if ($reembolso) {
            $resultado = $this->processarReembolso($reserva);

            if (!$resultado['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Reserva cancelada, mas falha ao processar reembolso: ' . $resultado['message']
                ], 500);
            } else {
                // pega o pagamento vinculado à reserva
                $pagamento = $reserva->pagamento;

                if ($pagamento) {
                    $pagamento->status = 'reembolsado';
                    $pagamento->save();
                }
            }
        }

        // Verifica fila de espera para este horário
        $lista = ListaEspera::where('quadra_id', $reserva->quadra_id)
            ->where('data', $reserva->data)
            ->where('slot', $reserva->slot)
            ->where('status', 'aguardando')
            ->orderBy('created_at', 'asc')
            ->get();

        if ($lista->isNotEmpty()) {
            foreach ($lista as $item) {
                $user = $item->user;
                if ($user) {
                    // Envia e-mail de forma assíncrona via fila
                    Mail::to($user->email)->queue(new HorarioDisponivelMail($user, $reserva));
                }

                // Marca como notificado
                $item->update(['status' => 'notificado']);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Reserva cancelada com sucesso!',
            'reserva' => $reserva,
        ], 200);
    }

    protected function processarReembolso(Reserva $reserva)
    {
        if (!$reserva->pagamento) {
            return ['success' => false, 'message' => 'Reserva não possui pagamento.'];
        }

        $pagamento = $reserva->pagamento;
        $paymentId = $pagamento->id_mp;

        if (!$paymentId) {
            return ['success' => false, 'message' => 'Pagamento sem referência do Mercado Pago.'];
        }

        try {
            MercadoPagoConfig::setAccessToken(env("MP_ACCESS_TOKEN"));

            $refundClient = new PaymentRefundClient();

            // Reembolso total
            $refund = $refundClient->refundTotal($paymentId);

            // Atualiza o status do pagamento no banco
            $pagamento->update(['status' => 'reembolsado']);

            return ['success' => true, 'refund' => $refund];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }


    public function agendarHorarioAdmin(Request $request)
    {
        $validatedData = $request->validate([
            'quadra_id' => 'required|exists:quadras,id',
            'data' => 'required|date',
            'slot' => 'required|string|max:5',
            'nome_cliente' => 'required|string|max:255',
            'valor_pago' => 'required|numeric|min:0',
            'valor_total' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            // Verifica se já existe reserva no mesmo horário
            $existe = Reserva::where('quadra_id', $validatedData['quadra_id'])
                ->where('data', $validatedData['data'])
                ->where('slot', $validatedData['slot'])
                ->whereIn('status', ['pendente', 'confirmada'])
                ->lockForUpdate()
                ->exists();

            if ($existe) {
                DB::rollBack();
                return response()->json(['error' => 'Horário já reservado'], 409);
            }

            // Calcula o pagamento faltante
            $pagamento_faltante = max(0, $validatedData['valor_total'] - $validatedData['valor_pago']);

            // Cria a reserva
            $reserva = Reserva::create([
                'user_id' => null, // Admin está registrando, então não há user_id
                'cliente_nome' => $validatedData['nome_cliente'],
                'quadra_id' => $validatedData['quadra_id'],
                'data' => $validatedData['data'],
                'slot' => $validatedData['slot'],
                'status' => 'confirmada', // Admin confirma direto
                'pagamento_faltante' => $pagamento_faltante,
                'tipo_reserva' => 'unica',
            ]);

            DB::commit();
            return response()->json($reserva, 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getReservaPorHorario(Request $request)
    {
        $request->validate([
            'quadra_id' => 'required|exists:quadras,id',
            'data' => 'required|date',
            'slot' => 'required|string',
        ]);

        $reserva = Reserva::where('quadra_id', $request->quadra_id)
            ->where('data', $request->data)
            ->where('slot', $request->slot)
            ->whereIn('status', ['pendente', 'confirmada'])
            ->first();

        if (!$reserva) {
            return response()->json(['error' => 'Reserva não encontrada'], 404);
        }

        return response()->json($reserva);
    }

    public function getReservaPorData(Request $request)
    {
        $request->validate([
            'data' => 'required|date',
        ]);

        $data = $request->input('data');

        $reservas = Reserva::with(['quadra', 'user'])
            ->where('data', $data)
            ->whereIn('status', ['finalizada', 'confirmada'])
            ->get();

        return response()->json($reservas);
    }


    public function confirmarPagamentoRestante($id)
    {
        $reserva = Reserva::find($id);

        if (!$reserva) {
            return response()->json(['error' => 'Reserva não encontrada'], 404);
        }

        if ($reserva->status !== 'confirmada') {
            return response()->json(['error' => 'Apenas reservas confirmadas podem ser finalizadas no balcão'], 400);
        }

        $pagamento = Pagamento::find($reserva->pagamento_id);

        // Se não existir pagamento, cria um novo
        if (!$pagamento) {
            $pagamento = Pagamento::create([
                'user_id' => null,
                'valor' => $reserva->pagamento_faltante,
                'status' => 'pago',
                'metodo' => 'balcao',
                'id_mp' => null,
            ]);

            $reserva->pagamento_id = $pagamento->id;
        } else {
            // Atualiza o pagamento existente
            $pagamento->valor += $reserva->pagamento_faltante;
            $pagamento->status = 'pago';
            $pagamento->save();
        }

        // Finaliza a reserva atual
        $reserva->pagamento_faltante = 0;
        $reserva->status = 'finalizada';
        $reserva->save();

        // Se a reserva faz parte de uma mensalidade, ativa todas as reservas restantes
        if ($reserva->mensalidade_id) {
            $outrasReservas = Reserva::where('mensalidade_id', $reserva->mensalidade_id)
                ->where('id', '!=', $reserva->id)
                ->get();

            foreach ($outrasReservas as $r) {
                if ($r->status !== 'finalizada') {
                    $r->status = 'confirmada';
                    $r->status = null;
                    $r->save();
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Pagamento restante confirmado e reservas da mensalidade ativadas!',
            'reserva' => $reserva,
        ], 200);
    }


    /**
     * Exibe os detalhes de uma reserva específica.
     */
    public function show(Reserva $reserva)
    {
        // Retorna a view de detalhes da reserva
        return view('reservas.show', compact('reserva'));
    }

    /**
     * Mostra o formulário para editar uma reserva existente.
     */
    public function edit(Reserva $reserva)
    {
        // Retorna a view de edição da reserva com os dados necessários
        $users = User::all();
        $quadras = Quadra::all();
        return view('reservas.edit', compact('reserva', 'users', 'quadras'));
    }

    /**
     * Atualiza uma reserva existente no banco de dados, com validação e verificação de conflito.
     */
    public function update(Request $request, Reserva $reserva)
    {
        // 1. Validação dos dados da requisição
        $validatedData = $request->validate([
            'user_id' => 'required|exists:users,id',
            'quadra_id' => 'required|exists:quadras,id',
            'tipo_reserva' => 'required|in:unica,mensal',
            'data' => 'required|date',
            'slot' => 'required|string|max:5',
            'status' => 'required|in:pendente,confirmada,cancelada',
        ]);

        // 2. Verificação de conflito para o UPDATE: Checa se há outra reserva
        // com o mesmo horário, data e quadra, mas que NÃO seja a própria reserva que estamos editando.
        $conflito = Reserva::where('quadra_id', $validatedData['quadra_id'])
            ->where('data', $validatedData['data'])
            ->where('slot', $validatedData['slot'])
            ->where('id', '!=', $reserva->id) // Exclui a reserva atual da checagem
            ->first();

        // Se um conflito for encontrado, redireciona de volta com uma mensagem de erro.
        if ($conflito) {
            return back()->with('error', 'O slot de horário selecionado já está reservado por outra pessoa. Por favor, escolha outro horário.');
        }

        // 3. Se não houver conflitos, atualiza a reserva com os dados validados.
        $reserva->update($validatedData);

        // 4. Redireciona de volta para a lista de reservas com uma mensagem de sucesso.
        return redirect()->route('reservas.index')->with('success', 'Reserva atualizada com sucesso!');
    }

    public function getIndisponiveisPorData(Request $request)
    {
        Log::info('Requisição recebida para getIndisponiveisPorData', ['request' => $request->all()]);
        // Validação da data
        $request->validate([
            'data' => 'required|date',
        ]);

        $data = $request->input('data');

        // Pega todas as quadras
        $quadras = Quadra::all();

        $resultado = [];

        foreach ($quadras as $quadra) {
            // Busca reservas confirmadas ou pendentes para a quadra na data selecionada
            $reservas = Reserva::where('quadra_id', $quadra->id)
                ->where('data', $data)
                ->whereIn('status', ['pendente', 'confirmada'])
                ->pluck('slot') // Retorna só os horários
                ->toArray();

            $resultado[] = [
                'nome' => $quadra->nome,
                'indisponiveis' => $reservas,
            ];
        }

        return response()->json($resultado);
    }


    /**
     * Remove uma reserva específica do banco de dados.
     */
    public function destroy(Reserva $reserva)
    {
        // Remove a reserva
        $reserva->delete();

        // Redireciona de volta para a lista de reservas com uma mensagem de sucesso.
        return redirect()->route('reservas.index')->with('success', 'Reserva excluída com sucesso!');
    }
}
