<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecipeSuggestion extends Model
{
    protected $fillable = [
        'category_id',
        'author_name',
        'recipe_name',
        'country',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approvedRecipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class, 'approved_recipe_id');
    }

    public function suggestionIngredients(): HasMany
    {
        return $this->hasMany(SuggestionIngredient::class, 'suggestion_id');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(SuggestionStep::class, 'suggestion_id');
    }

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(
            Ingredient::class,
            'suggestion_ingredients',
            'suggestion_id',
            'ingredient_id'
        )->withPivot(['id', 'quantity', 'position'])->withTimestamps();
    }
}
