<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\AnoLectivo;
use App\Models\Classe;
use App\Models\Curso;
use App\Models\Disciplina;
use App\Models\DocumentoEmitido;
use App\Models\Matricula;
use App\Models\ModeloDocumento;
use App\Models\NivelEnsino;
use App\Models\Nota;
use App\Models\ResultadoAnual;
use App\Models\Turma;
use App\Models\User;
use App\Models\ValorTaxaPorClasse;
use App\Services\CalculadoraNotas;
use App\Services\CodigoQr;
use App\Services\Modelos\CamposDocumento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class RegistoDocumentosTest extends TestCase
{
    use RefreshDatabase;

    private Turma $turma;

    private Collection $disciplinas;

    private Matricula $matricula;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['perfil' => 'secretaria']));
        $ano = AnoLectivo::create(['designacao' => '2026/2027', 'data_inicio' => '2026-09-01', 'data_fim' => '2027-07-31', 'ativo' => true]);
        $classe = Classe::create(['nome' => '8.ª Classe', 'ordem' => 8]);
        $this->turma = Turma::create(['nome' => '8.ª A', 'classe_id' => $classe->id, 'ano_lectivo_id' => $ano->id]);
        $this->disciplinas = collect(['História', 'Matemática'])->map(fn ($nome) => Disciplina::create(['nome' => $nome, 'classe_id' => $classe->id]));
        $this->matricula = $this->matricular('Ana Teste', 1);
    }

    private function matricular(string $nome, int $n): Matricula
    {
        $aluno = Aluno::create(['numero_matricula' => "2026-000{$n}", 'nome_completo' => $nome, 'data_nascimento' => '2012-05-10', 'sexo' => 'F', 'numero_bi' => "BI-{$n}", 'estado' => 'ativo']);

        return Matricula::create(['aluno_id' => $aluno->id, 'turma_id' => $this->turma->id, 'ano_lectivo_id' => $this->turma->ano_lectivo_id, 'data_matricula' => '2026-09-01', 'estado' => 'ativa']);
    }

    private function lancar(Disciplina $disciplina, int $media): void
    {
        foreach (['1_trimestre', '2_trimestre', '3_trimestre'] as $periodo) {
            Nota::create(['matricula_id' => $this->matricula->id, 'disciplina_id' => $disciplina->id, 'ano_lectivo_id' => $this->turma->ano_lectivo_id, 'periodo' => $periodo, 'media_final' => $media]);
        }
    }

    private function dados(): array
    {
        $controlador = app(\App\Http\Controllers\DocumentoEscolarController::class);

        return (new \ReflectionMethod($controlador, 'dadosDeclaracaoNotas'))->invoke($controlador, $this->matricula->fresh(), app(CalculadoraNotas::class));
    }

    private function emitir(string $documento, array $campos = [], ?Matricula $matricula = null)
    {
        return $this->get(route("documentos-escolares.{$documento}", [$matricula ?? $this->matricula] + $campos));
    }

    private function dadosDoFormulario(Aluno $aluno, array $mais = []): array
    {
        return $mais + ['nome_completo' => $aluno->nome_completo, 'data_nascimento' => '2012-05-10', 'sexo' => 'F', 'tipo_aluno' => 'novo', 'numero_bi' => $aluno->numero_bi];
    }

    public function test_ficha_guarda_nacionalidade_e_identificador_sem_trocar_o_bi(): void
    {
        $aluno = $this->matricula->aluno;
        $this->put(route('alunos.update', $aluno), $this->dadosDoFormulario($aluno, ['nacionalidade' => 'Angolana', 'identificador_unico' => 'AO-123']))
            ->assertSessionHasNoErrors()->assertRedirect(route('alunos.show', $aluno));
        $this->get(route('alunos.show', $aluno))->assertSee('Angolana')->assertSee('AO-123');

        $outro = $this->matricular('Bela Teste', 2)->aluno;
        $this->put(route('alunos.update', $outro), $this->dadosDoFormulario($outro, ['identificador_unico' => 'AO-123', 'numero_bi' => 'BI-1']))
            ->assertSessionHasErrors(['identificador_unico', 'numero_bi']);
        $this->put(route('alunos.update', $outro), $this->dadosDoFormulario($outro, ['identificador_unico' => '']))->assertSessionHasNoErrors();
        $this->assertNull($outro->fresh()->identificador_unico);
    }

    public function test_media_geral_so_aparece_com_todas_as_medias_finais(): void
    {
        $this->lancar($this->disciplinas[0], 12);
        $this->assertNull($this->dados()['mediaGeral']);

        $this->lancar($this->disciplinas[1], 15);
        $dados = $this->dados();
        $this->assertSame(['14', 'Catorze valores'], [$dados['mediaGeral']['texto'], $dados['mediaGeral']['extenso']]);
        $this->assertStringContainsString('Média geral', view('documentos-escolares.certificado', $dados)->render());
    }

    public function test_numero_e_opcional_unico_por_serie_e_repetido_na_segunda_via(): void
    {
        $outra = $this->matricular('Bela Teste', 2);
        $this->emitir('declaracao-notas')->assertOk();
        $this->assertNull(DocumentoEmitido::first()->numero);

        $this->emitir('declaracao-frequencia', ['numero' => '15'])->assertOk();
        $this->emitir('declaracao-frequencia', ['numero' => '15'])->assertOk(); // F5
        $this->assertDatabaseCount('documentos_emitidos', 2);

        $this->emitir('declaracao-notas', ['numero' => '15'], $outra)->assertSessionHasErrors('numero');
        $this->emitir('declaracao-notas', ['numero' => '15/A'], $outra)->assertSessionHasErrors('numero');
        $this->assertDatabaseCount('documentos_emitidos', 2);

        ResultadoAnual::create(['matricula_id' => $outra->id, 'resultado' => 'conclui', 'confirmado' => true]);
        $this->emitir('certificado', ['numero' => '15'], $outra)->assertOk(); // outra numeração
        $this->travel(10)->minutes();
        $this->emitir('certificado', ['numero' => '15'], $outra)->assertOk(); // segunda via
        $this->assertDatabaseCount('documentos_emitidos', 4);

        $this->get(route('documentos-escolares.index'))->assertOk()->assertSee('data-ultimo="15"', false);
    }

    public function test_numero_recusado_ou_documento_por_pagar_nao_deixa_registo(): void
    {
        ValorTaxaPorClasse::create(['tipo' => 'declaracao_notas', 'classe_id' => $this->turma->classe_id, 'ano_lectivo_id' => $this->turma->ano_lectivo_id, 'valor' => 500]);
        $this->emitir('declaracao-notas', ['numero' => 'abc'])->assertSessionHasErrors('numero');
        $this->assertDatabaseCount('mensalidades', 0);
        $this->emitir('declaracao-notas', ['numero' => '3'])->assertSessionHasErrors('documento');
        $this->assertDatabaseCount('mensalidades', 1);
        $this->assertDatabaseCount('documentos_emitidos', 0);
    }

    public function test_quem_recebe_o_documento_confirma_o_sem_entrar_no_sistema(): void
    {
        $this->emitir('declaracao-notas', ['numero' => '7'])->assertOk();
        $documento = DocumentoEmitido::first();
        $this->matricula->aluno->update(['nome_completo' => 'Nome Trocado']);
        auth()->logout();

        $this->get(route('documentos.verificar', $documento->codigo))->assertOk()
            ->assertSee('Ana Teste')->assertDontSee('Nome Trocado')->assertDontSee('BI-1')->assertSee('7/'.$documento->ano);
        $this->get(route('documentos.verificar', ['codigo' => strtolower($documento->codigoLegivel())]))->assertOk()->assertSee('Ana Teste');
        $this->get(route('documentos.verificar', 'AAAABBBBCCCC'))->assertNotFound()->assertSee('Não há nenhum documento');
        $this->get(route('documentos.verificar'))->assertOk();
        $this->get(route('documentos.verificar').'?codigo[]=x')->assertOk();
    }

    public function test_qr_usa_o_link_nacional_ou_a_pagina_da_escola(): void
    {
        config(['app.url' => 'https://escola.ao']);
        $registo = new DocumentoEmitido(['codigo' => 'ABCDEFGHJKLM', 'codigo_nacional' => 'AO-77']);
        $this->assertSame('https://escola.ao/verificar/ABCDEFGHJKLM', $registo->conteudoQr());
        $registo->codigo_nacional = 'https://plataforma.example/x';
        $this->assertSame('https://plataforma.example/x', $registo->conteudoQr());

        foreach (['http://localhost' => true, 'http://127.0.0.1:8000' => true, 'http://192.168.1.5' => true, 'https://escola.ao' => false] as $url => $local) {
            $this->assertSame($local, DocumentoEmitido::enderecoLocal($url), $url);
        }
    }

    public function test_certificado_leva_numero_e_qr_e_o_que_falta_fica_em_branco(): void
    {
        $dados = $this->dados();
        $vazio = view('documentos-escolares.certificado', $dados)->render();
        $this->assertStringContainsString('N.º ______/', $vazio);
        $this->assertStringContainsString('de nacionalidade ______________________', $vazio);
        $this->assertStringNotContainsString('class="qr"', $vazio);

        $this->matricula->aluno->update(['nacionalidade' => 'Angolana', 'identificador_unico' => 'AO-123']);
        $registo = new DocumentoEmitido(['numero' => 9, 'ano' => 2026, 'codigo' => 'ABCDEFGHJKLM', 'codigo_nacional' => 'AO-77']);
        $html = view('documentos-escolares.certificado', ['registo' => $registo, 'qr' => CodigoQr::imagem('x')] + $this->dados())->render();
        foreach (['N.º 9/2026', 'de nacionalidade angolana', 'AO-123', 'class="qr"', 'ABCD-EFGH-JKLM', 'AO-77'] as $texto) {
            $this->assertStringContainsString($texto, $html);
        }
    }

    public function test_modelos_da_escola_recebem_os_campos_novos(): void
    {
        $this->assertArrayHasKey('qr', CamposDocumento::imagens('certificado'));
        $this->assertArrayNotHasKey('qr', CamposDocumento::imagens('cartao'));
        $registo = new DocumentoEmitido(['numero' => 9, 'ano' => 2026, 'codigo' => 'ABCDEFGHJKLM']);
        $valores = CamposDocumento::daMatricula('certificado', ['registo' => $registo, 'qr' => 'data:x'] + $this->dados());
        $this->assertSame(['9/2026', 'ABCD-EFGH-JKLM', '', 'data:x'], [$valores['texto']['numero_documento'], $valores['texto']['codigo_verificacao'], $valores['texto']['media_geral'], $valores['imagens']['qr']]);

        ModeloDocumento::create(['nome' => 'Meu', 'tipo' => 'declaracao_notas', 'formato' => 'texto', 'largura_mm' => 210, 'altura_mm' => 297, 'activo' => true,
            'definicao' => ['html' => '<p>${nome_aluno} ${numero_documento} ${qr}</p>', 'rodape' => '', 'margens' => ['cima' => 20, 'direita' => 20, 'baixo' => 20, 'esquerda' => 20], 'fonte' => 'helvetica', 'tamanho' => 12, 'fundo' => null]]);
        $this->emitir('declaracao-notas', ['numero' => '4'])->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertSame(4, DocumentoEmitido::first()->numero);
    }

    public function test_plano_de_estudos_e_qnq_vem_das_configuracoes_e_so_aparecem_preenchidos(): void
    {
        $nivel = NivelEnsino::create(['nome' => 'I Ciclo', 'ordem' => 2]);
        $curso = Curso::create(['nome' => 'Informática', 'codigo' => 'INF']);
        $this->turma->classe->update(['nivel_ensino_id' => $nivel->id]);
        $documentos = ['certificado', 'declaracao-notas', 'declaracao-frequencia'];

        foreach ($documentos as $documento) {
            $html = view("documentos-escolares.{$documento}", $this->dados())->render();
            $this->assertStringNotContainsString('Plano de estudos', $html);
            $this->assertStringNotContainsString('Quadro Nacional', $html);
        }

        $this->actingAs(User::factory()->create(['perfil' => 'admin']));
        $this->put(route('configuracoes.update'), ['nome_escola' => 'Escola', 'planos' => [
            'niveis' => [$nivel->id => ['decreto_plano_estudos' => 'Decreto 1/20', 'nivel_qnq' => 'Nível 2']],
            'cursos' => [$curso->id => ['decreto_plano_estudos' => '', 'nivel_qnq' => 'Nível 5']],
        ]])->assertSessionHasNoErrors();
        $this->get(route('configuracoes.edit'))->assertOk()->assertSee('Decreto 1/20')->assertSee('Nível 5');

        foreach ($documentos as $documento) {
            $html = view("documentos-escolares.{$documento}", $this->dados())->render();
            $this->assertStringContainsString('Plano de estudos aprovado por: Decreto 1/20. Quadro Nacional de Qualificações: Nível 2.', $html);
        }

        // O curso prevalece; o que ele não tem vem do nível de ensino.
        $this->turma->update(['curso_id' => $curso->id]);
        $this->assertSame(['decreto' => 'Decreto 1/20', 'qnq' => 'Nível 5'], $this->dados()['plano']);
        $this->assertSame('Nível 5', CamposDocumento::daMatricula('certificado', $this->dados())['texto']['nivel_qnq']);

        // Um pedido sem esta secção não apaga nada; um campo esvaziado apaga.
        $this->put(route('configuracoes.update'), ['nome_escola' => 'Escola'])->assertSessionHasNoErrors();
        $this->assertSame('Nível 2', $nivel->fresh()->nivel_qnq);
        $this->put(route('configuracoes.update'), ['nome_escola' => 'Escola', 'planos' => ['niveis' => [$nivel->id => ['decreto_plano_estudos' => '', 'nivel_qnq' => '']]]]);
        $this->assertNull($nivel->fresh()->nivel_qnq);
    }
}
