<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The offcuts a user has on the shelf.
        Schema::create('offcuts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('profile', 50);
            $table->unsignedInteger('length');
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });

        // Set once the plan was really cut; from then on its offcuts are part of the stock.
        Schema::table('cutting_plans', fn (Blueprint $table) => $table->timestamp('cut_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('cutting_plans', fn (Blueprint $table) => $table->dropColumn('cut_at'));
        Schema::dropIfExists('offcuts');
    }
};
