<?php

namespace App\Services\Cutting\Exceptions;

class PieceTooLongException extends CuttingException
{
    public function __construct(
        public readonly string $profile,
        public readonly string $label,
        public readonly int $length,
        public readonly int $usableLength,
    ) {
        parent::__construct(
            'piece_too_long',
            'Piece ":label" (:profile, :length mm) is longer than the usable bar length of :usable mm.',
            ['label' => $label, 'profile' => $profile, 'length' => $length, 'usable' => $usableLength],
        );
    }
}
