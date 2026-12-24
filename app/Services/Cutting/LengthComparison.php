<?php

namespace App\Services\Cutting;

use App\Services\Cutting\Exceptions\CuttingException;

/** Plans the same job on bars of several lengths, to see which length to buy. */
class LengthComparison
{
    public function __construct(private readonly CuttingOptimizer $optimizer) {}

    /**
     * @param  list<int>  $lengths  the bar lengths on offer; the length of the job itself is always compared too
     * @return list<array> one row() per length, best first: the least to buy, then the least waste
     */
    public function compare(CuttingJob $job, array $lengths): array
    {
        $current = $job->settings->stockLength;
        $rows = [$this->row($current, $this->optimizer->optimize($job))]; // an impossible job fails here, with its own message

        foreach (array_diff($lengths, [$current]) as $length) {
            try {
                $rows[] = $this->row($length, $this->optimizer->optimize($job->onBarsOf($length)));
            } catch (CuttingException) {
                // The longest piece does not fit on this bar, so it is no choice for this job.
            }
        }

        usort($rows, fn (array $a, array $b) => [$a['bought_mm'], $a['waste_mm']] <=> [$b['bought_mm'], $b['waste_mm']]);

        return $rows;
    }

    private function row(int $length, OptimizationResult $result): array
    {
        return [
            'stock_length' => $length,
            'new_bars' => $result->newBarsUsed(),
            'bought_mm' => $result->newBarsUsed() * $length,
            'pieces_mm' => $result->piecesLength(),
            'reusable_mm' => array_sum($result->reusableOffcuts()),
            'waste_mm' => $result->wasteLength(),
            'waste_percent' => $result->wastePercent(),
        ];
    }
}
