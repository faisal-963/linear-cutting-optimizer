<?php

namespace App\Services\Cutting;

use App\Services\Cutting\Exceptions\CuttingException;

/**
 * Turns a window size into a cut list using simple deduction rules from config/cutting.php.
 *
 * Each rule says: take the window width or height, subtract a deduction, optionally divide
 * (e.g. between two sashes) and add an allowance:  length = (dimension - deduct) / divide + add
 *
 * The rules shipped with this project are ILLUSTRATIVE ONLY. Real deductions depend on the
 * profile system and come from the system supplier's technical documentation.
 */
final class WindowCutListGenerator
{
    /**
     * @param  array<string, array{label: string, pieces: list<array{profile: string, name: string, dimension: string, deduct?: int, divide?: int, add?: int, quantity: int}>}>  $windowTypes
     */
    public function __construct(private readonly array $windowTypes) {}

    /** @return array<string, string> type key => human label */
    public function types(): array
    {
        return array_map(fn (array $type) => $type['label'], $this->windowTypes);
    }

    /** @return list<CutItem> */
    public function generate(string $type, int $width, int $height, int $quantity = 1, ?string $reference = null): array
    {
        if (! isset($this->windowTypes[$type])) {
            throw new CuttingException('unknown_window_type', 'Unknown window type [:type].', ['type' => $type]);
        }

        $prefix = $reference ? trim($reference).' ' : '';
        $items = [];

        foreach ($this->windowTypes[$type]['pieces'] as $rule) {
            $dimension = $rule['dimension'] === 'width' ? $width : $height;
            $length = (int) round(($dimension - ($rule['deduct'] ?? 0)) / ($rule['divide'] ?? 1) + ($rule['add'] ?? 0));

            if ($length <= 0) {
                throw new CuttingException(
                    'window_too_small',
                    'Window :width x :height mm is too small: ":name" would be :length mm.',
                    ['width' => $width, 'height' => $height, 'name' => $rule['name'], 'length' => $length],
                );
            }

            $items[] = new CutItem($rule['profile'], $prefix.$rule['name'], $length, $rule['quantity'] * $quantity);
        }

        return $items;
    }
}
