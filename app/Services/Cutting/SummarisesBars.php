<?php

namespace App\Services\Cutting;

/**
 * Totals shared by a single-profile result and the whole optimisation result.
 * The using class only has to say which bars it covers.
 */
trait SummarisesBars
{
    /** @return list<Bar> */
    abstract public function bars(): array;

    public function newBarsUsed(): int
    {
        return count(array_filter($this->bars(), fn (Bar $bar) => $bar->source === Bar::SOURCE_NEW_BAR));
    }

    public function offcutsUsed(): int
    {
        return count($this->bars()) - $this->newBarsUsed();
    }

    public function piecesCount(): int
    {
        return $this->sumOf(fn (Bar $bar) => count($bar->cuts()));
    }

    /** Total length of all stock consumed (new bars + offcuts taken from stock). */
    public function stockLengthUsed(): int
    {
        return $this->sumOf(fn (Bar $bar) => $bar->length);
    }

    public function piecesLength(): int
    {
        return $this->sumOf(fn (Bar $bar) => $bar->piecesLength());
    }

    public function kerfLength(): int
    {
        return $this->sumOf(fn (Bar $bar) => $bar->kerfUsed());
    }

    public function trimLength(): int
    {
        return $this->sumOf(fn (Bar $bar) => $bar->trimUsed());
    }

    public function scrapLength(): int
    {
        return $this->sumOf(fn (Bar $bar) => $bar->scrapLength());
    }

    /** Waste = trim + kerf + scrap leftovers. Reusable offcuts are not waste. */
    public function wasteLength(): int
    {
        return $this->sumOf(fn (Bar $bar) => $bar->wasteLength());
    }

    public function wastePercent(): float
    {
        $stock = $this->stockLengthUsed();

        return $stock === 0 ? 0.0 : round($this->wasteLength() / $stock * 100, 2);
    }

    /** @return list<int> lengths of the leftovers that go back to stock */
    public function reusableOffcuts(): array
    {
        $reusable = array_filter($this->bars(), fn (Bar $bar) => $bar->remainderType() === Bar::REMAINDER_REUSABLE);

        return array_values(array_map(fn (Bar $bar) => $bar->remaining(), $reusable));
    }

    private function sumOf(callable $metric): int
    {
        return array_sum(array_map($metric, $this->bars()));
    }
}
