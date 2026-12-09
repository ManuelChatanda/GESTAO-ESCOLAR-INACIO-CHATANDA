<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\AnoLectivo;
use App\Models\AvaliacaoContinua;
use App\Models\Classe;
use App\Models\Disciplina;
use App\Models\Matricula;
use App\Models\NivelEnsino;
use App\Models\Nota;
use App\Models\Turma;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvaliacaoContinuaTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_assessment_page_matches_the_roster_mac_and_shows_only_that_student(): void
    {
        $user = User::factory()->create(['perfil' => 'direcao', 'ativo' => true]);
        $nivel = NivelEnsino::create(['nome' => 'I Ciclo', 'ordem' => 1]);
        $classe = Classe::create([
            'nome' => '1ª Classe',
            'ordem' => 1,
            'nivel_ensino_id' => $nivel->id,
        ]);
        $ano = AnoLectivo::create([
            'designacao' => '2026/2027',
            'data_inicio' => '2026-09-01',
            'data_fim' => '2027-06-30',
            'ativo' => true,
        ]);
        $turma = Turma::create([
            'nome' => '1ª A',
            'classe_id' => $classe->id,
            'ano_lectivo_id' => $ano->id,
            'capacidade_maxima' => 30,
        ]);
        $disciplina = Disciplina::create([
            'nome' => 'Matemática',
            'classe_id' => $classe->id,
        ]);
        $alunoSelecionado = $this->criarAluno('2026-0001', 'Aluno Selecionado');
        $outroAluno = $this->criarAluno('2026-0002', 'Outro Aluno');
        $matriculaSelecionada = $this->criarMatricula($alunoSelecionado, $turma, $ano);
        $matriculaOutroAluno = $this->criarMatricula($outroAluno, $turma, $ano);

        Nota::create([
            'matricula_id' => $matriculaSelecionada->id,
            'disciplina_id' => $disciplina->id,
            'ano_lectivo_id' => $ano->id,
            'periodo' => '1_trimestre',
            'mac' => 12,
        ]);

        foreach ([
            [$matriculaSelecionada, 'Avaliação do selecionado'],
            [$matriculaOutroAluno, 'Avaliação do outro aluno'],
        ] as [$matricula, $descricao]) {
            AvaliacaoContinua::create([
                'matricula_id' => $matricula->id,
                'disciplina_id' => $disciplina->id,
                'ano_lectivo_id' => $ano->id,
                'periodo' => '1_trimestre',
                'descricao' => $descricao,
                'tipo' => 'ficha',
                'data_avaliacao' => '2026-10-01',
                'nota' => 15,
            ]);
        }

        $this->actingAs($user)
            ->get(route('avaliacoes.index', [
                'turma_id' => $turma->id,
                'disciplina_id' => $disciplina->id,
                'periodo' => '1_trimestre',
                'matricula_id' => $matriculaSelecionada->id,
            ]))
            ->assertOk()
            ->assertSee('Aluno Selecionado')
            ->assertSee('Avaliação do selecionado')
            ->assertSee('fs-6">12.00</span>', false)
            ->assertDontSee('Outro Aluno')
            ->assertDontSee('Avaliação do outro aluno');
    }

    private function criarAluno(string $numero, string $nome): Aluno
    {
        return Aluno::create([
            'numero_matricula' => $numero,
            'nome_completo' => $nome,
            'data_nascimento' => '2015-01-01',
            'sexo' => 'M',
            'numero_bi' => 'BI-'.$numero,
            'nome_encarregado' => 'Encarregado',
            'contacto_encarregado' => '900000000',
            'estado' => 'ativo',
        ]);
    }

    private function criarMatricula(Aluno $aluno, Turma $turma, AnoLectivo $ano): Matricula
    {
        return Matricula::create([
            'aluno_id' => $aluno->id,
            'turma_id' => $turma->id,
            'ano_lectivo_id' => $ano->id,
            'data_matricula' => '2026-09-01',
            'estado' => 'ativa',
        ]);
    }
}
