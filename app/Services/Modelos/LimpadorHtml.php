<?php

namespace App\Services\Modelos;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Só deixa passar o HTML e os estilos que um documento precisa. O resto (scripts, ligações, endereços externos) sai.
 */
class LimpadorHtml
{
    private const ETIQUETAS = [
        'p', 'div', 'span', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'sub', 'sup', 'h1', 'h2', 'h3', 'h4', 'hr',
        'table', 'thead', 'tbody', 'tr', 'td', 'th', 'ul', 'ol', 'li', 'img', 'font',
    ];

    private const APAGAR = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'link', 'meta', 'title', 'form', 'textarea', 'select', 'noscript', 'template'];

    private const ESTILOS = [
        'text-align', 'font-weight', 'font-style', 'font-size', 'font-family', 'text-decoration', 'text-decoration-line',
        'text-transform', 'text-indent', 'letter-spacing', 'line-height', 'color', 'background-color', 'vertical-align',
        'width', 'height', 'float', 'clear', 'border-collapse', 'page-break-before', 'page-break-inside',
        'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
        'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
        'border', 'border-top', 'border-right', 'border-bottom', 'border-left', 'border-width', 'border-style', 'border-color',
    ];

    private const TAMANHOS_FONT = [1 => 8, 2 => 10, 3 => 12, 4 => 14, 5 => 18, 6 => 24, 7 => 36];

    public static function limpar(string $html): string
    {
        [$documento, $raiz] = self::abrir($html);
        self::percorrer($raiz);

        return self::fechar($documento, $raiz);
    }

    /** @return array{0: DOMDocument, 1: DOMElement} */
    public static function abrir(string $html): array
    {
        $documento = new DOMDocument('1.0', 'UTF-8');
        $anterior = libxml_use_internal_errors(true);
        $documento->loadHTML(
            '<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="raiz-modelo">'
            .$html.'</div></body></html>',
            LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);

        return [$documento, $documento->getElementsByTagName('body')->item(0)];
    }

    public static function fechar(DOMDocument $documento, DOMElement $raiz): string
    {
        $html = '';
        foreach ($raiz->childNodes as $filho) {
            // A primeira div é só o invólucro que juntámos ao abrir.
            if ($filho instanceof DOMElement && $filho->getAttribute('id') === 'raiz-modelo') {
                foreach ($filho->childNodes as $neto) {
                    $html .= $documento->saveHTML($neto);
                }

                continue;
            }
            $html .= $documento->saveHTML($filho);
        }

        return trim($html);
    }

    private static function percorrer(DOMNode $no): void
    {
        foreach (iterator_to_array($no->childNodes) as $filho) {
            if ($filho instanceof DOMText) {
                continue;
            }
            if (! $filho instanceof DOMElement) {
                $no->removeChild($filho); // comentários e instruções

                continue;
            }

            $etiqueta = strtolower($filho->tagName);
            if (in_array($etiqueta, self::APAGAR, true)) {
                $no->removeChild($filho);

                continue;
            }

            self::percorrer($filho);

            if ($filho->getAttribute('id') === 'raiz-modelo') {
                self::soAtributos($filho, ['id' => 'raiz-modelo']);
            } elseif (! in_array($etiqueta, self::ETIQUETAS, true)) {
                while ($filho->firstChild) {
                    $no->insertBefore($filho->firstChild, $filho);
                }
                $no->removeChild($filho);
            } else {
                self::limparAtributos($filho, $etiqueta);
            }
        }
    }

    private static function limparAtributos(DOMElement $el, string $etiqueta): void
    {
        $estilo = self::estilo($el->getAttribute('style'));
        $novos = [];

        if ($etiqueta === 'font') {
            // Alguns browsers ainda escrevem <font> quando se muda a letra.
            $cor = $el->getAttribute('color');
            $tamanho = self::TAMANHOS_FONT[(int) $el->getAttribute('size')] ?? null;
            $extra = ($cor ? "color:{$cor};" : '').($tamanho ? "font-size:{$tamanho}pt;" : '')
                .($el->getAttribute('face') ? 'font-family:'.$el->getAttribute('face').';' : '');
            $estilo = trim($estilo.';'.self::estilo($extra), ';');
        }
        if (in_array($etiqueta, ['td', 'th'], true)) {
            foreach (['colspan', 'rowspan'] as $nome) {
                $n = (int) $el->getAttribute($nome);
                if ($n > 1 && $n <= 60) {
                    $novos[$nome] = (string) $n;
                }
            }
        }
        if ($etiqueta === 'img') {
            $campo = $el->getAttribute('data-campo');
            $ficheiro = $el->getAttribute('data-ficheiro');
            if (array_key_exists($campo, CamposDocumento::imagens())) {
                $novos['data-campo'] = $campo;
            } elseif (preg_match('/^[A-Za-z0-9]+\.(png|jpg)$/', $ficheiro)) {
                $novos['data-ficheiro'] = $ficheiro;
            } else {
                $el->parentNode->removeChild($el); // imagem colada de fora

                return;
            }
        }
        if ($estilo !== '') {
            $novos['style'] = $estilo;
        }
        self::soAtributos($el, $novos);
    }

    private static function soAtributos(DOMElement $el, array $novos): void
    {
        foreach (iterator_to_array($el->attributes) as $atributo) {
            $el->removeAttribute($atributo->name);
        }
        foreach ($novos as $nome => $valor) {
            $el->setAttribute($nome, $valor);
        }
    }

    public static function estilo(string $css): string
    {
        $limpo = [];
        foreach (explode(';', $css) as $regra) {
            [$nome, $valor] = array_pad(explode(':', $regra, 2), 2, '');
            $nome = strtolower(trim($nome));
            $valor = trim(str_replace('"', "'", $valor));
            if (in_array($nome, self::ESTILOS, true)
                && $valor !== ''
                && strlen($valor) <= 120
                && preg_match("/^[\\w\\s#%.,()'\\-]+$/u", $valor)
                && ! preg_match('/url|expression|var\s*\(|calc|attr/i', $valor)) {
                $limpo[$nome] = "{$nome}: {$valor}";
            }
        }

        return implode('; ', $limpo);
    }
}
