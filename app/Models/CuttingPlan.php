<?php

namespace App\Models;

use Database\Factories\CuttingPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/** A saved optimisation: the inputs a user submitted and the plan the optimiser produced. */
#[Fillable(['name', 'input', 'result', 'new_bars_used', 'waste_percent'])]
class CuttingPlan extends Model
{
    /** @use HasFactory<CuttingPlanFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'input' => 'array',
            'result' => 'array',
            'new_bars_used' => 'integer',
            'waste_percent' => 'decimal:2',
            'cut_at' => 'datetime',
        ];
    }

    /** What was cut is in the offcut stock already, so the plan stays as it is. */
    public function assertNotCut(): void
    {
        if ($this->cut_at) {
            throw ValidationException::withMessages(['plan' => __('messages.plan_already_cut')]);
        }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
