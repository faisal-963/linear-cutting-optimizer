<?php

namespace Tests\Feature;

use Tests\TestCase;

class OptimizeApiTest extends TestCase
{
    public function test_it_returns_a_cutting_plan_grouped_by_profile(): void
    {
        $response = $this->postJson('/api/optimize', [
            'stock_length' => 6000,
            'kerf' => 4,
            'end_trim' => 10,
            'min_offcut' => 500,
            'items' => [
                ['profile' => 'Frame', 'label' => 'Frame top', 'length' => 1500, 'quantity' => 2],
                ['profile' => 'Sash', 'label' => 'Sash side', 'length' => 1100, 'quantity' => 3],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.settings.usable_length', 5980)
            ->assertJsonPath('data.summary.new_bars_used', 2)
            ->assertJsonPath('data.summary.pieces', 5)
            ->assertJsonPath('data.profiles.0.profile', 'Frame')
            ->assertJsonPath('data.profiles.1.profile', 'Sash')
            ->assertJsonPath('data.algorithms.Frame', 'first_fit_decreasing')
            ->assertJsonPath('data.profiles.0.bars.0.cuts.0.position', 10)
            ->assertJsonStructure(['data' => [
                'settings', 'summary' => ['waste_mm', 'waste_percent', 'reusable_offcuts'],
                'profiles' => [['profile', 'algorithm', 'comparison', 'summary', 'bars' => [[
                    'source', 'stock_length', 'cuts' => [['label', 'length', 'position', 'kerf_after']],
                    'kerf_mm', 'trim_mm', 'remaining_mm', 'remainder', 'waste_mm',
                ]]]],
            ]]);
    }

    public function test_settings_default_to_the_config_values(): void
    {
        $this->postJson('/api/optimize', [
            'items' => [['profile' => 'Frame', 'length' => 1000, 'quantity' => 1]],
        ])
            ->assertOk()
            ->assertJsonPath('data.settings.stock_length', 6000)
            ->assertJsonPath('data.settings.kerf', 4)
            ->assertJsonPath('data.profiles.0.bars.0.cuts.0.label', 'Frame'); // label falls back to the profile
    }

    public function test_offcuts_in_stock_are_used_first(): void
    {
        $this->postJson('/api/optimize', [
            'items' => [['profile' => 'Mullion', 'length' => 900, 'quantity' => 1]],
            'offcuts' => [['profile' => 'Mullion', 'length' => 1000]],
        ])
            ->assertOk()
            ->assertJsonPath('data.summary.new_bars_used', 0)
            ->assertJsonPath('data.summary.offcuts_used', 1)
            ->assertJsonPath('data.profiles.0.bars.0.source', 'offcut');
    }

    public function test_it_validates_the_input(): void
    {
        $this->postJson('/api/optimize', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);

        $this->postJson('/api/optimize', [
            'kerf' => -1,
            'items' => [['profile' => '', 'length' => 0, 'quantity' => 0]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kerf', 'items.0.profile', 'items.0.length', 'items.0.quantity']);
    }

    public function test_an_oversize_piece_returns_a_domain_error(): void
    {
        $this->postJson('/api/optimize', [
            'items' => [['profile' => 'Frame', 'label' => 'Too long', 'length' => 5990, 'quantity' => 1]],
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Piece "Too long" (Frame, 5990 mm) is longer than the usable bar length of 5980 mm.');
    }

    public function test_the_number_of_pieces_per_job_is_limited(): void
    {
        config(['cutting.limits.max_pieces' => 10]);

        $this->postJson('/api/optimize', [
            'items' => [['profile' => 'Frame', 'length' => 100, 'quantity' => 11]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);
    }
}
