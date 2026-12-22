<?php

namespace Tests\Feature;

use Tests\TestCase;

class WindowCutListApiTest extends TestCase
{
    public function test_it_lists_window_types(): void
    {
        $this->getJson('/api/windows/types')
            ->assertOk()
            ->assertJsonFragment(['key' => 'sliding_2_sash'])
            ->assertJsonCount(count(config('cutting.window_types')), 'data');
    }

    public function test_it_generates_a_cut_list_from_the_configured_rules(): void
    {
        config(['cutting.window_types.fixed.pieces' => [
            ['profile' => 'Frame', 'name' => 'Frame horizontal', 'dimension' => 'width', 'deduct' => 10, 'quantity' => 2],
        ]]);

        $this->postJson('/api/windows/cut-list', [
            'type' => 'fixed', 'width' => 1200, 'height' => 1000, 'quantity' => 2, 'reference' => 'W3',
        ])
            ->assertOk()
            ->assertExactJson(['data' => [
                ['profile' => 'Frame', 'label' => 'W3 Frame horizontal', 'length' => 1190, 'quantity' => 4],
            ]]);
    }

    public function test_it_validates_type_and_size(): void
    {
        $this->postJson('/api/windows/cut-list', ['type' => 'bay', 'width' => 100, 'height' => 99999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['type', 'width', 'height']);
    }
}
