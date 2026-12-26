{{-- Dados que o Decreto Presidencial n.º 227/25 pede. O que falta na ficha fica em branco, para preencher à mão. --}}
@php
    $o = $aluno->sexo === 'F' ? 'a' : 'o';
    $falta = '______________________';
    $dia = fn ($d) => $d ? \App\Services\Modelos\CamposDocumento::extenso($d) : $falta;
@endphp
<strong>{{ mb_strtoupper($aluno->nome_completo) }}</strong>, filh{{ $o }} de {{ $aluno->nome_pai ?: $falta }}
e de {{ $aluno->nome_mae ?: $falta }}, natural de {{ $aluno->naturalidade ?: $falta }},
província de {{ $aluno->provincia ?: $falta }}, de nacionalidade {{ $aluno->nacionalidade ? mb_strtolower($aluno->nacionalidade) : $falta }}, nascid{{ $o }} a {{ $dia($aluno->data_nascimento) }},
titular do Bilhete de Identidade n.º {{ $aluno->numero_bi ?: $falta }}@if ($aluno->data_emissao_bi), emitido a {{ $dia($aluno->data_emissao_bi) }}@endif,
com o Identificador Único do Aluno {{ $aluno->identificador_unico ?: $falta }},
