<?php

namespace Tests\Unit;

use App\Services\CalculadoraNotas;
use PHPUnit\Framework\TestCase;

class CalculadoraNotasTest extends TestCase
{
    public function test_calculates_the_period_average_from_all_three_components(): void
    {
        $calculadora = new CalculadoraNotas;

        $this->assertSame(12.0, $calculadora->mediaPeriodo(10.0, 12.0, 14.0));
        $this->assertSame(11.0, $calculadora->mediaPeriodo(10.0, 11.0, 11.0));
    }

    public function test_does_not_calculate_an_average_until_all_components_are_entered(): void
    {
        $calculadora = new CalculadoraNotas;

        $this->assertNull($calculadora->mediaPeriodo(10.0, 12.0, null));
    }

    public function test_uses_ten_as_the_approval_threshold(): void
    {
        $calculadora = new CalculadoraNotas;

        $this->assertSame('aprovado', $calculadora->situacao(10.0));
        $this->assertSame('reprovado', $calculadora->situacao(9.99));
        $this->assertSame('aprovado', $calculadora->situacao(5.0, 5));
        $this->assertNull($calculadora->situacao(null));
    }

    public function test_selects_assessment_scale_and_mode_by_school_level_and_class(): void
    {
        $calculadora = new CalculadoraNotas;

        $this->assertTrue($calculadora->criterios('Ensino Primário', 4)['qualitativo']);
        $this->assertSame(10, $calculadora->criterios('Ensino Primário', 5)['maximo']);
        $this->assertSame(5, $calculadora->criterios('Ensino Primário', 5)['aprovacao']);
        $this->assertFalse($calculadora->criterios('Ensino Primário', 5)['qualitativo']);
        $this->assertSame(1, $calculadora->criterios('Ensino Primário', 5)['minimo']);
        $this->assertSame(20, $calculadora->criterios('I Ciclo', 7)['maximo']);
        $this->assertSame(10, $calculadora->criterios('II Ciclo', 10)['aprovacao']);
    }

    public function test_maps_numeric_results_to_qualitative_classifications(): void
    {
        $calculadora = new CalculadoraNotas;

        $this->assertSame('excelente', $calculadora->classificacao(9.0, true));
        $this->assertSame('bom', $calculadora->classificacao(7.0, true));
        $this->assertSame('suficiente', $calculadora->classificacao(5.0, true));
        $this->assertSame('excelente', $calculadora->classificacao(17.0, false));
        $this->assertSame('bom', $calculadora->classificacao(14.0, false));
        $this->assertSame('suficiente', $calculadora->classificacao(10.0, false));
        $this->assertSame('insuficiente', $calculadora->classificacao(6.0, false));
        $this->assertSame('insuficiente', $calculadora->classificacao(9.0, false));
        $this->assertSame('mau', $calculadora->classificacao(5.0, false));
        $this->assertSame('Mau', CalculadoraNotas::nomeClassificacao('mau'));
    }
}
