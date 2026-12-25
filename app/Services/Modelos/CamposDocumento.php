<?php

namespace App\Services\Modelos;

use App\Models\AlunoDocumento;
use App\Models\DocumentoEmitido;
use App\Models\ResultadoAnual;
use App\Services\CodigoQr;
use App\Services\DocumentoOficial;
use App\Services\CalculadoraNotas;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Lista dos campos que um modelo pode usar e dos valores que recebem na emissão.
 */
class CamposDocumento
{
    /** campo => [grupo, nome no ecrã, exemplo] */
    private const TEXTO = [
        'nome_aluno' => ['Aluno', 'Nome do aluno', 'Maria Fernanda dos Santos'],
        'numero_matricula' => ['Aluno', 'N.º de matrícula', '2026-0001'],
        'data_nascimento' => ['Aluno', 'Data de nascimento', '10/05/2010'],
        'data_nascimento_extenso' => ['Aluno', 'Data de nascimento por extenso', '10 de Maio de 2010'],
        'sexo' => ['Aluno', 'Sexo', 'Feminino'],
        'o_a' => ['Aluno', 'Letra o/a (matriculad${o_a})', 'a'],
        'nome_pai' => ['Aluno', 'Nome do pai', 'António dos Santos'],
        'nome_mae' => ['Aluno', 'Nome da mãe', 'Teresa Fernanda'],
        'numero_bi' => ['Aluno', 'N.º do BI', '001234567LA041'],
        'data_emissao_bi' => ['Aluno', 'Data de emissão do BI', '15/03/2022'],
        'data_validade_bi' => ['Aluno', 'Validade do BI', '15/03/2027'],
        'naturalidade' => ['Aluno', 'Naturalidade', 'Viana'],
        'provincia' => ['Aluno', 'Província', 'Luanda'],
        'nacionalidade' => ['Aluno', 'Nacionalidade', 'Angolana'],
        'identificador_unico' => ['Aluno', 'Identificador Único do Aluno', 'AO0000000001'],
        'morada' => ['Aluno', 'Morada', 'Rua Principal, n.º 10'],
        'classe' => ['Matrícula', 'Classe', '9.ª Classe'],
        'turma' => ['Matrícula', 'Turma', '9.ª A'],
        'turno' => ['Matrícula', 'Turno', 'Manhã'],
        'curso' => ['Matrícula', 'Curso', 'Ciências Físicas e Biológicas'],
        'nivel_ensino' => ['Matrícula', 'Nível de ensino', 'I Ciclo'],
        'ano_lectivo' => ['Matrícula', 'Ano lectivo', '2026/2027'],
        'fim_ano_lectivo' => ['Matrícula', 'Fim do ano lectivo (validade)', '31/07/2027'],
        'data_matricula' => ['Matrícula', 'Data da matrícula', '01/09/2026'],
        'resultado' => ['Matrícula', 'Resultado anual confirmado', 'Transita'],
        'nome_escola' => ['Escola', 'Nome da escola', 'Escola de Exemplo'],
        'nif_escola' => ['Escola', 'NIF', '5000000000'],
        'endereco_escola' => ['Escola', 'Endereço', 'Rua da Escola, Luanda'],
        'telefone_escola' => ['Escola', 'Telefone', '+244 900 000 000'],
        'email_escola' => ['Escola', 'Email', 'secretaria@escola.ao'],
        'governo_provincial' => ['Escola', 'Governo Provincial', 'Governo Provincial de Luanda'],
        'decreto_criacao' => ['Escola', 'Decreto ou licença de criação', 'Decreto Executivo n.º 00/00, de 1 de Janeiro'],
        'nome_director' => ['Escola', 'Nome do(a) Director(a)', 'Manuel Domingos'],
        'nome_subdirector' => ['Escola', 'Nome do(a) Subdirector(a) Pedagógico(a)', 'Ana Francisco'],
        'plano_estudos' => ['Escola', 'Decreto do plano de estudos', 'Decreto Executivo n.º 00/00'],
        'nivel_qnq' => ['Escola', 'Nível do QNQ', 'Nível 5'],
        'data_emissao' => ['Emissão', 'Data de emissão', '23/12/2026'],
        'data_emissao_extenso' => ['Emissão', 'Data de emissão por extenso', '23 de Dezembro de 2026'],
    ];

    /** Só nas declarações e no certificado, que ficam no registo de documentos emitidos. */
    private const TITULO = [
        'numero_documento' => ['Emissão', 'N.º do documento', '15/2026'],
        'codigo_verificacao' => ['Emissão', 'Código de verificação', 'ABCD-EFGH-JKLM'],
        'codigo_nacional' => ['Emissão', 'Código da Plataforma Nacional', 'AO-0000-0000'],
    ];

