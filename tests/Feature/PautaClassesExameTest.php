<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\AnoLectivo;
use App\Models\AvaliacaoContinua;
use App\Models\Classe;
use App\Models\Configuracao;
use App\Models\Disciplina;
use App\Models\Horario;
use App\Models\Matricula;
use App\Models\NivelEnsino;
use App\Models\Nota;
use App\Models\PautaFechamento;
use App\Models\Presenca;
use App\Models\ResultadoAnual;
use App\Models\Sala;
use App\Models\Turma;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PautaClassesExameTest extends TestCase
{
    use RefreshDatabase;

    private User $direcao;
    private AnoLectivo $ano;
    private Turma $turma;
    private Matricula $matricula;

    protected function setUp(): void
    {
        parent::setUp();

        $this->direcao = User::factory()->create(['perfil' => 'direcao', 'ativo' => true]);
        $this->ano = AnoLectivo::create([
            'designacao' => '2026/2027',
            'data_inicio' => '2026-09-01',
            'data_fim' => '2027-06-30',
            'ativo' => true,
        ]);
    }

    public function test_pagina_de_resultados_anuais_abre(): void
    {
        $this->montarTurma(9, 'I Ciclo');
        $this->disciplina('Matemática');

        $this->actingAs($this->direcao)
            ->get(route('pautas.resultado-anual', ['turma_id' => $this->turma->id]))
            ->assertOk();
        $this->get(route('pautas.resultado-anual'))->assertOk();
    }

    public function test_nona_classe_so_exige_exame_nas_disciplinas_com_exame_nacional(): void
    {
        $this->montarTurma(9, 'I Ciclo');
        $matematica = $this->disciplina('Matemática');
        $historia = $this->disciplina('História');
        $this->notas($matematica, [10, 10, 10], 15);
        $this->notas($historia, [12, 13, 15]);

        $this->assertTrue($matematica->fresh()->tem_exame);
        $this->assertFalse($historia->fresh()->tem_exame);

        $registo = $this->dadosDaPauta()['registos']->first();

        $this->assertSame(12.0, $registo['resultados'][$matematica->id]['media_anual']); // 0,6×10 + 0,4×15
        $this->assertSame(13.0, $registo['resultados'][$historia->id]['media_anual']);   // (12+13+15)/3
        $this->assertSame('transita', $registo['resultado_anual']['resultado']);
    }

    public function test_falta_de_exame_deixa_o_resultado_pendente(): void
    {
        $this->montarTurma(12, 'II Ciclo');
        $fisica = $this->disciplina('Física');
        $this->notas($fisica, [12, 12, 12]);

        $registo = $this->dadosDaPauta()['registos']->first();

        $this->assertNull($registo['resultados'][$fisica->id]['media_anual']);
        $this->assertSame('pendente', $registo['resultado_anual']['resultado']);
        $this->assertStringContainsString('Exame Nacional', $registo['resultado_anual']['motivo']);
    }

    public function test_decima_segunda_usa_peso_de_cinquenta_por_cento_e_conclui(): void
    {
        $this->montarTurma(12, 'II Ciclo');
        $fisica = $this->disciplina('Física');
        $this->notas($fisica, [5, 5, 9], 10);

        $dados = $this->dadosDaPauta();

        $this->assertSame(10.0, $dados['registos']->first()['resultados'][$fisica->id]['media_anual']); // 9,5 → 10
        $this->assertSame('conclui', $dados['registos']->first()['resultado_anual']['resultado']);
    }

    public function test_pauta_geral_mostra_colunas_de_exame_so_onde_existem(): void
    {
        $this->montarTurma(6, 'Ensino Primário');
        $this->notas($this->disciplina('Matemática'), [6, 6, 6], 8);
        $this->notas($this->disciplina('Educação Física'), [4, 4, 4]);

        $html = view('pautas.pdf', $this->dadosDaPauta())->render();

        $this->assertSame(1, substr_count($html, '>MFED</th>'));
        $this->assertSame(1, substr_count($html, '>MFD</th>'));
        $this->assertSame(1, substr_count($html, '>EX</th>'));
        $this->assertStringContainsString('<td class="final positive">7</td>', $html); // 0,6×6 + 0,4×8 = 6,8
        $this->assertStringContainsString('<td class="final negative">4</td>', $html); // negativa na escala 1–10
        $this->assertStringContainsString('N/TRANSITA', $html);
        $this->assertSame(['M' => 1, 'F' => 0, 'MF' => 1, 'percentagem' => 100], $this->dadosDaPauta()['estatistica']['Reprovados']);
    }

    public function test_pauta_geral_qualitativa_mostra_a_classificacao_final(): void
    {
        $this->montarTurma(3, 'Ensino Primário');
        $disciplina = $this->disciplina('Matemática');
        foreach (['suficiente', 'bom', 'excelente'] as $i => $classificacao) {
            Nota::create($this->chaveNota($disciplina, $i + 1) + ['classificacao_qualitativa' => $classificacao]);
        }

        $html = view('pautas.pdf', $this->dadosDaPauta())->render();

        $this->assertStringContainsString('<td class="final positive">E</td>', $html);
    }

    public function test_mini_pauta_mostra_exame_e_mfed_coerente_com_a_cor(): void
    {
        $this->montarTurma(12, 'II Ciclo');
        $fisica = $this->disciplina('Física');
        $this->notas($fisica, [10, 10, 9], 10);

        $html = view('pdfs.mini-pauta', $this->dadosDaMiniPauta($fisica))->render();

        $this->assertStringContainsString('>EXAME</th>', $html);
        $this->assertStringContainsString('<td class="nota-positiva">10</td>', $html);
        $this->assertMatchesRegularExpression('/<td class="nota-positiva">10<\/td>\s*<td class="observation">/', $html);
    }

    public function test_mini_pauta_sem_exame_nacional_calcula_mfd(): void
    {
        $this->montarTurma(9, 'I Ciclo');
        $historia = $this->disciplina('História');
        $this->notas($historia, [12, 13, 15]);

        $html = view('pdfs.mini-pauta', $this->dadosDaMiniPauta($historia))->render();

        $this->assertStringNotContainsString('>EXAME</th>', $html);
        $this->assertStringContainsString('>MFD</th>', $html);
        $this->assertMatchesRegularExpression('/<td class="nota-positiva">13<\/td>\s*<td class="observation">/', $html);
    }

    public function test_lancamento_so_aceita_exame_na_disciplina_certa(): void
    {
        $this->montarTurma(9, 'I Ciclo');
        $matematica = $this->disciplina('Matemática');
        $historia = $this->disciplina('História');

        foreach ([$matematica, $historia] as $disciplina) {
            $this->actingAs($this->direcao)->post(route('notas.store'), [
                'turma_id' => $this->turma->id,
                'disciplina_id' => $disciplina->id,
                'periodo' => '3_trimestre',
                'notas' => [$this->matricula->id => [
                    'mac' => 10, 'prova_professor' => 10, 'prova_trimestral' => 10, 'exame' => 14,
                ]],
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame('14.00', Nota::where('disciplina_id', $matematica->id)->first()->exame);
        $this->assertNull(Nota::where('disciplina_id', $historia->id)->first()->exame);

        $url = fn ($d) => route('notas.index', [
            'turma_id' => $this->turma->id, 'disciplina_id' => $d->id, 'periodo' => '3_trimestre',
        ]);
        $this->get($url($matematica))->assertOk()->assertSee('[exame]', false)->assertSee('<th>MFED</th>', false);
        $this->get($url($historia))->assertOk()->assertDontSee('[exame]', false)->assertSee('<th>MFD</th>', false);
    }

    public function test_confirmacao_em_lote_da_nona_classe(): void
    {
        $this->montarTurma(9, 'I Ciclo');
        $decima = Classe::where('ordem', 10)->firstOrFail();
        $this->notas($this->disciplina('Matemática'), [10, 10, 10], 12);
        $this->notas($this->disciplina('História'), [12, 12, 12]);
        foreach (Disciplina::all() as $disciplina) {
            foreach ([1, 2, 3] as $n) {
                PautaFechamento::create([
                    'turma_id' => $this->turma->id, 'disciplina_id' => $disciplina->id,
                    'periodo' => "{$n}_trimestre", 'bloqueado' => true,
                ]);
            }
        }

        $this->actingAs($this->direcao)
            ->post(route('pautas.resultado-anual.confirmar'), ['turma_id' => $this->turma->id])
            ->assertSessionHasNoErrors();

        $resultado = ResultadoAnual::where('matricula_id', $this->matricula->id)->firstOrFail();
        $this->assertTrue($resultado->confirmado);
        $this->assertSame('transita', $resultado->resultado);
        $this->assertSame($decima->id, $resultado->classe_seguinte_id);
    }

    public function test_mac_actualiza_a_classificacao_e_respeita_a_escala_do_primario(): void
    {
        $this->montarTurma(6, 'Ensino Primário');
        $disciplina = $this->disciplina('Matemática');
        Nota::create($this->chaveNota($disciplina, 1) + ['prova_professor' => 8, 'prova_trimestral' => 8]);
        $avaliacao = [
            'matricula_id' => $this->matricula->id, 'disciplina_id' => $disciplina->id,
            'periodo' => '1_trimestre', 'descricao' => 'Ficha 1', 'tipo' => 'ficha',
            'data_avaliacao' => now()->toDateString(),
        ];

        $this->actingAs($this->direcao)
            ->post(route('avaliacoes.store'), $avaliacao + ['nota' => 15])
            ->assertSessionHasErrors('nota');
        $this->post(route('avaliacoes.store'), $avaliacao + ['nota' => 8])->assertSessionHasNoErrors();

        $nota = Nota::firstOrFail();
        $this->assertSame('8.00', $nota->media_final);
        $this->assertSame('aprovado', $nota->situacao);
        $this->assertSame('bom', $nota->classificacao_qualitativa);
    }

    public function test_pauta_fechada_nao_permite_remover_avaliacoes(): void
    {
        $this->montarTurma(9, 'I Ciclo');
        $disciplina = $this->disciplina('Matemática');
        $avaliacao = AvaliacaoContinua::create([
            'matricula_id' => $this->matricula->id, 'disciplina_id' => $disciplina->id,
            'ano_lectivo_id' => $this->ano->id, 'periodo' => '1_trimestre', 'descricao' => 'Ficha',
            'tipo' => 'ficha', 'data_avaliacao' => '2026-10-01', 'nota' => 12,
        ]);
        PautaFechamento::create([
            'turma_id' => $this->turma->id, 'disciplina_id' => $disciplina->id,
            'periodo' => '1_trimestre', 'bloqueado' => true,
        ]);

        $this->actingAs($this->direcao)->delete(route('avaliacoes.destroy', $avaliacao))->assertStatus(422);
        $this->assertDatabaseHas('avaliacoes_continuas', ['id' => $avaliacao->id]);
    }

    public function test_pdfs_sao_gerados(): void
    {
        $this->montarTurma(9, 'I Ciclo');
        $disciplina = $this->disciplina('Matemática');
        $this->notas($disciplina, [10, 10, 10], 15);

        $this->actingAs($this->direcao)
            ->get(route('pautas.pdf', ['turma_id' => $this->turma->id]))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('notas.pdf', [
            'turma_id' => $this->turma->id, 'disciplina_id' => $disciplina->id, 'periodo' => '3_trimestre',
        ]))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_formulario_de_disciplinas_permite_alterar_o_exame(): void
    {
        $this->montarTurma(9, 'I Ciclo');
        $base = ['nome' => 'Matemática', 'codigo' => 'MAT', 'classe_id' => $this->turma->classe_id];

        $this->actingAs($this->direcao)->get(route('disciplinas.create'))->assertOk();
        $this->post(route('disciplinas.store'), $base + ['tem_exame' => ''])->assertSessionHasNoErrors();
        $disciplina = Disciplina::firstOrFail();
        $this->assertTrue($disciplina->tem_exame);

        $this->get(route('disciplinas.edit', $disciplina))->assertOk();
        $this->put(route('disciplinas.update', $disciplina), $base + ['tem_exame' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse($disciplina->fresh()->tem_exame);
    }

    public function test_recurso_e_registado_e_aparece_nas_pautas(): void
    {
        Configuracao::create(['nome_escola' => 'Escola', 'regra_recurso' => true]);
        $this->montarTurma(9, 'I Ciclo');
        $historia = $this->disciplina('História');
        $geografia = $this->disciplina('Geografia');
        $this->notas($historia, [8, 8, 8]);
        $this->notas($geografia, [12, 12, 12]);
        $this->actingAs($this->direcao);

        $url = route('pautas.resultado-anual', ['turma_id' => $this->turma->id]);
        $this->get($url)->assertOk()->assertSee('Vai a Exame de Recurso em: História')->assertSee("recurso[{$historia->id}]", false);

        $this->post(route('pautas.recurso'), ['matricula_id' => $this->matricula->id, 'recurso' => [$geografia->id => 15]])->assertStatus(422);
        $this->post(route('pautas.recurso'), ['matricula_id' => $this->matricula->id, 'recurso' => [$historia->id => 25]])->assertSessionHasErrors();
        $this->post(route('pautas.recurso'), ['matricula_id' => $this->matricula->id, 'recurso' => [$historia->id => 11]])->assertSessionHasNoErrors();

        $this->get($url)->assertOk()->assertSee('Proposta: Transita');
        $this->assertStringContainsString('11<sup>R</sup>', view('pautas.pdf', $this->dadosDaPauta())->render());
        $this->assertStringContainsString('11 (R)', view('pdfs.mini-pauta', $this->dadosDaMiniPauta($historia))->render());

        $professor = User::factory()->create(['perfil' => 'professor', 'ativo' => true]);
        $this->actingAs($professor)->post(route('pautas.recurso'), [])->assertForbidden();
    }

    public function test_faltas_nao_justificadas_reprovam_quando_a_regra_esta_activa(): void
    {
        $config = Configuracao::create(['nome_escola' => 'Escola', 'regra_faltas' => true]);
        $this->ano->update(['inicio_2_trimestre' => '2027-01-05', 'inicio_3_trimestre' => '2027-04-05']);
        $this->montarTurma(7, 'I Ciclo');
        $historia = $this->disciplina('História');
        $this->notas($historia, [12, 12, 12]);
        $sala = Sala::create(['codigo' => 'S1', 'capacidade' => 30]);
        Horario::create(['turma_id' => $this->turma->id, 'disciplina_id' => $historia->id, 'user_id' => $this->direcao->id,
            'sala_id' => $sala->id, 'dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fim' => '08:45']);
        $faltar = fn (string $data, string $estado = 'falta') => Presenca::create([
            'matricula_id' => $this->matricula->id, 'disciplina_id' => $historia->id, 'data' => $data, 'estado' => $estado,
        ]);
        $faltar('2026-10-05');
        $faltar('2026-10-12');
        $faltar('2026-10-19', 'falta_justificada');
        $faltar('2027-01-11'); // outro trimestre
        $resultado = fn () => $this->dadosDaPauta()['registos']->first()['resultado_anual'];

        $this->assertSame('transita', $resultado()['resultado']);
        $faltar('2026-10-26');
        $this->assertSame('repete', $resultado()['resultado']);
        $this->assertStringContainsString('História (3 no 1.º trimestre)', $resultado()['motivo']);

        $config->update(['regra_faltas' => false]);
        $this->assertSame('transita', $resultado()['resultado']);
    }

    public function test_alunos_por_ordem_alfabetica(): void
    {
        $this->montarTurma(9, 'I Ciclo');
        $ana = Aluno::create(['numero_matricula' => '2026-0002', 'nome_completo' => 'Ana Primeira',
            'data_nascimento' => '2010-01-01', 'sexo' => 'F', 'numero_bi' => 'BI-2', 'estado' => 'ativo']);
        Matricula::create(['aluno_id' => $ana->id, 'turma_id' => $this->turma->id,
            'ano_lectivo_id' => $this->ano->id, 'data_matricula' => '2026-09-01', 'estado' => 'ativa']);

        $this->assertSame(['Aluno Teste', 'Ana Primeira'], $this->dadosDaPauta()['registos']->pluck('aluno.nome_completo')->all());
        $ana->update(['nome_completo' => 'Abel Primeiro']);
        $this->assertSame(['Abel Primeiro', 'Aluno Teste'], $this->dadosDaPauta()['registos']->pluck('aluno.nome_completo')->all());
    }

    private function dadosDaPauta(): array
    {
        return $this->capturarPdf(route('pautas.pdf', ['turma_id' => $this->turma->id]));
    }

    private function dadosDaMiniPauta(Disciplina $disciplina): array
    {
        return $this->capturarPdf(route('notas.pdf', [
            'turma_id' => $this->turma->id, 'disciplina_id' => $disciplina->id, 'periodo' => '3_trimestre',
        ]));
    }

    /** Devolve os dados que o controlador entrega à view do PDF. */
    private function capturarPdf(string $url): array
    {
        $capturados = [];
        $pdf = \Mockery::mock();
        $pdf->shouldReceive('setPaper')->andReturnSelf();
        $pdf->shouldReceive('stream')->andReturn(response('pdf'));
        $pdf->shouldReceive('loadView')->once()->andReturnUsing(function ($view, $dados) use (&$capturados, $pdf) {
            $capturados = $dados;

            return $pdf;
        });
        $this->app->instance('dompdf.wrapper', $pdf);

        $this->actingAs($this->direcao)->get($url)->assertOk();

        return $capturados;
    }

    private function montarTurma(int $ordem, string $nivel): void
    {
        $nivel = NivelEnsino::create(['nome' => $nivel, 'ordem' => 1]);
        $classe = Classe::create(['nome' => "{$ordem}ª Classe", 'ordem' => $ordem, 'nivel_ensino_id' => $nivel->id]);
        Classe::create(['nome' => ($ordem + 1).'ª Classe', 'ordem' => $ordem + 1, 'nivel_ensino_id' => $nivel->id]);
        $this->turma = Turma::create([
            'nome' => 'A', 'classe_id' => $classe->id,
            'ano_lectivo_id' => $this->ano->id, 'capacidade_maxima' => 30,
        ]);
        $aluno = Aluno::create([
            'numero_matricula' => '2026-0001', 'nome_completo' => 'Aluno Teste',
            'data_nascimento' => '2010-01-01', 'sexo' => 'M', 'numero_bi' => 'BI-1', 'estado' => 'ativo',
        ]);
        $this->matricula = Matricula::create([
            'aluno_id' => $aluno->id, 'turma_id' => $this->turma->id,
            'ano_lectivo_id' => $this->ano->id, 'data_matricula' => '2026-09-01', 'estado' => 'ativa',
        ]);
    }

    private function disciplina(string $nome): Disciplina
    {
        return Disciplina::create(['nome' => $nome, 'classe_id' => $this->turma->classe_id]);
    }

    private function chaveNota(Disciplina $disciplina, int $trimestre): array
    {
        return [
            'matricula_id' => $this->matricula->id, 'disciplina_id' => $disciplina->id,
            'ano_lectivo_id' => $this->ano->id, 'periodo' => "{$trimestre}_trimestre",
        ];
    }

    private function notas(Disciplina $disciplina, array $medias, ?float $exame = null): void
    {
        foreach ($medias as $i => $media) {
            Nota::create($this->chaveNota($disciplina, $i + 1) + [
                'mac' => $media, 'prova_professor' => $media, 'prova_trimestral' => $media,
                'media_final' => $media, 'exame' => $i === 2 ? $exame : null,
            ]);
        }
    }
}
