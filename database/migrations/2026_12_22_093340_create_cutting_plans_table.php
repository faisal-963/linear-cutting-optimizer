<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cutting_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            // The request exactly as validated, so a plan can be re-run or audited later.
            $table->json('input');
            // The optimiser output in the same shape as POST /api/optimize returns.
            $table->json('result');
            // Copied out of the JSON so plans can be listed and sorted without decoding it.
            $table->unsignedInteger('new_bars_used');
            $table->decimal('waste_percent', 5, 2);
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cutting_plans');
    }
};