    private const MEDIA_GERAL = [
        'media_geral' => ['Matrícula', 'Média geral', '14'],
        'media_geral_extenso' => ['Matrícula', 'Média geral por extenso', 'Catorze valores'],
    ];

    private const BOLETIM = [
        'trimestre' => ['Boletim', 'Trimestre', '1.º Trimestre'],
        'presencas' => ['Boletim', 'Presenças', '58'],
        'faltas' => ['Boletim', 'Faltas', '2'],
        'faltas_justificadas' => ['Boletim', 'Faltas justificadas', '1'],
        'atrasos' => ['Boletim', 'Atrasos', '0'],
    ];

    private const IMAGEM = [
        'logotipo' => ['Imagens', 'Logótipo da escola'],
        'insignia' => ['Imagens', 'Insígnia da República'],
        'fotografia' => ['Imagens', 'Fotografia do aluno'],
        'qr' => ['Imagens', 'Código QR de verificação'],
    ];

    /** Numa tabela, a linha que tiver ${disciplina} repete-se por cada disciplina. */
    private const LINHA_NOTAS = [
        'disciplina' => ['Linha de notas', 'Disciplina', 'Matemática'],
        'nota_1' => ['Linha de notas', 'Nota do 1.º trimestre', '14'],
        'nota_2' => ['Linha de notas', 'Nota do 2.º trimestre', '13'],
        'nota_3' => ['Linha de notas', 'Nota do 3.º trimestre', '15'],
        'media_final' => ['Linha de notas', 'Média final', '14'],
    ];

    private const LINHA_BOLETIM = [
        'disciplina' => ['Linha de notas', 'Disciplina', 'Matemática'],
        'nota' => ['Linha de notas', 'Nota do trimestre', '14'],
        'situacao' => ['Linha de notas', 'Situação', 'Aprovado'],
        'apreciacao' => ['Linha de notas', 'Apreciação', 'Bom desempenho'],
    ];

    /** Outros nomes aceites, para quem escreve as marcas de memória no Word. */
    private const SINONIMOS = [
        'nome' => 'nome_aluno', 'aluno' => 'nome_aluno', 'nome_completo' => 'nome_aluno', 'nome_do_aluno' => 'nome_aluno',
        'matricula' => 'numero_matricula', 'n_matricula' => 'numero_matricula', 'numero' => 'numero_matricula',
        'nascimento' => 'data_nascimento', 'genero' => 'sexo', 'pai' => 'nome_pai', 'mae' => 'nome_mae',
        'bi' => 'numero_bi', 'n_bi' => 'numero_bi', 'municipio' => 'naturalidade', 'endereco' => 'morada',
        'ano' => 'ano_lectivo', 'ano_letivo' => 'ano_lectivo', 'validade' => 'fim_ano_lectivo',
        'escola' => 'nome_escola', 'nif' => 'nif_escola', 'telefone' => 'telefone_escola',
        'data' => 'data_emissao', 'data_extenso' => 'data_emissao_extenso', 'data_por_extenso' => 'data_emissao_extenso',
        'foto' => 'fotografia', 'logo' => 'logotipo', 'notas' => 'tabela_notas', 'tabela' => 'tabela_notas',
        'periodo' => 'trimestre', 'nivel' => 'nivel_ensino',
        'identificador' => 'identificador_unico', 'n_documento' => 'numero_documento', 'codigo_qr' => 'qr', 'qrcode' => 'qr', 'qr_code' => 'qr',
    ];

    /** @return array<string, array{grupo: string, nome: string, exemplo: string}> */
    public static function texto(string $tipo): array
    {
        return self::formatar(self::TEXTO
            + ($tipo === 'boletim' ? self::BOLETIM : [])
            + (self::ficaRegistado($tipo) ? self::TITULO : [])
            + (in_array($tipo, ['declaracao_notas', 'certificado'], true) ? self::MEDIA_GERAL : []));
    }

    /** Sem tipo, todas as imagens que o sistema conhece. */
    public static function imagens(?string $tipo = null): array
    {
        $imagens = self::IMAGEM;
        if ($tipo !== null && ! self::ficaRegistado($tipo)) {
            unset($imagens['qr']);
        }

        return self::formatar($imagens);
    }

    private static function ficaRegistado(string $tipo): bool
    {
        return array_key_exists($tipo, DocumentoEmitido::NOMES);
    }

    public static function linha(string $tipo): array
    {
        return match ($tipo) {
            'boletim' => self::formatar(self::LINHA_BOLETIM),
            'declaracao_notas' => self::formatar(self::LINHA_NOTAS),
            default => [],
        };
    }

    public static function temTabela(string $tipo): bool
    {
        return in_array($tipo, ['boletim', 'declaracao_notas'], true);
    }

