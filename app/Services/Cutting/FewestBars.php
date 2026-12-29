<?php

namespace App\Services\Cutting;

/**
 * The number of new bars that NO plan can go below, whatever the method.
 *
 * A plan that needs exactly this many is proven to be the best possible one, without trying every plan.
 * Two simple arguments are used, and the stronger one counts:
 *
 *  1. Length: all pieces with their kerfs have to fit into the bars, even if they could be melted together.
 *  2. Count: a bar holds only so many pieces of a certain length or longer. If three of them fit on a bar,
 *     ten of them need four bars, however well the rest is planned.
 *
 * In both, a piece takes its length plus one kerf. The last piece may do without it, so a bar gets one kerf extra.
 */
final class FewestBars
{
    /**
     * @param  list<Piece>  $pieces
     * @param  list<int>  $offcutLengths
     */
    public static function for(array $pieces, array $offcutLengths, CuttingSettings $settings): int
    {
        $kerf = $settings->kerf;
        $bar = $settings->usableLength() + $kerf;
        $offcuts = array_map(fn (int $length) => $length + $kerf, $offcutLengths);
        $needed = array_map(fn (Piece $piece) => $piece->length + $kerf, $pieces);

        $fewest = max(0, self::barsFor(array_sum($needed) - array_sum($offcuts), $bar));

        rsort($needed);
        foreach ($needed as $i => $shortest) {
            // The first $i + 1 pieces are all at least as long as this one.
            $onOffcuts = array_sum(array_map(fn (int $offcut) => intdiv($offcut, $shortest), $offcuts));
            $fewest = max($fewest, self::barsFor($i + 1 - $onOffcuts, intdiv($bar, $shortest)));
        }

        return $fewest;
    }

    private static function barsFor(int $amount, int $perBar): int
    {
        return (int) ceil($amount / $perBar);
    }
}
