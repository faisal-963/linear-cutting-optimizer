<?php

namespace App\Services\Cutting\Strategies;

use App\Services\Cutting\Bar;
use App\Services\Cutting\CuttingSettings;
use App\Services\Cutting\Piece;

/**
 * Finish one bar before starting the next: take the longest piece that is still waiting, then find
 * the combination of other pieces that fills the rest of the bar best.
 *
 * It looks at whole combinations, so it finds tight bars that placing piece by piece misses.
 * The longest piece always goes first, otherwise the short, easy pieces would be used up early.
 */
final class FullBarFirst implements PackingStrategy
{
    /** Only this many different lengths are combined on one bar, so a huge cut list stays fast. */
    private const LENGTHS_TO_COMBINE = 30;

    public function name(): string
    {
        return 'full_bar_first';
    }

    public function pack(array $pieces, array $offcutLengths, CuttingSettings $settings): array
    {
        $waiting = $this->groupByLength($pieces);
        $bars = [];

        sort($offcutLengths);
        foreach ($offcutLengths as $length) {
            $bar = Bar::fromOffcut($length, $settings);
            $this->cut($bar, $this->bestFill($length, $waiting, $settings->kerf), $waiting);
            $bars[] = $bar;
        }

        $fill = [];
        while ($waiting !== []) {
            // The same fill is repeated while there are pieces for it: faster here, and easier at the saw.
            if ($fill === [] || ! $this->isAvailable($fill, $waiting)) {
                $fill = $this->bestFill($settings->usableLength(), $waiting, $settings->kerf);
            }

            $bar = Bar::newBar($settings);
            $this->cut($bar, $fill, $waiting);
            $bars[] = $bar;
        }

        // Offcuts that received no cuts stay in stock; they are not part of the plan.
        return array_values(array_filter($bars, fn (Bar $bar) => ! $bar->isEmpty()));
    }

    /**
     * The lengths to cut from one bar, longest first.
     *
     * $fills holds one way to reach every possible total, and each length extends the totals found so far.
     * A piece takes its length plus one kerf. The last piece may do without its kerf, so the bar gets one extra.
     *
     * @param  array<int, list<Piece>>  $waiting
     * @return list<int>
     */
    private function bestFill(int $barLength, array $waiting, int $kerf): array
    {
        $fitting = array_filter($waiting, fn (int $length) => $length <= $barLength, ARRAY_FILTER_USE_KEY);

        if ($fitting === []) {
            return [];
        }

        $room = $barLength + $kerf;
        $longest = array_key_first($fitting);
        $fills = [$longest + $kerf => [$longest]];

        foreach (array_slice($fitting, 0, self::LENGTHS_TO_COMBINE, true) as $length => $pieces) {
            $available = count($pieces) - ($length === $longest ? 1 : 0);

            // Fullest first: whoever reaches a total first got there with the fewest pieces of this length,
            // so a later fill that arrives at the same total can stop.
            krsort($fills);
            foreach ($fills as $total => $lengths) {
                for ($i = 0; $i < $available; $i++) {
                    $total += $length + $kerf;
                    $lengths[] = $length;

                    if ($total > $room || isset($fills[$total])) {
                        break;
                    }

                    $fills[$total] = $lengths;
                }
            }

            if (isset($fills[$room])) {
                break; // the bar is full to the millimetre
            }
        }

        return $fills[max(array_keys($fills))];
    }

    /**
     * @param  list<int>  $fill
     * @param  array<int, list<Piece>>  $waiting
     */
    private function isAvailable(array $fill, array $waiting): bool
    {
        foreach (array_count_values($fill) as $length => $needed) {
            if (count($waiting[$length] ?? []) < $needed) {
                return false;
            }
        }

        return true;
    }

    /**
     * Moves the pieces from the waiting list to the bar.
     *
     * @param  list<int>  $fill
     * @param  array<int, list<Piece>>  $waiting
     */
    private function cut(Bar $bar, array $fill, array &$waiting): void
    {
        foreach ($fill as $length) {
            $bar->add(array_shift($waiting[$length]));

            if ($waiting[$length] === []) {
                unset($waiting[$length]);
            }
        }
    }

    /**
     * @param  list<Piece>  $pieces
     * @return array<int, list<Piece>> length => pieces, longest first
     */
    private function groupByLength(array $pieces): array
    {
        $groups = [];

        foreach ($pieces as $piece) {
            $groups[$piece->length][] = $piece;
        }

        krsort($groups);

        return $groups;
    }
}
