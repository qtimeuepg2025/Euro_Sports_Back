<?php

namespace App\Http\Controllers;

use App\Models\ListaEspera;
use App\Models\Reserva;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class ListaEsperaController extends Controller
{
    /**
     * Adiciona um utilizador à lista de espera para um horário.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        try {
            // 1. Valida os dados da requisição, usando 'slot' em vez de 'horario'
            $validatedData = $request->validate([
                'user_id' => 'required|exists:users,id',
                'quadra_id' => 'required|exists:quadras,id',
                'data' => 'required|date_format:Y-m-d',
                'slot' => 'required|date_format:H:i',
            ]);


            // 2. Converte os dados para o formato de consulta
            $data = Carbon::parse($validatedData['data'])->format('Y-m-d');
            $slot = Carbon::parse($validatedData['slot'])->format('H:i'); // Horário no formato H:i

            // 3. Verifica se o horário já está reservado
            $reservaExistente = Reserva::where('quadra_id', $validatedData['quadra_id'])
                ->where('data', $data)
                ->where('slot', $slot) // Usa o campo 'slot' da tabela 'reservas'
                ->first();

            // 4. Se não houver reserva, o utilizador pode reservar diretamente
            if (!$reservaExistente) {
                return response()->json([
                    'message' => 'O horário está disponível para reserva direta. Não há necessidade de entrar na lista de espera.',
                    'status' => 'disponivel'
                ], 200);
            }

            // 5. Verifica se o utilizador já está na lista para evitar duplicatas
            $jaNaLista = ListaEspera::where('user_id', $validatedData['user_id'])
                ->where('quadra_id', $validatedData['quadra_id'])
                ->where('data', $data)
                ->where('slot', $slot) // Usa o campo 'slot' da tabela 'lista_esperas'
                ->exists();

            if ($jaNaLista) {
                return response()->json([
                    'message' => 'Você já está na lista de espera para este horário.',
                    'status' => 'ja_na_fila'
                ], 409); // 409 Conflict
            }

            // 6. Se o horário estiver reservado, adiciona o utilizador à lista com o status 'pendente'
            $listaEspera = ListaEspera::create([
                'user_id' => $validatedData['user_id'],
                'quadra_id' => $validatedData['quadra_id'],
                'data' => $data,
                'slot' => $slot,
                'status' => 'aguardando',
            ]);

            return response()->json([
                'message' => 'Você foi adicionado à lista de espera com sucesso.',
                'status' => 'adicionado',
                'posicao' => ListaEspera::where('quadra_id', $validatedData['quadra_id'])
                                       ->where('data', $data)
                                       ->where('slot', $slot)
                                       ->where('created_at', '<=', $listaEspera->created_at)
                                       ->count()
            ], 201); // 201 Created

        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Erro de validação.',
                'errors' => $e->errors(),
            ], 422); // 422 Unprocessable Entity
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Ocorreu um erro no servidor.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Limpa as entradas da fila de espera que já passaram.
     * Esta função deve ser chamada por um comando agendado (cron job).
     *
     * @return void
     */
    public function clearOldEntries(): void
    {
        // Pega a data e hora atuais
        $agora = Carbon::now();

        // Deleta todas as entradas de fila de espera onde o horário (slot) já passou
        ListaEspera::where(function ($query) use ($agora) {
            $query->where('data', '<', $agora->toDateString())
                  ->orWhere(function ($query) use ($agora) {
                      $query->where('data', '=', $agora->toDateString())
                            ->where('slot', '<', $agora->format('H:i')); // Usa o campo 'slot'
                  });
        })->delete();
    }
}
