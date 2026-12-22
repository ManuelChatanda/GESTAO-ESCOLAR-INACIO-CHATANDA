<?php

namespace Tests\Unit;

use App\Services\CalculadoraResultadoAnual;
use App\Services\VerificadorFaltas;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RegrasRegulamentoTest extends TestCase
{
    #[DataProvider('casosDeRecurso')]
    public function test_admissao_a_exame_de_recurso(int $ordem, array $disciplinas, string $esperado): void
    {
        $r = $this->calcular($ordem, $disciplinas, ['recurso' => true]);

        $this->assertSame($esperado, $r['resultado'], $r['motivo']);
    }

    public static function casosDeRecurso(): array
    {
        return [
            '6.ª: duas negativas de 3 e 4' => [6, [['HIS', 3], ['LP', 4]], 'pendente'],
            '6.ª: LP e Matemática juntas' => [6, [['LP', 4], ['MAT', 4]], 'repete'],
            '6.ª: abaixo de 3' => [6, [['HIS', 2]], 'repete'],
            '6.ª: três negativas' => [6, [['HIS', 4], ['GEO', 4], ['LP', 4]], 'repete'],
            '9.ª: três negativas de 6 a 9' => [9, [['HIS', 6], ['GEO', 9], ['LP', 8]], 'pendente'],
            '9.ª: abaixo de 6' => [9, [['HIS', 5]], 'repete'],
            '9.ª: LP e Matemática juntas' => [9, [['LP', 9], ['MAT', 9]], 'repete'],
            '12.ª: LP e Matemática sem específica' => [12, [['LP', 9], ['MAT', 9]], 'pendente'],
            '12.ª: LP, Matemática e específica' => [12, [['LP', 9], ['MAT', 9], ['ESP1', 9]], 'repete'],
            '12.ª: LP e duas específicas' => [12, [['LP', 9], ['ESP1', 9], ['ESP2', 9]], 'repete'],
            '7.ª não tem recurso' => [7, [['HIS', 9]], 'repete'],
        ];
    }

    public function test_nota_de_recurso_substitui_a_anterior(): void
    {
        $regras = ['recurso' => true];

        $this->assertSame('transita', $this->calcular(9, [['HIS', 8, 10]], $regras)['resultado']);
        $this->assertSame('repete', $this->calcular(9, [['HIS', 8, 9]], $regras)['resultado']);
        $this->assertSame('pendente', $this->calcular(9, [['HIS', 8, 12], ['GEO', 7]], $regras)['resultado']);
        $this->assertSame('conclui', $this->calcular(12, [['HIS', 8, 11]], $regras)['resultado']);
    }

    #[DataProvider('casosCondicionais')]
    public function test_transicao_condicional(int $ordem, array $disciplinas, string $esperado): void
    {
        $r = $this->calcular($ordem, $disciplinas, ['condicional' => true]);

        $this->assertSame($esperado, $r['resultado'], $r['motivo']);
        $this->assertSame(
            $esperado === 'transita',
            str_starts_with($r['motivo'], CalculadoraResultadoAnual::TRANSICAO_CONDICIONAL)
        );
    }

    public static function casosCondicionais(): array
    {
        return [
            '7.ª: duas de 7 a 9' => [7, [['HIS', 7], ['MAT', 9]], 'transita'],
            '8.ª: LP e Matemática' => [8, [['LP', 9], ['MAT', 9]], 'repete'],
            '8.ª: três negativas' => [8, [['HIS', 9], ['GEO', 9], ['LP', 9]], 'repete'],
            '7.ª: abaixo de 7' => [7, [['HIS', 6]], 'repete'],
            '10.ª: três de 7 a 9' => [10, [['HIS', 9], ['LP', 9], ['ESP1', 7]], 'transita'],
            '11.ª: LP e duas específicas' => [11, [['LP', 9], ['ESP1', 9], ['ESP2', 9]], 'repete'],
            '9.ª não é classe de transição' => [9, [['HIS', 9]], 'repete'],
        ];
    }

    public function test_sem_regras_activas_uma_negativa_reprova(): void
    {
        $this->assertSame('repete', $this->calcular(9, [['HIS', 9]], [])['resultado']);
        $this->assertSame('repete', $this->calcular(7, [['HIS', 9]], [])['resultado']);
    }

    public function test_faltas_reprovam_mesmo_com_positivas(): void
    {
        $r = $this->calcular(9, [], ['recurso' => true, 'motivo_faltas' => 'Reprovado por faltas.']);

        $this->assertSame('repete', $r['resultado']);
    }

    public function test_limite_de_faltas_por_tempos_semanais(): void
    {
        $this->assertNull(VerificadorFaltas::limitePorTrimestre(0));
        $this->assertSame([3, 4, 5, 5], array_map([VerificadorFaltas::class, 'limitePorTrimestre'], [1, 2, 3, 6]));
    }

    private function calcular(int $ordem, array $negativas, array $regras): array
    {
        $dados = [['id' => 99, 'nome' => 'Outra', 'tem_exame' => false, 'trimestres' => array_fill(0, 3, ['media' => $ordem <= 6 ? 8 : 14])]];
        foreach ($negativas as $i => $n) {
            $dados[] = [
                'id' => $i + 1, 'nome' => $n[0], 'tem_exame' => false, 'recurso' => $n[2] ?? null,
                'portugues' => $n[0] === 'LP', 'matematica' => $n[0] === 'MAT', 'especifica' => str_starts_with($n[0], 'ESP'),
                'trimestres' => array_fill(0, 3, ['media' => $n[1]]),
            ];
        }

        return (new CalculadoraResultadoAnual)->calcular($dados, false, $ordem, $ordem <= 6 ? 5 : 10, $regras);
    }
}
