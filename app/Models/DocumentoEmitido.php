<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Livro de registo: uma linha por declaração ou certificado emitido. */
class DocumentoEmitido extends Model
{
    public const NOMES = [
        'declaracao_notas' => 'Declaração com notas',
        'declaracao_frequencia' => 'Declaração sem notas',
        'certificado' => 'Certificado',
    ];

    /** Sem 0, O, 1 e I, que se confundem ao copiar do papel. */
    private const LETRAS = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    protected $table = 'documentos_emitidos';

    protected $fillable = ['matricula_id', 'tipo', 'numero', 'ano', 'codigo', 'codigo_nacional', 'dados', 'emitido_por'];

    protected $casts = ['dados' => 'array', 'numero' => 'integer', 'ano' => 'integer'];

    public static function novoCodigo(): string
    {
        do {
            $codigo = '';
            for ($i = 0; $i < 12; $i++) {
                $codigo .= self::LETRAS[random_int(0, strlen(self::LETRAS) - 1)];
            }
        } while (self::where('codigo', $codigo)->exists());

        return $codigo;
    }

    /** As duas declarações partilham a numeração; o certificado tem a sua. */
    public function scopeDaSerie(Builder $query, string $tipo): Builder
    {
        return $query->whereIn('tipo', $tipo === 'certificado' ? ['certificado'] : ['declaracao_notas', 'declaracao_frequencia']);
    }

    /** "15/2026", ou um traço para escrever o número à mão. */
    public static function numeroImpresso(?self $registo, int $ano): string
    {
        return ($registo?->numero ?? '______').'/'.($registo?->ano ?? $ano);
    }

    public function codigoLegivel(): string
    {
        return implode('-', str_split($this->codigo, 4));
    }

    /** O QR leva à Plataforma Nacional quando a escola tiver o link oficial; senão, à página de verificação da escola. */
    public function conteudoQr(): string
    {
        return $this->temLinkNacional() ? $this->codigo_nacional : self::enderecoPublico().route('documentos.verificar', $this->codigo, false);
    }

    public function temLinkNacional(): bool
    {
        return Str::startsWith((string) $this->codigo_nacional, ['https://', 'http://']);
    }

    /** O APP_URL, se for um endereço a sério; senão, o endereço por onde se está a usar o sistema. */
    public static function enderecoPublico(): string
    {
        $configurado = rtrim((string) config('app.url'), '/');

        return $configurado !== '' && ! self::enderecoLocal($configurado) ? $configurado : rtrim(request()->root(), '/');
    }

    /** Um endereço que só abre no computador ou na rede da escola. */
    public static function enderecoLocal(?string $url = null): bool
    {
        $host = trim((string) parse_url($url ?? self::enderecoPublico(), PHP_URL_HOST), '[]');
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return ! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }

        return ! str_contains($host, '.') || Str::endsWith($host, ['.local', '.test', '.localhost', '.lan']);
    }
}
