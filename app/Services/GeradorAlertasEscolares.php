<?php

namespace App\Services;

use App\Models\Alerta;
use App\Models\AnoLectivo;
use App\Models\Matricula;
use App\Models\Mensalidade;
use App\Models\ResultadoAnual;
use App\Models\User;

class GeradorAlertasEscolares
{
    public function gerar(): array
    {
        $destinatarios = User::whereIn('perfil', ['admin', 'direcao', 'secretaria'])
            ->where('ativo', true)
            ->get();

        $mensalidades = Mensalidade::with('matricula.aluno')
            ->where('estado', '!=', 'isento')
            ->whereDate('data_vencimento', '<=', today()->addDays(7))
            ->whereRaw('valor > COALESCE((SELECT SUM(p.valor_pago) FROM pagamentos p WHERE p.mensalidade_id = mensalidades.id), 0)')
            ->get();
        $chavesMensalidades = [];

        foreach ($mensalidades as $mensalidade) {
            $chave = 'mensalidade-' . $mensalidade->id;
            $chavesMensalidades[] = $chave;
            $atrasada = $mensalidade->data_vencimento->lt(today());
            $verbo = $atrasada ? 'venceu em' : 'vence em';
            $this->notificar($destinatarios, $chave, 'mensalidade', $atrasada ? 'Mensalidade vencida' : 'Mensalidade a vencer', sprintf(
                '%s: %s %s %s.',
                $mensalidade->matricula?->aluno?->nome_completo ?? 'Aluno sem matrícula',
                $mensalidade->descricao ?? $mensalidade->labelTipo(),
                $verbo,
                $mensalidade->data_vencimento->format('d/m/Y')
            ), 'mensalidade', $mensalidade->id);
        }
        $this->resolverAlertasDesactualizados('mensalidade', $chavesMensalidades);

        $anoActivo = AnoLectivo::where('ativo', true)
            ->whereBetween('data_fim', [today(), today()->addDays(30)])
            ->first();
        $chavesRenovacoes = [];

        if ($anoActivo) {
            $matriculas = Matricula::with('aluno')
                ->where('ano_lectivo_id', $anoActivo->id)
                ->where('estado', 'ativa')
                ->whereDoesntHave('aluno.matriculas', function ($query) use ($anoActivo) {
                    $query->where('estado', 'ativa')
                        ->whereHas('anoLectivo', fn ($ano) => $ano->whereDate('data_inicio', '>', $anoActivo->data_fim));
                })
                ->get();

            foreach ($matriculas as $matricula) {
                $chave = 'renovacao-' . $anoActivo->id . '-' . $matricula->id;
                $chavesRenovacoes[] = $chave;
                $this->notificar($destinatarios, $chave, 'renovacao', 'Renovação de matrícula próxima', sprintf(
                    'Prepare a renovação de %s para o próximo ano lectivo. O ano actual termina em %s.',
                    $matricula->aluno?->nome_completo ?? 'aluno sem identificação',
                    $anoActivo->data_fim->format('d/m/Y')
                ), 'matricula', $matricula->id);
            }
        }
        $this->resolverAlertasDesactualizados('renovacao', $chavesRenovacoes);

        $resultados = ResultadoAnual::with('matricula.aluno')
            ->where('confirmado', false)
            ->where('resultado', '!=', 'pendente')
            ->get();
        $chavesResultados = [];

        foreach ($resultados as $resultado) {
            $chave = 'resultado-' . $resultado->id;
            $chavesResultados[] = $chave;
            $this->notificar($destinatarios, $chave, 'resultado', 'Resultado anual por confirmar', sprintf(
                'O resultado anual de %s aguarda confirmação da direcção.',
                $resultado->matricula?->aluno?->nome_completo ?? 'aluno sem identificação'
            ), 'resultado_anual', $resultado->id);
        }
        $this->resolverAlertasDesactualizados('resultado', $chavesResultados);

        return [
            'mensalidades' => $mensalidades->count(),
            'renovacoes' => count($chavesRenovacoes),
            'resultados' => count($chavesResultados),
        ];
    }

    private function notificar($destinatarios, string $chave, string $categoria, string $titulo, string $mensagem, string $referenciaTipo, int $referenciaId): void
    {
        foreach ($destinatarios as $destinatario) {
            $alerta = Alerta::firstOrNew([
                'user_id' => $destinatario->id,
                'chave' => $chave,
            ]);
            $reabrir = ! $alerta->exists || $alerta->resolvido_em !== null;
            $alerta->fill([
                'categoria' => $categoria,
                'titulo' => $titulo,
                'mensagem' => $mensagem,
                'referencia_tipo' => $referenciaTipo,
                'referencia_id' => $referenciaId,
            ]);

            if ($reabrir) {
                $alerta->lida_em = null;
                $alerta->resolvido_em = null;
            }

            if ($alerta->isDirty()) {
                $alerta->save();
            }
        }
    }

    private function resolverAlertasDesactualizados(string $categoria, array $chavesActivas): void
    {
        Alerta::where('categoria', $categoria)
            ->whereNull('resolvido_em')
            ->when($chavesActivas !== [], fn ($query) => $query->whereNotIn('chave', $chavesActivas))
            ->update(['resolvido_em' => now(), 'updated_at' => now()]);
    }
}
