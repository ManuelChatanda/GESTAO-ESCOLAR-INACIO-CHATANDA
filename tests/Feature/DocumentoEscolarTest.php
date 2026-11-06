<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\AnoLectivo;
use App\Models\Classe;
use App\Models\Disciplina;
use App\Models\Matricula;
use App\Models\ResultadoAnual;
use App\Models\Turma;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentoEscolarTest extends TestCase
{
    use RefreshDatabase;

    private User $secretaria;

    private Matricula $matricula;

    protected function setUp(): void
    {
        parent::setUp();

        $this->secretaria = User::factory()->create(['perfil' => 'secretaria']);
        $anoLectivo = AnoLectivo::create([
            'designacao' => '2026/2027',
            'data_inicio' => '2026-09-01',
            'data_fim' => '2027-07-31',
            'ativo' => true,
        ]);
        $classe = Classe::create(['nome' => '12.ª Classe', 'ordem' => 12]);
        $turma = Turma::create([
            'nome' => '12.ª A',
            'classe_id' => $classe->id,
            'ano_lectivo_id' => $anoLectivo->id,
        ]);
        $aluno = Aluno::create([
            'numero_matricula' => '2026-0001',
            'nome_completo' => 'Aluno de Teste',
            'data_nascimento' => '2008-05-10',
            'sexo' => 'M',
            'numero_bi' => 'BI-TESTE-0001',
            'estado' => 'ativo',
        ]);
        $this->matricula = Matricula::create([
            'aluno_id' => $aluno->id,
            'turma_id' => $turma->id,
            'ano_lectivo_id' => $anoLectivo->id,
            'data_matricula' => '2026-09-01',
            'estado' => 'ativa',
        ]);
        Disciplina::create([
            'nome' => 'Matemática',
            'classe_id' => $classe->id,
        ]);
    }

    public function test_secretaria_can_view_document_module_and_generate_student_pdfs(): void
    {
        $this->actingAs($this->secretaria)
            ->get(route('documentos-escolares.index'))
            ->assertOk()
            ->assertSee('Documentos escolares')
            ->assertSee('Aluno de Teste');

        $this->actingAs($this->secretaria)
            ->get(route('documentos-escolares.declaracao-frequencia', $this->matricula))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->secretaria)
            ->get(route('documentos-escolares.declaracao-notas', $this->matricula))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->secretaria)
            ->get(route('documentos-escolares.boletim', [
                'matricula' => $this->matricula,
                'periodo' => '1_trimestre',
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->secretaria)
            ->get(route('documentos-escolares.cartao', $this->matricula))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_certificate_requires_confirmed_course_completion(): void
    {
        $this->actingAs($this->secretaria)
            ->get(route('documentos-escolares.certificado', $this->matricula))
            ->assertStatus(422);

        ResultadoAnual::create([
            'matricula_id' => $this->matricula->id,
            'resultado' => 'conclui',
            'confirmado' => true,
        ]);

        $this->actingAs($this->secretaria)
            ->get(route('documentos-escolares.certificado', $this->matricula))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_teachers_cannot_access_student_document_module(): void
    {
        $professor = User::factory()->create(['perfil' => 'professor']);

        $this->actingAs($professor)
            ->get(route('documentos-escolares.index'))
            ->assertForbidden();
    }
}
