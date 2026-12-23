<?php

namespace Tests\Unit;

use App\Services\CalculadoraResultadoAnual;
use PHPUnit\Framework\TestCase;

class CalculadoraResultadoAnualTest extends TestCase
{
    public function test_calculates_transition_when_primary_class_scores_meet_the_minimum(): void
    {
        $resultado = (new CalculadoraResultadoAnual)->calcular([
            $this->disciplina('Língua Portuguesa', [6, 5, 7]),
            $this->disciplina('Matemática', [5, 5, 6]),
        ], false, 5);

        $this->assertSame('transita', $resultado['resultado']);
    }

    public function test_calculates_repetition_when_a_primary_discipline_is_below_five(): void
    {
        $resultado = (new CalculadoraResultadoAnual)->calcular([
            $this->disciplina('Matemática', [4, 4, 5]),
        ], false, 5);

        $this->assertSame('repete', $resultado['resultado']);
    }

    public function test_keeps_missing_marks_pending(): void
    {
        $resultado = (new CalculadoraResultadoAnual)->calcular([
            $this->disciplina('Matemática', [10, null, 12]),
        ], false, 7);

        $this->assertSame('pendente', $resultado['resultado']);
    }

    public function test_i_cycle_student_repeats_when_any_discipline_is_below_positive(): void
    {
        $resultado = (new CalculadoraResultadoAnual)->calcular([
            $this->disciplina('Língua Portuguesa', [8, 8, 8]),
            $this->disciplina('Matemática', [10, 10, 10]),
            $this->disciplina('História', [9, 9, 9]),
        ], false, 7);

        $this->assertSame('repete', $resultado['resultado']);
        $this->assertStringContainsString('Língua Portuguesa', $resultado['motivo']);
    }

    public function test_flags_i_cycle_portuguese_and_mathematics_exception(): void
    {
        $resultado = (new CalculadoraResultadoAnual)->calcular([
            $this->disciplina('Língua Portuguesa', [8, 8, 8]),
            $this->disciplina('Matemática', [9, 9, 9]),
        ], false, 8);

        $this->assertSame('repete', $resultado['resultado']);
    }

    public function test_ii_cycle_student_repeats_when_any_discipline_is_below_positive(): void
    {
        $resultado = (new CalculadoraResultadoAnual)->calcular([
            $this->disciplina('Disciplina específica', [8, 8, 8]),
        ], false, 10);

        $this->assertSame('repete', $resultado['resultado']);
        $this->assertStringContainsString('Disciplina específica', $resultado['motivo']);
    }

    public function test_uses_the_quarterly_average_when_the_discipline_has_no_national_exam(): void
    {
        $resultado = (new CalculadoraResultadoAnual)->calcular([
            [...$this->disciplina('História', [10, 10, 10]), 'tem_exame' => false],
        ], false, 9);

        $this->assertSame('transita', $resultado['resultado']);
    }

    public function test_marks_ninth_and_twelfth_classes_pending_without_national_exam_data(): void
    {
        $calculadora = new CalculadoraResultadoAnual;
        $dados = [$this->disciplina('Língua Portuguesa', [10, 10, 10])];

        $nonaClasse = $calculadora->completarResultado(
            $calculadora->calcular($dados, false, 9),
            9,
            9,
            '9.ª Classe',
            null
        );
        $decimaSegundaClasse = $calculadora->completarResultado(
            $calculadora->calcular($dados, false, 12),
            12,
            12,
            '12.ª Classe',
            null
        );

        $this->assertSame('pendente', $nonaClasse['resultado']);
        $this->assertSame('pendente', $decimaSegundaClasse['resultado']);
        $this->assertStringContainsString('Exame Nacional', $nonaClasse['motivo']);
    }

    public function test_explains_the_order_needed_when_the_next_class_is_not_configured(): void
    {
        $resultado = (new CalculadoraResultadoAnual)->completarResultado(
            ['resultado' => 'transita', 'motivo' => 'Todas as disciplinas atingem o mínimo.'],
            7,
            7,
            '7.ª Classe',
            null
        );

        $this->assertSame('pendente', $resultado['resultado']);
        $this->assertStringContainsString('ordem 8', $resultado['motivo']);
    }

    public function test_calculates_qualitative_transition_when_all_quarters_are_sufficient(): void
    {
        $resultado = (new CalculadoraResultadoAnual)->calcular([
            [
                'nome' => 'Língua Portuguesa',
                'trimestres' => [
                    ['classificacao' => 'suficiente'],
                    ['classificacao' => 'bom'],
                    ['classificacao' => 'excelente'],
                ],
            ],
        ], true, 4);

        $this->assertSame('transita', $resultado['resultado']);
    }

    public function test_keeps_unknown_qualitative_scale_values_pending(): void
    {
        $resultado = (new CalculadoraResultadoAnual)->calcular([
            [
                'nome' => 'Língua Portuguesa',
                'trimestres' => [
                    ['classificacao' => 'mau'],
                    ['classificacao' => 'bom'],
                    ['classificacao' => 'bom'],
                ],
            ],
        ], true, 4);

        $this->assertSame('pendente', $resultado['resultado']);
    }

    private function disciplina(string $nome, array $medias): array
    {
        return [
            'nome' => $nome,
            'trimestres' => array_map(
                fn ($media) => ['media' => $media],
                $medias
            ),
        ];
    }
}
