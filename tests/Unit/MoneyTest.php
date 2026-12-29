<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_large_monetary_values_keep_exact_precision_without_float_loss(): void
    {
        $a = '999999999999999.99';
        $b = '0.01';
        $sum = Money::add($a, $b);

        $this->assertSame('1000000000000000.00', $sum);
        $this->assertSame('999999999999999.99', Money::sub($sum, $b));
    }

    public function test_percentage_handles_zero_divisor_safely(): void
    {
        $this->assertSame(0.0, Money::percentage('100000.00', '0.00'));
        $this->assertSame(0.0, Money::percentage('100000.00', null));
        $this->assertSame(66.12, Money::percentage('1620000000000.00', '2450000000000.00'));
    }

    public function test_format_idr_outputs_standard_indonesian_rupiah(): void
    {
        $this->assertSame('Rp 2.450.000.000.000,00', Money::formatIdr('2450000000000.00'));
        $this->assertSame('-Rp 1.250,50', Money::formatIdr('-1250.50'));
    }
}
