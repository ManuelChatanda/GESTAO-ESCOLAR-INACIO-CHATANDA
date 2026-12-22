<?php

namespace App\Services\Modelos;

use App\Models\ModeloDocumento;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DocumentoPdf;
use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Junta um modelo aos dados de um aluno e devolve o PDF.
 */
class GeradorPdfModelo
{
    public const FONTES = [
        'helvetica' => 'Helvetica, Arial, sans-serif',
        'times' => "'Times New Roman', Times, serif",
        'courier' => "'Courier New', Courier, monospace",
        'dejavu' => "'DejaVu Sans', Verdana, sans-serif",
    ];

    private const MM_PARA_PT = 72 / 25.4;

    public function __construct(private ImagemDocumento $imagens) {}

    /** @param  array  $dados  o resultado de CamposDocumento::daMatricula() ou ::exemplo() */
    public function gerar(ModeloDocumento $modelo, array $dados, bool $previa = false): DocumentoPdf
    {
        $pdf = Pdf::setOption('isRemoteEnabled', false)
            ->setOption('isJavascriptEnabled', false)
            ->setPaper([0, 0, $modelo->largura_mm * self::MM_PARA_PT, $modelo->altura_mm * self::MM_PARA_PT]);

        $html = $modelo->formato === 'imagem'
            ? $this->htmlImagem($modelo, $dados, $pdf)
            : $this->htmlTexto($modelo, $dados);
        $pdf->loadHTML($html);

        if ($previa) {
            $this->marcarPrevia($pdf, $modelo);
        }

        return $pdf;
    }

    /** Uma pré-visualização não pode passar por documento emitido. */
    private function marcarPrevia(DocumentoPdf $pdf, ModeloDocumento $modelo): void
    {
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $w = $modelo->largura_mm * self::MM_PARA_PT;
        $h = $modelo->altura_mm * self::MM_PARA_PT;
        $texto = 'PRÉ-VISUALIZAÇÃO';
        $letra = $dompdf->getFontMetrics()->getFont('Helvetica', 'bold');
        $tamanho = min($w, $h * 1.6) / 11;
        $medida = $dompdf->getFontMetrics()->getTextWidth($texto, $letra, $tamanho);
        $tela = $dompdf->getCanvas();
        $tela->page_script(function ($pagina, $paginas, $tela) use ($w, $h, $texto, $letra, $tamanho, $medida) {
            $tela->set_opacity(0.22);
            $tela->text(($w - $medida) / 2, ($h - $tamanho) / 2, $texto, $letra, $tamanho, [0.8, 0, 0]);
            $tela->set_opacity(1);
        });
    }

    // ─── Imagem com campos ───

    private function htmlImagem(ModeloDocumento $modelo, array $dados, DocumentoPdf $pdf): string
    {
        $d = $modelo->definicao;
        $w = $modelo->largura_mm;
        $h = $modelo->altura_mm;
        $faces = ! empty($d['verso']) ? ['frente', 'verso'] : ['frente'];
        $html = '';

        foreach ($faces as $i => $face) {
            // Um pouco menos do que a folha, para o arredondamento não criar uma página em branco.
            $html .= '<div style="position: relative; overflow: hidden; width: '.($w - 0.05).'mm; height: '.($h - 0.2).'mm;'
                .($i > 0 ? ' page-break-before: always;' : '').'">';
            if ($fundo = $modelo->caminhoImagem($d['fundo'][$face] ?? null)) {
                $html .= $this->imagem($this->imagens->dataUri($fundo, $w, $h, 'esticar', fundoBranco: true), 0, 0, $w, $h);
            }
            foreach ($d['elementos'][$face] ?? [] as $e) {
                $html .= $this->elemento($e, $modelo, $dados, $pdf);
            }
            $html .= '</div>';
        }

        return $this->pagina('@page { margin: 0; } body { margin: 0; } div, img, table { margin: 0; }', $html);
    }

