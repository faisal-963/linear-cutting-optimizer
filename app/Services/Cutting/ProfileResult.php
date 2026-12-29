<?php

namespace App\Services\Cutting;

/** The chosen cutting plan for one profile, plus how each algorithm scored. */
final class ProfileResult
{
    use SummarisesBars;

    /**
     * @param  list<Bar>  $bars
     * @param  list<array{algorithm: string, new_bars: int, waste_mm: int}>  $comparison
     */
    public function __construct(
        public readonly string $profile,
        public readonly string $algorithm,
        private readonly array $bars,
        public readonly array $comparison = [],
        /** No plan can need fewer new bars than this. */
        public readonly int $fewestBars = 0,
    ) {}

    public function bars(): array
    {
        return $this->bars;
    }

    /** Ranking rule: fewer new bars first, then less waste. */
    public function isBetterThan(self $other): bool
    {
        if ($this->newBarsUsed() !== $other->newBarsUsed()) {
            return $this->newBarsUsed() < $other->newBarsUsed();
        }

        return $this->wasteLength() < $other->wasteLength();
    }
}
