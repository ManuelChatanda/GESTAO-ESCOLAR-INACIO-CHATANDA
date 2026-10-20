<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ValorTaxaPorClasse extends Model
{
    use HasFactory;

    protected $table = 'valores_taxa_por_classe';

    protected $fillable = [
        'tipo',
        'classe_id',
        'ano_lectivo_id',
        'valor',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
    ];

    public function classe()
    {
        return $this->belongsTo(Classe::class);
    }

    public function anoLectivo()
    {
        return $this->belongsTo(AnoLectivo::class);
    }

    // ─── Helper estático ───
    public static function valorPara(
        string $tipo,
        int $classeId,
        ?int $anoLectivoId = null,
        float $fallback = 0
    ): float {
        $valor = static::where('tipo', $tipo)
            ->where('classe_id', $classeId)
            ->when($anoLectivoId, fn($q) => $q->where('ano_lectivo_id', $anoLectivoId))
            ->value('valor');

        return (float) ($valor ?? $fallback);
    }
}