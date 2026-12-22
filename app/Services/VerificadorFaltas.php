<?php

namespace App\Services;

use App\Models\Horario;
use App\Models\Presenca;
use Illuminate\Support\Collection;

/**
 * Reprovação por faltas (Decreto Executivo n.º 106/26, artigos 19.º e 23.º).
 */
class VerificadorFaltas
{
    /**
     * @param  Collection  $matriculas  com turma.classe e anoLectivo carregados
     * @return array<int, string> motivo da reprovação, indexado pelo id da matrícula
     */
    public function motivos(Collection $matriculas): array
    {
        $presencas = Presenca::with('disciplina:id,nome')
            ->whereIn('matricula_id', $matriculas->pluck('id'))
            ->get()
            ->groupBy('matricula_id');
        $tempos = Horario::whereIn('turma_id', $matriculas->pluck('turma_id')->unique())
            ->selectRaw('turma_id, disciplina_id, count(*) as total')
            ->groupBy('turma_id', 'disciplina_id')
            ->get()
            ->mapWithKeys(fn ($h) => ["{$h->turma_id}:{$h->disciplina_id}" => (int) $h->total]);

        $motivos = [];
        foreach ($matriculas as $matricula) {
            $registos = $presencas->get($matricula->id, collect());
            $motivo = (int) $matricula->turma?->classe?->ordem <= 6
                ? $this->primario($registos)
                : $this->secundario($matricula, $registos, $tempos);

            if ($motivo !== null) {
                $motivos[$matricula->id] = $motivo;
            }
        }

        return $motivos;
    }

    public static function limitePorTrimestre(int $temposSemanais): ?int
    {
        return match (true) {
            $temposSemanais <= 0 => null,
            $temposSemanais === 1 => 3,
            $temposSemanais === 2 => 4,
            default => 5,
        };
    }

    private function primario(Collection $registos): ?string
    {
        if ($registos->isEmpty()) {
            return null;
        }

        $presentes = $registos->whereIn('estado', ['presente', 'atraso'])->count();

        return $presentes * 3 < $registos->count() * 2
            ? "Reprovado por faltas: frequentou {$presentes} de {$registos->count()} aulas (mínimo de 2/3)."
            : null;
    }

    private function secundario($matricula, Collection $registos, Collection $tempos): ?string
    {
        $ano = $matricula->anoLectivo;
        if (! $ano?->inicio_2_trimestre || ! $ano?->inicio_3_trimestre) {
            return null; // Sem as datas dos trimestres não é possível contar por trimestre.
        }

        $excedidas = $registos
            ->where('estado', 'falta')
            ->whereNotNull('disciplina_id')
            ->filter(fn ($p) => $p->data->betweenIncluded($ano->data_inicio, $ano->data_fim))
            ->groupBy(fn ($p) => $p->disciplina_id.':'.match (true) {
                $p->data->lt($ano->inicio_2_trimestre) => 1,
                $p->data->lt($ano->inicio_3_trimestre) => 2,
                default => 3,
            })
            ->map(function (Collection $faltas, string $chave) use ($matricula, $tempos) {
                [$disciplinaId, $trimestre] = explode(':', $chave);
                $limite = self::limitePorTrimestre($tempos->get("{$matricula->turma_id}:{$disciplinaId}", 0));

                return $limite !== null && $faltas->count() >= $limite
                    ? "{$faltas->first()->disciplina?->nome} ({$faltas->count()} no {$trimestre}.º trimestre)"
                    : null;
            })
            ->filter();

        return $excedidas->isEmpty()
            ? null
            : 'Reprovado por faltas não justificadas: '.$excedidas->implode(', ').'.';
    }
}
