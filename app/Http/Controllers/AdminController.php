<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Reserva;
use App\Models\Pagamento;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Controller responsável pela lógica de administração e geração de relatórios.
 * Gerencia relatórios de ocupação e financeiros, acessíveis apenas por administradores.
 */
class AdminController extends Controller
{
    /**
     * Gera um relatório detalhado de ocupação das quadras por data.
     * Calcula o total de reservas para cada quadra e por dia.
     *
     * @param Request $request Os parâmetros de data para filtrar o relatório.
     * @return \Illuminate\Http\JsonResponse O relatório de ocupação em formato JSON.
     */

    public function getDashboardData()
    {
        try {
            $hoje = Carbon::today();
            $agora = Carbon::now();
            $inicioMes = $agora->copy()->startOfMonth();
            $fimMes = $agora->copy()->endOfMonth();

            // 1. Agendamentos de hoje
            $agendamentosHoje = Reserva::whereDate('data', $hoje)
                ->where('status', 'confirmada')
                ->count();

            // 2. Receita do mês (pagamentos pagos ou pendentes do mês)
            $receitaMes = Pagamento::whereBetween('created_at', [$inicioMes, $fimMes])
                ->whereIn('status', ['pago', 'pendente'])
                ->sum('valor');

            // 3. Novos clientes no mês
            $novosClientes = User::whereBetween('created_at', [$inicioMes, $fimMes])
                ->count();

            // 4. Pagamentos pendentes do mês
            $pagamentosPendentes = Pagamento::where('status', 'pendente')
                ->whereBetween('created_at', [$inicioMes, $fimMes])
                ->count();

            // 5. Últimas 5 reservas confirmadas
            $ultimasReservas = Reserva::with(['user:id,nome', 'quadra:id,nome'])
                ->where('status', 'confirmada')
                ->latest()
                ->take(5)
                ->get()
                ->map(fn($reserva) => [
                    'id' => $reserva->id,
                    'user' => [
                        'id' => $reserva->user->id ?? null,
                        'nome' => $reserva->user->nome ?? null,
                    ],
                    'quadra' => [
                        'id' => $reserva->quadra->id ?? null,
                        'nome' => $reserva->quadra->nome ?? 'N/A',
                    ],
                    'data' => $reserva->data,
                    'slot' => $reserva->slot,
                    'pagamentoFaltante' => $reserva->pagamento_faltante ?? 0,
                    'cliente_nome' => $reserva->cliente_nome ?? 'N/A',
                ]);

            return response()->json([
                'status' => 'success',
                'data' => compact(
                    'agendamentosHoje',
                    'receitaMes',
                    'novosClientes',
                    'pagamentosPendentes',
                    'ultimasReservas'
                )
            ]);
        } catch (\Throwable $e) {
            Log::error('Erro no dashboard', ['exception' => $e]);

            return response()->json([
                'status' => 'error',
                'message' => 'Erro ao carregar dados do dashboard.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getMonthlyRevenue(Request $request)
    {
        $year = (int) $request->input('year', now()->year);

        try {
            // Consulta agregada por mês, excluindo reembolsos
            $revenueData = Pagamento::query()
                ->select(
                    DB::raw('MONTH(created_at) as month_number'),
                    DB::raw('SUM(valor) as total_revenue')
                )
                ->whereYear('created_at', $year)
                ->where('status', '!=', 'reembolsado')
                ->groupBy('month_number')
                ->orderBy('month_number')
                ->get()
                ->keyBy('month_number'); // chave para acesso rápido

            // Formata os 12 meses do ano
            $formattedData = collect(range(1, 12))->map(fn($month) => [
                'mes'   => Carbon::create(null, $month, 1)->translatedFormat('M'),
                'valor' => isset($revenueData[$month]) ? (float)$revenueData[$month]->total_revenue : 0,
            ]);

            return response()->json([
                'status'  => 'success',
                'report'  => $formattedData,
                'message' => "Relatório de receita mensal para o ano de {$year} gerado com sucesso.",
            ]);

        } catch (\Throwable $e) {
            Log::error("Erro ao gerar relatório de receita mensal: ".$e->getMessage(), ['year' => $year]);

            return response()->json([
                'status'  => 'error',
                'report'  => [],
                'message' => 'Erro ao gerar o relatório de receita mensal.',
            ], 500);
        }
    }


    public function getMonthlyOccupancy(Request $request)
    {
        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);

        $courtNames = [
            1 => 'Society',
            2 => 'Areia 1',
            3 => 'Areia 2',
        ];

        try {
            // Consulta agregada
            $occupancyData = Reserva::query()
                ->select(
                    'quadra_id',
                    DB::raw('COUNT(*) as usos')
                )
                ->where('status', 'confirmada')
                ->whereYear('data', $year)
                ->whereMonth('data', $month)
                ->groupBy('quadra_id')
                ->orderBy('quadra_id')
                ->get()
                ->map(fn($item) => [
                    'quadra' => $courtNames[$item->quadra_id] ?? 'Desconhecida',
                    'usos'   => $item->usos,
                ]);

            return response()->json([
                'status'  => 'success',
                'report'  => $occupancyData,
                'message' => "Relatório de ocupação para {$month}/{$year} gerado com sucesso.",
            ]);

        } catch (\Throwable $e) {
            Log::error('Erro ao gerar relatório de ocupação mensal: '.$e->getMessage(), [
                'year' => $year,
                'month' => $month,
            ]);

            return response()->json([
                'status'  => 'error',
                'report'  => [],
                'message' => 'Erro ao gerar o relatório de ocupação mensal.',
            ], 500);
        }
    }



    public function generateReport(Request $request)
    {
        // 1. Validação
        $request->validate([
            'tipo_relatorio' => 'required|string|in:financeiro,ocupacao',
            'data_inicio' => 'required|date',
            'data_fim' => 'required|date|after_or_equal:data_inicio',
        ]);

        $tipoRelatorio = $request->input('tipo_relatorio');
        $dataInicio = $request->input('data_inicio');
        $dataFim = $request->input('data_fim');

        $courtNames = [
            1 => 'Quadra Society',
            2 => 'Quadra Areia 1',
            3 => 'Quadra Areia 2',
        ];

        // 2. Preparar dados conforme tipo
        if ($tipoRelatorio === 'ocupacao') {
            $reportTitle = 'Relatório de Ocupação';
            $reportData = $this->getOcupacaoReport($dataInicio, $dataFim);
        } else { // financeiro
            $reportTitle = 'Relatório Financeiro';
            $reportData = $this->getFinanceiroReport($dataInicio, $dataFim);
        }

        // 3. Gerar PDF
        $pdf = Pdf::loadView('pdf.report', [
            'reportTitle' => $reportTitle,
            'reportData' => $reportData,
            'dataInicio' => $dataInicio,
            'dataFim' => $dataFim,
            'courtNames' => $courtNames,
            'tipoRelatorio' => $tipoRelatorio
        ]);

        return response()->streamDownload(
            fn() => print($pdf->output()),
            "relatorio_{$tipoRelatorio}.pdf"
        );
    }

// ========================
// Métodos privados
// ========================

    private function getOcupacaoReport(string $inicio, string $fim)
    {
        return Reserva::whereBetween('data', [$inicio, $fim])
            ->where('status', 'confirmada')
            ->select('quadra_id', DB::raw('COUNT(*) as total_ocupacoes'))
            ->groupBy('quadra_id')
            ->orderByDesc('total_ocupacoes')
            ->get();
    }

    private function getFinanceiroReport(string $inicio, string $fim)
    {
        return Pagamento::whereBetween('created_at', [$inicio, $fim])
            ->whereIn('status', ['pago', 'pendente'])
            ->select(
                DB::raw('DATE_FORMAT(created_at, "%m/%Y") as periodo'),
                DB::raw('SUM(valor) as total_receita')
            )
            ->groupBy('periodo')
            ->orderBy('periodo')
            ->get();
    }
}
