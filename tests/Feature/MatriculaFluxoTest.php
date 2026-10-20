<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\AnoLectivo;
use App\Models\Classe;
use App\Models\Matricula;
use App\Models\NivelEnsino;
use App\Models\ResultadoAnual;
use App\Models\Turma;
use App\Models\User;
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
        ]);

        $response->assertRedirect(route('turmas.show', $turma));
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

        $response = $this->actingAs($user)->post(route('matriculas.renovar.store', $aluno), [
            'turma_id' => $turmaSeguinte->id,
            'data_matricula' => '2026-10-15',
        ]);

        $response->assertRedirect(route('turmas.show', $turmaSeguinte));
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

    public function test_transito_renovation_is_limited_to_the_class_recorded_by_direction(): void
    {
        [
            'user' => $user,
            'aluno' => $aluno,
            'matricula' => $matricula,
            'anoSeguinte' => $anoSeguinte,
            'classeSeguinte' => $classeSeguinte,
            'classeAlternativa' => $classeAlternativa,
        ] = $this->prepararBaseDeRenovacao();

        $turmaPermitida = $this->turma($anoSeguinte, '2ª A', $classeSeguinte);
        $turmaAlternativa = $this->turma($anoSeguinte, '3ª A', $classeAlternativa);
        ResultadoAnual::create([
            'matricula_id' => $matricula->id,
            'resultado' => 'transita',
            'classe_seguinte_id' => $classeSeguinte->id,
        ]);

        $this->actingAs($user)
            ->get(route('matriculas.renovar.create', $aluno))
            ->assertOk()
            ->assertSee($classeSeguinte->nome)
            ->assertDontSee($turmaAlternativa->nome);

        $this->actingAs($user)
            ->from(route('matriculas.renovar.create', $aluno))
            ->post(route('matriculas.renovar.store', $aluno), [
                'turma_id' => $turmaAlternativa->id,
                'data_matricula' => '2026-10-15',
            ])
            ->assertSessionHasErrors('turma_id');

        $this->assertDatabaseCount('matriculas', 1);

        $this->actingAs($user)
            ->post(route('matriculas.renovar.store', $aluno), [
                'turma_id' => $turmaPermitida->id,
                'data_matricula' => '2026-10-15',
            ])
            ->assertRedirect(route('turmas.show', $turmaPermitida));

        $this->assertDatabaseHas('matriculas', [
            'aluno_id' => $aluno->id,
            'turma_id' => $turmaPermitida->id,
            'ano_lectivo_id' => $anoSeguinte->id,
        ]);
    }

    public function test_repete_renovation_allows_the_class_recorded_by_direction(): void
    {
        [
            'user' => $user,
            'aluno' => $aluno,
            'matricula' => $matricula,
            'anoSeguinte' => $anoSeguinte,
            'classeAtual' => $classeAtual,
        ] = $this->prepararBaseDeRenovacao();

        $turmaRepeticao = $this->turma($anoSeguinte, '1ª B', $classeAtual);
        ResultadoAnual::create([
            'matricula_id' => $matricula->id,
            'resultado' => 'repete',
            'classe_seguinte_id' => $classeAtual->id,
        ]);

        $this->actingAs($user)
            ->post(route('matriculas.renovar.store', $aluno), [
                'turma_id' => $turmaRepeticao->id,
                'data_matricula' => '2026-10-15',
            ])
            ->assertRedirect(route('turmas.show', $turmaRepeticao));

        $this->assertDatabaseHas('matriculas', [
            'aluno_id' => $aluno->id,
            'turma_id' => $turmaRepeticao->id,
            'ano_lectivo_id' => $anoSeguinte->id,
        ]);
    }

    public function test_conclui_result_blocks_renewal(): void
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
            'resultado' => 'conclui',
        ]);

        $this->actingAs($user)
            ->get(route('matriculas.renovar.create', $aluno))
            ->assertOk()
            ->assertSee('conclusão do ciclo');

        $this->actingAs($user)
            ->post(route('matriculas.renovar.store', $aluno), [
                'turma_id' => $turmaSeguinte->id,
                'data_matricula' => '2026-10-15',
            ])
            ->assertSessionHasErrors('turma_id');

        $this->assertDatabaseCount('matriculas', 1);
    }

    public function test_pendente_result_warns_but_keeps_manual_class_choice(): void
    {
        [
            'user' => $user,
            'aluno' => $aluno,
            'matricula' => $matricula,
            'anoSeguinte' => $anoSeguinte,
            'classeAlternativa' => $classeAlternativa,
        ] = $this->prepararBaseDeRenovacao();

        $turmaEscolhida = $this->turma($anoSeguinte, '3ª A', $classeAlternativa);
        ResultadoAnual::create([
            'matricula_id' => $matricula->id,
            'resultado' => 'pendente',
        ]);

        $this->actingAs($user)
            ->get(route('matriculas.renovar.create', $aluno))
            ->assertOk()
            ->assertSee('Ainda não há decisão anual final');

        $this->actingAs($user)
            ->post(route('matriculas.renovar.store', $aluno), [
                'turma_id' => $turmaEscolhida->id,
                'data_matricula' => '2026-10-15',
            ])
            ->assertRedirect(route('turmas.show', $turmaEscolhida));

        $this->assertDatabaseHas('matriculas', [
            'aluno_id' => $aluno->id,
            'turma_id' => $turmaEscolhida->id,
            'ano_lectivo_id' => $anoSeguinte->id,
        ]);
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

        $pagina = $this->actingAs($user)->get(route('turmas.alunos.lista', $turma));
        $pagina->assertOk()
            ->assertSee($aluno->numero_matricula)
            ->assertSee($aluno->nome_completo)
            ->assertSee($ano->designacao);

        $this->actingAs($user)
            ->get(route('turmas.alunos.csv', $turma))
            ->assertDownload('lista-alunos-turma-'.$turma->id.'.csv');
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
        $nivel ??= NivelEnsino::create(['nome' => 'I Ciclo', 'ordem' => 1]);

        return Classe::create([
            'nome' => $nome,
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