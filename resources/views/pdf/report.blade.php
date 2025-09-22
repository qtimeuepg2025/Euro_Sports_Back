<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle ?? 'Relatório' }}</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');

        body {
            font-family: 'Poppins', Arial, sans-serif;
            margin: 0;
            padding: 40px;
            font-size: 14px;
            color: #2c3e50;
            background-color: #f4f7f6;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: #ffffff;
            padding: 30px 40px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            border-radius: 10px;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }

        .header img {
            max-width: 150px;
            margin-bottom: 10px;
        }

        h1 {
            font-size: 28px;
            color: #34495e;
            margin: 0;
        }

        p {
            font-size: 14px;
            color: #7f8c8d;
            text-align: center;
            margin-top: 5px;
            margin-bottom: 30px;
        }

        .section {
            margin-bottom: 30px;
        }

        .section h2 {
            font-size: 20px;
            color: #34495e;
            border-left: 4px solid #3498db;
            padding-left: 10px;
            margin-bottom: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #dfe6e9;
        }

        th {
            font-family: 'Poppins', Arial, sans-serif;
            background-color: #3498db;
            color: white;
            font-weight: 600;
            text-transform: uppercase;
        }

        tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        tfoot td {
            font-weight: 700;
            background: #eef1f3;
            color: #2c3e50;
        }

        .card-container {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
        }

        .ocupacao-card {
            background: #e9f5fd;
            border: 1px solid #b3d9f1;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 8px;
            text-align: center;
            flex: 1;
            min-width: 250px;
            margin-right: 15px;
        }

        .ocupacao-card:last-child {
            margin-right: 0;
        }

        .ocupacao-card strong {
            display: block;
            font-size: 16px;
            color: #2c3e50;
        }

        .ocupacao-card .count {
            font-size: 36px;
            font-weight: 700;
            color: #3498db;
            margin: 10px 0 5px 0;
        }

        .summary-total {
            margin-top: 25px;
            text-align: center;
            font-size: 18px;
            font-weight: 700;
            color: #2980b9;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ $reportTitle }}</h1>
            <p>Período: <strong>{{ \Carbon\Carbon::parse($dataInicio)->format('d/m/Y') }}</strong> a <strong>{{ \Carbon\Carbon::parse($dataFim)->format('d/m/Y') }}</strong></p>
        </div>

        @if ($tipoRelatorio === 'financeiro')
            <div class="section">
                <h2>Receita por Período</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Mês/Ano</th>
                            <th>Total Receita (R$)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $soma = 0; @endphp
                        @foreach ($reportData as $data)
                            @php $soma += $data->total_receita; @endphp
                            <tr>
                                <td>{{ $data->periodo }}</td>
                                <td>R$ {{ number_format($data->total_receita, 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total Geral</td>
                            <td>R$ {{ number_format($soma, 2, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

        @elseif ($tipoRelatorio === 'ocupacao')
            <div class="section">
                <h2>Agendamentos por Quadra</h2>
                <div class="card-container">
                    @php $total = 0; @endphp
                    @foreach ($reportData as $data)
                        @php $total += $data->total_ocupacoes; @endphp
                        <div class="ocupacao-card">
                            <strong>{{ $courtNames[$data->quadra_id] ?? 'N/A' }}</strong>
                            <div class="count">{{ $data->total_ocupacoes }}</div>
                            agendamentos
                        </div>
                    @endforeach
                </div>
                <div class="summary-total">
                    Total Geral de Agendamentos: {{ $total }}
                </div>
            </div>

        @else
            <p>Nenhum dado de relatório disponível.</p>
        @endif

    </div>
</body>
</html>
