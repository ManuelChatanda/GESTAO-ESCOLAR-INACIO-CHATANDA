<?php

namespace App\Services;

/** O que é comum aos documentos oficiais em PDF: insígnia, local de emissão e notas por extenso. */
class DocumentoOficial
{
    private const NUMEROS = [
        'Zero', 'Um', 'Dois', 'Três', 'Quatro', 'Cinco', 'Seis', 'Sete', 'Oito', 'Nove', 'Dez',
        'Onze', 'Doze', 'Treze', 'Catorze', 'Quinze', 'Dezasseis', 'Dezassete', 'Dezoito', 'Dezanove', 'Vinte',
    ];

    public static function caminhoInsignia(): ?string
    {
        $caminho = public_path('img/insignia.jpg');

        return is_file($caminho) ? $caminho : null;
    }

    public static function insignia(): ?string
    {
        $caminho = self::caminhoInsignia();

        return $caminho ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($caminho)) : null;
    }

    public static function logotipo($escola): ?string
    {
        $caminho = Modelos\CamposDocumento::logotipo($escola);

        return $caminho ? 'data:'.(mime_content_type($caminho) ?: 'image/png').';base64,'.base64_encode(file_get_contents($caminho)) : null;
    }

    /** "Governo Provincial da Huíla" → "Huíla". */
    public static function local($escola): string
    {
        $governo = (string) ($escola?->governo_provincial ?: 'Governo Provincial de Luanda');

        return preg_match('/\bprov[ií]ncia(?:l)?\s+d[aeo]s?\s+(.+)$/iu', trim($governo), $m) ? trim($m[1]) : 'Luanda';
    }

    /**
     * Diploma do plano de estudos e nível do QNQ, das Configurações da Escola. O curso prevalece sobre o nível de ensino.
     *
     * @return array{decreto: ?string, qnq: ?string}
     */
    public static function plano($turma): array
    {
        $curso = $turma?->curso;
        $nivel = $turma?->classe?->nivelEnsino;

        return [
            'decreto' => $curso?->decreto_plano_estudos ?: ($nivel?->decreto_plano_estudos ?: null),
            'qnq' => $curso?->nivel_qnq ?: ($nivel?->nivel_qnq ?: null),
        ];
    }

    public static function notaPorExtenso(null|int|float|string $nota): ?string
    {
        if ($nota === null || $nota === '') {
            return null;
        }
        $numero = self::NUMEROS[(int) round((float) $nota)] ?? null;

        return $numero ? $numero.($numero === 'Um' ? ' valor' : ' valores') : null;
    }
}
