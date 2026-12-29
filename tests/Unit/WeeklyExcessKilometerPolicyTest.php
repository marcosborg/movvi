<?php

namespace Tests\Unit;

use App\Services\WeeklyExcessKilometerPolicy;
use PHPUnit\Framework\TestCase;

class WeeklyExcessKilometerPolicyTest extends TestCase
{
    public function test_eduardo_only_changes_after_paid_week(): void
    {
        $policy = new WeeklyExcessKilometerPolicy;
        $this->assertSame(38.2, $policy->calculate(1, '2026-12-21', 0, 2382, 'Eduardo Gomes Gomes', 329)['charge']);
        $this->assertSame(9.1, $policy->calculate(1, '2026-12-28', 0, 2382, 'Eduardo Gomes Gomes', 329)['charge']);
        $this->assertSame(0.0, $policy->calculate(1, '2026-12-28', 0, 2200, 'Eduardo Gomes Gomes', 329)['charge']);
        $this->assertSame(38.2, $policy->calculate(1, '2026-12-28', 0, 2382, 'Eduardo Gomes Gomes', 330)['charge']);
    }

    public function test_it_charges_only_excess_kilometers_for_cession_contracts_from_week_38(): void
    {
        $policy = new WeeklyExcessKilometerPolicy;

        $result = $policy->calculate(1, '2026-09-14', 0, 2150, 'Motorista normal');
        $this->assertTrue($result['eligible']);
        $this->assertSame(150.0, $result['kilometers']);
        $this->assertSame(15.0, $result['charge']);

        $exception = $policy->calculate(1, '2026-09-14', 0, 2300, 'Celso Cristiano');
        $this->assertSame(100.0, $exception['kilometers']);
        $this->assertSame(5.0, $exception['charge']);

        $fullNameRateException = $policy->calculate(1, '2026-09-14', 0, 2150, 'João Luiz Souza Sales da Silva');
        $this->assertSame(150.0, $fullNameRateException['kilometers']);
        $this->assertSame(7.5, $fullNameRateException['charge']);

        $fullNameLimitAndRateException = $policy->calculate(1, '2026-09-14', 0, 2300, 'Luiz Carlos Chaves Junior');
        $this->assertSame(100.0, $fullNameLimitAndRateException['kilometers']);
        $this->assertSame(5.0, $fullNameLimitAndRateException['charge']);

        $carlosException = $policy->calculate(1, '2026-09-14', 0, 2300, 'Carlos Eduardo Consenza');
        $this->assertSame(100.0, $carlosException['kilometers']);
        $this->assertSame(5.0, $carlosException['charge']);

        $reorderedNameException = $policy->calculate(1, '2026-09-14', 0, 2150, 'Marcelo Verde Capeleiro de Almeida');
        $this->assertSame(150.0, $reorderedNameException['kilometers']);
        $this->assertSame(7.5, $reorderedNameException['charge']);

        $nonContiguousNameException = $policy->calculate(1, '2026-09-14', 0, 2150, 'Antonio Jose Bessa Telinhos');
        $this->assertSame(150.0, $nonContiguousNameException['kilometers']);
        $this->assertSame(7.5, $nonContiguousNameException['charge']);

        $this->assertSame(0.0, $policy->calculate(1, '2026-09-07', 0, 2300)['charge']);
        $this->assertSame(0.0, $policy->calculate(1, '2026-09-14', 50, 2300)['charge']);
        $this->assertSame(0.0, $policy->calculate(2, '2026-09-14', 0, 2300)['charge']);
    }
}
