<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ingredient extends Model
{
    protected $fillable = [
        'name',
        'normalized_name',
        'is_pantry_staple',
    ];

    protected function casts(): array
    {
        return [
            'is_pantry_staple' => 'boolean',
        ];
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(IngredientAlias::class);
    }

    public function recipeIngredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class);
    }

    public function suggestionIngredients(): HasMany
    {
        return $this->hasMany(SuggestionIngredient::class);
    }

    public function recipes(): BelongsToMany
    {
        return $this->belongsToMany(
            Recipe::class,
            'recipe_ingredients',
            'ingredient_id',
            'recipe_id'
        )->withPivot(['id', 'quantity', 'position'])->withTimestamps();
    }
}
