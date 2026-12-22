<?php

namespace App\Providers;

use App\Services\Cutting\WindowCutListGenerator;
use App\Support\PieceNames;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The generator is plain PHP and receives its rules from config, instead of reading config itself.
        // Not a singleton: the piece names in the rules are in the language of the current request.
        $this->app->bind(WindowCutListGenerator::class, fn () => new WindowCutListGenerator(array_map(
            fn (array $type) => [...$type, 'pieces' => PieceNames::translate($type['pieces'])],
            config('cutting.window_types'),
        )));
    }

    public function boot(): void
    {
        //
    }
}
