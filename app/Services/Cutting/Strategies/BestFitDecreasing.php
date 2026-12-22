<?php

namespace App\Services\Cutting\Strategies;

use App\Services\Cutting\Bar;
use App\Services\Cutting\Piece;

/**
 * Put each piece on the open bar where it leaves the LEAST length behind.
 * Bars are filled more tightly, which tends to leave fewer, longer leftovers.
 */
final class BestFitDecreasing extends DecreasingFitStrategy
{
    public function name(): string
    {
        return 'best_fit_decreasing';
    }

    protected function chooseBar(array $bars, Piece $piece): ?Bar
    {
        $best = null;
        $bestLeft = PHP_INT_MAX;

        foreach ($bars as $bar) {
            if (! $bar->fits($piece)) {
                continue;
            }

            $left = $bar->remainingAfter($piece);

            // Strictly smaller: on a tie the earlier bar wins, which keeps the result deterministic.
            if ($left < $bestLeft) {
                $best = $bar;
                $bestLeft = $left;
            }
        }

        return $best;
    }
}