    private function elemento(array $e, ModeloDocumento $modelo, array $dados, DocumentoPdf $pdf): string
    {
        if ($e['tipo'] === 'texto') {
            $e['w'] = max(1, min($e['w'], $modelo->largura_mm - max(0, $e['x']))); // o texto encolhe antes de sair da folha
        }
        $caixa = "position: absolute; left: {$e['x']}mm; top: {$e['y']}mm; width: {$e['w']}mm;";

        switch ($e['tipo']) {
            case 'forma':
                $contorno = $e['contorno'] !== '' && $e['espessura'] > 0 ? "border: {$e['espessura']}mm solid {$e['contorno']};" : '';
                $borda = $contorno ? $e['espessura'] * 2 : 0;
                $w = max(0, $e['w'] - $borda);
                $h = max(0, $e['h'] - $borda);

                return "<div style=\"position: absolute; left: {$e['x']}mm; top: {$e['y']}mm; width: {$w}mm; height: {$h}mm; background-color: {$e['cor']}; {$contorno}\"></div>";
            case 'imagem':
                $caminho = $e['ficheiro'] ? $modelo->caminhoImagem($e['ficheiro']) : ($dados['imagens'][$e['campo']] ?? null);
                if (! $caminho) {
                    return $e['campo'] === 'fotografia' ? $this->semFotografia($e) : '';
                }
                [$x, $y, $w, $h] = $this->enquadrar($caminho, $e);

                return $this->imagem($this->imagens->dataUri($caminho, $w, $h, $e['modo'], $e['circular']), $x, $y, $w, $h);
            case 'tabela':
                return "<div style=\"{$caixa} ".$this->letra($e, $e['tamanho']).'">'.$this->tabelaNotas($modelo->tipo, $dados['linhas']).'</div>';
            case 'texto':
                $texto = CamposDocumento::substituir($e['texto'], $dados['texto']);
                if ($e['maiusculas']) {
                    $texto = mb_strtoupper($texto);
                }
                $tamanho = $e['encolher'] ? $this->tamanhoQueCabe($texto, $e, $pdf) : $e['tamanho'];

                return "<div style=\"{$caixa} height: {$e['h']}mm; line-height: 1.15; ".$this->letra($e, $tamanho)
                    ." text-align: {$e['alinhar']};\">".nl2br(e($texto), false).'</div>';
        }

        return '';
    }

    /** O dompdf não conhece object-fit: calcula-se aqui o rectângulo onde a imagem fica inteira e centrada. */
    private function enquadrar(string $caminho, array $e): array
    {
        if ($e['modo'] !== 'conter' || $e['circular']) {
            return [$e['x'], $e['y'], $e['w'], $e['h']];
        }
        [$pw, $ph] = getimagesize($caminho);
        $escala = min($e['w'] / $pw, $e['h'] / $ph);
        $w = $pw * $escala;
        $h = $ph * $escala;

        return [round($e['x'] + ($e['w'] - $w) / 2, 2), round($e['y'] + ($e['h'] - $h) / 2, 2), round($w, 2), round($h, 2)];
    }

    private function imagem(string $uri, float $x, float $y, float $w, float $h): string
    {
        return "<img src=\"{$uri}\" style=\"position: absolute; left: {$x}mm; top: {$y}mm; width: {$w}mm; height: {$h}mm;\">";
    }

    private function semFotografia(array $e): string
    {
        $topo = max(0, $e['h'] / 2 - 2);
        $altura = round($e['h'] - $topo - 0.2, 2);

        return "<div style=\"position: absolute; left: {$e['x']}mm; top: {$e['y']}mm; width: ".($e['w'] - 0.2)."mm; height: {$altura}mm; padding-top: {$topo}mm;"
            .' border: 0.1mm dashed #94a3b8; background-color: #f1f5f9; color: #64748b; font-size: 5pt; text-align: center; font-family: Helvetica;">Sem fotografia</div>';
    }

    private function letra(array $e, float $tamanho): string
    {
        return 'font-family: '.self::FONTES[$e['fonte']]."; font-size: {$tamanho}pt; color: {$e['cor']};"
            .($e['negrito'] ? ' font-weight: bold;' : '')
            .($e['italico'] ? ' font-style: italic;' : '');
    }

