<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuggestionIngredient extends Model
{
    protected $fillable = [
        'suggestion_id',
        'ingredient_id',
        'quantity',
        'position',
    ];

    public function suggestion(): BelongsTo
    {
        return $this->belongsTo(RecipeSuggestion::class, 'suggestion_id');
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }
}
