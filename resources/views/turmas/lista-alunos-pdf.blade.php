<!doctype html>
<html lang="pt-AO">
<head>
    <meta charset="utf-8">
    <title>Lista da Turma</title>
    <style>
        /* Estilos para impressão em formato A4 */
        body {
            font-family: Arial, sans-serif; /* A imagem usa uma fonte mais limpa, tipo Arial ou Calibri */
            font-size: 12px;
            margin: 1.5cm;
            color: #000;
        }

        /* Cabeçalho */
        .header {
            text-align: center;
            line-height: 1.3;
            margin-bottom: 30px;
        }
        .header img {
            width: 80px; /* Espaço para o brasão, se tiveres */
            margin-bottom: 10px;
        }
        .header p {
            margin: 0;
            font-weight: bold;
            font-size: 14px;
            text-transform: uppercase;
        }

        /* Informações da Turma */
        .info-turma {
            display: table;
            width: 100%;
            table-layout: fixed;
            font-weight: bold;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .info-bloco {
            display: table-cell;
            vertical-align: top;
        }

        .info-bloco span {
            display: block;
            margin-bottom: 5px;
        }

        .info-bloco.direita {
            text-align: right;
        }

        /* Título */
        .titulo-lista {
            text-align: center;
            font-weight: bold;
            text-decoration: underline;
            font-size: 16px;
            margin-bottom: 15px;
            text-transform: uppercase;
        }

        /* Tabela */
        table {
            width: 100%;
            border-collapse: collapse;
        }
        table, th, td {
            border: 1px solid #000;
        }
        th {
            padding: 8px 5px;
            text-align: center;
            font-weight: bold;
            font-style: italic; /* Na imagem, os cabeçalhos estão em itálico */
        }
        td {
            padding: 6px 8px;
        }

        /* Alinhamentos */
        .text-center { text-align: center; }
        .text-left { text-align: left; }

        /* Larguras das colunas */
        .col-num { width: 5%; }
        .col-nome { width: 45%; }
        .col-idade { width: 10%; }
        .col-sexo { width: 10%; }
        .col-data { width: 15%; }
        .col-contacto { width: 15%; }

        @media print {
            body { margin: 0; padding: 1cm; }
        }
    </style>
</head>
<body>

    <!-- Cabeçalho Oficial -->
    <div class="header">
        <!-- Coloca a imagem do brasão se tiveres o ficheiro local -->
        <img src="{{ resource_path('img/REPU.jpg') }}" alt="Brasão">
        
        @foreach ($cabecalhoInstitucional as $linha)
            <p>{{ $linha }}</p>
        @endforeach
    </div>

    <!-- Informações da Turma (Layout de 4 colunas como na imagem) -->
    <div class="info-turma">
        <div class="info-bloco">
            <span>{{ $dadosTurma['CLASSE'] }}</span>
        </div>
        <div class="info-bloco">
            <span>SALA: {{ $dadosTurma['SALA'] }}</span>
        </div>
        <div class="info-bloco">
            <span>TURMA: {{ $dadosTurma['TURMA'] }}</span>
        </div>
        <div class="info-bloco direita">
            <span>PERÍODO: {{ $dadosTurma['PERÍODO'] }}</span>
            <span>ANO LECTIVO: {{ $dadosTurma['ANO LECTIVO'] }}</span>
        </div>
    </div>

    <!-- Título -->
    <div class="titulo-lista">
        LISTA DA TURMA
    </div>

    <!-- Tabela de Alunos -->
    <table>
        <thead>
            <tr>
                @foreach ($cabecalho as $titulo)
                    <th>{{ $titulo }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($linhas as $linha)
                <tr>
                    @foreach ($linha as $indice => $valor)
                        <td class="{{ $indice === 1 ? 'text-left' : 'text-center' }}">{{ $valor }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Não há alunos com matrícula ativa nesta turma.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>