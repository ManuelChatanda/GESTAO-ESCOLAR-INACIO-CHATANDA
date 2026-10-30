<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Mini-Pauta</title>
    <style>
        /* Fonte e cores gerais */
        body { font-family: 'Times New Roman', Times, serif; font-size: 10px; color: #000; margin: 0; padding: 0; }
        
        /* Cabeçalho */
        .header { text-align: center; margin-bottom: 15px; }
        .header h2 { margin: 0; font-size: 14px; text-transform: uppercase; font-weight: bold; }
        .header h3 { margin: 3px 0; font-size: 12px; text-transform: uppercase; font-weight: bold; }
        .header h4 { margin: 5px 0; font-size: 12px; font-weight: bold; }
        
        .brasao { text-align: center; margin-bottom: 5px; }
        /* Ajuste para a imagem não distorcer e ficar bem visível */
        .brasao img { height: 80px; width: auto; max-width: 100%; }

        /* Linha de Informações (Complexo, Disciplina, etc) */
        .info-linha { 
            text-align: center; 
            font-size: 11px; 
            font-weight: bold; 
            margin-bottom: 15px; 
            border-bottom: 1px solid #000; 
            padding-bottom: 5px;
            line-height: 1.5;
        }
        .info-linha span { margin: 0 10px; }

        /* Tabela */
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 4px 2px; text-align: center; }
        
        /* Cabeçalho da Tabela */
        th { font-weight: bold; font-size: 9px; text-transform: uppercase; background-color: #f2f2f2; }
        
        /* Coluna do Nome */
        .nome-aluno { text-align: left !important; padding-left: 5px; font-size: 10px; width: 220px; }
        
        /* Coluna de Observação */
        .obs { width: 60px; }
        
        /* Para forçar a tabela a preencher o A4 deitado */
        .table-responsive { width: 100%; }
    </style>
</head>
<body>

    @php
        // 1. Procura a imagem na pasta resources/img/REPU.jpg (que é a que tu criaste)
        $imagemPath = resource_path('img/REPU.jpg');
        
        $imagemBase64 = null;
        
        // 2. Se o ficheiro existir, converte para Base64 (texto) para o domPDF não dar erro
        if (file_exists($imagemPath)) {
            $imagemBase64 = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($imagemPath));
        }
    @endphp

    <div class="header">
        <div class="brasao">
            @if($imagemBase64)
                <!-- 3. Mostra a imagem se ela foi encontrada e convertida -->
                <img src="{{ $imagemBase64 }}" alt="Brasão da República de Angola">
            @else
                <!-- Se não encontrar, mostra um aviso vermelho para tu saberes -->
                <p style="color:red; font-size:10px;">
                    ERRO: Imagem não encontrada em: <b>{{ $imagemPath }}</b>
                </p>
            @endif
        </div>
        <h2>REPÚBLICA DE ANGOLA</h2>
        <h2>MINISTÉRIO DA EDUCAÇÃO</h2>
        <h3>ENSINO GERAL</h3>
        <h4>MINI-PAUTA DE AVALIAÇÃO - REFORMA EDUCATIVA</h4>
    </div>

    <div class="info-linha">
        COMPLEXO Nº ____ DE _______________________ <span>DISCIPLINA: {{ $disciplina->nome }}</span> CLASSE: {{ $turma->classe->nome ?? '____' }} <br>
        TURMA: {{ $turma->nome }} <span>PERÍODO: {{ ucfirst(str_replace('_', ' ', $request->periodo)) }}</span> ANO LECTIVO: {{ $turma->anoLectivo->designacao ?? '____' }}
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th rowspan="2" style="width: 30px;">Nº</th>
                    <th rowspan="2" style="width: 60px;">Nº Mat</th>
                    <th rowspan="2" class="nome-aluno">NOME COMPLETO</th>
                    <th rowspan="2" style="width: 50px;">Género<br>M/F</th>
                    <th colspan="4">I TRIMESTRE</th>
                    <th colspan="4">II TRIMESTRE</th>
                    <th colspan="4">III TRIMESTRE</th>
                    <th rowspan="2" style="width: 40px;">MFD</th>
                    <th rowspan="2" class="obs">OBSERVAÇÃO</th>
                </tr>
                <tr>
                    <!-- I Trimestre -->
                    <th style="width: 25px;">MAC</th><th style="width: 25px;">NPP</th><th style="width: 25px;">NPT</th><th style="width: 30px;">MT1</th>
                    <!-- II Trimestre -->
                    <th style="width: 25px;">MAC</th><th style="width: 25px;">NPP</th><th style="width: 25px;">NPT</th><th style="width: 30px;">MT2</th>
                    <!-- III Trimestre -->
                    <th style="width: 25px;">MAC</th><th style="width: 25px;">NPP</th><th style="width: 25px;">NPT</th><th style="width: 30px;">MT3</th>
                </tr>
            </thead>
            <tbody>
                @foreach($matriculas as $index => $matricula)
                    @php
                        $notasT1 = \App\Models\Nota::where('matricula_id', $matricula->id)->where('disciplina_id', $disciplina->id)->where('periodo', '1_trimestre')->first();
                        $notasT2 = \App\Models\Nota::where('matricula_id', $matricula->id)->where('disciplina_id', $disciplina->id)->where('periodo', '2_trimestre')->first();
                        $notasT3 = \App\Models\Nota::where('matricula_id', $matricula->id)->where('disciplina_id', $disciplina->id)->where('periodo', '3_trimestre')->first();
                    @endphp
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $matricula->aluno->numero_matricula ?? '—' }}</td>
                        <td class="nome-aluno">{{ mb_strtoupper($matricula->aluno->nome_completo) }}</td>
                        <td>{{ $matricula->aluno->sexo }}</td>
                        
                        <td>{{ $notasT1->mac ?? '' }}</td>
                        <td>{{ $notasT1->prova_professor ?? '' }}</td>
                        <td>{{ $notasT1->prova_trimestral ?? '' }}</td>
                        <td>{{ $notasT1->media_final ?? '' }}</td>
                        
                        <td>{{ $notasT2->mac ?? '' }}</td>
                        <td>{{ $notasT2->prova_professor ?? '' }}</td>
                        <td>{{ $notasT2->prova_trimestral ?? '' }}</td>
                        <td>{{ $notasT2->media_final ?? '' }}</td>
                        
                        <td>{{ $notasT3->mac ?? '' }}</td>
                        <td>{{ $notasT3->prova_professor ?? '' }}</td>
                        <td>{{ $notasT3->prova_trimestral ?? '' }}</td>
                        <td>{{ $notasT3->media_final ?? '' }}</td>
                        
                        <td>
                            @if($notasT1 && $notasT2 && $notasT3)
                                {{ round(($notasT1->media_final + $notasT2->media_final + $notasT3->media_final) / 3, 1) }}
                            @endif
                        </td>
                        <td></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

</body>
</html>