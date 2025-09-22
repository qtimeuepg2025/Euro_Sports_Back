<?php

namespace App\Http\Controllers;

use App\Models\Mensalidade;
use App\Models\Reserva;
use App\Models\User;
use App\Models\Quadra;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class MensalidadeController extends Controller
{
    /**
     * Retorna a lista de todas as mensalidades em formato JSON.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $mensalidades = Mensalidade::with(['user', 'quadra'])->get();
        return response()->json($mensalidades);
    }

    /**
     * Retorna os dados necessários para o formulário de criação (usuários e quadras).
     *
     * @return JsonResponse
     */
    public function create(): JsonResponse
    {
        $users = User::all(['id', 'nome']);
        $quadras = Quadra::all(['id', 'nome']);
        return response()->json(compact('users', 'quadras'));
    }

    /**
     * Armazena uma nova mensalidade no banco de dados com verificação semanal.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $validatedData = $request->validate([
            'user_id' => 'required|exists:users,id',
            'quadra_id' => 'required|exists:quadras,id',
            'data_inicio' => 'required|date',
            'slot' => 'required|string|max:5',
            'status' => 'required|in:ativo,inativo',
            'valor_total' => 'required|numeric|min:0',
        ]);

        $mensalidade = Mensalidade::create([
            'user_id' => $validatedData['user_id'],
            'quadra_id' => $validatedData['quadra_id'],
            'data_inicio' => $validatedData['data_inicio'],
            'slot' => $validatedData['slot'],
            'status' => $validatedData['status'],
            'valor_total' => $validatedData['valor_total'],
        ]);

        return response()->json([
            'message' => 'Mensalidade criada com sucesso!',
            'mensalidade' => $mensalidade
        ], 201);
    }


    /**
     * Exibe os detalhes de uma mensalidade específica em formato JSON.
     *
     * @param Mensalidade $mensalidade
     * @return JsonResponse
     */
    public function show(Mensalidade $mensalidade): JsonResponse
    {
        return response()->json($mensalidade);
    }

    /**
     * Retorna os dados necessários para o formulário de edição (usuário, quadra e mensalidade).
     *
     * @param Mensalidade $mensalidade
     * @return JsonResponse
     */
    public function edit(Mensalidade $mensalidade): JsonResponse
    {
        $users = User::all(['id', 'nome']);
        $quadras = Quadra::all(['id', 'nome']);
        return response()->json(compact('mensalidade', 'users', 'quadras'));
    }

    /**
     * Atualiza uma mensalidade existente com verificação semanal.
     *
     * @param Request $request
     * @param Mensalidade $mensalidade
     * @return JsonResponse
     */
    public function update(Request $request, Mensalidade $mensalidade): JsonResponse
    {
        try {
            // 1. Valida os dados da requisição
            $validatedData = $request->validate([
                'user_id' => 'required|exists:users,id',
                'quadra_id' => 'required|exists:quadras,id',
                'dia_semana' => 'required|date_format:l',
                'horario' => 'required|date_format:H:i',
                'valor' => 'required|numeric',
                'data_inicio' => 'required|date',
                'status' => 'required|in:ativa,vencida,cancelada',
            ]);

            // 2. Lógica de verificação de sobreposição para 4 semanas (ignora a mensalidade atual)
            $dataInicial = Carbon::parse($validatedData['data_inicio']);
            $horario = Carbon::parse($validatedData['horario'])->format('H:i:s');
            $dataFimMensalidade = $dataInicial->copy()->addWeeks(4);

            // Verificação de sobreposição de mensalidades existentes (ignorando a mensalidade que está a ser atualizada)
            $conflitoMensalidade = Mensalidade::where('id', '!=', $mensalidade->id)
                ->where('quadra_id', $validatedData['quadra_id'])
                ->where('data_inicio', '<', $dataFimMensalidade)
                ->where('data_fim', '>', $dataInicial)
                ->first();

            if ($conflitoMensalidade) {
                return response()->json([
                    'message' => 'Já existe outra mensalidade que conflita com este período.',
                ], 409);
            }

            // Verificação de sobreposição de reservas para cada uma das 4 semanas
            for ($i = 0; $i < 4; $i++) {
                $dataVerificacao = $dataInicial->copy()->addWeeks($i)->format('Y-m-d');
                $horarioInicio = Carbon::parse($horario)->format('H:i:s');
                $horarioFim = Carbon::parse($horario)->addMinutes(59)->format('H:i:s');

                $conflitoReserva = Reserva::where('quadra_id', $validatedData['quadra_id'])
                    ->where('data', $dataVerificacao)
                    ->whereBetween('horario', [$horarioInicio, $horarioFim])
                    ->first();

                if ($conflitoReserva) {
                    return response()->json([
                        'message' => 'Conflito de horário! A data ' . $dataVerificacao . ' já tem uma reserva para o horário selecionado.',
                    ], 409);
                }
            }

            // 3. Se não houver conflitos, atualiza a mensalidade
            $mensalidade->update([
                'user_id' => $validatedData['user_id'],
                'quadra_id' => $validatedData['quadra_id'],
                'data_inicio' => $dataInicial,
                'data_fim' => $dataFimMensalidade,
                'valor' => $validatedData['valor'],
                'status' => $validatedData['status'],
                'dia_semana' => $validatedData['dia_semana'],
                'horario' => $validatedData['horario']
            ]);

            // 4. Retorna uma resposta JSON de sucesso
            return response()->json([
                'message' => 'Mensalidade atualizada com sucesso!',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Erro de validação.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * Remove uma mensalidade específica.
     *
     * @param Mensalidade $mensalidade
     * @return JsonResponse
     */
    public function destroy(Mensalidade $mensalidade): JsonResponse
    {
        $mensalidade->delete();

        return response()->json([
            'message' => 'Mensalidade excluída com sucesso!',
        ]);
    }

    /**
     * Verifica a disponibilidade para uma mensalidade semanal de 4 semanas.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function checkAvailabilityForMensalidade(Request $request): JsonResponse
{
    try {
        $validatedData = $request->validate([
            'quadra_id' => 'required|exists:quadras,id',
            'data_inicio' => 'required|date_format:Y-m-d',
            'horario' => 'required|date_format:H:i',
        ]);

        $dataInicial = Carbon::parse($validatedData['data_inicio']);
        $horario = $validatedData['horario']; // Mantém como string "HH:mm"

        $dataFimMensalidade = $dataInicial->copy()->addWeeks(4);

        // Horário de fim considerando 1h de duração
        $horarioFim = date('H:i', strtotime($horario . ' +59 minutes'));

        // Verifica conflito com mensalidades
        $conflitoMensalidade = Mensalidade::where('quadra_id', $validatedData['quadra_id'])
            ->where('slot', $horario) // só considera conflito no mesmo horário
            ->where(function ($query) use ($dataInicial, $dataFimMensalidade) {
                $query->whereBetween('data_inicio', [$dataInicial, $dataFimMensalidade]);
            })
            ->first();

        if ($conflitoMensalidade) {
            return response()->json([
                'message' => 'Já existe uma mensalidade que conflita com este período.',
                'conflito' => 'mensalidade',
            ], 409);
        }

        // Verifica conflito com reservas
        for ($i = 0; $i < 4; $i++) {
            $dataVerificacao = $dataInicial->copy()->addWeeks($i)->format('Y-m-d');

            $conflitoReserva = Reserva::where('quadra_id', $validatedData['quadra_id'])
                ->where('data', $dataVerificacao)
                ->whereRaw('slot BETWEEN ? AND ?', [$horario, $horarioFim])
                ->first();

            if ($conflitoReserva) {
                return response()->json([
                    'message' => 'A data ' . $dataVerificacao . ' já tem uma reserva para o horário selecionado.',
                    'conflito' => 'reserva',
                ], 409);
            }
        }

        return response()->json([
            'message' => 'O horário está disponível para uma mensalidade de 4 semanas.',
            'disponivel' => true,
        ], 200);

    } catch (\Exception $e) {
        Log::error('Erro ao verificar disponibilidade mensalista', [
            'mensagem' => $e->getMessage(),
            'arquivo' => $e->getFile(),
            'linha' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);

        return response()->json([
            'message' => 'Ocorreu um erro no servidor.',
        ], 500);
    }
}

}
