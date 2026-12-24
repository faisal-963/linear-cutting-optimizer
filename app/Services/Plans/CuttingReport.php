<?php

namespace App\Services\Plans;

use App\Models\CuttingPlan;
use App\Models\User;
use App\Support\PieceNames;

/**
 * What was really cut in the last months: how much material, how much of it was waste, and what the
 * offcuts saved. Only plans that were marked as cut count; the others are ideas.
 */
class CuttingReport
{
    public const MONTHS = 6;

    private const NOTHING = ['pieces' => 0, 'new_bars' => 0, 'offcuts_used' => 0, 'stock_mm' => 0, 'pieces_mm' => 0, 'waste_mm' => 0];

    /** @return array{total: array, months: list<array>, profiles: list<array>} */
    public function of(User $user): array
    {
        $start = now()->startOfMonth()->subMonths(self::MONTHS - 1);

        $total = self::NOTHING + ['plans' => 0, 'bars_saved' => 0.0];
        $profiles = [];
        $months = [];
        for ($i = 0; $i < self::MONTHS; $i++) {
            $months[$start->copy()->addMonths($i)->format('Y-m')] = self::NOTHING;
        }

        foreach ($user->cuttingPlans()->where('cut_at', '>=', $start)->lazyById(100) as $plan) {
            /** @var CuttingPlan $plan */
            $month = $plan->cut_at->format('Y-m');
            $total['plans']++;

            foreach ($plan->result['profiles'] as $profile) {
                $name = PieceNames::original($profile['profile']);
                $used = $this->used($profile['summary']);

                $total = $this->add($total, $used);
                $months[$month] = $this->add($months[$month], $used);
                $profiles[$name] = $this->add($profiles[$name] ?? self::NOTHING, $used);

                $fromOffcuts = array_sum(array_column(array_filter($profile['bars'], fn (array $bar) => $bar['source'] === 'offcut'), 'pieces_length'));
                $total['bars_saved'] += $fromOffcuts / $plan->result['settings']['stock_length'];
            }
        }

        uasort($profiles, fn (array $a, array $b) => $b['waste_mm'] <=> $a['waste_mm']); // the most waste first

        return [
            'total' => ['bars_saved' => round($total['bars_saved'], 1)] + $this->withPercent($total),
            'months' => array_map(fn (string $month) => ['month' => $month] + $this->withPercent($months[$month]), array_keys($months)),
            'profiles' => PieceNames::translate(array_map(fn (string $name) => ['profile' => $name] + $this->withPercent($profiles[$name]), array_map('strval', array_keys($profiles)))),
        ];
    }

    /** The figures of one profile in one plan, from the summary that was stored with it. */
    private function used(array $summary): array
    {
        return [
            'pieces' => $summary['pieces'],
            'new_bars' => $summary['new_bars_used'],
            'offcuts_used' => $summary['offcuts_used'],
            'stock_mm' => $summary['stock_length_used_mm'],
            'pieces_mm' => $summary['pieces_length_mm'],
            'waste_mm' => $summary['waste_mm'],
        ];
    }

    private function add(array $sum, array $used): array
    {
        foreach ($used as $figure => $value) {
            $sum[$figure] += $value;
        }

        return $sum;
    }

    private function withPercent(array $sum): array
    {
        return $sum + ['waste_percent' => $sum['stock_mm'] ? round($sum['waste_mm'] / $sum['stock_mm'] * 100, 1) : 0.0];
    }
}
