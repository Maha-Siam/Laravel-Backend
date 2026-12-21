<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Services\IngredientCatalog;
use App\Services\RecipePayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecipeMatchController extends Controller
{
    public function __invoke(
        Request $request,
        IngredientCatalog $ingredientCatalog,
        RecipePayload $recipePayload
    ): JsonResponse {
        $validated = $request->validate([
            'ingredients' => ['required', 'array', 'min:1', 'max:50'],
            'ingredients.*' => ['required', 'string', 'max:120'],
        ]);

        $available = [];
        foreach ($validated['ingredients'] as $name) {
            $available[$ingredientCatalog->normalizedKey($name)] = true;
        }

        $results = Recipe::query()
            ->with(['category', 'ingredients', 'steps'])
            ->where('status', 'published')
            ->get()
            ->map(function (Recipe $recipe) use ($available, $recipePayload): array {
                $requiredIngredients = $recipe->ingredients
                    ->filter(fn ($ingredient): bool => ! $ingredient->is_pantry_staple)
                    ->unique('normalized_name')
                    ->values();

                $matchedIngredients = $requiredIngredients
                    ->filter(fn ($ingredient): bool => isset($available[$ingredient->normalized_name]))
                    ->pluck('normalized_name')
                    ->values()
                    ->all();

                $missingIngredients = $requiredIngredients
                    ->reject(fn ($ingredient): bool => isset($available[$ingredient->normalized_name]))
                    ->pluck('normalized_name')
                    ->values()
                    ->all();

                $totalIngredients = $requiredIngredients->count();
                $matchPercentage = $totalIngredients === 0
                    ? 100
                    : (int) round(count($matchedIngredients) / $totalIngredients * 100);

                return $recipePayload->make($recipe) + [
                    'matchedIngredients' => $matchedIngredients,
                    'missingIngredients' => $missingIngredients,
                    'matchPercentage' => $matchPercentage,
                    'missingCount' => count($missingIngredients),
                    'isFullyMatched' => count($missingIngredients) === 0,
                ];
            })
            ->filter(fn (array $recipe): bool => $recipe['missingCount'] <= 2)
            ->sort(function (array $first, array $second): int {
                return ($first['missingCount'] <=> $second['missingCount'])
                    ?: ($second['matchPercentage'] <=> $first['matchPercentage']);
            })
            ->values();

        return response()->json($results);
    }
}
