<?php

namespace App\Services\Cutting;

use App\Services\Cutting\Exceptions\CuttingException;

/** One line of the cut list: "4 x Sash vertical, 1450 mm, from the Sash profile". */
final class CutItem
{
    public function __construct(
        public readonly string $profile,
        public readonly string $label,
        public readonly int $length,
        public readonly int $quantity = 1,
    ) {
        if ($length <= 0 || $quantity <= 0) {
            throw new CuttingException('item_not_positive', 'Item ":label" must have a positive length and quantity.', ['label' => $label]);
        }
    }
}
