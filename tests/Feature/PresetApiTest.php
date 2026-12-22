<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PresetApiTest extends TestCase
{
    public function test_it_lists_the_configured_materials_with_pvc_first(): void
    {
        $this->getJson('/api/presets')
            ->assertOk()
            ->assertJsonCount(count(config('cutting.presets')), 'data')
            ->assertJsonPath('data.0.key', 'pvc')
            ->assertJsonStructure(['data' => ['*' => [
                'key', 'label', 'description', 'window_helper', 'settings', 'items', 'offcuts',
            ]]]);
    }

    public static function materials(): array
    {
        return [['pvc'], ['aluminium'], ['timber'], ['steel']];
    }

    /** Every sample job must be a valid request that the optimiser can solve. */
    #[DataProvider('materials')]
    public function test_every_sample_job_can_be_optimised(string $material): void
    {
        $preset = config("cutting.presets.{$material}");

        $response = $this->postJson('/api/optimize', [
            ...$preset['settings'],
            'items' => $preset['items'],
            'offcuts' => $preset['offcuts'],
        ])->assertOk();

        $this->assertSame(array_sum(array_column($preset['items'], 'quantity')), $response->json('data.summary.pieces'));
        $this->assertSame($preset['settings']['stock_length'], $response->json('data.settings.stock_length'));
    }

    public function test_the_material_list_above_is_complete(): void
    {
        $this->assertSame(array_keys(config('cutting.presets')), array_merge(...self::materials()));
    }
}
