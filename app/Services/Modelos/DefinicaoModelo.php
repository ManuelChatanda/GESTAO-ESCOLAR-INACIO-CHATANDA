<?php

namespace App\Services\Modelos;

use App\Models\ModeloDocumento;
use Illuminate\Support\Str;

/**
 * Valida o que chega dos editores: nada entra na base de dados sem passar por aqui.
 */
class DefinicaoModelo
{
    private const ELEMENTOS_MAXIMOS = 120;

    public static function normalizar(array $dados, ModeloDocumento $modelo): array
    {
        return $modelo->formato === 'imagem'
            ? self::imagem($dados, $modelo)
            : self::texto($dados, $modelo);
    }

    private static function imagem(array $d, ModeloDocumento $modelo): array
    {
        $w = $modelo->largura_mm;
        $h = $modelo->altura_mm;
        $limpa = ['verso' => (bool) ($d['verso'] ?? false), 'fundo' => [], 'elementos' => []];

        foreach (['frente', 'verso'] as $face) {
            $limpa['fundo'][$face] = self::ficheiro($d['fundo'][$face] ?? null, $modelo);
            $limpa['elementos'][$face] = [];
            $elementos = is_array($d['elementos'][$face] ?? null) ? $d['elementos'][$face] : [];

            foreach (array_slice($elementos, 0, self::ELEMENTOS_MAXIMOS) as $e) {
                if (is_array($e) && ($e = self::elemento($e, $w, $h, $modelo))) {
                    $limpa['elementos'][$face][] = $e;
                }
            }
        }

        return $limpa;
    }

    private static function elemento(array $e, float $w, float $h, ModeloDocumento $modelo): ?array
    {
        $tipo = $e['tipo'] ?? '';
        $largura = self::numero($e['w'] ?? null, 1, $w, min(40, $w));
        $altura = self::numero($e['h'] ?? null, 0.2, $h, min(6, $h));
        $base = [
            'tipo' => $tipo,
            // Pode sair um pouco da folha, mas nunca desaparecer.
            'x' => self::numero($e['x'] ?? null, -$largura + 1, $w - 1, 0),
            'y' => self::numero($e['y'] ?? null, -$altura + 0.1, $h - 0.1, 0),
            'w' => $largura,
            'h' => $altura,
        ];
        $letra = [
            'fonte' => array_key_exists($e['fonte'] ?? '', GeradorPdfModelo::FONTES) ? $e['fonte'] : 'helvetica',
            'tamanho' => self::numero($e['tamanho'] ?? null, 3, 120, 10),
            'cor' => self::cor($e['cor'] ?? null, '#000000'),
            'negrito' => (bool) ($e['negrito'] ?? false),
            'italico' => (bool) ($e['italico'] ?? false),
            'maiusculas' => (bool) ($e['maiusculas'] ?? false),
            'alinhar' => in_array($e['alinhar'] ?? '', ['left', 'center', 'right'], true) ? $e['alinhar'] : 'left',
        ];

        switch ($tipo) {
            case 'texto':
                $texto = mb_substr(str_replace("\r", '', (string) ($e['texto'] ?? '')), 0, 2000);

                return trim($texto) === '' ? null : $base + ['texto' => $texto, 'encolher' => (bool) ($e['encolher'] ?? true)] + $letra;
            case 'imagem':
                $campo = $e['campo'] ?? null;
                $ficheiro = self::ficheiro($e['ficheiro'] ?? null, $modelo);
                if (! array_key_exists((string) $campo, CamposDocumento::imagens($modelo->tipo))) {
                    $campo = null;
                }

                return ! $campo && ! $ficheiro ? null : $base + [
                    'campo' => $campo,
                    'ficheiro' => $ficheiro,
                    'modo' => in_array($e['modo'] ?? '', ['conter', 'cobrir', 'esticar'], true) ? $e['modo'] : 'conter',
                    'circular' => (bool) ($e['circular'] ?? false),
                ];
            case 'forma':
                return $base + [
                    'cor' => self::cor($e['cor'] ?? null, '#ffffff'),
                    'contorno' => self::cor($e['contorno'] ?? null, ''),
                    'espessura' => self::numero($e['espessura'] ?? null, 0, 5, 0),
                ];
            case 'tabela':
                return CamposDocumento::temTabela($modelo->tipo) ? $base + $letra : null;
        }

        return null;
    }

