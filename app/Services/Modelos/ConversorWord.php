<?php

namespace App\Services\Modelos;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * Lê um .docx e transforma-o no HTML editável do sistema. O ficheiro Word não é guardado nem volta a ser usado.
 *
 * Mantém texto, letras, cores, alinhamentos, espaços, tabelas, listas, imagens, cabeçalho, rodapé e tamanho da folha.
 */
class ConversorWord
{
    private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const BYTES_MAXIMOS = 60 * 1024 * 1024;

    private ZipArchive $zip;

    private string $tipo;

    private string $pastaImagens;

    private array $estilos = [];

    private array $textoBase = [];

    private array $paragrafoBase = [];

    private array $listas = [];

    private array $contadores = [];

    private array $relacoes = [];

    private array $avisos = [];

    private array $folha = ['w' => 210.0, 'h' => 297.0];

    private ?string $fundo = null;

    private bool $quebraPagina = false;

    /** Imagens e caixas de texto flutuantes, escritas antes do parágrafo a que estão presas. */
    private string $flutuantes = '';

    public function __construct(private ImagemDocumento $imagens) {}

    /**
     * @return array{html: string, rodape: string, largura: float, altura: float, margens: array, fundo: ?string, avisos: string[]}
     */
    public function converter(string $ficheiro, string $tipo, string $pastaImagens): array
    {
        $this->tipo = $tipo;
        $this->pastaImagens = $pastaImagens;
        $this->zip = new ZipArchive;
        if ($this->zip->open($ficheiro) !== true || $this->zip->locateName('word/document.xml') === false) {
            $this->recusar('O ficheiro não é um documento Word (.docx) válido. Os .doc antigos têm de ser guardados como .docx.');
        }
        $total = 0;
        for ($i = 0; $i < $this->zip->numFiles; $i++) {
            $total += $this->zip->statIndex($i)['size'] ?? 0;
        }
        if ($total > self::BYTES_MAXIMOS) {
            $this->recusar('O documento Word é demasiado grande. Reduza as imagens e tente de novo.');
        }

        $this->lerEstilos();
        $this->lerListas();

        $corpo = $this->xml('word/document.xml')->getElementsByTagNameNS(self::W, 'body')->item(0);
        $seccao = $this->filho($corpo, 'sectPr');
        $margens = $this->lerFolha($seccao);

        $cabecalho = $this->parte($seccao, 'headerReference');
        $rodape = $this->parte($seccao, 'footerReference');
        $this->relacoes = $this->lerRelacoes('word/document.xml');
        $html = $this->blocos($corpo);
        $this->zip->close();

        $html = $this->semVaziosNoFim($html);
        if ($cabecalho !== '') {
            $html = $cabecalho."\n".$html;
        }
        if (trim(strip_tags($html, '<img>')) === '' && $this->fundo === null) {
            $this->recusar('O documento Word está vazio.');
        }

        return [
            'html' => LimpadorHtml::limpar($html),
            'rodape' => LimpadorHtml::limpar($rodape),
            'largura' => round($this->folha['w'], 2),
            'altura' => round($this->folha['h'], 2),
            'margens' => $margens,
            'fundo' => $this->fundo,
            'avisos' => array_values(array_unique($this->avisos)),
        ];
    }

    // ─── Leitura do pacote ───

    private function xml(string $nome): ?DOMDocument
    {
        $conteudo = $this->zip->getFromName($nome);
        if ($conteudo === false) {
            return null;
        }
        if (stripos($conteudo, '<!DOCTYPE') !== false) {
            $this->recusar('O documento Word contém conteúdo não permitido.');
        }
        $documento = new DOMDocument;
        $anterior = libxml_use_internal_errors(true);
        $valido = $documento->loadXML($conteudo, LIBXML_NONET | LIBXML_PARSEHUGE);
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);
        if (! $valido) {
            $this->recusar('O documento Word está danificado.');
        }

