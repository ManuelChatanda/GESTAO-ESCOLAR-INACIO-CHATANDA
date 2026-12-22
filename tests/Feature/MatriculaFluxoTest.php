<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\AnoLectivo;
use App\Models\Classe;
use App\Models\Matricula;
use App\Models\Mensalidade;
use App\Models\NivelEnsino;
use App\Models\ResultadoAnual;
use App\Models\Turma;
use App\Models\User;
use App\Models\ValorTaxaPorClasse;
use App\Services\MatriculaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatriculaFluxoTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_student_can_be_enrolled_in_a_class_of_the_active_year(): void
    {
        $user = $this->secretaria();
        $ano = $this->ano('2026/2027', '2026-09-01', true);
        $turma = $this->turma($ano, '1ª A');
        $aluno = $this->aluno();

        $response = $this->actingAs($user)->post(route('matriculas.store'), [
            'aluno_id' => $aluno->id,
            'turma_id' => $turma->id,
            'data_matricula' => '2026-10-15',
            'mes_adiantado' => 10,
            'ano_adiantado' => 2026,
        ]);

        $response->assertRedirect(route('matriculas.show', Matricula::firstOrFail()));
        $this->assertDatabaseHas('matriculas', [
            'aluno_id' => $aluno->id,
            'turma_id' => $turma->id,
            'ano_lectivo_id' => $ano->id,
            'estado' => 'ativa',
        ]);
    }

    public function test_existing_student_can_renew_for_a_later_school_year(): void
    {
        $user = $this->secretaria();
        $classe = $this->classe();
        $anoAnterior = $this->ano('2025/2026', '2025-09-01', false);
        $anoSeguinte = $this->ano('2026/2027', '2026-09-01', true);
        $turmaAnterior = $this->turma($anoAnterior, '1ª A', $classe);
        $turmaSeguinte = $this->turma($anoSeguinte, '2ª A', $classe);
        $aluno = $this->aluno();

        Matricula::create([
            'aluno_id' => $aluno->id,
            'turma_id' => $turmaAnterior->id,
            'ano_lectivo_id' => $anoAnterior->id,
            'data_matricula' => '2025-09-01',
            'estado' => 'ativa',
        ]);
        $matriculaAnterior = Matricula::where('aluno_id', $aluno->id)
            ->where('ano_lectivo_id', $anoAnterior->id)
            ->firstOrFail();
        ResultadoAnual::create([
            'matricula_id' => $matriculaAnterior->id,
            'resultado' => 'transita',
            'classe_seguinte_id' => $classe->id,
            'observacao' => 'Resultado confirmado em lote.',
            'confirmado' => true,
            'decidido_por' => $user->id,
            'decidido_em' => now(),
        ]);

        $response = $this->actingAs($user)->post(route('matriculas.renovar.store', $aluno), [
            'turma_id' => $turmaSeguinte->id,
            'data_matricula' => '2026-10-15',
            'mes_adiantado' => 10,
            'ano_adiantado' => 2026,
        ]);

        $response->assertRedirect(route('matriculas.show', Matricula::latest('id')->firstOrFail()));
        $this->assertDatabaseCount('matriculas', 2);
        $this->assertDatabaseHas('matriculas', [
            'aluno_id' => $aluno->id,
            'turma_id' => $turmaAnterior->id,
            'ano_lectivo_id' => $anoAnterior->id,
        ]);
        $this->assertDatabaseHas('matriculas', [
            'aluno_id' => $aluno->id,
            'turma_id' => $turmaSeguinte->id,
            'ano_lectivo_id' => $anoSeguinte->id,
        ]);
    }

    public function test_new_student_is_charged_card_transport_and_uniform_fees(): void
    {
        $ano = $this->ano('2026/2027', '2026-09-01', true);
        $classe = $this->classe();
        $turma = $this->turma($ano, '1ª A', $classe);
        $aluno = $this->aluno();
        $matricula = Matricula::create([
            'aluno_id' => $aluno->id,
            'turma_id' => $turma->id,
            'ano_lectivo_id' => $ano->id,
            'data_matricula' => '2026-09-01',
            'estado' => 'ativa',
            'tipo_operacao' => 'matricula',
            'primeira_matricula' => true,
            'mes_adiantado' => 9,
            'ano_adiantado' => 2026,
        ]);

        foreach ([
            'matricula_novo',
            'inscricao',
            'cartao_estudante',
            'transporte',
            'uniforme',
            'propina',
        ] as $tipo) {
            ValorTaxaPorClasse::create([
                'tipo' => $tipo,
                'classe_id' => $classe->id,
                'ano_lectivo_id' => $ano->id,
                'valor' => 1000,
            ]);
        }

        app(MatriculaService::class)->emitirTaxasDaMatricula($matricula);

        $this->assertEqualsCanonicalizing(
            ['matricula_novo', 'inscricao', 'cartao_estudante', 'transporte', 'uniforme', 'propina'],
            Mensalidade::where('matricula_id', $matricula->id)->pluck('tipo')->all()
        );
    }

    public function test_existing_student_renewal_charges_card_but_not_other_new_student_fees(): void
    {
        $ano = $this->ano('2026/2027', '2026-09-01', true);
        $classe = $this->classe();
        $turma = $this->turma($ano, '1ª A', $classe);
        $aluno = $this->aluno();
        $aluno->update(['tipo_aluno' => 'antigo']);
        $matricula = Matricula::create([
            'aluno_id' => $aluno->id,
            'turma_id' => $turma->id,
            'ano_lectivo_id' => $ano->id,
            'data_matricula' => '2026-09-01',
            'estado' => 'ativa',
            'tipo_operacao' => 'confirmacao',
            'primeira_matricula' => false,
            'mes_adiantado' => 9,
            'ano_adiantado' => 2026,
        ]);

        foreach (['renovacao', 'cartao_estudante', 'transporte', 'uniforme', 'propina'] as $tipo) {
            ValorTaxaPorClasse::create([
                'tipo' => $tipo,
                'classe_id' => $classe->id,
                'ano_lectivo_id' => $ano->id,
                'valor' => 1000,
            ]);
        }

        app(MatriculaService::class)->emitirTaxasDaMatricula($matricula);

        $this->assertEqualsCanonicalizing(
            ['renovacao', 'cartao_estudante', 'propina'],
            Mensalidade::where('matricula_id', $matricula->id)->pluck('tipo')->all()
        );
    }

    public function test_renewal_requires_a_confirmed_annual_result_and_ignores_legacy_decisions(): void
    {
        [
            'user' => $user,
            'aluno' => $aluno,
            'matricula' => $matricula,
            'anoSeguinte' => $anoSeguinte,
            'classeSeguinte' => $classeSeguinte,
        ] = $this->prepararBaseDeRenovacao();

        $turmaSeguinte = $this->turma($anoSeguinte, '2ª A', $classeSeguinte);
        ResultadoAnual::create([
            'matricula_id' => $matricula->id,
            'resultado' => 'transita',
            'classe_seguinte_id' => $classeSeguinte->id,
        ]);

        $this->actingAs($user)
            ->get(route('matriculas.renovar.create', $aluno))
            ->assertOk()
            ->assertSee('A renovação aguarda a confirmação da pauta anual');

        $this->actingAs($user)
            ->from(route('matriculas.renovar.create', $aluno))
            ->post(route('matriculas.renovar.store', $aluno), [
                'turma_id' => $turmaSeguinte->id,
                'data_matricula' => '2026-10-15',
                'mes_adiantado' => 10,
                'ano_adiantado' => 2026,
            ])->assertSessionHasErrors('turma_id');

        $this->assertDatabaseCount('matriculas', 1);
    }

    public function test_transfer_keeps_the_original_class_in_the_history(): void
    {
        $user = $this->secretaria();
        $ano = $this->ano('2026/2027', '2026-09-01', true);
        $turmaOrigem = $this->turma($ano, '1ª A');
        $turmaDestino = $this->turma($ano, '1ª B');
        $aluno = $this->aluno();
        $matricula = Matricula::create([
            'aluno_id' => $aluno->id,
            'turma_id' => $turmaOrigem->id,
            'ano_lectivo_id' => $ano->id,
            'data_matricula' => '2026-09-01',
            'estado' => 'ativa',
        ]);

        $response = $this->actingAs($user)->post(route('matriculas.transferir.store', $matricula), [
            'turma_destino_id' => $turmaDestino->id,
            'data_transferencia' => '2026-10-15',
            'motivo' => 'Ajuste de turma',
        ]);

        $response->assertRedirect(route('alunos.show', $aluno));
        $this->assertSame($turmaDestino->id, $matricula->fresh()->turma_id);
        $this->assertDatabaseHas('transferencias_matricula', [
            'matricula_id' => $matricula->id,
            'turma_origem_id' => $turmaOrigem->id,
            'turma_destino_id' => $turmaDestino->id,
            'motivo' => 'Ajuste de turma',
        ]);
    }

    public function test_class_roster_can_be_printed_and_exported(): void
    {
        $user = $this->secretaria();
        $ano = $this->ano('2026/2027', '2026-09-01', true);
        $turma = $this->turma($ano, '1ª A');
        $aluno = $this->aluno();

        Matricula::create([
            'aluno_id' => $aluno->id,
            'turma_id' => $turma->id,
            'ano_lectivo_id' => $ano->id,
            'data_matricula' => '2026-10-15',
            'estado' => 'ativa',
        ]);
        $turma->update(['turno' => 'Tarde']);

        $pagina = $this->actingAs($user)->get(route('turmas.alunos.lista', $turma));
        $pagina->assertOk()
            ->assertSee($aluno->numero_matricula)
            ->assertSee($aluno->nome_completo)
            ->assertSee($ano->designacao);

        $csv = $this->actingAs($user)->get(route('turmas.alunos.csv', $turma));
        $csv->assertDownload('lista-alunos-turma-'.$turma->id.'.csv');
        $conteudoCsv = $csv->streamedContent();
        $this->assertStringContainsString('LISTA DA TURMA', $conteudoCsv);
        $this->assertStringContainsString('Tarde', $conteudoCsv);
        $this->assertStringContainsString('Nº;"NOME DO ALUNO";IDADE;SEXO;"DATA DE NASCIMENTO";CONTACTOS', $conteudoCsv);
        $this->assertStringContainsString('"Aluno de Teste";', $conteudoCsv);
        $this->assertStringContainsString(';M;01/01/2015;', $conteudoCsv);

        $pdf = $this->actingAs($user)->get(route('turmas.alunos.pdf', $turma));
        $pdf->assertDownload('lista-alunos-turma-'.$turma->id.'.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        $excel = $this->actingAs($user)->get(route('turmas.alunos.excel', $turma));
        $excel->assertDownload('lista-alunos-turma-'.$turma->id.'.xlsx');
        $this->assertStringStartsWith('PK', $excel->streamedContent());

        $this->actingAs($user)
            ->get(route('turmas.alunos.word', $turma))
            ->assertDownload('lista-alunos-turma-'.$turma->id.'.docx');
    }

    public function test_transfer_page_opens_and_blocks_full_or_incompatible_classes(): void
    {
        $user = $this->secretaria();
        $ano = $this->ano('2026/2027', '2026-09-01', true);
        $origem = $this->turma($ano, '1ª A');
        $cheia = $this->turma($ano, '1ª B');
        $cheia->update(['capacidade_maxima' => 0]);
        $outraClasse = $this->turma($ano, '2ª A', $this->classe('2ª Classe', 2));
        $matricula = Matricula::create([
            'aluno_id' => $this->aluno()->id, 'turma_id' => $origem->id, 'ano_lectivo_id' => $ano->id,
            'data_matricula' => '2026-09-01', 'estado' => 'ativa',
        ]);
        $disciplina = \App\Models\Disciplina::create(['nome' => 'História', 'classe_id' => $origem->classe_id]);
        \App\Models\Nota::create([
            'matricula_id' => $matricula->id, 'disciplina_id' => $disciplina->id,
            'ano_lectivo_id' => $ano->id, 'periodo' => '1_trimestre', 'media_final' => 8,
        ]);

        $this->actingAs($user)->get(route('matriculas.transferir.create', $matricula))->assertOk()
            ->assertSee('1ª B')->assertDontSee('2ª A');
        foreach ([$cheia, $outraClasse] as $destino) {
            $this->post(route('matriculas.transferir.store', $matricula), [
                'turma_destino_id' => $destino->id, 'data_transferencia' => '2026-10-15',
            ])->assertSessionHasErrors('turma_destino_id');
        }
        $this->assertSame($origem->id, $matricula->fresh()->turma_id);
    }

    public function test_class_pages_only_show_the_actions_each_profile_can_use(): void
    {
        $turma = $this->turma($this->ano('2026/2027', '2026-09-01', true), '1ª A');
        $editar = route('turmas.edit', $turma);

        $this->actingAs($this->secretaria())->get(route('turmas.index'))->assertOk()
            ->assertDontSee($editar)->assertDontSee(route('turmas.create'))->assertSee('Matricular Aluno');
        $direcao = User::factory()->create(['perfil' => 'direcao', 'ativo' => true]);
        $this->actingAs($direcao)->get(route('turmas.index'))->assertSee($editar);
        $this->get($editar)->assertOk();
    }

    private function secretaria(): User
    {
        return User::factory()->create([
            'perfil' => 'secretaria',
            'ativo' => true,
        ]);
    }

    private function ano(string $designacao, string $dataInicio, bool $ativo): AnoLectivo
    {
        return AnoLectivo::create([
            'designacao' => $designacao,
            'data_inicio' => $dataInicio,
            'data_fim' => date('Y-m-d', strtotime($dataInicio.' + 10 months')),
            'ativo' => $ativo,
        ]);
    }

    private function prepararBaseDeRenovacao(): array
    {
        $user = $this->secretaria();
        $nivel = NivelEnsino::create(['nome' => 'I Ciclo', 'ordem' => 1]);
        $classeAtual = $this->classe('1ª Classe', 1, $nivel);
        $classeSeguinte = $this->classe('2ª Classe', 2, $nivel);
        $classeAlternativa = $this->classe('3ª Classe', 3, $nivel);
        $anoAnterior = $this->ano('2025/2026', '2025-09-01', false);
        $anoSeguinte = $this->ano('2026/2027', '2026-09-01', true);
        $turmaAnterior = $this->turma($anoAnterior, '1ª A', $classeAtual);
        $aluno = $this->aluno();
        $matricula = Matricula::create([
            'aluno_id' => $aluno->id,
            'turma_id' => $turmaAnterior->id,
            'ano_lectivo_id' => $anoAnterior->id,
            'data_matricula' => '2025-09-01',
            'estado' => 'ativa',
        ]);

        return compact(
            'user',
            'aluno',
            'matricula',
            'anoSeguinte',
            'classeAtual',
            'classeSeguinte',
            'classeAlternativa'
        );
    }

    private function classe(string $nome = '1ª Classe', int $ordem = 1, ?NivelEnsino $nivel = null): Classe
    {
        $nivel ??= NivelEnsino::firstOrCreate(['nome' => 'I Ciclo'], ['ordem' => 1]);

        return Classe::firstOrCreate(['nome' => $nome], [
            'ordem' => $ordem,
            'nivel_ensino_id' => $nivel->id,
        ]);
    }

    private function turma(AnoLectivo $ano, string $nome, ?Classe $classe = null): Turma
    {
        return Turma::create([
            'nome' => $nome,
            'classe_id' => ($classe ?? $this->classe())->id,
            'ano_lectivo_id' => $ano->id,
            'capacidade_maxima' => 30,
        ]);
    }

    private function aluno(): Aluno
    {
        return Aluno::create([
            'numero_matricula' => '2026-0001',
            'nome_completo' => 'Aluno de Teste',
            'data_nascimento' => '2015-01-01',
            'sexo' => 'M',
            'numero_bi' => 'BI-TESTE-001',
            'nome_encarregado' => 'Encarregado de Teste',
            'contacto_encarregado' => '900000000',
            'estado' => 'ativo',
        ]);
    }
}