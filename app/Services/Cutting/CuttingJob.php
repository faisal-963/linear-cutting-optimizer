<?php

namespace App\Services\Cutting;

/**
 * Everything the optimiser needs for one run: settings, the cut list and the offcuts in stock.
 * fromArray() lets the HTTP layer and saved plans build a job from the same plain-array format.
 */
final class CuttingJob
{
    /**
     * @param  list<CutItem>  $items
     * @param  list<StockOffcut>  $offcuts
     */
    public function __construct(
        public readonly CuttingSettings $settings,
        public readonly array $items,
        public readonly array $offcuts = [],
    ) {}

    /**
     * @param  array{stock_length?: int, kerf?: int, end_trim?: int, min_offcut?: int, items?: array, offcuts?: array}  $data
     * @param  array{stock_length: int, kerf: int, end_trim: int, min_offcut: int}  $defaults
     */
    public static function fromArray(array $data, array $defaults): self
    {
        $settings = new CuttingSettings(
            stockLength: (int) ($data['stock_length'] ?? $defaults['stock_length']),
            kerf: (int) ($data['kerf'] ?? $defaults['kerf']),
            endTrim: (int) ($data['end_trim'] ?? $defaults['end_trim']),
            minOffcut: (int) ($data['min_offcut'] ?? $defaults['min_offcut']),
        );

        $items = array_map(fn (array $item) => new CutItem(
            profile: trim($item['profile']),
            label: trim($item['label'] ?? '') ?: trim($item['profile']),
            length: (int) $item['length'],
            quantity: (int) ($item['quantity'] ?? 1),
        ), array_values($data['items'] ?? []));

        $offcuts = array_map(fn (array $offcut) => new StockOffcut(
            profile: trim($offcut['profile']),
            length: (int) $offcut['length'],
            quantity: (int) ($offcut['quantity'] ?? 1),
        ), array_values($data['offcuts'] ?? []));

        return new self($settings, $items, $offcuts);
    }

    /** The same job on new bars of another length. */
    public function onBarsOf(int $length): self
    {
        $settings = new CuttingSettings($length, $this->settings->kerf, $this->settings->endTrim, $this->settings->minOffcut);

        return new self($settings, $this->items, $this->offcuts);
    }
}