    /** Um nome comprido encolhe até caber na largura, em vez de passar por cima do que está ao lado. */
    private function tamanhoQueCabe(string $texto, array $e, DocumentoPdf $pdf): float
    {
        $medidas = $pdf->getDomPDF()->getFontMetrics();
        $familia = ['helvetica' => 'Helvetica', 'times' => 'Times', 'courier' => 'Courier', 'dejavu' => 'DejaVu Sans'][$e['fonte']];
        $estilo = trim(($e['negrito'] ? 'bold' : '').' '.($e['italico'] ? 'italic' : '')) ?: 'normal';
        $letra = $medidas->getFont($familia, str_replace(' ', '_', $estilo)) ?? $medidas->getFont($familia);
        $largura = $e['w'] * self::MM_PARA_PT;
        $altura = $e['h'] * self::MM_PARA_PT;
        $minimo = $e['tamanho'] * 0.5;
        $linhas = explode("\n", $texto);

        for ($tamanho = $e['tamanho']; $tamanho > $minimo; $tamanho -= 0.25) {
            $n = 0;
            $palavraCabe = true;
            foreach ($linhas as $linha) {
                [$partes, $cabe] = $this->contarLinhas($linha, $largura, fn ($t) => $medidas->getTextWidth($t, $letra, $tamanho));
                $n += $partes;
                $palavraCabe = $palavraCabe && $cabe;
            }
            // Numa caixa baixa cabe sempre pelo menos uma linha, mesmo que a altura desenhada seja justa.
            $cabem = max(1, (int) floor($altura / ($tamanho * 1.15) + 0.15));
            if ($palavraCabe && $n <= $cabem) {
                return $tamanho;
            }
        }

        return $minimo;
    }

    /** @return array{0: int, 1: bool} */
    private function contarLinhas(string $texto, float $largura, callable $medir): array
    {
        $n = 1;
        $actual = '';
        foreach (preg_split('/ +/', $texto) as $palavra) {
            if ($medir($palavra) > $largura) {
                return [$n, false];
            }
            $junto = $actual === '' ? $palavra : $actual.' '.$palavra;
            if ($medir($junto) > $largura) {
                $n++;
                $actual = $palavra;
            } else {
                $actual = $junto;
            }
        }

        return [$n, true];
    }

    // ─── Texto ───

    private function htmlTexto(ModeloDocumento $modelo, array $dados): string
    {
        $d = $modelo->definicao;
        $m = $d['margens'];
        // Num texto corrido, um dado em falta deixa um traço para preencher à mão, em vez de uma frase com um buraco.
        foreach (CamposDocumento::texto($modelo->tipo) as $campo => $info) {
            if (in_array($info['grupo'], ['Aluno', 'Matrícula'], true) && trim((string) ($dados['texto'][$campo] ?? '')) === '') {
                $dados['texto'][$campo] = '____________';
            }
        }
        $css = "@page { margin: {$m['cima']}mm {$m['direita']}mm {$m['baixo']}mm {$m['esquerda']}mm; }"
            .' body { margin: 0; font-family: '.self::FONTES[$d['fonte']]."; font-size: {$d['tamanho']}pt; line-height: 1.4; color: #000; }"
            .' p, h1, h2, h3, h4 { margin: 0 0 6pt; } table { border-collapse: collapse; } td, th { padding: 1mm 2mm; vertical-align: top; }'
            .' hr { border: 0; border-top: 0.75pt solid #000; } ul, ol { margin: 0 0 6pt; }'
            .' .notas { width: 100%; margin: 6pt 0; } .notas td, .notas th { border: 0.75pt solid #555; }';

        $html = '';
        if ($fundo = $modelo->caminhoImagem($d['fundo'] ?? null)) {
            $uri = $this->imagens->dataUri($fundo, $modelo->largura_mm, $modelo->altura_mm, 'esticar', fundoBranco: true);
            $html .= "<img src=\"{$uri}\" style=\"position: fixed; z-index: -1; top: -{$m['cima']}mm; left: -{$m['esquerda']}mm; width: {$modelo->largura_mm}mm; height: {$modelo->altura_mm}mm;\">";
        }
        if ($d['rodape'] !== '') {
            $descida = max(0, $m['baixo'] - 6);
            $html .= "<div style=\"position: fixed; bottom: -{$descida}mm; left: 0; right: 0;\">".$this->preencher($d['rodape'], $modelo, $dados).'</div>';
        }

        return $this->pagina($css, $html.$this->preencher($d['html'], $modelo, $dados));
    }

