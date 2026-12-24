<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One line of a user's offcut stock: so many pieces of this profile and length. */
#[Fillable(['profile', 'length', 'quantity'])]
class Offcut extends Model
{
    protected function casts(): array
    {
        return ['length' => 'integer', 'quantity' => 'integer'];
    }
}
