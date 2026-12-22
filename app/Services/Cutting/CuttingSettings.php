<?php

namespace App\Services\Cutting;

use App\Services\Cutting\Exceptions\CuttingException;

/**
 * Machine and stock settings for one optimisation run. All lengths are whole millimetres:
 * integers keep every sum exact, and a saw cannot work to fractions of a millimetre anyway.
 */
final class CuttingSettings
{
    public function __construct(
        /** Length of a new stock bar, e.g. 6000 mm. */
        public readonly int $stockLength = 6000,
        /** Material lost to the saw blade at every cut. */
        public readonly int $kerf = 4,
        /** Removed from EACH end of a new bar to square damaged ends (so 2 x trim per bar). */
        public readonly int $endTrim = 10,
        /** A leftover at least this long is kept as a reusable offcut; anything shorter is scrap. */
        public readonly int $minOffcut = 500,
    ) {
        if ($stockLength <= 0 || $kerf < 0 || $endTrim < 0 || $minOffcut < 0) {
            throw new CuttingException('settings_negative', 'Stock length must be positive; kerf, end trim and minimum offcut cannot be negative.');
        }

        if ($this->usableLength() <= 0) {
            throw new CuttingException(
                'no_usable_length',
                'End trim (:trim mm per end) leaves no usable length on a :stock mm bar.',
                ['trim' => $endTrim, 'stock' => $stockLength],
            );
        }
    }

    /** Length available for pieces on a new bar once both ends are trimmed. */
    public function usableLength(): int
    {
        return $this->stockLength - 2 * $this->endTrim;
    }

    public function toArray(): array
    {
        return [
            'stock_length' => $this->stockLength,
            'kerf' => $this->kerf,
            'end_trim' => $this->endTrim,
            'min_offcut' => $this->minOffcut,
            'usable_length' => $this->usableLength(),
        ];
    }
}
