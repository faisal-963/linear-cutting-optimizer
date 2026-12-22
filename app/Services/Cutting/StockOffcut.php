<?php

namespace App\Services\Cutting;

use App\Services\Cutting\Exceptions\CuttingException;

/**
 * A leftover piece already in the warehouse. Offcuts are recorded by their clean,
 * usable length, so no end trim is applied to them.
 */
final class StockOffcut
{
    public function __construct(
        public readonly string $profile,
        public readonly int $length,
        public readonly int $quantity = 1,
    ) {
        if ($length <= 0 || $quantity <= 0) {
            throw new CuttingException('offcut_not_positive', 'Offcuts must have a positive length and quantity.');
        }
    }
}
