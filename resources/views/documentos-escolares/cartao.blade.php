<!doctype html>
<html lang="pt-AO">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 90px 110px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; }
        .card { border: 2px solid #1e3a8a; border-radius: 12px; height: 380px; padding: 20px 26px; }
        .header { text-align: center; border-bottom: 1px solid #cbd5e1; padding-bottom: 10px; }
        .logo { max-width: 75px; max-height: 42px; }
        .escola { font-size: 15px; font-weight: bold; text-transform: uppercase; }
        h1 { color: #1e3a8a; font-size: 18px; margin: 12px 0; text-align: center; text-transform: uppercase; }
        .content { width: 100%; margin-top: 18px; }
        .photo-cell { width: 150px; vertical-align: top; }
        .photo { width: 125px; height: 155px; object-fit: cover; border: 1px solid #94a3b8; }
        .placeholder { width: 125px; height: 155px; border: 1px dashed #94a3b8; color: #64748b; text-align: center; padding-top: 55px; font-size: 10px; }
        .details { vertical-align: top; font-size: 12px; line-height: 1.9; }
        .number { font-size: 16px; font-weight: bold; color: #1e3a8a; }
        .validity { margin-top: 18px; border-top: 1px solid #cbd5e1; padding-top: 8px; text-align: center; font-size: 10px; color: #475569; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            @if ($logoBase64)<img class="logo" src="{{ $logoBase64 }}" alt="Logótipo">@endif
            <div class="escola">{{ $escola->nome_escola ?? 'Instituição de ensino' }}</div>
        </div>
        <h1>Cartão de estudante</h1>
        <table class="content">
            <tr>
                <td class="photo-cell">
                    @if ($fotografiaBase64)
                        <img class="photo" src="{{ $fotografiaBase64 }}" alt="Fotografia do estudante">
                    @else
                        <div class="placeholder">Fotografia não registada</div>
                    @endif
                </td>
                <td class="details">
                    <div class="number">N.º {{ $aluno->numero_matricula }}</div>
                    <div><strong>Nome:</strong> {{ $aluno->nome_completo }}</div>
                    <div><strong>Turma:</strong> {{ $turma->nome }} — {{ $turma->classe->nome ?? '—' }}</div>
                    <div><strong>Ano lectivo:</strong> {{ $anoLectivo->designacao ?? '—' }}</div>
                    <div><strong>Data de nascimento:</strong> {{ $aluno->data_nascimento?->format('d/m/Y') ?? '—' }}</div>
                </td>
            </tr>
        </table>
        <div class="validity">
            Válido para o ano lectivo {{ $anoLectivo->designacao ?? '—' }}
            @if ($anoLectivo?->data_fim) · até {{ $anoLectivo->data_fim->format('d/m/Y') }} @endif
        </div>
    </div>
</body>
</html>
