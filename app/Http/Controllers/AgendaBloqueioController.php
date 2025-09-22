<?php

namespace App\Http\Controllers;

use App\Models\AgendaBloqueio;
use App\Models\Quadra;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AgendaBloqueioController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Obtém todos os bloqueios de agenda e retorna a view com os dados
        $bloqueios = AgendaBloqueio::all();
        return view('agenda_bloqueios.index', compact('bloqueios'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Obtém as quadras para preencher o formulário de criação
        $quadras = Quadra::all();
        return view('agenda_bloqueios.create', compact('quadras'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Valida os dados da requisição
        $validatedData = $request->validate([
            'quadra_id' => 'required|exists:quadras,id',
            'data' => 'required|date',
            'slot' => 'required|string|max:5', // se for usar "08:00-09:00" mude para max:11
        ]);

        // Cria um novo registro de bloqueio de agenda
        $bloqueio = AgendaBloqueio::create($validatedData);

        // Se for uma requisição API (ex: React com Axios)
        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Horário bloqueado com sucesso!',
                'bloqueio' => $bloqueio
            ], 201);
        }

        // Se for via formulário Blade
        return redirect()->route('agenda-bloqueios.index')
            ->with('success', 'Bloqueio de agenda criado com sucesso!');
    }

    /**
     * Display the specified resource.
     */
    public function show(AgendaBloqueio $agendaBloqueio)
    {
        // Retorna a view de detalhes do bloqueio de agenda
        return view('agenda_bloqueios.show', compact('agendaBloqueio'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(AgendaBloqueio $agendaBloqueio)
    {
        // Retorna a view de edição com os dados necessários
        $quadras = Quadra::all();
        return view('agenda_bloqueios.edit', compact('agendaBloqueio', 'quadras'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, AgendaBloqueio $agendaBloqueio)
    {
        // Valida os dados da requisição
        $validatedData = $request->validate([
            'quadra_id' => 'required|exists:quadras,id',
            'data' => 'required|date',
            'slot' => 'required|string|max:5',
        ]);

        // Atualiza o bloqueio de agenda
        $agendaBloqueio->update($validatedData);

        // Redireciona de volta para a lista de bloqueios
        return redirect()->route('agenda-bloqueios.index')->with('success', 'Bloqueio de agenda atualizado com sucesso!');
    }

    public function getBloqueadosPorData(Request $request)
    {
        Log::info('Requisição recebida para getBloqueadosPorData', ['request' => $request->all()]);

        $request->validate([
            'data' => 'required|date',
        ]);

        $data = $request->input('data');
        $quadras = Quadra::all();
        $resultado = [];

        foreach ($quadras as $quadra) {
            $bloqueios = AgendaBloqueio::where('quadra_id', $quadra->id)
                ->where('data', $data)
                ->pluck('slot') // Pega somente a coluna 'slot'
                ->toArray();

            $resultado[] = [
                'nome' => $quadra->nome,
                'bloqueados' => $bloqueios,
            ];
        }

        return response()->json($resultado);
    }

    public function desbloquear(Request $request)
    {
        $validated = $request->validate([
            'quadra_id' => 'required|exists:quadras,id',
            'data' => 'required|date',
            'slot' => 'required|string|max:5',
        ]);

        $bloqueio = AgendaBloqueio::where('quadra_id', $validated['quadra_id'])
            ->where('data', $validated['data'])
            ->where('slot', $validated['slot'])
            ->first();

        if (!$bloqueio) {
            return response()->json(['message' => 'Bloqueio não encontrado'], 404);
        }

        $bloqueio->delete();

        return response()->json(['message' => 'Horário desbloqueado com sucesso']);
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AgendaBloqueio $agendaBloqueio)
    {
        // Remove o bloqueio de agenda
        $agendaBloqueio->delete();

        // Redireciona de volta para a lista de bloqueios
        return redirect()->route('agenda-bloqueios.index')->with('success', 'Bloqueio de agenda excluído com sucesso!');
    }
}
