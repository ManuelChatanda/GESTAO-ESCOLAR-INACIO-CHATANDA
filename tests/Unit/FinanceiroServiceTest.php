<?php

namespace Tests\Unit;

use App\Services\FinanceiroService;
use PHPUnit\Framework\TestCase;

class FinanceiroServiceTest extends TestCase
{
    public function test_converts_amounts_to_integer_cents_and_back(): void
    {
        $financeiro = new FinanceiroService;

        $this->assertSame(123456, $financeiro->centimos('1234.56'));
        $this->assertSame('1234.56', $financeiro->valor(123456));
    }

    public function test_calculates_partial_and_zero_balances_without_negative_values(): void
    {
        $financeiro = new FinanceiroService;

        $this->assertSame(75000, $financeiro->saldoCentimos('1000.00', '250.00'));
        $this->assertSame(0, $financeiro->saldoCentimos('1000.00', '1000.01'));
    }
}