    /** Troca marcas e imagens no próprio documento, para que nenhum dado do aluno seja lido como HTML. */
    private function preencher(string $html, ModeloDocumento $modelo, array $dados): string
    {
        [$documento, $raiz] = LimpadorHtml::abrir($html);
        $x = new DOMXPath($documento);

        foreach (iterator_to_array($x->query('//tr[not(.//table)]')) as $linha) {
            if (! $this->temMarca($linha->textContent, 'disciplina')) {
                continue;
            }
            foreach ($dados['linhas'] as $valores) {
                $copia = $linha->cloneNode(true);
                $this->trocarTexto($copia, $valores);
                $linha->parentNode->insertBefore($copia, $linha);
            }
            $linha->parentNode->removeChild($linha);
        }

        foreach (iterator_to_array($x->query('//text()')) as $no) {
            if ($this->temMarca($no->nodeValue, 'tabela_notas')) {
                $this->inserirTabela($documento, $no, $modelo->tipo, $dados['linhas']);
            }
        }

        foreach (iterator_to_array($x->query('//img')) as $img) {
            $this->preencherImagem($img, $modelo, $dados);
        }

        // As marcas de imagem escritas no meio do texto usam um tamanho normal.
        foreach (iterator_to_array($x->query('//text()')) as $no) {
            $this->imagensNoTexto($documento, $no, $modelo, $dados);
        }
        $this->trocarTexto($raiz, $dados['texto']);

        return LimpadorHtml::fechar($documento, $raiz);
    }

    private function temMarca(string $texto, string $campo): bool
    {
        preg_match_all('/\$\{([^{}]{1,60})\}/u', $texto, $m);

        return in_array($campo, array_map([CamposDocumento::class, 'normalizar'], $m[1]), true);
    }

    private function trocarTexto(\DOMNode $no, array $valores): void
    {
        $x = new DOMXPath($no->ownerDocument);
        foreach (iterator_to_array($x->query('.//text()', $no)) as $texto) {
            if (str_contains($texto->nodeValue, '${')) {
                $texto->nodeValue = CamposDocumento::substituir($texto->nodeValue, $valores);
            }
        }
    }

    private function imagensNoTexto(DOMDocument $documento, \DOMText $no, ModeloDocumento $modelo, array $dados): void
    {
        $partes = preg_split('/(\$\{[^{}]{1,60}\})/u', $no->nodeValue, -1, PREG_SPLIT_DELIM_CAPTURE);
        $trocou = false;
        $novos = [];
        foreach ($partes as $parte) {
            $campo = str_starts_with($parte, '${') ? CamposDocumento::normalizar(substr($parte, 2, -1)) : null;
            if ($campo && array_key_exists($campo, CamposDocumento::imagens())) {
                $img = $documento->createElement('img');
                $img->setAttribute('data-campo', $campo);
                $img->setAttribute('style', $campo === 'fotografia' ? 'width: 30mm; height: 40mm' : 'width: 28mm');
                $novos[] = $img;
                $trocou = true;
            } elseif ($parte !== '') {
                $novos[] = $documento->createTextNode($parte);
            }
        }
        if (! $trocou) {
            return;
        }
        foreach ($novos as $novo) {
            $no->parentNode->insertBefore($novo, $no);
            if ($novo instanceof DOMElement) {
                $this->preencherImagem($novo, $modelo, $dados);
            }
        }
        $no->parentNode->removeChild($no);
    }

    private function preencherImagem(DOMElement $img, ModeloDocumento $modelo, array $dados): void
    {
        $campo = $img->getAttribute('data-campo');
        $caminho = $campo !== '' ? ($dados['imagens'][$campo] ?? null) : $modelo->caminhoImagem($img->getAttribute('data-ficheiro'));
        if (! $caminho) {
            $img->parentNode->removeChild($img);

            return;
        }

        [$pw, $ph] = getimagesize($caminho);
        $estilo = $img->getAttribute('style');
        $w = $this->medida($estilo, 'width', $modelo->largura_mm);
        $h = $this->medida($estilo, 'height', $modelo->altura_mm);
        if (! $w && ! $h) {
            $w = 30.0;
        }
        $w = $w ?: $h * $pw / $ph;
        $h = $h ?: $w * $ph / $pw;
        $resto = trim(preg_replace('/(^|;)\s*(width|height)\s*:[^;]*/i', '', $estilo), '; ');

        // A fotografia corta-se para encher a moldura; as outras imagens ficam como foram desenhadas.
        $img->setAttribute('src', $this->imagens->dataUri($caminho, $w, $h, $campo === 'fotografia' ? 'cobrir' : 'esticar'));
        $img->setAttribute('style', 'width: '.round($w, 2).'mm; height: '.round($h, 2).'mm'.($resto !== '' ? '; '.$resto : ''));
        $img->removeAttribute('data-campo');
        $img->removeAttribute('data-ficheiro');
    }