        return $documento;
    }

    private function recusar(string $mensagem): never
    {
        throw ValidationException::withMessages(['word' => $mensagem]);
    }

    private function lerRelacoes(string $parte): array
    {
        $xml = $this->xml(dirname($parte).'/_rels/'.basename($parte).'.rels');
        $relacoes = [];
        foreach ($xml?->getElementsByTagName('Relationship') ?? [] as $r) {
            if ($r->getAttribute('TargetMode') !== 'External') {
                $alvo = $r->getAttribute('Target');
                $relacoes[$r->getAttribute('Id')] = str_starts_with($alvo, '/') ? ltrim($alvo, '/') : 'word/'.$alvo;
            }
        }

        return $relacoes;
    }

    private function lerFolha(?DOMElement $seccao): array
    {
        $mm = fn (?string $v, float $padrao) => is_numeric($v) ? round((float) $v / 1440 * 25.4, 2) : $padrao;
        $tamanho = $this->filho($seccao, 'pgSz');
        $this->folha = ['w' => $mm($this->attr($tamanho, 'w'), 210), 'h' => $mm($this->attr($tamanho, 'h'), 297)];
        $m = $this->filho($seccao, 'pgMar');
        $margens = [
            'cima' => $mm($this->attr($m, 'top'), 25),
            'direita' => $mm($this->attr($m, 'right'), 25),
            'baixo' => $mm($this->attr($m, 'bottom'), 25),
            'esquerda' => $mm($this->attr($m, 'left'), 25),
        ];
        if ($this->filho($seccao, 'headerReference')) {
            // O cabeçalho do Word começa acima da margem do texto.
            $margens['cima'] = min($margens['cima'], $mm($this->attr($m, 'header'), 12.5));
        }
        if ($this->filho($seccao, 'pgBorders')) {
            $this->avisos[] = 'A moldura da página não é importada. Pode juntá-la como imagem de fundo.';
        }

        return array_map(fn ($v) => min(80, max(0, $v)), $margens);
    }

    /** Cabeçalho ou rodapé. Usa o da primeira página, se o documento o tiver activado. */
    private function parte(?DOMElement $seccao, string $nome): string
    {
        $ligacoes = $this->lerRelacoes('word/document.xml');
        $primeira = $this->filho($seccao, 'titlePg') !== null;
        $escolhido = null;
        foreach ($this->filhos($seccao, $nome) as $ref) {
            $tipo = $this->attr($ref, 'type') ?: 'default';
            if ($tipo === ($primeira ? 'first' : 'default') || ($tipo === 'default' && ! $escolhido)) {
                $escolhido = $ref->getAttributeNS(self::R, 'id');
            }
        }
        $ficheiro = $ligacoes[$escolhido] ?? null;
        $xml = $ficheiro ? $this->xml($ficheiro) : null;
        if (! $xml) {
            return '';
        }
        $this->relacoes = $this->lerRelacoes($ficheiro);
        $html = $this->semVaziosNoFim($this->blocos($xml->documentElement));

        return trim(strip_tags($html, '<img>')) === '' ? '' : $html;
    }

    private function lerEstilos(): void
    {
        $this->textoBase = ['tamanho' => 10.0, 'fonte' => 'helvetica'];
        $xml = $this->xml('word/styles.xml');
        if (! $xml) {
            return;
        }
        $x = new DOMXPath($xml);
        $x->registerNamespace('w', self::W);
        $this->textoBase = $this->texto($x->query('//w:docDefaults/w:rPrDefault/w:rPr')->item(0)) + $this->textoBase;
        $this->paragrafoBase = $this->paragrafo($x->query('//w:docDefaults/w:pPrDefault/w:pPr')->item(0));

        foreach ($x->query('//w:style') as $estilo) {
            $this->estilos[$this->attr($estilo, 'styleId')] = [
                'pai' => $this->attr($this->filho($estilo, 'basedOn'), 'val'),
                'tipo' => $this->attr($estilo, 'type'),
                'padrao' => $this->attr($estilo, 'default') === '1',
                'texto' => $this->texto($this->filho($estilo, 'rPr')),
                'paragrafo' => $this->paragrafo($this->filho($estilo, 'pPr')),
                'tabela' => $this->bordas($this->filho($this->filho($estilo, 'tblPr'), 'tblBorders')),
            ];
        }
    }

    private function doEstilo(?string $id, string $parte, int $nivel = 0): array
    {
        if (! $id || ! isset($this->estilos[$id]) || $nivel > 12) {
            return [];
        }

        return $this->estilos[$id][$parte] + $this->doEstilo($this->estilos[$id]['pai'], $parte, $nivel + 1);
    }

    private function estiloPadrao(): ?string
    {
        foreach ($this->estilos as $id => $estilo) {
            if ($estilo['padrao'] && $estilo['tipo'] === 'paragraph') {
                return (string) $id;
            }
        }

        return null;
    }

    private function lerListas(): void
    {
        $xml = $this->xml('word/numbering.xml');
        if (! $xml) {
            return;
        }
        $abstractas = [];
        foreach ($xml->getElementsByTagNameNS(self::W, 'abstractNum') as $a) {
            foreach ($this->filhos($a, 'lvl') as $nivel) {
                $abstractas[$this->attr($a, 'abstractNumId')][(int) $this->attr($nivel, 'ilvl')] = [
                    'formato' => $this->attr($this->filho($nivel, 'numFmt'), 'val') ?: 'decimal',
                    'texto' => $this->attr($this->filho($nivel, 'lvlText'), 'val') ?? '%1.',
                    'inicio' => (int) ($this->attr($this->filho($nivel, 'start'), 'val') ?? 1),
                    'paragrafo' => $this->paragrafo($this->filho($nivel, 'pPr')),
                ];
            }
        }
        foreach ($xml->getElementsByTagNameNS(self::W, 'num') as $n) {
            $this->listas[$this->attr($n, 'numId')] = $abstractas[$this->attr($this->filho($n, 'abstractNumId'), 'val')] ?? [];
        }
    }

    // ─── Propriedades ───

    private function texto(?DOMElement $rPr): array
    {
        $p = [];
        foreach ($rPr ? $this->filhos($rPr) : [] as $el) {
            $val = $this->attr($el, 'val');
            $ligado = ! in_array($val, ['0', 'false', 'off', 'none'], true);
            switch ($el->localName) {
                case 'b': $p['negrito'] = $ligado; break;
                case 'i': $p['italico'] = $ligado; break;
                case 'u': $p['sublinhado'] = $ligado; break;
                case 'strike': $p['riscado'] = $ligado; break;
                case 'caps': $p['maiusculas'] = $ligado; break;
                case 'sz': $p['tamanho'] = (float) $val / 2; break;
                case 'color':
                    if (preg_match('/^[0-9A-Fa-f]{6}$/', (string) $val)) {
                        $p['cor'] = '#'.$val;
                    }
                    break;
                case 'shd':
                    if (preg_match('/^[0-9A-Fa-f]{6}$/', (string) $this->attr($el, 'fill'))) {
                        $p['realce'] = '#'.$this->attr($el, 'fill');
                    }
                    break;
                case 'vertAlign':
                    $p['posicao'] = ['superscript' => 'super', 'subscript' => 'sub'][$val] ?? 'baseline';
                    break;
                case 'rFonts':
                    if ($nome = $this->attr($el, 'ascii') ?: $this->attr($el, 'hAnsi')) {
                        $p['fonte'] = $this->fonte($nome);
                        $p['estreita'] = (bool) preg_match('/calibri|carlito|aptos/i', $nome);
                    } elseif ($this->attr($el, 'asciiTheme')) {
                        $p['fonte'] = 'helvetica';
                        $p['estreita'] = true; // os temas do Word usam Calibri ou Aptos
                    }
                    break;
            }
        }

        return $p;
    }

    private function fonte(string $nome): string
    {
        if (! preg_match('/^(arial|helvetica|calibri|carlito|aptos|times|cambria|courier|liberation|symbol|wingdings)/i', $nome)) {
            $this->avisos[] = "A letra “{$nome}” não existe nos PDFs do sistema e foi trocada por uma parecida.";
        }

        return match (true) {
            (bool) preg_match('/times|cambria|garamond|georgia|roman|serif|book|palatino|corsiva|script/i', $nome) => 'times',
            (bool) preg_match('/courier|consolas|mono/i', $nome) => 'courier',
            default => 'helvetica',
        };
    }

    private function paragrafo(?DOMElement $pPr): array
    {
        $p = [];
        foreach ($pPr ? $this->filhos($pPr) : [] as $el) {
            $num = fn (string $a) => is_numeric($this->attr($el, $a)) ? (float) $this->attr($el, $a) / 20 : null;
            switch ($el->localName) {
                case 'jc':
                    $p['alinhar'] = ['center' => 'center', 'right' => 'right', 'end' => 'right', 'both' => 'justify', 'distribute' => 'justify'][$this->attr($el, 'val')] ?? 'left';
                    break;
                case 'spacing':
                    $p += array_filter(['antes' => $num('before'), 'depois' => $num('after')], fn ($v) => $v !== null);
                    if (is_numeric($linha = $this->attr($el, 'line'))) {
                        $p['linha'] = in_array($this->attr($el, 'lineRule'), ['exact', 'atLeast'], true)
                            ? round($linha / 20, 1).'pt'
                            : (string) round($linha / 240 * 1.17, 2); // a linha simples do Word mede cerca de 1,17
                    }
                    break;
                case 'ind':
                    $p += array_filter(['esquerda' => $num('left') ?? $num('start'), 'direita' => $num('right') ?? $num('end')], fn ($v) => $v !== null);
                    if (($recuo = $num('hanging')) !== null) {
                        $p['primeira'] = -$recuo;
                    } elseif (($avanco = $num('firstLine')) !== null) {
                        $p['primeira'] = $avanco;
                    }
                    break;
                case 'pageBreakBefore':
                    $p['novaPagina'] = $this->attr($el, 'val') !== '0';
                    break;
                case 'pBdr':
                    $p['bordas'] = $this->bordas($el);
                    break;
                case 'shd':
                    if (preg_match('/^[0-9A-Fa-f]{6}$/', (string) $this->attr($el, 'fill'))) {
                        $p['realce'] = '#'.$this->attr($el, 'fill');
                    }
                    break;
            }
        }

        return $p;
    }

    private function bordas(?DOMElement $el): array
    {
        $bordas = [];
        foreach ($el ? $this->filhos($el) : [] as $b) {
            $lado = ['start' => 'left', 'end' => 'right'][$b->localName] ?? $b->localName;
            $val = $this->attr($b, 'val');
            if (in_array($val, ['nil', 'none', null], true)) {
                $bordas[$lado] = 'none';

                continue;
            }
            $cor = $this->attr($b, 'color');
            $bordas[$lado] = sprintf(
                '%spt %s %s',
                max(0.5, round((float) $this->attr($b, 'sz') / 8, 2)) * ($val === 'double' ? 3 : 1),
                ['double' => 'double', 'dotted' => 'dotted', 'dashed' => 'dashed'][$val] ?? 'solid',
                preg_match('/^[0-9A-Fa-f]{6}$/', (string) $cor) ? '#'.$cor : '#000000'
            );
        }

        return $bordas;
    }

    private function cssTexto(array $p, array $base = []): string
    {
        $css = [];
        $mudou = fn (string $k) => array_key_exists($k, $p) && $p[$k] !== ($base[$k] ?? null);
        if ($mudou('negrito') && ($p['negrito'] || ! empty($base['negrito']))) {
            $css[] = 'font-weight: '.($p['negrito'] ? 'bold' : 'normal');
        }
        if ($mudou('italico') && ($p['italico'] || ! empty($base['italico']))) {
            $css[] = 'font-style: '.($p['italico'] ? 'italic' : 'normal');
        }
        $linhas = array_filter([! empty($p['sublinhado']) ? 'underline' : null, ! empty($p['riscado']) ? 'line-through' : null]);
        if ($linhas) {
            $css[] = 'text-decoration: '.implode(' ', $linhas);
        }
        if ($mudou('maiusculas')) {
            $css[] = 'text-transform: '.($p['maiusculas'] ? 'uppercase' : 'none');
        }
        if ($mudou('tamanho') || $mudou('estreita')) {
            // A Calibri é mais estreita do que a Helvetica: reduz-se um pouco para as linhas partirem no mesmo sítio.
            $css[] = 'font-size: '.round(($p['tamanho'] ?? 11) * (! empty($p['estreita']) ? 0.93 : 1), 1).'pt';
        }
        if ($mudou('fonte')) {
            $css[] = 'font-family: '.GeradorPdfModelo::FONTES[$p['fonte']];
        }
        if ($mudou('cor')) {
            $css[] = 'color: '.$p['cor'];
        }
        if ($mudou('realce')) {
            $css[] = 'background-color: '.$p['realce'];
        }
        if (! empty($p['posicao']) && $p['posicao'] !== 'baseline') {
            $css[] = 'vertical-align: '.$p['posicao'].'; font-size: 70%';
        }

        return implode('; ', $css);
    }

    // ─── Conteúdo ───

    private function blocos(DOMElement $pai): string
    {
        $html = '';
        foreach ($this->filhos($pai) as $el) {
            $html .= match ($el->localName) {
                'p' => $this->blocoParagrafo($el),
                'tbl' => $this->blocoTabela($el),
                'sdt' => ($c = $this->filho($el, 'sdtContent')) ? $this->blocos($c) : '',
                default => '',
            };
        }

        return $html;
    }

    private function blocoParagrafo(DOMElement $p): string
    {
        $pPr = $this->filho($p, 'pPr');
        $idEstilo = $this->attr($this->filho($pPr, 'pStyle'), 'val') ?: $this->estiloPadrao();
        $props = $this->paragrafo($pPr);
        $prefixo = '';
        $numPr = $this->filho($pPr, 'numPr');
        if ($numPr && ($nivel = $this->nivelLista($numPr))) {
            $prefixo = $this->marcador($numPr, $nivel);
            $props += $nivel['paragrafo'];
        }
        $props += $this->doEstilo($idEstilo, 'paragrafo') + $this->paragrafoBase;
        $texto = $this->doEstilo($idEstilo, 'texto') + $this->textoBase;

        $this->juntarMarcas($p);
        $guardadas = $this->flutuantes;
        $this->flutuantes = '';
        $novaPagina = $this->quebraPagina || ! empty($props['novaPagina']);
        $this->quebraPagina = false;
        $interior = $this->trechos($p, $texto);
        $antes = $this->flutuantes;
        $this->flutuantes = $guardadas;

        $css = array_filter([
            'margin-top: '.($props['antes'] ?? 0).'pt',
            'margin-bottom: '.($props['depois'] ?? 0).'pt',
            isset($props['alinhar']) ? 'text-align: '.$props['alinhar'] : null,
            isset($props['linha']) ? 'line-height: '.$props['linha'] : 'line-height: 1.17',
            ! empty($props['esquerda']) ? 'margin-left: '.$props['esquerda'].'pt' : null,
            ! empty($props['direita']) ? 'margin-right: '.$props['direita'].'pt' : null,
            ! empty($props['primeira']) ? 'text-indent: '.$props['primeira'].'pt' : null,
            ! empty($props['realce']) ? 'background-color: '.$props['realce'] : null,
            $novaPagina ? 'page-break-before: always' : null,
            $this->cssTexto($texto),
        ]);
        foreach ($props['bordas'] ?? [] as $lado => $borda) {
            if (in_array($lado, ['top', 'bottom', 'left', 'right'], true) && $borda !== 'none') {
                $css[] = "border-{$lado}: {$borda}";
            }
        }

        if ($interior === '' && $prefixo === '') {
            if ($antes !== '') {
                return $antes; // o parágrafo só servia de âncora
            }
            $interior = '&nbsp;';
        }

        return $antes.'<p style="'.e(implode('; ', $css)).'">'.$prefixo.$interior."</p>\n";
    }

    /** O Word parte muitas vezes "${nome}" em pedaços. Junta-os e aceita também {{nome}} e «nome». */
    private function juntarMarcas(DOMElement $p): void
    {
        $nos = [];
        foreach ($p->getElementsByTagNameNS(self::W, 't') as $t) {
            if ($this->paragrafoDe($t) === $p) {
                $nos[] = $t;
            }
        }
        $textos = array_map(fn ($t) => $t->textContent, $nos);
        $completo = implode('', $textos);
        if (! preg_match_all('/\$\s?\{[^{}]{1,60}\}|\{\{[^{}]{1,60}\}\}|«[^«»]{1,60}»/u', $completo, $m, PREG_OFFSET_CAPTURE)) {
            return;
        }
        foreach (array_reverse($m[0]) as [$marca, $posicao]) {
            $nome = CamposDocumento::normalizar(trim($marca, '${}«» '));
            $nova = $marca[0] === '$' || in_array($nome, CamposDocumento::marcas($this->tipo), true)
                ? '${'.(in_array($nome, CamposDocumento::marcas($this->tipo), true) ? $nome : trim($marca, '${} ')).'}'
                : $marca;
            $inicio = 0;
            $fim = $posicao + strlen($marca);
            $escrito = false;
            foreach ($textos as $i => $texto) {
                $a = max($posicao, $inicio) - $inicio;
                $b = min($fim, $inicio + strlen($texto)) - $inicio;
                $inicio += strlen($texto);
                if ($a < $b) {
                    $textos[$i] = substr($texto, 0, $a).($escrito ? '' : $nova).substr($texto, $b);
                    $escrito = true;
                }
            }
        }
        foreach ($nos as $i => $t) {
            $t->textContent = $textos[$i];
        }
    }

    private function paragrafoDe(DOMElement $el): ?DOMElement
    {
        do {
            $el = $el->parentNode;
        } while ($el instanceof DOMElement && ! ($el->localName === 'p' && $el->namespaceURI === self::W));

        return $el instanceof DOMElement ? $el : null;
    }

    private function trechos(DOMElement $pai, array $base): string
    {
        $html = '';
        foreach ($this->filhos($pai) as $el) {
            $html .= match ($el->localName) {
                'r' => $this->trecho($el, $base),
                'hyperlink', 'ins', 'smartTag', 'fldSimple', 'sdtContent' => $this->trechos($el, $base),
                'sdt' => ($c = $this->filho($el, 'sdtContent')) ? $this->trechos($c, $base) : '',
                default => '',
            };
        }

        return $html;
    }

    private function trecho(DOMElement $r, array $base): string
    {
        $rPr = $this->filho($r, 'rPr');
        $props = $this->texto($rPr)
            + $this->doEstilo($this->attr($this->filho($rPr, 'rStyle'), 'val'), 'texto');
        $html = '';
        foreach (iterator_to_array($r->childNodes) as $el) {
            if (! $el instanceof DOMElement) {
                continue;
            }
            $html .= match ($el->localName) {
                't' => $this->comEspacos($el->textContent),
                'tab' => str_repeat('&nbsp;', 8),
                'noBreakHyphen' => '-',
                'cr' => '<br>',
                'br' => $this->quebra($el),
                'drawing', 'pict', 'AlternateContent', 'object' => $this->desenho($el),
                default => '',
            };
        }
        if ($html === '') {
            return '';
        }
        $css = $this->cssTexto($props, $base);

        return $css === '' ? $html : '<span style="'.e($css).'">'.$html.'</span>';
    }

    /** O HTML junta os espaços seguidos; no Word contam todos. */
    private function comEspacos(string $texto): string
    {
        return preg_replace_callback('/ {2,}/', fn ($m) => str_repeat('&nbsp;', strlen($m[0]) - 1).' ', e($texto));
    }

    private function quebra(DOMElement $br): string
    {
        if ($this->attr($br, 'type') === 'page') {
            $this->quebraPagina = true;

            return '';
        }

        return '<br>';
    }

    private function desenho(DOMElement $el): string
    {
        // AlternateContent traz o mesmo desenho em dois formatos; basta o primeiro.
        if ($el->localName === 'AlternateContent') {
            $escolha = null;
            foreach ($el->childNodes as $filho) {
                if ($filho instanceof DOMElement && ($escolha === null || $filho->localName === 'Choice')) {
                    $escolha = $filho;
                }
            }
            if (! $escolha) {
                return '';
            }
            $html = '';
            foreach ($escolha->childNodes as $filho) {
                $html .= $filho instanceof DOMElement ? $this->desenho($filho) : '';
            }

            return $html;
        }

        $caixas = $el->getElementsByTagNameNS(self::W, 'txbxContent');
        if ($caixas->length > 0) {
            $this->avisos[] = 'As caixas de texto do Word passaram a texto normal. Confirme a posição.';
            $this->flutuantes .= $this->blocos($caixas->item(0));

            return '';
        }

        $x = new DOMXPath($el->ownerDocument);
        $blip = $x->query('.//*[local-name()="blip"]', $el)->item(0);
        $id = $blip?->getAttributeNS(self::R, 'embed');
        if ($blip) {
            $extensao = $x->query('.//*[local-name()="extent"]', $el)->item(0);
            $w = (float) $extensao?->getAttribute('cx') / 36000;
            $h = (float) $extensao?->getAttribute('cy') / 36000;
        } else {
            $dados = $x->query('.//*[local-name()="imagedata"]', $el)->item(0);
            $id = $dados?->getAttributeNS(self::R, 'id');
            $forma = $dados?->parentNode instanceof DOMElement ? $dados->parentNode->getAttribute('style') : '';
            $medida = fn (string $n) => preg_match('/(?:^|;)\s*'.$n.':\s*([\d.]+)(pt|in|cm|mm)?/', $forma, $m)
                ? (float) $m[1] * (['in' => 25.4, 'cm' => 10, 'mm' => 1][$m[2] ?? 'pt'] ?? 25.4 / 72) : 0;
            $w = $medida('width');
            $h = $medida('height');
        }
        if (! $id) {
            $this->avisos[] = 'As formas e linhas desenhadas no Word não são importadas.';

            return '';
        }

        $ficheiro = $this->guardarImagem($this->relacoes[$id] ?? '');
        if (! $ficheiro) {
            return '';
        }
        $ancora = $x->query('.//*[local-name()="anchor"]', $el)->item(0);
        if ($ancora && $w >= $this->folha['w'] * 0.9 && $h >= $this->folha['h'] * 0.85) {
            $this->fundo ??= $ficheiro;

            return '';
        }

        $estilo = 'width: '.round($w ?: 30, 1).'mm'.($h ? '; height: '.round($h, 1).'mm' : '');
        if (! $ancora) {
            return '<img data-ficheiro="'.$ficheiro.'" style="'.$estilo.'">';
        }
        $lado = $this->ladoAncora($x, $ancora, $w);
        $this->flutuantes .= $lado === 'center'
            ? '<p style="text-align: center"><img data-ficheiro="'.$ficheiro.'" style="'.$estilo.'"></p>'
            : '<img data-ficheiro="'.$ficheiro.'" style="'.$estilo.'; float: '.$lado.'">';

        return '';
    }

    private function ladoAncora(DOMXPath $x, DOMElement $ancora, float $w): string
    {
        $alinhar = trim((string) $x->query('./*[local-name()="positionH"]/*[local-name()="align"]', $ancora)->item(0)?->textContent);
        if ($alinhar !== '') {
            return ['center' => 'center', 'right' => 'right', 'outside' => 'right'][$alinhar] ?? 'left';
        }
        $desvio = (float) $x->query('./*[local-name()="positionH"]/*[local-name()="posOffset"]', $ancora)->item(0)?->textContent / 36000;
        $relativo = $x->query('./*[local-name()="positionH"]', $ancora)->item(0)?->getAttribute('relativeFrom');
        $meio = ($relativo === 'page' ? $desvio : $desvio + 25) + $w / 2;

        return match (true) {
            $meio < $this->folha['w'] * 0.4 => 'left',
            $meio > $this->folha['w'] * 0.6 => 'right',
            default => 'center',
        };
    }

    private function guardarImagem(string $caminho): ?string
    {
        $conteudo = $caminho !== '' ? $this->zip->getFromName($caminho) : false;
        if ($conteudo === false) {
            return null;
        }
        $temporario = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($temporario, $conteudo);
        try {
            return $this->imagens->guardar($temporario, $this->pastaImagens);
        } catch (ValidationException) {
            $this->avisos[] = 'Uma imagem do Word está num formato que não se consegue usar ('.strtoupper(pathinfo($caminho, PATHINFO_EXTENSION)).'). Junte-a de novo em PNG ou JPG.';

            return null;
        } finally {
            @unlink($temporario);
        }
    }

    private function nivelLista(DOMElement $numPr): ?array
    {
        return $this->listas[$this->attr($this->filho($numPr, 'numId'), 'val')][(int) $this->attr($this->filho($numPr, 'ilvl'), 'val')] ?? null;
    }

    private function marcador(DOMElement $numPr, array $nivel): string
    {
        if ($nivel['formato'] === 'none') {
            return '';
        }
        if ($nivel['formato'] === 'bullet') {
            return '•&nbsp;&nbsp;';
        }
        $id = $this->attr($this->filho($numPr, 'numId'), 'val');
        $i = (int) $this->attr($this->filho($numPr, 'ilvl'), 'val');
        $this->contadores[$id][$i] = ($this->contadores[$id][$i] ?? $nivel['inicio'] - 1) + 1;
        foreach (array_keys($this->contadores[$id]) as $outro) {
            if ($outro > $i) {
                unset($this->contadores[$id][$outro]);
            }
        }

        return e(preg_replace_callback('/%(\d)/', function ($m) use ($id) {
            $n = $this->contadores[$id][$m[1] - 1] ?? 1;
            $formato = $this->listas[$id][$m[1] - 1]['formato'] ?? 'decimal';

            return match ($formato) {
                'lowerLetter' => chr(96 + (($n - 1) % 26) + 1),
                'upperLetter' => chr(64 + (($n - 1) % 26) + 1),
                'lowerRoman' => strtolower($this->romano($n)),
                'upperRoman' => $this->romano($n),
                default => (string) $n,
            };
        }, $nivel['texto'])).'&nbsp;&nbsp;';
    }

    private function romano(int $n): string
    {
        $r = '';
        foreach (['M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90, 'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1] as $letra => $valor) {
            while ($n >= $valor) {
                $r .= $letra;
                $n -= $valor;
            }
        }

        return $r;
    }

    private function blocoTabela(DOMElement $tbl): string
    {
        $tblPr = $this->filho($tbl, 'tblPr');
        $bordas = $this->bordas($this->filho($tblPr, 'tblBorders'))
            + $this->doEstilo($this->attr($this->filho($tblPr, 'tblStyle'), 'val'), 'tabela');
        $colunas = array_map(
            fn ($c) => (float) $this->attr($c, 'w') / 1440 * 25.4,
            $this->filhos($this->filho($tbl, 'tblGrid'), 'gridCol')
        );
        $largura = array_sum($colunas);

        // Grelha: em que coluna começa cada célula, para resolver as células unidas.
        $linhas = [];
        foreach ($this->filhos($tbl, 'tr') as $tr) {
            $col = (int) $this->attr($this->filho($this->filho($tr, 'trPr'), 'gridBefore'), 'val');
            $celulas = [];
            foreach ($this->filhos($tr, 'tc') as $tc) {
                $tcPr = $this->filho($tc, 'tcPr');
                $span = max(1, (int) $this->attr($this->filho($tcPr, 'gridSpan'), 'val'));
                $uniao = $this->filho($tcPr, 'vMerge');
                $celulas[$col] = [
                    'el' => $tc, 'pr' => $tcPr, 'span' => $span,
                    'uniao' => $uniao ? ($this->attr($uniao, 'val') === 'restart' ? 'inicio' : 'segue') : null,
                ];
                $col += $span;
            }
            $linhas[] = ['tr' => $tr, 'celulas' => $celulas, 'total' => $col];
        }

        $html = '';
        $n = count($linhas);
        foreach ($linhas as $i => $linha) {
            $altura = (float) $this->attr($this->filho($this->filho($linha['tr'], 'trPr'), 'trHeight'), 'val') / 20;
            $html .= '<tr>';
            foreach ($linha['celulas'] as $col => $celula) {
                if ($celula['uniao'] === 'segue') {
                    continue;
                }
                $altas = 1;
                if ($celula['uniao'] === 'inicio') {
                    while (($linhas[$i + $altas]['celulas'][$col]['uniao'] ?? null) === 'segue') {
                        $altas++;
                    }
                }
                $proprias = $this->bordas($this->filho($celula['pr'], 'tcBorders'));
                $css = ['padding: 1mm 2mm'];
                foreach ([
                    'top' => $i === 0 ? 'top' : 'insideH',
                    'bottom' => $i + $altas >= $n ? 'bottom' : 'insideH',
                    'left' => $col === 0 ? 'left' : 'insideV',
                    'right' => $col + $celula['span'] >= $linha['total'] ? 'right' : 'insideV',
                ] as $lado => $daTabela) {
                    $css[] = "border-{$lado}: ".($proprias[$lado] ?? $bordas[$daTabela] ?? 'none');
                }
                $w = array_sum(array_slice($colunas, $col, $celula['span']));
                if ($w > 0 && $largura > 0) {
                    $css[] = 'width: '.round($w / $largura * 100, 1).'%';
                }
                if ($altura > 0) {
                    $css[] = "height: {$altura}pt";
                }
                $css[] = 'vertical-align: '.(['center' => 'middle', 'bottom' => 'bottom'][$this->attr($this->filho($celula['pr'], 'vAlign'), 'val')] ?? 'top');
                $cor = $this->attr($this->filho($celula['pr'], 'shd'), 'fill');
                if (preg_match('/^[0-9A-Fa-f]{6}$/', (string) $cor)) {
                    $css[] = 'background-color: #'.$cor;
                }
                $html .= '<td'.($celula['span'] > 1 ? ' colspan="'.$celula['span'].'"' : '').($altas > 1 ? ' rowspan="'.$altas.'"' : '')
                    .' style="'.implode('; ', $css).'">'.trim($this->blocos($celula['el'])).'</td>';
            }
            $html .= "</tr>\n";
        }

        $util = $this->folha['w'] - 20;
        $estilo = 'border-collapse: collapse; width: '.($largura > 0 && $largura < $util ? round($largura, 1).'mm' : '100%');
        $posicao = $this->attr($this->filho($tblPr, 'jc'), 'val');
        $estilo .= $posicao === 'center' ? '; margin-left: auto; margin-right: auto' : ($posicao === 'right' ? '; margin-left: auto' : '');

        return '<table style="'.$estilo.'"><tbody>'.$html."</tbody></table>\n";
    }

    private function semVaziosNoFim(string $html): string
    {
        return preg_replace('/(?:<p style="[^"]*">&nbsp;<\/p>\s*)+$/', '', $html);
    }

    // ─── Atalhos do DOM ───

    /** @return DOMElement[] */
    private function filhos(?DOMElement $el, ?string $nome = null): array
    {
        $lista = [];
        foreach ($el?->childNodes ?? [] as $filho) {
            if ($filho instanceof DOMElement && $filho->namespaceURI === self::W && ($nome === null || $filho->localName === $nome)) {
                $lista[] = $filho;
            }
        }

        return $lista;
    }

    private function filho(?DOMElement $el, string $nome): ?DOMElement
    {
        return $this->filhos($el, $nome)[0] ?? null;
    }

    private function attr(?DOMElement $el, string $nome): ?string
    {
        return $el?->hasAttributeNS(self::W, $nome) ? $el->getAttributeNS(self::W, $nome) : null;
    }
}