    /** Todas as marcas válidas para o tipo. */
    public static function marcas(string $tipo): array
    {
        return array_merge(
            array_keys(self::texto($tipo)),
            array_keys(self::imagens($tipo)),
            array_keys(self::linha($tipo)),
            self::temTabela($tipo) ? ['tabela_notas'] : []
        );
    }

    /** Aceita maiúsculas, acentos, espaços e nomes alternativos: ${Nome do Aluno} → nome_aluno. */
    public static function normalizar(string $marca): string
    {
        $chave = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(Str::ascii(trim($marca)))), '_');

        return self::SINONIMOS[$chave] ?? $chave;
    }

    /** Troca as marcas de um texto. As desconhecidas ficam como estão, para se verem na pré-visualização. */
    public static function substituir(string $texto, array $valores): string
    {
        return preg_replace_callback('/\$\{([^{}]{1,60})\}/u', function ($m) use ($valores) {
            $valor = $valores[self::normalizar($m[1])] ?? null;

            return is_scalar($valor) ? (string) $valor : $m[0];
        }, $texto) ?? $texto;
    }

    /** Dados inventados para a pré-visualização. */
    public static function exemplo(string $tipo): array
    {
        $valores = array_map(fn ($c) => $c['exemplo'], self::texto($tipo));
        $escola = \App\Models\Configuracao::first();
        $valores['nome_escola'] = $escola?->nome_escola ?: $valores['nome_escola'];
        if (isset($valores['numero_documento'])) {
            $valores['numero_documento'] = '15/'.self::agora()->year;
        }
        $valores['data_emissao'] = self::agora()->format('d/m/Y');
        $valores['data_emissao_extenso'] = self::extenso(self::agora());

        $linhas = [];
        foreach (['Língua Portuguesa' => 13, 'Matemática' => 14, 'Física' => 12, 'Química' => 11, 'Educação Física' => 16] as $nome => $nota) {
            $linhas[] = [
                'disciplina' => $nome, 'nota_1' => $nota, 'nota_2' => $nota + 1, 'nota_3' => $nota, 'media_final' => $nota,
                'nota' => $nota, 'situacao' => 'Aprovado', 'apreciacao' => '—',
            ];
        }

        return ['texto' => $valores, 'imagens' => ['logotipo' => self::logotipo($escola), 'insignia' => DocumentoOficial::caminhoInsignia(), 'fotografia' => null, 'qr' => CodigoQr::imagem('Exemplo')], 'linhas' => $linhas];
    }

    /**
     * Dados reais de uma matrícula.
     *
     * @param  array  $contexto  o mesmo que recebem os documentos de origem (aluno, turma, escola, notas…)
     */
    public static function daMatricula(string $tipo, array $contexto): array
    {
        $aluno = $contexto['aluno'];
        $turma = $contexto['turma'];
        $ano = $contexto['anoLectivo'];
        $escola = $contexto['escola'];
        $feminino = $aluno->sexo === 'F';
        $data = fn ($d) => $d instanceof CarbonInterface ? $d->format('d/m/Y') : '';
        $resultado = ResultadoAnual::where('matricula_id', $contexto['matricula']->id)->where('confirmado', true)->value('resultado');
        $dataMatricula = $contexto['matricula']->data_matricula;

        $valores = [
            'nome_aluno' => $aluno->nome_completo,
            'numero_matricula' => $aluno->numero_matricula,
            'data_nascimento' => $data($aluno->data_nascimento),
            'data_nascimento_extenso' => $aluno->data_nascimento ? self::extenso($aluno->data_nascimento) : '',
            'sexo' => ['M' => 'Masculino', 'F' => 'Feminino'][$aluno->sexo] ?? (string) $aluno->sexo,
            'o_a' => $feminino ? 'a' : 'o',
            'nome_pai' => $aluno->nome_pai,
            'nome_mae' => $aluno->nome_mae,
            'numero_bi' => $aluno->numero_bi,
            'data_emissao_bi' => $data($aluno->data_emissao_bi),
            'data_validade_bi' => $data($aluno->data_validade_bi),
            'naturalidade' => $aluno->naturalidade,
            'provincia' => $aluno->provincia,
            'nacionalidade' => $aluno->nacionalidade,
            'identificador_unico' => $aluno->identificador_unico,
            'morada' => $aluno->morada,
            'classe' => $turma?->classe?->nome,
            'turma' => $turma?->nome,
            'turno' => $turma?->turno,
            'curso' => $turma?->curso?->nome,
            'nivel_ensino' => $turma?->classe?->nivelEnsino?->nome,
            'ano_lectivo' => $ano?->designacao,
            'fim_ano_lectivo' => $data($ano?->data_fim),
            'data_matricula' => $dataMatricula ? \Carbon\Carbon::parse($dataMatricula)->format('d/m/Y') : '',
            'resultado' => ['transita' => 'Transita', 'repete' => 'Repete', 'conclui' => 'Conclui'][$resultado] ?? '',
            'nome_escola' => $escola?->nome_escola,
            'nif_escola' => $escola?->nif,
            'endereco_escola' => $escola?->endereco,
            'telefone_escola' => $escola?->telefone,
            'email_escola' => $escola?->email,
            'governo_provincial' => $escola?->governo_provincial,
            'decreto_criacao' => $escola?->decreto_criacao,
            'nome_director' => $escola?->nome_director,
            'nome_subdirector' => $escola?->nome_subdirector,
            'plano_estudos' => DocumentoOficial::plano($turma)['decreto'],
            'nivel_qnq' => DocumentoOficial::plano($turma)['qnq'],
            'data_emissao' => self::agora()->format('d/m/Y'),
            'data_emissao_extenso' => self::extenso(self::agora()),
        ];

        if (self::ficaRegistado($tipo)) {
            $registo = $contexto['registo'] ?? null;
            $valores += [
                'numero_documento' => DocumentoEmitido::numeroImpresso($registo, self::agora()->year),
                'codigo_verificacao' => $registo?->codigoLegivel(),
                'codigo_nacional' => $registo?->codigo_nacional,
                'media_geral' => $contexto['mediaGeral']['texto'] ?? '',
                'media_geral_extenso' => $contexto['mediaGeral']['extenso'] ?? '',
            ];
        }

        if ($tipo === 'boletim') {
            $presencas = $contexto['presencas'] ?? collect();
            $valores += [
                'trimestre' => $contexto['periodoLabel'] ?? '',
                'presencas' => $presencas->get('presente', 0),
                'faltas' => $presencas->get('falta', 0),
                'faltas_justificadas' => $presencas->get('falta_justificada', 0),
                'atrasos' => $presencas->get('atraso', 0),
            ];
        }

        return [
            'texto' => array_map(fn ($v) => (string) $v, $valores),
            'imagens' => ['logotipo' => self::logotipo($escola), 'insignia' => DocumentoOficial::caminhoInsignia(), 'fotografia' => self::fotografia($aluno->id), 'qr' => $contexto['qr'] ?? null],
            'linhas' => self::temTabela($tipo) ? self::linhasDeNotas($tipo, $contexto) : [],
        ];
    }

    private static function linhasDeNotas(string $tipo, array $contexto): array
    {
        $qualitativo = $contexto['criterios']['qualitativo'] ?? false;
        $mostrar = function ($nota) use ($qualitativo) {
            if ($qualitativo) {
                return CalculadoraNotas::nomeClassificacao($nota?->classificacao_qualitativa) ?? '—';
            }

            return $nota?->media_final !== null ? number_format((float) $nota->media_final, 0, ',', '.') : '—';
        };

        return collect($contexto['disciplinas'] ?? [])->map(function ($disciplina) use ($tipo, $contexto, $mostrar) {
            if ($tipo === 'boletim') {
                $nota = $contexto['notas']->get($disciplina->id);

                return [
                    'disciplina' => $disciplina->nome,
                    'nota' => $mostrar($nota),
                    'situacao' => $nota?->situacao ? ucfirst($nota->situacao) : '—',
                    'apreciacao' => $nota?->apreciacao_descritiva ?: '—',
                ];
            }

            $linha = ['disciplina' => $disciplina->nome];
            foreach (['1', '2', '3'] as $n) {
                $linha["nota_{$n}"] = $mostrar($contexto['notas']->get("{$n}_trimestre")?->get($disciplina->id));
            }

            $linha['media_final'] = $contexto['finais'][$disciplina->id]['texto'] ?? '—';

            return $linha;
        })->values()->all();
    }

    public static function logotipo($escola): ?string
    {
        $disco = Storage::disk('public');

        return $escola?->logo && $disco->exists($escola->logo) ? $disco->path($escola->logo) : null;
    }

    private static function fotografia(int $alunoId): ?string
    {
        $foto = AlunoDocumento::where('aluno_id', $alunoId)
            ->where('tipo', 'fotografia')
            ->where('mime_type', 'like', 'image/%')
            ->latest('id')
            ->first();
        $disco = Storage::disk('local');

        return $foto && $disco->exists($foto->caminho) ? $disco->path($foto->caminho) : null;
    }

    public static function agora(): CarbonInterface
    {
        return now('Africa/Luanda');
    }

    public static function extenso(CarbonInterface $data): string
    {
        $data = $data->copy()->locale('pt');

        return $data->day.' de '.Str::ucfirst($data->translatedFormat('F')).' de '.$data->year;
    }

    private static function formatar(array $campos): array
    {
        return array_map(fn ($c) => ['grupo' => $c[0], 'nome' => $c[1], 'exemplo' => $c[2] ?? ''], $campos);
    }
}
