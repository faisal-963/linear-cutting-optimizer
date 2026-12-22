<?php

namespace App\Services\Cutting;

use LogicException;

/**
 * One piece of stock being cut: a new bar or an existing offcut.
 *
 * Layout of a new bar (offcuts have no trim):
 *
 *   | trim | piece A |k| piece B |k| ... | remainder | trim |
 *
 * Every piece is followed by one saw cut (k = kerf). If a piece ends exactly at the end of
 * the usable length no extra cut is needed, so the kerf is capped at what is left.
 * Invariant: pieces + kerf + trim + remainder = stock length.
 */
final class Bar
{
    public const SOURCE_NEW_BAR = 'new_bar';

    public const SOURCE_OFFCUT = 'offcut';

    public const REMAINDER_NONE = 'none';

    public const REMAINDER_REUSABLE = 'reusable_offcut';

    public const REMAINDER_SCRAP = 'scrap';

    /** @var list<Cut> */
    private array $cuts = [];

    /** Usable length still free on this bar. */
    private int $remaining;

    private function __construct(
        public readonly string $source,
        public readonly int $length,
        public readonly int $trimPerEnd,
        private readonly CuttingSettings $settings,
    ) {
        $this->remaining = $length - 2 * $trimPerEnd;
    }

    public static function newBar(CuttingSettings $settings): self
    {
        return new self(self::SOURCE_NEW_BAR, $settings->stockLength, $settings->endTrim, $settings);
    }

    public static function fromOffcut(int $length, CuttingSettings $settings): self
    {
        return new self(self::SOURCE_OFFCUT, $length, 0, $settings);
    }

    public function fits(Piece $piece): bool
    {
        return $piece->length <= $this->remaining;
    }

    /** What would be left on this bar after cutting the piece (used by Best Fit to compare bars). */
    public function remainingAfter(Piece $piece): int
    {
        $left = $this->remaining - $piece->length;

        return $left - min($this->settings->kerf, $left);
    }

    public function add(Piece $piece): void
    {
        if (! $this->fits($piece)) {
            throw new LogicException("Piece \"{$piece->label}\" does not fit on this bar.");
        }

        $position = $this->length - $this->trimPerEnd - $this->remaining;
        $left = $this->remaining - $piece->length;
        $kerf = min($this->settings->kerf, $left);

        $this->cuts[] = new Cut($piece->label, $piece->length, $position, $kerf);
        $this->remaining = $left - $kerf;
    }

    /** @return list<Cut> */
    public function cuts(): array
    {
        return $this->cuts;
    }

    public function isEmpty(): bool
    {
        return $this->cuts === [];
    }

    public function remaining(): int
    {
        return $this->remaining;
    }

    public function piecesLength(): int
    {
        return array_sum(array_map(fn (Cut $cut) => $cut->length, $this->cuts));
    }

    public function kerfUsed(): int
    {
        return array_sum(array_map(fn (Cut $cut) => $cut->kerfAfter, $this->cuts));
    }

    public function trimUsed(): int
    {
        return 2 * $this->trimPerEnd;
    }

    public function remainderType(): string
    {
        return match (true) {
            $this->remaining === 0 => self::REMAINDER_NONE,
            $this->remaining >= $this->settings->minOffcut => self::REMAINDER_REUSABLE,
            default => self::REMAINDER_SCRAP,
        };
    }

    /** A reusable offcut goes back to stock, so it is not counted as waste. */
    public function scrapLength(): int
    {
        return $this->remainderType() === self::REMAINDER_SCRAP ? $this->remaining : 0;
    }

    public function wasteLength(): int
    {
        return $this->trimUsed() + $this->kerfUsed() + $this->scrapLength();
    }
}
