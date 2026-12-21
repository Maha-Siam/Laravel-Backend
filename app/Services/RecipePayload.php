<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Recipe;

class RecipePayload
{
    public function make(Recipe $recipe): array
    {
        $recipe->loadMissing(['category', 'ingredients', 'steps']);

        return [
            'id' => $recipe->id,
            'name' => $recipe->name,
            'country' => $recipe->country,
            'category' => $recipe->category->slug,
            'categoryName' => $recipe->category->name,
            'image' => $recipe->image_url,
            'preparationTime' => $recipe->preparation_time_minutes,
            'servings' => $recipe->servings,
            'ingredients' => $recipe->ingredients
                ->sortBy(fn (Ingredient $ingredient): int => $ingredient->pivot->position)
                ->map(fn (Ingredient $ingredient): array => [
                    'name' => $ingredient->name,
                    'quantity' => $ingredient->pivot->quantity,
                ])
                ->values()
                ->all(),
            'instructions' => $recipe->steps
                ->sortBy('step_number')
                ->pluck('description')
                ->values()
                ->all(),
        ];
    }
}
