<?php

namespace App\Http\Controllers;

use App\Models\Pagamento;
use App\Models\User;
use App\Models\Reserva;
use Illuminate\Http\Request;
use App\Services\MercadoPagoService;

class PagamentoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Obtém todos os pagamentos e retorna a view com os dados
        $pagamentos = Pagamento::all();
        return view('pagamentos.index', compact('pagamentos'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Obtém os usuários para preencher o formulário de criação
        $users = User::all();
        return view('pagamentos.create', compact('users'));
    }

    public function pagarHorario(Request $request, MercadoPagoService $mpService)
    {
        $reserva = Reserva::findOrFail($request->reserva_id);

        $preference = $mpService->createPreference(
            $reserva->quadra->nome,
            $reserva->slot,
            $request->quantidade_pagamento,
            $reserva->id,
            $reserva->user->email,
            $request->user_first_name,
            $request->user_last_name,
        );

        return response()->json([
            'preferenceId' => $preference->id,
            'init_point' => $preference->init_point
        ]);
    }

    public function webhook(Request $request)
    {
        $reservaId = $request->external_reference;
        $reserva = Reserva::find($reservaId);

        if (!$reserva) return response()->json([], 404);

        $valorPago = $request->transaction_amount ?? 0;
        $statusPagamento = $request->status; // approved, pending, rejected

        if ($statusPagamento === 'approved') {
            $reserva->status = 'agendada';
            $reserva->pagamento_faltante -= $valorPago;
            // Cria o registro de pagamento
            $pagamento = Pagamento::create([
                'user_id' => $reserva->user_id,
                'valor' => $valorPago,
                'status' => 'pago',
                'metodo' => $request->payment_type ?? 'online'
            ]);
            $reserva->pagamento_id = $pagamento->id;
            $reserva->save();
        } else {
            // Pagamento não realizado → opcional: deletar reserva
            $reserva->delete();
        }

        return response()->json([], 200);
    }



    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Valida os dados da requisição
        $validatedData = $request->validate([
            'user_id' => 'required|exists:users,id',
            'metodo' => 'required|in:pix,cartao,dinheiro',
            'valor' => 'required|numeric',
            'status' => 'required|in:pendente,pago,cancelado',
        ]);

        // Cria um novo pagamento com os dados validados
        Pagamento::create($validatedData);

        // Redireciona de volta para a lista de pagamentos
        return redirect()->route('pagamentos.index')->with('success', 'Pagamento criado com sucesso!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Pagamento $pagamento)
    {
        // Retorna a view de detalhes do pagamento
        return view('pagamentos.show', compact('pagamento'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Pagamento $pagamento)
    {
        // Obtém os usuários para preencher o formulário de edição
        $users = User::all();
        return view('pagamentos.edit', compact('pagamento', 'users'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Pagamento $pagamento)
    {
        // Valida os dados da requisição
        $validatedData = $request->validate([
            'user_id' => 'required|exists:users,id',
            'metodo' => 'required|in:pix,cartao,dinheiro',
            'valor' => 'required|numeric',
            'status' => 'required|in:pendente,pago,cancelado',
        ]);

        // Atualiza o pagamento com os dados validados
        $pagamento->update($validatedData);

        // Redireciona de volta para a lista de pagamentos
        return redirect()->route('pagamentos.index')->with('success', 'Pagamento atualizado com sucesso!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Pagamento $pagamento)
    {
        // Remove o pagamento
        $pagamento->delete();

        // Redireciona de volta para a lista de pagamentos
        return redirect()->route('pagamentos.index')->with('success', 'Pagamento excluído com sucesso!');
    }
}
