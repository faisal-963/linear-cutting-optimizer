<?php

namespace App\Services\Cutting;

/** A single physical piece to cut (a CutItem with quantity 4 becomes 4 pieces). */
final class Piece
{
    public function __construct(
        public readonly string $label,
        public readonly int $length,
    ) {}
}
