<?php

namespace App\Services\Modelos;

use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

/**
 * Ponto de partida de cada tipo de documento, para ninguém começar de uma folha vazia.
 */
class ModelosIniciais
{
    private const CORPO = [
        'declaracao_frequencia' => ['Declaração n.º ${numero_documento}', [
            'Para os devidos efeitos, declara-se que ${nome_aluno}, de nacionalidade ${nacionalidade}, titular do BI n.º ${numero_bi}, natural de ${naturalidade}, está matriculad${o_a} nesta escola com o n.º ${numero_matricula}, na ${classe}, turma ${turma}, no ano lectivo ${ano_lectivo}.',
            'Por ser verdade e me ter sido solicitada, passa-se a presente declaração.',
        ]],
        'declaracao_notas' => ['Declaração n.º ${numero_documento}', [
            'Para os devidos efeitos, declara-se que ${nome_aluno}, com o n.º de matrícula ${numero_matricula}, frequenta a ${classe}, turma ${turma}, no ano lectivo ${ano_lectivo}, com as seguintes classificações:',
            '${tabela_notas}',
            'Média geral: ${media_geral} (${media_geral_extenso}).',
        ]],
        'boletim' => ['Boletim escolar — ${trimestre}', [
            'Aluno(a): ${nome_aluno}     N.º: ${numero_matricula}',
            'Classe: ${classe}     Turma: ${turma}     Ano lectivo: ${ano_lectivo}',
            '${tabela_notas}',
            'Presenças: ${presencas}     Faltas: ${faltas}     Justificadas: ${faltas_justificadas}     Atrasos: ${atrasos}',
        ]],
        'certificado' => ['Certificado n.º ${numero_documento}', [
            'Certifica-se que ${nome_aluno}, de nacionalidade ${nacionalidade}, natural de ${naturalidade}, nascid${o_a} a ${data_nascimento_extenso}, concluiu a ${classe} no ano lectivo ${ano_lectivo}, com a média geral de ${media_geral} (${media_geral_extenso}), conforme o resultado confirmado pela Direcção.',
        ]],
        'cartao' => ['Cartão de estudante', ['${nome_aluno}', 'N.º ${numero_matricula} — ${classe}, turma ${turma}']],
        'outro' => ['Título do documento', ['Declara-se que ${nome_aluno}, da ${classe}, turma ${turma}, ...']],
    ];

    public static function texto(string $tipo): array
    {
        [$titulo, $paragrafos] = self::CORPO[$tipo];
        $html = '<p style="text-align: center"><img data-campo="insignia" style="width: 20mm"></p>'
            .'<p style="text-align: center">REPÚBLICA DE ANGOLA</p><p style="text-align: center">MINISTÉRIO DA EDUCAÇÃO</p>'
            .'<p style="text-align: center; text-transform: uppercase">${governo_provincial}</p>'
            .'<p style="text-align: center"><strong>${nome_escola}</strong></p><p>&nbsp;</p>'
            .'<h2 style="text-align: center; font-size: 16pt; text-transform: uppercase">'.e($titulo).'</h2><p>&nbsp;</p>';
        foreach ($paragrafos as $p) {
            $html .= '<p style="text-align: justify; line-height: 1.8">'.str_replace('     ', ' &nbsp; &nbsp; ', e($p)).'</p>';
        }
        $html .= '<p>&nbsp;</p><p style="text-align: right">Luanda, ${data_emissao_extenso}</p><p>&nbsp;</p><p>&nbsp;</p>'
            .'<p style="text-align: center">______________________________</p><p style="text-align: center">A Direcção</p>'
            .($tipo === 'certificado' ? '<p style="text-align: center"><img data-campo="qr" style="width: 27mm"></p><p style="text-align: center; font-size: 8pt">${codigo_verificacao}</p>' : '');

        return [
            'html' => $html,
            'rodape' => '',
            'margens' => ['cima' => 20, 'direita' => 22, 'baixo' => 20, 'esquerda' => 22],
            'fonte' => 'helvetica',
            'tamanho' => 12,
            'fundo' => null,
        ];
    }

