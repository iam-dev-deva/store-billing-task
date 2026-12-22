<?php

namespace Tests\Unit;

use App\Services\ChangeCalculator;
use PHPUnit\Framework\TestCase;

class ChangeCalculatorTest extends TestCase
{
    public function test_breaks_down_change_like_the_wireframe(): void
    {
        $r = (new ChangeCalculator)->breakdown(2280);   // ₹22.80

        $this->assertSame([20 => 1, 2 => 1], $r['breakdown']);
        $this->assertSame(80, $r['remainder_paise']);
    }

    public function test_zero_change(): void
    {
        $this->assertSame([], (new ChangeCalculator)->breakdown(0)['breakdown']);
    }
}
