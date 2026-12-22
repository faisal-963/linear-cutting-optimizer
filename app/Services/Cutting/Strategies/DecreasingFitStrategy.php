<?php

namespace App\Services\Cutting\Strategies;

use App\Services\Cutting\Bar;
use App\Services\Cutting\CuttingSettings;
use App\Services\Cutting\Piece;

/**
 * Shared loop of the "...Fit Decreasing" family:
 *
 *  1. Sort pieces longest first (long pieces are the hardest to place, so place them while bars are empty).
 *  2. Start with the offcuts in stock as already-open bars, so they are used before any new bar.
 *  3. For each piece, ask the concrete strategy which open bar to use; open a new bar only if none fits.
 *
 * Subclasses only decide *which* bar to pick.
 */
abstract class DecreasingFitStrategy implements PackingStrategy
{
    /**
     * @param  list<Bar>  $bars  open bars, in the order they were opened
     */
    abstract protected function chooseBar(array $bars, Piece $piece): ?Bar;

    public function pack(array $pieces, array $offcutLengths, CuttingSettings $settings): array
    {
        // Smallest offcuts first: First Fit then puts a piece in the shortest offcut that can hold it,
        // keeping long offcuts available for long pieces.
        sort($offcutLengths);
        $bars = array_map(fn (int $length) => Bar::fromOffcut($length, $settings), $offcutLengths);

        foreach ($this->sortLongestFirst($pieces) as $piece) {
            $bar = $this->chooseBar($bars, $piece);

            if ($bar === null) {
                $bar = Bar::newBar($settings);
                $bars[] = $bar;
            }

            $bar->add($piece);
        }

        // Offcuts that received no cuts stay in stock; they are not part of the plan.
        return array_values(array_filter($bars, fn (Bar $bar) => ! $bar->isEmpty()));
    }

    /**
     * @param  list<Piece>  $pieces
     * @return list<Piece>
     */
    private function sortLongestFirst(array $pieces): array
    {
        // usort is stable, so equal lengths keep their cut-list order: same input, same plan.
        usort($pieces, fn (Piece $a, Piece $b) => $b->length <=> $a->length);

        return $pieces;
    }
}
