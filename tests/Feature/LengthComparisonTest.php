<?php

namespace Tests\Feature;

use Tests\TestCase;

/** The same job planned on bars of several lengths. */
class LengthComparisonTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cutting.lengths_on_offer' => [4000, 5000, 6000]]);
    }

    public function test_the_length_with_the_least_to_buy_comes_first(): void
    {
        // Two pieces of 2400 fit on a 5 m bar; a 4 m bar holds one, and a 6 m bar holds two but costs a metre more.
        $rows = $this->compare(length: 2400, quantity: 4)->assertOk()->json('data');

        $this->assertSame([[5000, 2, 10000], [6000, 2, 12000], [4000, 4, 16000]], array_map(fn ($row) => [$row['stock_length'], $row['new_bars'], $row['bought_mm']], $rows));
        $this->assertSame(9600, $rows[0]['pieces_mm']);
    }

    public function test_a_bar_that_is_too_short_for_a_piece_is_left_out(): void
    {
        $this->assertSame([6000], array_column($this->compare(length: 5500, quantity: 1)->json('data'), 'stock_length'));
    }

    public function test_the_length_of_the_job_is_compared_as_well(): void
    {
        $lengths = array_column($this->compare(length: 1000, quantity: 1, stock: 5800)->json('data'), 'stock_length');

        $this->assertEqualsCanonicalizing([4000, 5000, 5800, 6000], $lengths);
    }

    public function test_an_impossible_job_says_why(): void
    {
        $this->compare(length: 7000, quantity: 1)->assertUnprocessable();
    }

    private function compare(int $length, int $quantity, int $stock = 6000)
    {
        return $this->postJson('/api/compare-lengths', [
            'stock_length' => $stock, 'kerf' => 4, 'end_trim' => 10, 'min_offcut' => 500,
            'items' => [['profile' => 'Frame', 'length' => $length, 'quantity' => $quantity]],
        ]);
    }
}
