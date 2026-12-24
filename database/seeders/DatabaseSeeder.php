<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Plans\CuttingPlanService;
use App\Services\Plans\OffcutStock;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Demo account, a few offcuts on the shelf and example plans, all fictional data. */
    public function run(CuttingPlanService $plans, OffcutStock $stock): void
    {
        // Safe to run more than once (the Docker entrypoint seeds on every start).
        if (User::where('email', 'demo@example.com')->exists()) {
            return;
        }

        // User::create (not a factory): factories need Faker, which is a dev dependency missing in the Docker image.
        $user = User::create([
            'name' => 'Demo User',
            'email' => 'demo@example.com',
            'password' => 'password',
        ]);

        $stock->replace($user, [
            ['profile' => 'Frame', 'length' => 1650, 'quantity' => 2],
            ['profile' => 'Sash', 'length' => 1300, 'quantity' => 1],
            ['profile' => 'Mullion', 'length' => 1450, 'quantity' => 1],
            ['profile' => 'Mullion', 'length' => 2000, 'quantity' => 1],
        ]);

        $plans->create($user, 'Demo: two sliding windows', [
            'material' => 'pvc',
            'bar_price' => 14.5,
            'stock_length' => 6000,
            'kerf' => 4,
            'end_trim' => 10,
            'min_offcut' => 500,
            'items' => [
                ['profile' => 'Frame', 'label' => 'Frame horizontal', 'length' => 1500, 'quantity' => 4],
                ['profile' => 'Frame', 'label' => 'Frame vertical', 'length' => 1200, 'quantity' => 4],
                ['profile' => 'Sash', 'label' => 'Sash horizontal', 'length' => 725, 'quantity' => 8],
                ['profile' => 'Sash', 'label' => 'Sash vertical', 'length' => 1110, 'quantity' => 8],
            ],
        ]);

        $plans->create($user, 'Demo: using offcuts from stock', [
            'material' => 'pvc',
            'items' => [
                ['profile' => 'Mullion', 'label' => 'Mullion', 'length' => 1400, 'quantity' => 5],
                ['profile' => 'Mullion', 'label' => 'Transom', 'length' => 900, 'quantity' => 3],
            ],
            'offcuts' => [
                ['profile' => 'Mullion', 'length' => 1450, 'quantity' => 1],
                ['profile' => 'Mullion', 'length' => 2000, 'quantity' => 1],
            ],
        ]);
    }
}
