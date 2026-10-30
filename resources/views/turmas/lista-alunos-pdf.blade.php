<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #202820; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        .subtitulo { color: #526052; margin-bottom: 18px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #aeb8ae; padding: 7px; text-align: left; }
        th { background: #e8eee8; }
    </style>
</head>
<body>
    <p>{{ config('app.name') }}</p>
    <h1>Lista de alunos</h1>
    <p class="subtitulo">
        Turma: {{ $turma->nome }} |
        Sala: {{ $turma->sala->codigo ?? '—' }} |
        
        Classe: {{ $turma->classe->nome ?? '—' }} |
        Ano letivo: {{ $turma->anoLectivo->designacao ?? '—' }} |
        Total: {{ $matriculas->count() }}
    </p>
    <table>
        <thead>
            <tr>
                <th>Nº</th>
                <th>Nº Matrícula</th>
                <th>Nome do aluno</th>
                <th>Data da matrícula</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($matriculas as $matricula)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $matricula->aluno->numero_matricula }}</td>
                    <td>{{ $matricula->aluno->nome_completo }}</td>
                    <td>{{ $matricula->data_matricula?->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Não há alunos com matrícula ativa nesta turma.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>