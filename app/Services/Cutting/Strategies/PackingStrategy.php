<?php

namespace App\Services\Cutting\Strategies;

use App\Services\Cutting\Bar;
use App\Services\Cutting\CuttingSettings;
use App\Services\Cutting\Piece;

/** A heuristic that assigns pieces of ONE profile to bars. */
interface PackingStrategy
{
    /** Machine-readable name returned by the API, e.g. "first_fit_decreasing". */
    public function name(): string;

    /**
     * @param  list<Piece>  $pieces
     * @param  list<int>  $offcutLengths  offcuts in stock for this profile
     * @return list<Bar> only the bars (and offcuts) that received at least one cut
     */
    public function pack(array $pieces, array $offcutLengths, CuttingSettings $settings): array;
}
