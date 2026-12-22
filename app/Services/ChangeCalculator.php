<?php

namespace App\Services;

class ChangeCalculator
{
    /** Indian denominations in rupees, largest first. */
    private const DENOMINATIONS = [500, 200, 100, 50, 20, 10, 5, 2, 1];

    /**
     * Greedy breakdown of a change amount given in paise.
     * Sub-rupee remainder is returned separately (no coins smaller than Re 1).
     *
     * @return array{breakdown: array<int,int>, remainder_paise: int}
     */
    public function breakdown(int $changePaise): array
    {
        $rupees = intdiv($changePaise, 100);
        $breakdown = [];

        foreach (self::DENOMINATIONS as $denomination) {
            $count = intdiv($rupees, $denomination);
            if ($count > 0) {
                $breakdown[$denomination] = $count;
                $rupees -= $count * $denomination;
            }
        }

        return ['breakdown' => $breakdown, 'remainder_paise' => $changePaise % 100];
    }
}
