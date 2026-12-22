<?php

namespace Tests\Unit;

use App\Services\OrderService;
use PHPUnit\Framework\TestCase;

class OrderServiceTaxTest extends TestCase
{
    public function test_tax_rounds_half_up_in_integer_maths(): void
    {
        $s = new OrderService;
        $this->assertSame(8, $s->tax(100, '8.00'));
        $this->assertSame(0, $s->tax(1000, '0.00'));
        $this->assertSame(1, $s->tax(10, '5.00'));    // 0.5 paise rounds up
        $this->assertSame(90, $s->tax(500, '18.00'));
    }
}
