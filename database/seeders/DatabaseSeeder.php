<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Cutting\CutItem;
use App\Services\Cutting\WindowCutListGenerator;
use App\Services\Plans\CuttingPlanService;
use App\Services\Plans\OffcutStock;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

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

        $this->cutJobsOfTheLastMonths($user, $plans, $stock);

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

    /** A window job every two weeks for half a year, each one cut from the offcuts of the ones before. The report shows them. */
    private function cutJobsOfTheLastMonths(User $user, CuttingPlanService $plans, OffcutStock $stock): void
    {
        $jobs = [ // newest first: [name, window type, width, height, quantity]
            ['School, ground floor', 'fixed', 1500, 1600, 6],
            ['Villa, bedrooms', 'sliding_2_sash', 1600, 1300, 4],
            ['Clinic, reception', 'casement', 750, 1150, 6],
            ['Flat 12, balcony', 'sliding_2_sash', 2200, 2100, 2],
            ['Office, first floor', 'casement', 900, 1400, 8],
            ['House, kitchen and bath', 'casement', 600, 800, 5],
            ['Shop front', 'fixed', 2400, 2300, 3],
            ['Villa, living room', 'sliding_2_sash', 2600, 2200, 2],
            ['Flat 4, all rooms', 'sliding_2_sash', 1450, 1250, 5],
            ['Workshop', 'fixed', 1100, 700, 9],
            ['House, upper floor', 'casement', 850, 1350, 6],
            ['Office, meeting room', 'sliding_2_sash', 1900, 1500, 3],
        ];

        $clock = Carbon::getTestNow();
        $today = now();

        foreach (array_reverse($jobs, preserve_keys: true) as $i => [$name, $type, $width, $height, $quantity]) {
            Carbon::setTestNow($today->copy()->subWeeks(2 * $i));

            $pieces = app(WindowCutListGenerator::class)->generate($type, $width, $height, $quantity);
            $stock->markAsCut($plans->create($user, $name, [
                'material' => 'pvc',
                'items' => array_map(fn (CutItem $piece) => (array) $piece, $pieces),
                'offcuts' => $stock->of($user),
            ]));
        }

        Carbon::setTestNow($clock);
    }
}