    /** Campos já colocados na folha: só falta arrastá-los para o sítio. As medidas são fracções da folha. */
    public static function imagem(string $tipo, float $w, float $h, ?string $frente, ?string $verso): array
    {
        $texto = fn (string $t, float $x, float $y, float $l, float $a, float $tam, array $mais = []) => [
            'tipo' => 'texto', 'texto' => $t, 'x' => $x * $w, 'y' => $y * $h, 'w' => $l * $w, 'h' => $a * $h, 'tamanho' => $tam,
        ] + $mais;
        $negrito = ['negrito' => true];
        $centro = ['alinhar' => 'center'];
        $e = [];

        if ($tipo === 'cartao') {
            $k = min($w / 85.6, $h / 54);
            if (! $frente) {
                $e[] = ['tipo' => 'forma', 'x' => 0, 'y' => 0, 'w' => $w, 'h' => $h * 0.24, 'cor' => '#1e3a8a'];
                $e[] = ['tipo' => 'imagem', 'campo' => 'logotipo', 'x' => $w * 0.03, 'y' => $h * 0.03, 'w' => $h * 0.18, 'h' => $h * 0.18];
                $e[] = $texto('${nome_escola}', 0.17, 0.05, 0.8, 0.08, 9 * $k, $negrito + ['cor' => '#ffffff', 'maiusculas' => true]);
                $e[] = $texto('Cartão de estudante', 0.17, 0.135, 0.8, 0.07, 7 * $k, ['cor' => '#ffffff']);
            }
            $e[] = ['tipo' => 'imagem', 'campo' => 'fotografia', 'modo' => 'cobrir', 'x' => $w * 0.04, 'y' => $h * 0.3, 'w' => $h * 0.42, 'h' => $h * 0.56];
            $rotulo = $frente ? '' : null;
            $e[] = $texto('${nome_aluno}', 0.34, 0.32, 0.62, 0.1, 10 * $k, $negrito);
            $e[] = $texto(($rotulo ?? 'N.º ').'${numero_matricula}', 0.34, 0.46, 0.62, 0.08, 8 * $k);
            $e[] = $texto('${classe}', 0.34, 0.57, 0.62, 0.08, 8 * $k);
            $e[] = $texto(($rotulo ?? 'Turma: ').'${turma}', 0.34, 0.68, 0.62, 0.08, 8 * $k);
            $e[] = $texto(($rotulo ?? 'Ano lectivo: ').'${ano_lectivo}', 0.34, 0.79, 0.62, 0.08, 8 * $k);
        } else {
            if (! $frente) {
                [$titulo] = self::CORPO[$tipo];
                $e[] = ['tipo' => 'imagem', 'campo' => 'logotipo', 'x' => $w / 2 - 14, 'y' => $h * 0.06, 'w' => 28, 'h' => 24];
                $e[] = $texto('${nome_escola}', 0.1, 0.18, 0.8, 0.04, 14, $negrito + $centro);
                $e[] = $texto($titulo, 0.1, 0.26, 0.8, 0.05, 22, $negrito + $centro + ['maiusculas' => true]);
            }
            $e[] = $texto('${nome_aluno}', 0.12, 0.42, 0.76, 0.045, 20, $negrito + $centro);
            $e[] = $texto('${classe}', 0.12, 0.5, 0.36, 0.03, 13, $centro);
            $e[] = $texto('${ano_lectivo}', 0.52, 0.5, 0.36, 0.03, 13, $centro);
            if (CamposDocumento::temTabela($tipo)) {
                $e[] = ['tipo' => 'tabela', 'x' => $w * 0.1, 'y' => $h * 0.55, 'w' => $w * 0.8, 'h' => $h * 0.25, 'tamanho' => 10];
            }
            $e[] = $texto('${data_emissao_extenso}', 0.5, 0.82, 0.4, 0.03, 12, $centro);
        }

        return [
            'verso' => $verso !== null,
            'fundo' => ['frente' => $frente, 'verso' => $verso],
            'elementos' => ['frente' => $e, 'verso' => []],
        ];
    }

    /** Documento Word de exemplo, com as marcas já escritas. Devolve o caminho de um ficheiro temporário. */
    public static function exemploWord(string $tipo): string
    {
        [$titulo, $paragrafos] = self::CORPO[$tipo];
        $word = new PhpWord;
        $word->setDefaultFontName('Times New Roman');
        $word->setDefaultFontSize(12);
        $seccao = $word->addSection();
        $centro = ['alignment' => 'center', 'spaceAfter' => 120];
        $seccao->addText('${logotipo}', [], $centro);
        $seccao->addText('${nome_escola}', ['bold' => true, 'size' => 14], $centro);
        $seccao->addTextBreak();
        $seccao->addText($titulo, ['bold' => true, 'size' => 16, 'allCaps' => true], $centro);
        $seccao->addTextBreak();
        foreach ($paragrafos as $p) {
            if ($p === '${tabela_notas}' && CamposDocumento::linha($tipo)) {
                $tabela = $seccao->addTable(['borderSize' => 6, 'borderColor' => '555555', 'cellMargin' => 60]);
                $tabela->addRow();
                foreach (CamposDocumento::linha($tipo) as $campo) {
                    $tabela->addCell(2250, ['bgColor' => 'E5E7EB'])->addText($campo['nome'], ['bold' => true]);
                }
                $tabela->addRow();
                foreach (array_keys(CamposDocumento::linha($tipo)) as $campo) {
                    $tabela->addCell(2250)->addText('${'.$campo.'}');
                }
                $seccao->addTextBreak();

                continue;
            }
            $seccao->addText(htmlspecialchars($p), [], ['alignment' => 'both', 'lineHeight' => 1.5, 'spaceAfter' => 160]);
        }
        $seccao->addTextBreak();
        $seccao->addText('Luanda, ${data_emissao_extenso}', [], ['alignment' => 'right']);
        $seccao->addTextBreak(2);
        $seccao->addText('______________________________', [], $centro);
        $seccao->addText('A Direcção', [], $centro);

        $ficheiro = tempnam(sys_get_temp_dir(), 'modelo');
        IOFactory::createWriter($word, 'Word2007')->save($ficheiro);

        return $ficheiro;
    }
}