    private static function texto(array $d, ModeloDocumento $modelo): array
    {
        $margens = [];
        foreach (['cima' => $modelo->altura_mm, 'baixo' => $modelo->altura_mm, 'esquerda' => $modelo->largura_mm, 'direita' => $modelo->largura_mm] as $lado => $medida) {
            $margens[$lado] = self::numero($d['margens'][$lado] ?? null, 0, min(80, $medida * 0.4), min(20, $medida * 0.4));
        }

        return [
            'html' => LimpadorHtml::limpar((string) ($d['html'] ?? '')),
            'rodape' => LimpadorHtml::limpar((string) ($d['rodape'] ?? '')),
            'margens' => $margens,
            'fonte' => array_key_exists($d['fonte'] ?? '', GeradorPdfModelo::FONTES) ? $d['fonte'] : 'helvetica',
            'tamanho' => self::numero($d['tamanho'] ?? null, 6, 30, 12),
            'fundo' => self::ficheiro($d['fundo'] ?? null, $modelo),
        ];
    }

    /** Todo o texto escrito no modelo, para procurar as marcas. */
    private static function escrito(array $definicao, string $formato): string
    {
        if ($formato === 'texto') {
            return html_entity_decode(strip_tags(str_replace('<', ' <', $definicao['html'].' '.$definicao['rodape'])));
        }
        $faces = ! empty($definicao['verso']) ? ['frente', 'verso'] : ['frente'];

        return collect($faces)->flatMap(fn ($f) => $definicao['elementos'][$f] ?? [])->pluck('texto')->filter()->implode("\n");
    }

    /** @return string[] marcas que o sistema não conhece ou que ficaram mal escritas */
    public static function marcasDesconhecidas(ModeloDocumento $modelo): array
    {
        $texto = self::escrito($modelo->definicao, $modelo->formato);
        preg_match_all('/\$\{([^{}]*)\}/u', $texto, $m);
        $validas = CamposDocumento::marcas($modelo->tipo);
        $erradas = array_filter($m[1], fn ($marca) => ! in_array(CamposDocumento::normalizar($marca), $validas, true));
        $restos = preg_match_all('/\$\{[^{}]*(?:\$|$)/u', preg_replace('/\$\{[^{}]*\}/u', '', $texto), $r) ? $r[0] : [];

        return array_values(array_unique(array_map(
            fn ($t) => Str::limit(trim($t), 40),
            array_merge(array_map(fn ($marca) => '${'.$marca.'}', $erradas), $restos)
        )));
    }

    /** Um modelo sem o nome do aluno sairia igual para toda a gente. */
    public static function identificaAluno(ModeloDocumento $modelo): bool
    {
        preg_match_all('/\$\{([^{}]*)\}/u', self::escrito($modelo->definicao, $modelo->formato), $m);

        return in_array('nome_aluno', array_map([CamposDocumento::class, 'normalizar'], $m[1]), true);
    }

    /** @return string[] ficheiros de imagem que o modelo usa */
    public static function ficheiros(array $definicao): array
    {
        preg_match_all('/[A-Za-z0-9]{24}\.(?:png|jpg)/', json_encode($definicao, JSON_UNESCAPED_SLASHES), $m);

        return array_values(array_unique($m[0]));
    }

    private static function ficheiro(mixed $nome, ModeloDocumento $modelo): ?string
    {
        return is_string($nome) && $modelo->caminhoImagem($nome) ? $nome : null;
    }

    private static function numero(mixed $valor, float $min, float $max, float $padrao): float
    {
        return round(min($max, max($min, is_numeric($valor) ? (float) $valor : $padrao)), 2);
    }

    private static function cor(mixed $valor, string $padrao): string
    {
        return is_string($valor) && preg_match('/^#[0-9A-Fa-f]{6}$/', $valor) ? strtolower($valor) : $padrao;
    }
}
