<?php

namespace App\Services\Cutting;

/** A piece placed on a bar, with where it starts and how much the saw removed after it. */
final class Cut
{
    public function __construct(
        public readonly string $label,
        public readonly int $length,
        /** Distance in mm from the left end of the stock bar to the start of this piece. */
        public readonly int $position,
        /** Kerf consumed by the cut that ends this piece (0 when the piece ends exactly at the usable end). */
        public readonly int $kerfAfter,
    ) {}
}
