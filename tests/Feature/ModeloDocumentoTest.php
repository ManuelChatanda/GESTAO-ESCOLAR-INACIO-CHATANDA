<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\AnoLectivo;
use App\Models\Auditoria;
use App\Models\Classe;
use App\Models\Disciplina;
use App\Models\Matricula;
use App\Models\Mensalidade;
use App\Models\ModeloDocumento;
use App\Models\Nota;
use App\Models\Turma;
use App\Models\User;
use App\Models\ValorTaxaPorClasse;
use App\Services\Modelos\CamposDocumento;
use App\Services\Modelos\ConversorWord;
use App\Services\Modelos\DefinicaoModelo;
use App\Services\Modelos\GeradorPdfModelo;
use App\Services\Modelos\LimpadorHtml;
use App\Services\Modelos\ModelosIniciais;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use ZipArchive;

class ModeloDocumentoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $secretaria;

    private Matricula $matricula;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');

        $this->admin = User::factory()->create(['perfil' => 'admin']);
        $this->secretaria = User::factory()->create(['perfil' => 'secretaria']);
        $ano = AnoLectivo::create(['designacao' => '2026/2027', 'data_inicio' => '2026-09-01', 'data_fim' => '2027-07-31', 'ativo' => true]);
        $classe = Classe::create(['nome' => '9.ª Classe', 'ordem' => 9]);
        $turma = Turma::create(['nome' => '9.ª A', 'classe_id' => $classe->id, 'ano_lectivo_id' => $ano->id]);
        $aluno = Aluno::create([
            'numero_matricula' => '2026-0001', 'nome_completo' => 'Maria <b>Conceição</b> dos Santos', 'data_nascimento' => '2010-05-10',
            'sexo' => 'F', 'numero_bi' => 'BI-1', 'estado' => 'ativo',
        ]);
        $this->matricula = Matricula::create([
            'aluno_id' => $aluno->id, 'turma_id' => $turma->id, 'ano_lectivo_id' => $ano->id, 'data_matricula' => '2026-09-01', 'estado' => 'ativa',
        ]);
        foreach (['Matemática' => 14, 'Física' => 11] as $nome => $media) {
            $disciplina = Disciplina::create(['nome' => $nome, 'classe_id' => $classe->id]);
            Nota::create([
                'matricula_id' => $this->matricula->id, 'disciplina_id' => $disciplina->id, 'ano_lectivo_id' => $ano->id,
                'periodo' => '1_trimestre', 'media_final' => $media, 'lancado_por' => $this->admin->id,
            ]);
        }
    }

    private function criar(array $dados): ModeloDocumento
    {
        $this->actingAs($this->admin)
            ->post(route('modelos-documentos.store'), $dados + ['nome' => 'Modelo', 'largura_mm' => 210, 'altura_mm' => 297])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        return ModeloDocumento::latest('id')->first();
    }

    private function word(string $tipo = 'declaracao_frequencia'): UploadedFile
    {
        return new UploadedFile(ModelosIniciais::exemploWord($tipo), 'modelo.docx', null, null, true);
    }

    /** Um .docx mínimo com o corpo indicado. */
    private function docx(string $corpo): string
    {
        $ficheiro = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new ZipArchive;
        $zip->open($ficheiro, ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            .$corpo.'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1440" w:right="1134" w:bottom="1440" w:left="1134"/></w:sectPr></w:body></w:document>');
        $zip->close();

        return $ficheiro;
    }

    /** O texto de um PDF do dompdf, sem depender de programas externos. */
    private function textoPdf(string $pdf): string
    {
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $partes);
        $texto = '';
        foreach ($partes[1] as $parte) {
            $aberto = @gzuncompress($parte);
            if ($aberto !== false && preg_match_all('/\[?\((.*?)(?<!\\\\)\)\]?\s*T[jJ]/s', $aberto, $m)) {
                $texto .= implode('', array_map('stripslashes', $m[1])).' ';
            }
        }

        return mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
    }

    public function test_only_admin_manages_models(): void
    {
        $modelo = $this->criar(['tipo' => 'cartao', 'origem' => 'imagem', 'largura_mm' => 85.6, 'altura_mm' => 54]);

        foreach (['secretaria', 'direcao', 'professor'] as $perfil) {
            $user = User::factory()->create(['perfil' => $perfil]);
            $this->actingAs($user)->get(route('modelos-documentos.index'))->assertForbidden();
            $this->actingAs($user)->get(route('modelos-documentos.edit', $modelo))->assertForbidden();
            $this->actingAs($user)->delete(route('modelos-documentos.destroy', $modelo))->assertForbidden();
        }
        $this->actingAs($this->admin)->get(route('modelos-documentos.index'))->assertOk()->assertSee('Cartão de estudante');
        $this->actingAs($this->admin)->get(route('modelos-documentos.create'))->assertOk()->assertSee('${nome_aluno}', false);
        $this->actingAs($this->admin)->get(route('modelos-documentos.edit', $modelo))->assertOk();
    }

    public function test_card_from_a_photo_is_edited_activated_and_issued(): void
    {
        $modelo = $this->criar([
            'tipo' => 'cartao', 'origem' => 'imagem', 'largura_mm' => 85.6, 'altura_mm' => 54,
            'frente' => UploadedFile::fake()->image('cartao.jpg', 1011, 638),
        ]);
        $fundo = $modelo->definicao['fundo']['frente'];
        Storage::disk('local')->assertExists($modelo->pasta().'/'.$fundo);
        $this->get(route('modelos-documentos.imagens.show', [$modelo, $fundo]))->assertOk();

        $definicao = $modelo->definicao;
        $definicao['verso'] = true;
        $definicao['elementos']['verso'] = [['tipo' => 'texto', 'texto' => 'Válido até ${fim_ano_lectivo}', 'x' => 5, 'y' => 5, 'w' => 60, 'h' => 6]];
        $this->putJson(route('modelos-documentos.update', $modelo), [
            'nome' => 'Cartão novo', 'largura_mm' => 85.6, 'altura_mm' => 54, 'definicao' => json_encode($definicao),
        ])->assertOk()->assertJson(['avisos' => []]);
        $this->patch(route('modelos-documentos.estado', $modelo), ['activo' => 1])->assertSessionHasNoErrors();

        $pdf = $this->actingAs($this->secretaria)
            ->get(route('documentos-escolares.cartao', $this->matricula))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
        $this->assertSame(2, preg_match_all('/\/Type \/Page\b/', $pdf), 'O cartão tem frente e verso.');
        $this->assertStringContainsString('/MediaBox [0.000 0.000 242.646 153.071]', $pdf);
        $texto = $this->textoPdf($pdf);
        $this->assertStringContainsString('Conceição', $texto);
        $this->assertStringContainsString('31/07/2027', $texto);
        $this->assertStringNotContainsString('${', $texto);
    }

    public function test_word_template_is_imported_and_only_pdf_leaves_the_system(): void
    {
        $modelo = $this->criar(['tipo' => 'declaracao_frequencia', 'origem' => 'word', 'word' => $this->word()]);
        $this->assertSame('texto', $modelo->formato);
        $this->assertStringContainsString('${nome_aluno}', $modelo->definicao['html']);
        $this->assertSame([], DefinicaoModelo::marcasDesconhecidas($modelo));
        $this->assertSame([], array_filter(Storage::disk('local')->allFiles(), fn ($f) => str_ends_with($f, '.docx')), 'O Word não fica guardado.');

        $modelo->activar();
        $resposta = $this->actingAs($this->secretaria)->get(route('documentos-escolares.declaracao-frequencia', $this->matricula));
        $resposta->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $texto = $this->textoPdf($resposta->getContent());
        $this->assertStringContainsString('matriculada', $texto);
        $this->assertStringContainsString('Maria <b>Conceição</b>', preg_replace('/\s+/', ' ', $texto), 'O nome aparece como texto, não como HTML.');
    }

    public function test_word_marks_split_in_pieces_and_other_spellings_are_understood(): void
    {
        $r = fn (string $t, string $pr = '') => "<w:r>{$pr}<w:t xml:space=\"preserve\">{$t}</w:t></w:r>";
        $ficheiro = $this->docx('<w:p>'.$r('Aluno ${no', '<w:rPr><w:b/></w:rPr>').$r('me').$r('} da «Classe» em {{ano lectivo}}, e «isto fica».').'</w:p>'
            .'<w:p><w:pPr><w:jc w:val="center"/></w:pPr>'.$r('${Inventado}').'</w:p>'
            .'<w:tbl><w:tblPr><w:tblBorders><w:top w:val="single" w:sz="8" w:color="FF0000"/></w:tblBorders></w:tblPr><w:tblGrid><w:gridCol w:w="3000"/><w:gridCol w:w="3000"/></w:tblGrid>'
            .'<w:tr><w:tc><w:tcPr><w:gridSpan w:val="2"/></w:tcPr><w:p>'.$r('Título').'</w:p></w:tc></w:tr>'
            .'<w:tr><w:tc><w:tcPr><w:vMerge w:val="restart"/></w:tcPr><w:p>'.$r('A').'</w:p></w:tc><w:tc><w:p>'.$r('1').'</w:p></w:tc></w:tr>'
            .'<w:tr><w:tc><w:tcPr><w:vMerge/></w:tcPr><w:p/></w:tc><w:tc><w:p>'.$r('2').'</w:p></w:tc></w:tr></w:tbl>');
        $saida = app(ConversorWord::class)->converter($ficheiro, 'outro', Storage::disk('local')->path('x'));

        $this->assertStringContainsString('${nome_aluno}', $saida['html']);
        $this->assertStringContainsString('${classe}', $saida['html']);
        $this->assertStringContainsString('${ano_lectivo}', $saida['html']);
        $this->assertStringContainsString('«isto fica»', $saida['html']);
        $this->assertStringContainsString('text-align: center', $saida['html']);
        $this->assertStringContainsString('colspan="2"', $saida['html']);
        $this->assertStringContainsString('rowspan="2"', $saida['html']);
        $this->assertStringContainsString('1pt solid #FF0000', $saida['html']);
        $this->assertEqualsWithDelta(210, $saida['largura'], 0.1);
        $this->assertEqualsWithDelta(20, $saida['margens']['esquerda'], 0.1);

        $modelo = new ModeloDocumento(['tipo' => 'outro', 'formato' => 'texto', 'definicao' => ['html' => $saida['html'], 'rodape' => '']]);
        $this->assertSame(['${Inventado}'], DefinicaoModelo::marcasDesconhecidas($modelo));
    }

    public function test_invalid_word_file_is_refused_and_leaves_no_model(): void
    {
        $this->actingAs($this->admin)->post(route('modelos-documentos.store'), [
            'nome' => 'X', 'tipo' => 'outro', 'origem' => 'word', 'word' => UploadedFile::fake()->createWithContent('falso.docx', 'não é word'),
        ])->assertSessionHasErrors('word');
        $this->assertSame(0, ModeloDocumento::count());

        $this->expectException(ValidationException::class);
        $zip = new ZipArchive;
        $zip->open($f = tempnam(sys_get_temp_dir(), 'x'), ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?><!DOCTYPE a [<!ENTITY e SYSTEM "file:///etc/passwd">]><a>&e;</a>');
        $zip->close();
        app(ConversorWord::class)->converter($f, 'outro', Storage::disk('local')->path('x'));
    }

    public function test_grades_table_and_repeated_row_show_every_subject(): void
    {
        foreach (['word' => ['word' => $this->word('declaracao_notas')], 'texto' => []] as $origem => $extra) {
            $modelo = $this->criar(['tipo' => 'declaracao_notas', 'origem' => $origem] + $extra);
            $modelo->activar();
            $texto = $this->textoPdf($this->get(route('documentos-escolares.declaracao-notas', $this->matricula))->assertOk()->getContent());
            foreach (['Matemática', '14', 'Física', '11'] as $esperado) {
                $this->assertStringContainsString($esperado, $texto, $origem);
            }
            $this->assertStringNotContainsString('${', $texto);
        }
        $this->assertSame(1, ModeloDocumento::where('activo', true)->count(), 'Só um modelo por tipo fica em uso.');
    }

    public function test_report_card_model_uses_the_chosen_term(): void
    {
        $this->criar(['tipo' => 'boletim', 'origem' => 'texto'])->activar();
        $texto = $this->textoPdf($this->get(route('documentos-escolares.boletim', ['matricula' => $this->matricula, 'periodo' => '1_trimestre']))->assertOk()->getContent());
        $this->assertStringContainsStringIgnoringCase('1.º Trimestre', $texto);
        $this->assertStringContainsString('14', $texto);
    }

    public function test_model_does_not_bypass_payment_and_a_failed_pdf_does_not_use_it(): void
    {
        ValorTaxaPorClasse::create([
            'classe_id' => $this->matricula->turma->classe_id, 'ano_lectivo_id' => $this->matricula->ano_lectivo_id,
            'tipo' => 'cartao_estudante', 'valor' => 1000,
        ]);
        $this->criar(['tipo' => 'cartao', 'origem' => 'imagem', 'largura_mm' => 85.6, 'altura_mm' => 54])->activar();
        $rota = route('documentos-escolares.cartao', $this->matricula);

        $this->actingAs($this->secretaria)->get($rota)->assertSessionHasErrors('documento');
        $cobranca = Mensalidade::where('tipo', 'cartao_estudante')->sole();
        $cobranca->update(['estado' => 'pago']);

        $this->mock(GeradorPdfModelo::class)->shouldReceive('gerar')->once()->andThrow(new \RuntimeException('falhou'));
        $this->get($rota)->assertServerError();
        $this->assertNull($cobranca->fresh()->documento_emitido_em);

        $this->app->forgetInstance(GeradorPdfModelo::class);
        $this->get($rota)->assertOk();
        $this->assertNotNull($cobranca->fresh()->documento_emitido_em);
    }

    public function test_model_without_student_name_cannot_be_used(): void
    {
        $modelo = $this->criar(['tipo' => 'outro', 'origem' => 'texto']);
        $dados = fn (string $html) => ['nome' => 'Termo', 'largura_mm' => 210, 'altura_mm' => 297, 'definicao' => json_encode(['html' => $html])];

        $this->putJson(route('modelos-documentos.update', $modelo), $dados('<p>Igual para todos</p>'))->assertOk();
        $this->patch(route('modelos-documentos.estado', $modelo), ['activo' => 1])->assertSessionHasErrors('modelo');
        $this->assertFalse($modelo->fresh()->activo);

        $this->putJson(route('modelos-documentos.update', $modelo), $dados('<p>${nome_aluno}</p>'))->assertOk();
        $this->patch(route('modelos-documentos.estado', $modelo), ['activo' => 1])->assertSessionHasNoErrors();
        $this->putJson(route('modelos-documentos.update', $modelo), $dados('<p>Sem nome</p>'))->assertStatus(422);
        $this->assertStringContainsString('nome_aluno', $modelo->fresh()->definicao['html']);
    }

    public function test_other_documents_appear_to_the_secretary_only_while_in_use(): void
    {
        $modelo = $this->criar(['tipo' => 'outro', 'origem' => 'texto', 'nome' => 'Termo de responsabilidade']);
        $rota = route('documentos-escolares.outro', [$this->matricula, $modelo]);

        $this->actingAs($this->secretaria)->get($rota)->assertNotFound();
        $modelo->activar();
        $this->get(route('documentos-escolares.index'))->assertSee('Termo de responsabilidade');
        $this->get($rota)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs(User::factory()->create(['perfil' => 'professor']))->get($rota)->assertForbidden();
    }

    public function test_duplicate_and_delete_keep_files_apart(): void
    {
        $modelo = $this->criar(['tipo' => 'certificado', 'origem' => 'imagem', 'frente' => UploadedFile::fake()->image('c.png', 800, 1131)]);
        $modelo->activar();
        $this->post(route('modelos-documentos.duplicar', $modelo))->assertRedirect();
        $copia = ModeloDocumento::latest('id')->first();
        $this->assertFalse($copia->activo);

        $this->delete(route('modelos-documentos.destroy', $modelo))->assertRedirect();
        $this->assertNull(ModeloDocumento::find($modelo->id));
        $this->assertSame([], Storage::disk('local')->files($modelo->pasta()));
        $this->assertNotNull($copia->caminhoImagem($copia->definicao['fundo']['frente']));
        $this->assertTrue(Auditoria::where('entidade', 'ModeloDocumento')->where('acao', 'removido')->exists());
    }

    public function test_preview_uses_unsaved_changes_and_real_student(): void
    {
        $modelo = $this->criar(['tipo' => 'outro', 'origem' => 'texto']);
        $dados = ['nome' => 'X', 'largura_mm' => 210, 'altura_mm' => 297, 'definicao' => json_encode(['html' => '<p>Por guardar: ${numero_matricula}</p>'])];

        $texto = $this->textoPdf($this->post(route('modelos-documentos.previa', $modelo), $dados + ['aluno' => '2026-0001'])->assertOk()->getContent());
        $this->assertStringContainsString('Por guardar: 2026-0001', preg_replace('/\s+/', ' ', $texto));
        $this->assertStringContainsString('PRÉ-VISUALIZAÇÃO', $texto);
        $this->assertStringNotContainsString('Por guardar', $modelo->fresh()->definicao['html']);
        $this->postJson(route('modelos-documentos.previa', $modelo), $dados + ['aluno' => 'ninguém'])->assertStatus(422);
    }

    public function test_html_from_outside_is_cleaned(): void
    {
        $limpo = LimpadorHtml::limpar('<p onclick="x()" style="color: red; background: url(http://x/a.png); position: fixed">Olá ção</p>'
            .'<script>alert(1)</script><img src="http://x/a.png"><img data-campo="logotipo" src="x" onerror="y()"><a href="javascript:x">ligação</a><!-- c -->');

        $this->assertSame('<p style="color: red">Olá ção</p><img data-campo="logotipo">ligação', $limpo);
    }

    public function test_image_paths_cannot_leave_the_model_folder(): void
    {
        $modelo = $this->criar(['tipo' => 'cartao', 'origem' => 'imagem', 'largura_mm' => 85.6, 'altura_mm' => 54]);
        $this->get(route('modelos-documentos.imagens.show', [$modelo, 'x.php']))->assertNotFound();
        $limpa = DefinicaoModelo::normalizar(['fundo' => ['frente' => '../../.env'], 'elementos' => ['frente' => [
            ['tipo' => 'imagem', 'ficheiro' => '../segredo.png'], ['tipo' => 'desconhecido'], ['tipo' => 'texto', 'texto' => 'a', 'cor' => 'red;x', 'x' => 9999],
        ]]], $modelo);
        $this->assertNull($limpa['fundo']['frente']);
        $this->assertCount(1, $limpa['elementos']['frente']);
        $this->assertSame('#000000', $limpa['elementos']['frente'][0]['cor']);
        $this->assertLessThan(85.6, $limpa['elementos']['frente'][0]['x']);
    }

    public function test_high_resolution_logo_is_accepted_and_used(): void
    {
        $this->actingAs($this->admin)->put(route('configuracoes.update'), [
            'nome_escola' => 'Escola Alta', 'logo' => UploadedFile::fake()->image('logo.png', 3000, 3000),
        ])->assertSessionHasNoErrors();
        $logo = CamposDocumento::logotipo(\App\Models\Configuracao::first());
        $this->assertNotNull($logo);
        $this->assertSame(2400, getimagesize($logo)[0]);
    }

    public function test_dates_are_written_in_portuguese(): void
    {
        $this->assertSame('5 de Março de 2026', CamposDocumento::extenso(now()->setDate(2026, 3, 5)));
    }
}
