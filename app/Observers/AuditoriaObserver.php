<?php

namespace App\Observers;

use App\Models\AberturaCaixa;
use App\Models\Auditoria;
use App\Models\Despesa;
use App\Models\FechoCaixa;
use App\Models\Matricula;
use App\Models\Mensalidade;
use App\Models\ModeloDocumento;
use App\Models\Nota;
use App\Models\Pagamento;
use App\Models\ResultadoAnual;
use App\Models\TransferenciaMatricula;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditoriaObserver
{
    private const CAMPOS = [
        Nota::class => [
            'matricula_id', 'disciplina_id', 'ano_lectivo_id', 'periodo', 'mac', 'prova_professor',
            'prova_trimestral', 'exame', 'recurso', 'media_final', 'situacao', 'mac_qualitativa',
            'prova_professor_qualitativa', 'prova_trimestral_qualitativa', 'classificacao_qualitativa',
            'apreciacao_descritiva', 'bloqueado',
        ],
        Matricula::class => ['aluno_id', 'turma_id', 'ano_lectivo_id', 'data_matricula', 'estado'],
        Mensalidade::class => ['matricula_id', 'mes', 'ano', 'valor', 'estado', 'data_vencimento'],
        Pagamento::class => [
            'mensalidade_id', 'valor_pago', 'tipo_movimento', 'estorno_de_id', 'motivo_estorno',
            'data_pagamento', 'metodo', 'referencia', 'reconciliado_em', 'reconciliado_por',
            'referencia_reconciliacao', 'observacao_reconciliacao',
        ],
        Despesa::class => [
            'categoria', 'descricao', 'valor', 'data_despesa', 'metodo', 'referencia', 'registado_por',
        ],
        AberturaCaixa::class => ['user_id', 'data', 'dinheiro_inicial', 'observacao', 'aberta_em'],
        FechoCaixa::class => [
            'user_id', 'data', 'sequencia', 'totais_sistema', 'dinheiro_inicial', 'dinheiro_esperado',
            'dinheiro_contado', 'diferenca', 'observacao', 'fechado_em', 'reaberto_em',
            'reaberto_por', 'motivo_reabertura',
        ],
        TransferenciaMatricula::class => [
            'matricula_id', 'turma_origem_id', 'turma_destino_id', 'data_transferencia', 'motivo',
        ],
        ResultadoAnual::class => [
            'matricula_id', 'resultado', 'classe_seguinte_id', 'observacao', 'decidido_por', 'decidido_em',
        ],
        ModeloDocumento::class => ['nome', 'tipo', 'formato', 'largura_mm', 'altura_mm', 'activo', 'updated_at'],
    ];

    public function created(Model $model): void
    {
        $this->registar($model, 'criado', [], $this->selecionar($model, $model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $alterados = array_intersect_key($model->getChanges(), array_flip(self::CAMPOS[$model::class] ?? []));
        if ($alterados === []) {
            return;
        }

        $antes = [];
        foreach (array_keys($alterados) as $campo) {
            $antes[$campo] = $model->getRawOriginal($campo);
        }

        $this->registar($model, 'alterado', $antes, $alterados);
    }

    public function deleted(Model $model): void
    {
        $this->registar($model, 'removido', $this->selecionar($model, $model->getRawOriginal()), []);
    }

    private function selecionar(Model $model, array $dados): array
    {
        return array_intersect_key($dados, array_flip(self::CAMPOS[$model::class] ?? []));
    }

    private function registar(Model $model, string $acao, array $antes, array $depois): void
    {
        Auditoria::create([
            'user_id' => Auth::id(),
            'acao' => $acao,
            'entidade' => class_basename($model),
            'entidade_id' => $model->getKey(),
            'dados_antes' => $antes ?: null,
            'dados_depois' => $depois ?: null,
            'ip' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