    private function medida(string $estilo, string $nome, float $folha): ?float
    {
        if (! preg_match('/(?:^|;)\s*'.$nome.'\s*:\s*([\d.]+)\s*(mm|cm|in|pt|px|%)/i', $estilo, $m)) {
            return null;
        }
        $mm = (float) $m[1] * ['mm' => 1, 'cm' => 10, 'in' => 25.4, 'pt' => 25.4 / 72, 'px' => 25.4 / 96, '%' => $folha / 100][strtolower($m[2])];

        return $mm > 0 ? min($mm, 450) : null;
    }

    private function inserirTabela(DOMDocument $documento, \DOMText $no, string $tipo, array $linhas): void
    {
        $no->nodeValue = preg_replace_callback(
            '/\$\{([^{}]{1,60})\}/u',
            fn ($m) => CamposDocumento::normalizar($m[1]) === 'tabela_notas' ? '' : $m[0],
            $no->nodeValue
        );
        // Uma tabela não pode ficar dentro de um parágrafo: entra antes dele.
        $alvo = $no;
        for ($pai = $no->parentNode; $pai instanceof DOMElement; $pai = $pai->parentNode) {
            if (in_array($pai->tagName, ['p', 'h1', 'h2', 'h3', 'h4'], true)) {
                $alvo = $pai;
            } elseif (! in_array($pai->tagName, ['span', 'b', 'strong', 'i', 'em', 'u', 's', 'font'], true)) {
                break;
            }
        }
        $outro = new DOMDocument('1.0', 'UTF-8');
        $outro->loadXML('<?xml version="1.0" encoding="UTF-8"?>'.$this->tabelaNotas($tipo, $linhas));
        $alvo->parentNode->insertBefore($documento->importNode($outro->documentElement, true), $alvo);
        if (trim(str_replace("\u{A0}", ' ', $alvo->textContent)) === '') {
            $alvo->parentNode->removeChild($alvo);
        }
    }

    private function tabelaNotas(string $tipo, array $linhas): string
    {
        $colunas = $tipo === 'boletim'
            ? ['disciplina' => 'Disciplina', 'nota' => 'Nota', 'situacao' => 'Situação', 'apreciacao' => 'Apreciação']
            : ['disciplina' => 'Disciplina', 'nota_1' => '1.º Trimestre', 'nota_2' => '2.º Trimestre', 'nota_3' => '3.º Trimestre'];
        $borda = 'border: 0.75pt solid #555; padding: 0.8mm 1.5mm;';
        $celula = function (string $etiqueta, string $texto, string $campo) use ($borda) {
            $centro = in_array($campo, ['disciplina', 'apreciacao'], true) ? 'left' : 'center';
            $fundo = $etiqueta === 'th' ? ' background-color: #e5e7eb;' : '';

            return "<{$etiqueta} style=\"{$borda} text-align: {$centro};{$fundo}\">".htmlspecialchars($texto, ENT_XML1 | ENT_SUBSTITUTE)."</{$etiqueta}>";
        };

        $html = '<table class="notas" style="width: 100%; border-collapse: collapse;"><tbody><tr>';
        foreach ($colunas as $campo => $titulo) {
            $html .= $celula('th', $titulo, $campo);
        }
        $html .= '</tr>';
        foreach ($linhas as $linha) {
            $html .= '<tr>';
            foreach (array_keys($colunas) as $campo) {
                $html .= $celula('td', (string) ($linha[$campo] ?? '—'), $campo);
            }
            $html .= '</tr>';
        }
        if ($linhas === []) {
            $html .= '<tr><td colspan="4" style="'.$borda.'">Não há disciplinas configuradas para esta matrícula.</td></tr>';
        }

        return $html.'</tbody></table>';
    }

    private function pagina(string $css, string $corpo): string
    {
        return '<!doctype html><html lang="pt-AO"><head><meta charset="utf-8"><style>'.$css.'</style></head><body>'.$corpo.'</body></html>';
    }
}
