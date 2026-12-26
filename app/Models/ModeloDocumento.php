<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Modelo de documento criado pela escola: uma imagem com campos posicionados ou um texto com marcas ${campo}.
 */
class ModeloDocumento extends Model
{
    public const TIPOS = [
        'cartao' => 'Cartão de estudante',
        'certificado' => 'Certificado',
        'declaracao_frequencia' => 'Declaração sem notas',
        'declaracao_notas' => 'Declaração com notas',
        'boletim' => 'Boletim',
        'outro' => 'Outro documento',
    ];

    public const FORMATOS = [
        'imagem' => 'Imagem com campos',
        'texto' => 'Texto',
    ];

    protected $table = 'modelos_documento';

    protected $fillable = [
        'nome',
        'tipo',
        'formato',
        'largura_mm',
        'altura_mm',
        'definicao',
        'activo',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'largura_mm' => 'float',
        'altura_mm' => 'float',
        'definicao' => 'array',
        'activo' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleted(fn (self $modelo) => Storage::disk('local')->deleteDirectory($modelo->pasta()));
    }

    public static function activoPara(string $tipo): ?self
    {
        return static::where('tipo', $tipo)->where('activo', true)->latest('id')->first();
    }

    /** Só há um modelo em uso por tipo; dos "outros documentos" podem estar vários ao mesmo tempo. */
    public function activar(): void
    {
        DB::transaction(function () {
            if ($this->tipo !== 'outro') {
                static::where('tipo', $this->tipo)->where('activo', true)->whereKeyNot($this->id)
                    ->get()->each->update(['activo' => false]);
            }
            $this->update(['activo' => true]);
        });
    }

    public function pasta(): string
    {
        return "modelos-documentos/{$this->id}";
    }

    /** Caminho absoluto de uma imagem deste modelo, ou null se não existir. */
    public function caminhoImagem(?string $ficheiro): ?string
    {
        if (! $ficheiro || ! preg_match('/^[A-Za-z0-9]+\.(png|jpg)$/', $ficheiro)) {
            return null;
        }
        $disco = Storage::disk('local');
        $caminho = $this->pasta().'/'.$ficheiro;

        return $disco->exists($caminho) ? $disco->path($caminho) : null;
    }
}
