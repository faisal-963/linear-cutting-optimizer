<?php

namespace App\Services\Cutting\Strategies;

use App\Services\Cutting\Bar;
use App\Services\Cutting\Piece;

/** Put each piece on the FIRST open bar it fits on. Simple, fast and predictable for operators. */
final class FirstFitDecreasing extends DecreasingFitStrategy
{
    public function name(): string
    {
        return 'first_fit_decreasing';
    }

    protected function chooseBar(array $bars, Piece $piece): ?Bar
    {
        foreach ($bars as $bar) {
            if ($bar->fits($piece)) {
                return $bar;
            }
        }

        return null;
    }
}
