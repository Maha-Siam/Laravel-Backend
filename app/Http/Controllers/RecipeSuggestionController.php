<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\RecipeSuggestion;
use App\Services\IngredientCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecipeSuggestionController extends Controller
{
    public function store(Request $request, IngredientCatalog $ingredientCatalog): JsonResponse
    {
        $validated = $request->validate([
            'authorName' => ['required', 'string', 'max:120'],
            'recipeName' => ['required', 'string', 'max:180'],
            'country' => ['nullable', 'string', 'max:120'],
            'category' => ['required', 'string', 'exists:categories,slug'],
            'ingredients' => ['required', 'array', 'min:1', 'max:100'],
            'ingredients.*.name' => ['required', 'string', 'max:120'],
            'ingredients.*.quantity' => ['required', 'string', 'max:100'],
            'instructions' => ['required', 'array', 'min:1', 'max:100'],
            'instructions.*' => ['required', 'string', 'max:2000'],
        ]);

        $suggestion = DB::transaction(function () use ($validated, $ingredientCatalog): RecipeSuggestion {
            $category = Category::query()
                ->where('slug', $validated['category'])
                ->firstOrFail();

            $suggestion = RecipeSuggestion::query()->create([
                'category_id' => $category->id,
                'author_name' => $validated['authorName'],
                'recipe_name' => $validated['recipeName'],
                'country' => $validated['country'] ?? null,
            ]);
            $suggestion->status = 'pending';
            $suggestion->save();

            foreach ($validated['ingredients'] as $position => $item) {
                $ingredient = $ingredientCatalog->resolveOrCreate($item['name']);
                $suggestion->suggestionIngredients()->create([
                    'ingredient_id' => $ingredient->id,
                    'quantity' => $item['quantity'],
                    'position' => $position,
                ]);
            }

            foreach ($validated['instructions'] as $position => $description) {
                $suggestion->steps()->create([
                    'step_number' => $position + 1,
                    'description' => $description,
                ]);
            }

            return $suggestion;
        });

        return response()->json([
            'id' => $suggestion->id,
            'status' => $suggestion->status,
            'createdAt' => $suggestion->created_at?->toISOString(),
        ], 201);
    }
}
