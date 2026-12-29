<?php

namespace App\Services\Cutting;

use App\Services\Cutting\Exceptions\CuttingException;
use App\Services\Cutting\Exceptions\PieceTooLongException;
use App\Services\Cutting\Strategies\BestFitDecreasing;
use App\Services\Cutting\Strategies\FirstFitDecreasing;
use App\Services\Cutting\Strategies\FullBarFirst;
use App\Services\Cutting\Strategies\PackingStrategy;

/**
 * 1D cutting-stock optimiser.
 *
 * Finding the optimal plan is NP-hard, so we use well-known greedy heuristics that are fast and
 * usually close to optimal for window profiles. Each profile is cut from its own bars, so the cut
 * list is grouped by profile and every group is solved independently. For every group, all
 * strategies are run and the best plan wins (fewest new bars, then least waste). FewestBars then says
 * whether any other plan could need fewer bars.
 *
 * Plain PHP on purpose: no framework code, so it is easy to unit test and reuse.
 */
final class CuttingOptimizer
{
    /** @var list<PackingStrategy> */
    private readonly array $strategies;

    /** @param  list<PackingStrategy>|null  $strategies  order matters: on a tie the first strategy wins */
    public function __construct(?array $strategies = null)
    {
        $this->strategies = $strategies ?? [new FirstFitDecreasing, new BestFitDecreasing, new FullBarFirst];
    }

    public function optimize(CuttingJob $job): OptimizationResult
    {
        if ($job->items === []) {
            throw new CuttingException('empty_cut_list', 'The cut list is empty.');
        }

        $results = [];

        foreach ($this->groupByProfile($job->items) as $profile => $items) {
            $results[] = $this->optimizeProfile(
                $profile,
                $this->expandToPieces($items, $job->settings),
                $this->offcutLengthsFor($profile, $job->offcuts),
                $job->settings,
            );
        }

        return new OptimizationResult($job->settings, $results);
    }

    /**
     * @param  list<Piece>  $pieces
     * @param  list<int>  $offcutLengths
     */
    private function optimizeProfile(string $profile, array $pieces, array $offcutLengths, CuttingSettings $settings): ProfileResult
    {
        /** @var list<ProfileResult> $candidates */
        $candidates = [];

        foreach ($this->strategies as $strategy) {
            $candidates[] = new ProfileResult(
                $profile,
                $strategy->name(),
                $strategy->pack($pieces, $offcutLengths, $settings),
            );
        }

        $best = $candidates[0];
        foreach ($candidates as $candidate) {
            if ($candidate->isBetterThan($best)) {
                $best = $candidate;
            }
        }

        $comparison = array_map(fn (ProfileResult $candidate) => [
            'algorithm' => $candidate->algorithm,
            'new_bars' => $candidate->newBarsUsed(),
            'waste_mm' => $candidate->wasteLength(),
        ], $candidates);

        return new ProfileResult(
            $profile,
            $best->algorithm,
            $best->bars(),
            $comparison,
            FewestBars::for($pieces, $offcutLengths, $settings),
        );
    }

    /**
     * Groups items by profile name (case-insensitive), keeping the order profiles first appear in.
     *
     * @param  list<CutItem>  $items
     * @return array<string, list<CutItem>>
     */
    private function groupByProfile(array $items): array
    {
        $groups = [];
        $names = [];

        foreach ($items as $item) {
            $key = mb_strtolower($item->profile);
            $names[$key] ??= $item->profile;
            $groups[$names[$key]][] = $item;
        }

        return $groups;
    }

    /**
     * @param  list<CutItem>  $items
     * @return list<Piece>
     */
    private function expandToPieces(array $items, CuttingSettings $settings): array
    {
        $pieces = [];

        foreach ($items as $item) {
            // Fail fast with a clear message instead of letting the packer loop on an impossible piece.
            if ($item->length > $settings->usableLength()) {
                throw new PieceTooLongException($item->profile, $item->label, $item->length, $settings->usableLength());
            }

            for ($i = 0; $i < $item->quantity; $i++) {
                $pieces[] = new Piece($item->label, $item->length);
            }
        }

        return $pieces;
    }

    /**
     * @param  list<StockOffcut>  $offcuts
     * @return list<int>
     */
    private function offcutLengthsFor(string $profile, array $offcuts): array
    {
        $lengths = [];

        foreach ($offcuts as $offcut) {
            if (strcasecmp($offcut->profile, $profile) === 0) {
                array_push($lengths, ...array_fill(0, $offcut->quantity, $offcut->length));
            }
        }

        return $lengths;
    }
}
