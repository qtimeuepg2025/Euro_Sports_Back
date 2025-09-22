<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Quadra;

class QuadraController extends Controller
{
    /**
     * Exibe uma lista de todas as quadras (JSON).
     */
    public function index()
    {
        // Retorna todas as quadras em formato JSON
        return response()->json([
            'data' => Quadra::all()
        ]);
    }

    /**
     * Exibe os detalhes de uma quadra específica (JSON).
     */
    public function show($id)
    {
        $quadra = Quadra::findOrFail($id);
        return response()->json($quadra);
    }

    /**
     * Atualiza os dados de uma quadra específica.
     */
    public function update(Request $request, Quadra $quadra)
    {
        // Campos que serão validados e atualizados
        $campos = [
            'nome' => 'required|string|max:255',
            'tipo' => 'required|string|max:255',
            'hora_abertura' => 'required|date_format:H:i:s',
            'hora_fechamento' => 'required|date_format:H:i:s|after:hora_abertura',
            'preco_normal' => 'required|numeric|min:0',
            'preco_noturno' => 'required|numeric|min:0',
            'preco_normal_mensal' => 'required|numeric|min:0',
            'preco_noturno_mensal' => 'required|numeric|min:0',
        ];

        // Validação automática
        $dataValida = $request->validate($campos);

        // Atualiza apenas os campos permitidos
        $quadra->update($dataValida);

        return response()->json([
            'message' => 'Configurações da quadra atualizadas com sucesso!'
        ], 200);
    }
}
