<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\AnoLectivo;
use App\Models\Classe;
use App\Models\Despesa;
use App\Models\Matricula;
use App\Models\Mensalidade;
use App\Models\NivelEnsino;
use App\Models\Turma;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceiroControlesTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_refund_is_a_negative_auditable_movement_and_reduces_the_balance(): void
    {
        ['user' => $user, 'mensalidade' => $mensalidade] = $this->prepararCobranca();
        \App\Models\AberturaCaixa::create([
            'user_id' => $user->id, 'data' => today()->toDateString(), 'dinheiro_inicial' => 0, 'aberta_em' => now(),
        ]);
        $pagamento = $mensalidade->pagamentos()->create([
            'valor_pago' => '100.00',
            'data_pagamento' => today()->toDateString(),
            'metodo' => 'dinheiro',
            'registado_por' => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('financeiro.pagamentos.estornos.store', $pagamento), [
                'valor' => '30.00',
                'data_pagamento' => today()->toDateString(),
                'motivo' => 'Pagamento registado em duplicado.',
            ])
            ->assertSessionHas('sucesso');

        $this->assertDatabaseHas('pagamentos', [
            'mensalidade_id' => $mensalidade->id,
            'tipo_movimento' => 'estorno',
            'estorno_de_id' => $pagamento->id,
            'valor_pago' => '-30.00',
            'motivo_estorno' => 'Pagamento registado em duplicado.',
        ]);
        $this->assertSame(7000, (int) round((float) $mensalidade->pagamentos()->sum('valor_pago') * 100));
    }

    public function test_refund_cannot_exceed_the_unreversed_payment_amount(): void
    {
        ['user' => $user, 'mensalidade' => $mensalidade] = $this->prepararCobranca();
        $pagamento = $mensalidade->pagamentos()->create([
            'valor_pago' => '100.00',
            'data_pagamento' => today()->toDateString(),
            'metodo' => 'transferencia',
            'registado_por' => $user->id,
        ]);
        $pagamento->estornos()->create([
            'mensalidade_id' => $mensalidade->id,
            'valor_pago' => '-60.00',
            'tipo_movimento' => 'estorno',
            'motivo_estorno' => 'Estorno parcial anterior.',
            'data_pagamento' => today()->toDateString(),
            'metodo' => 'transferencia',
            'registado_por' => $user->id,
        ]);

        $this->actingAs($user)
            ->from(route('financeiro.index'))
            ->post(route('financeiro.pagamentos.estornos.store', $pagamento), [
                'valor' => '40.01',
                'data_pagamento' => today()->toDateString(),
                'motivo' => 'Tentativa de estorno acima do saldo.',
            ])
            ->assertUnprocessable();

        $this->assertDatabaseCount('pagamentos', 2);
    }

    public function test_cash_close_records_operator_totals_and_prevents_later_backdated_receipts(): void
    {
        ['user' => $user, 'mensalidade' => $mensalidade] = $this->prepararCobranca();
        $this->actingAs($user)
            ->post(route('financeiro.fecho-caixa.abrir'), [
                'data' => today()->toDateString(),
                'dinheiro_inicial' => '20.00',
                'observacao' => 'Fundo inicial.',
            ])
            ->assertSessionHas('sucesso');

        $mensalidade->pagamentos()->create([
            'valor_pago' => '50.00',
            'data_pagamento' => today()->toDateString(),
            'metodo' => 'dinheiro',
            'registado_por' => $user->id,
        ]);
        Despesa::create([
            'categoria' => 'material_escolar',
            'descricao' => 'Compra de material',
            'valor' => '10.00',
            'data_despesa' => today()->toDateString(),
            'metodo' => 'dinheiro',
            'registado_por' => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('financeiro.fecho-caixa.store'), [
                'data' => today()->toDateString(),
                'dinheiro_contado' => '39.00',
                'observacao' => 'Diferença de um kwanza verificada.',
            ])
            ->assertSessionHas('sucesso');

        $this->assertDatabaseHas('fechos_caixa', [
            'user_id' => $user->id,
            'data' => today()->toDateString(),
            'dinheiro_inicial' => '20.00',
            'dinheiro_esperado' => '60.00',
            'dinheiro_contado' => '39.00',
            'diferenca' => '-21.00',
        ]);

        $this->actingAs($user)
            ->from(route('financeiro.index'))
            ->post(route('financeiro.pagamentos.store', $mensalidade), [
                'valor_pago' => '10.00',
                'data_pagamento' => today()->toDateString(),
                'metodo' => 'dinheiro',
            ])
            ->assertSessionHasErrors('data_pagamento');
    }

    public function test_cash_movements_require_opening_but_transfers_do_not(): void
    {
        ['user' => $user, 'mensalidade' => $mensalidade] = $this->prepararCobranca();

        $this->actingAs($user)
            ->from(route('financeiro.index'))
            ->post(route('financeiro.pagamentos.store', $mensalidade), [
                'valor_pago' => '10.00',
                'data_pagamento' => today()->toDateString(),
                'metodo' => 'dinheiro',
            ])
            ->assertSessionHasErrors('data_pagamento');

        $this->actingAs($user)
            ->from(route('financeiro.index'))
            ->post(route('financeiro.despesas.store'), [
                'categoria' => 'material_escolar',
                'descricao' => 'Compra em dinheiro',
                'valor' => '5.00',
                'data_despesa' => today()->toDateString(),
                'metodo' => 'dinheiro',
            ])
            ->assertSessionHasErrors('data_despesa');

        $this->actingAs($user)
            ->post(route('financeiro.pagamentos.store', $mensalidade), [
                'valor_pago' => '10.00',
                'data_pagamento' => today()->toDateString(),
                'metodo' => 'transferencia',
            ])
            ->assertSessionHas('sucesso');
    }

    public function test_payment_can_be_manually_reconciled_with_an_external_reference(): void
    {
        ['user' => $user, 'mensalidade' => $mensalidade] = $this->prepararCobranca();
        $pagamento = $mensalidade->pagamentos()->create([
            'valor_pago' => '25.00',
            'data_pagamento' => today()->toDateString(),
            'metodo' => 'deposito',
            'registado_por' => $user->id,
        ]);

        $this->actingAs($user)
            ->patch(route('financeiro.pagamentos.conciliacao', $pagamento), [
                'referencia_reconciliacao' => 'EXTRATO-2026-001',
                'observacao_reconciliacao' => 'Valor confirmado no extrato.',
            ])
            ->assertSessionHas('sucesso');

        $this->assertDatabaseHas('pagamentos', [
            'id' => $pagamento->id,
            'reconciliado_por' => $user->id,
            'referencia_reconciliacao' => 'EXTRATO-2026-001',
        ]);
    }

    public function test_only_admin_can_reopen_a_cash_close_and_the_old_close_remains_recorded(): void
    {
        $user = User::factory()->create(['perfil' => 'secretaria', 'ativo' => true]);
        $this->actingAs($user)
            ->post(route('financeiro.fecho-caixa.store'), [
                'data' => today()->toDateString(),
                'dinheiro_contado' => '0.00',
            ])
            ->assertSessionHas('sucesso');
        $fecho = \App\Models\FechoCaixa::firstOrFail();

        $this->actingAs($user)
            ->patch(route('financeiro.fecho-caixa.reabrir', $fecho), [
                'motivo_reabertura' => 'Corrigir lançamento.',
            ])
            ->assertForbidden();

        $admin = User::factory()->create(['perfil' => 'admin', 'ativo' => true]);
        $this->actingAs($admin)
            ->patch(route('financeiro.fecho-caixa.reabrir', $fecho), [
                'motivo_reabertura' => 'Corrigir lançamento.',
            ])
            ->assertSessionHas('sucesso');

        $this->assertDatabaseHas('fechos_caixa', [
            'id' => $fecho->id,
            'reaberto_por' => $admin->id,
            'motivo_reabertura' => 'Corrigir lançamento.',
        ]);
    }

    public function test_accounting_export_contains_receipts_refunds_and_expenses(): void
    {
        ['user' => $user, 'mensalidade' => $mensalidade] = $this->prepararCobranca();
        $pagamento = $mensalidade->pagamentos()->create([
            'valor_pago' => '25.00',
            'data_pagamento' => today()->toDateString(),
            'metodo' => 'deposito',
            'registado_por' => $user->id,
        ]);
        $pagamento->estornos()->create([
            'mensalidade_id' => $mensalidade->id,
            'valor_pago' => '-5.00',
            'tipo_movimento' => 'estorno',
            'motivo_estorno' => 'Devolução parcial.',
            'data_pagamento' => today()->toDateString(),
            'metodo' => 'deposito',
            'registado_por' => $user->id,
        ]);
        Despesa::create([
            'categoria' => 'material_escolar',
            'descricao' => 'Compra de cadernos',
            'valor' => '3.00',
            'data_despesa' => today()->toDateString(),
            'metodo' => 'dinheiro',
            'registado_por' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('financeiro.exportacao-contabil', [
            'data_inicio' => today()->toDateString(),
            'data_fim' => today()->toDateString(),
        ]));

        $response->assertDownload('exportacao-contabilistica-'.today()->toDateString().'-'.today()->toDateString().'.csv');
        $conteudo = $response->streamedContent();
        $this->assertStringContainsString('Recebimento', $conteudo);
        $this->assertStringContainsString('Devolução', $conteudo);
        $this->assertStringContainsString('Despesa', $conteudo);
        $this->assertStringContainsString('-5.00', $conteudo);
        $this->assertStringContainsString('-3.00', $conteudo);
    }

    public function test_daily_cash_report_can_be_downloaded_as_pdf(): void
    {
        ['user' => $user, 'mensalidade' => $mensalidade] = $this->prepararCobranca();
        $mensalidade->pagamentos()->create([
            'valor_pago' => '25.00',
            'data_pagamento' => today()->toDateString(),
            'metodo' => 'dinheiro',
            'registado_por' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('financeiro.fecho-caixa.pdf', [
            'data' => today()->toDateString(),
        ]));

        $response->assertDownload('caixa-diario-'.today()->toDateString().'-'.$user->id.'.pdf');
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    private function prepararCobranca(): array
    {
        $user = User::factory()->create([
            'perfil' => 'secretaria',
            'ativo' => true,
        ]);
        $nivel = NivelEnsino::create(['nome' => 'I Ciclo', 'ordem' => 1]);
        $classe = Classe::create([
            'nome' => '1.ª Classe',
            'ordem' => 1,
            'nivel_ensino_id' => $nivel->id,
        ]);
        $ano = AnoLectivo::create([
            'designacao' => '2026/2027',
            'data_inicio' => '2026-09-01',
            'data_fim' => '2027-07-31',
            'ativo' => true,
        ]);
        $turma = Turma::create([
            'nome' => '1.ª A',
            'classe_id' => $classe->id,
            'ano_lectivo_id' => $ano->id,
            'capacidade_maxima' => 30,
        ]);
        $aluno = Aluno::create([
            'numero_matricula' => '2026-9001',
            'nome_completo' => 'Aluno de Teste',
            'data_nascimento' => '2015-01-01',
            'sexo' => 'M',
            'numero_bi' => 'BI-9001',
            'estado' => 'ativo',
        ]);
        $matricula = Matricula::create([
            'aluno_id' => $aluno->id,
            'turma_id' => $turma->id,
            'ano_lectivo_id' => $ano->id,
            'data_matricula' => today()->toDateString(),
            'estado' => 'ativa',
        ]);
        $mensalidade = Mensalidade::create([
            'matricula_id' => $matricula->id,
            'mes' => today()->month,
            'ano' => today()->year,
            'tipo' => 'propina',
            'origem' => 'financeiro',
            'is_adiantamento' => false,
            'descricao' => 'Propina de teste',
            'valor' => '100.00',
            'estado' => 'pendente',
            'data_vencimento' => today()->addDays(10)->toDateString(),
        ]);

        return compact('user', 'mensalidade');
    }
}
