<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Disciplina extends Model
{
    use HasFactory;

    protected $fillable = [
        'nome',
        'codigo',
        'classe_id',
        'curso_id',
        'tem_exame',
    ];

    protected $casts = [
        'tem_exame' => 'boolean',
    ];

    /**
     * Disciplinas com Exame Nacional segundo o Decreto Executivo n.º 81/26
     * (artigos 8.º, 10.º e 12.º). Serve de valor inicial; a escola pode alterá-lo.
     */
    private const EXAMES_12_CLASSE = [
        'fisica', 'geografia', 'historia', 'biologia', 'quimica', 'filosofia',
        'ingles', 'lingua inglesa', 'frances', 'lingua francesa',
        'introducao ao direito', 'introducao a economia',
        'historia das artes', 'teoria e pratica do design',
    ];

    protected static function booted(): void
    {
        static::creating(function (Disciplina $disciplina) {
            if ($disciplina->tem_exame === null) {
                $disciplina->tem_exame = self::exameNacionalPrevisto(
                    (int) ($disciplina->classe?->ordem ?? 0),
                    (string) $disciplina->nome
                );
            }
        });
    }

    private static function normalizar(?string $nome): string
    {
        return trim(preg_replace('/\s+/', ' ', Str::lower(Str::ascii((string) $nome))));
    }

    public function isLinguaPortuguesa(): bool
    {
        return in_array(self::normalizar($this->nome), ['lingua portuguesa', 'portugues'], true);
    }

    public function isMatematica(): bool
    {
        return self::normalizar($this->nome) === 'matematica';
    }

    /** Disciplina específica da área de formação: a que está ligada a um curso. */
    public function isEspecifica(): bool
    {
        return $this->curso_id !== null && ! $this->isLinguaPortuguesa() && ! $this->isMatematica();
    }

    public static function exameNacionalPrevisto(int $ordemClasse, string $nome): bool
    {
        $nome = self::normalizar($nome);

        if (in_array($nome, ['lingua portuguesa', 'portugues', 'matematica'], true)) {
            return in_array($ordemClasse, [6, 9, 12], true);
        }

        return $ordemClasse === 12 && in_array($nome, self::EXAMES_12_CLASSE, true);
    }

    public function classe()
    {
        return $this->belongsTo(Classe::class);
    }

    public function curso()
    {
        return $this->belongsTo(Curso::class);
    }

    public function turmas()
    {
        return $this->belongsToMany(Turma::class, 'turma_disciplina_professor')
                    ->withPivot('user_id')
                    ->withTimestamps();
    }

    public function professores()
    {
        return $this->belongsToMany(User::class, 'turma_disciplina_professor')
                    ->withPivot('turma_id')
                    ->withTimestamps();
    }

    public function notas()
    {
        return $this->hasMany(Nota::class);
    }

    public function presencas()
    {
        return $this->hasMany(Presenca::class);
    }

}