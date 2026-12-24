<?php

namespace App\Services\Plans;

use App\Models\CuttingPlan;
use App\Models\User;
use App\Support\PieceNames;
use Illuminate\Support\Facades\DB;

/**
 * The offcuts a user keeps on the shelf.
 *
 * The stock is a short list, so it is always read and written as a whole. When a plan was cut,
 * the offcuts it used leave the stock and the reusable ones it left behind come in.
 */
class OffcutStock
{
    /** @return list<array{profile: string, length: int, quantity: int}> */
    public function of(User $user): array
    {
        return $user->offcuts()->orderBy('profile')->orderByDesc('length')->get(['profile', 'length', 'quantity'])->toArray();
    }

    /** @param  list<array{profile: string, length: int, quantity?: int|null}>  $rows */
    public function replace(User $user, array $rows): void
    {
        $stock = [];
        foreach ($rows as $row) {
            $this->add($stock, $row['profile'], (int) $row['length'], (int) ($row['quantity'] ?? 1));
        }

        DB::transaction(function () use ($user, $stock) {
            $user->offcuts()->delete();
            $user->offcuts()->createMany(array_filter($stock, fn (array $row) => $row['quantity'] > 0));
        });
    }

    public function markAsCut(CuttingPlan $plan): void
    {
        DB::transaction(function () use ($plan) {
            $user = User::lockForUpdate()->findOrFail($plan->user_id); // one change of this stock at a time
            $plan->refresh()->assertNotCut();

            $stock = [];
            foreach ($this->of($user) as $row) {
                $this->add($stock, $row['profile'], $row['length'], $row['quantity']);
            }

            foreach ($plan->result['profiles'] as $profile) {
                foreach ($profile['bars'] as $bar) {
                    if ($bar['source'] === 'offcut') {
                        $this->add($stock, $profile['profile'], $bar['stock_length'], -1);
                    }
                    if ($bar['remainder'] === 'reusable_offcut') {
                        $this->add($stock, $profile['profile'], $bar['remaining_mm'], 1);
                    }
                }
            }

            $this->replace($user, array_values($stock));
            $plan->forceFill(['cut_at' => now()])->save();
        });
    }

    /** Equal offcuts share one line. An offcut that was typed in by hand may not be in the stock: then the line drops out. */
    private function add(array &$stock, string $profile, int $length, int $quantity): void
    {
        $profile = PieceNames::original(trim($profile));
        $key = mb_strtolower($profile)."|{$length}";

        $stock[$key] ??= ['profile' => $profile, 'length' => $length, 'quantity' => 0];
        $stock[$key]['quantity'] += $quantity;
    }
}
