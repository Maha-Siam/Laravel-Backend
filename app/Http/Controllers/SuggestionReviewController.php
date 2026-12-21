<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Models\RecipeSuggestion;
use App\Services\RecipePayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SuggestionReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'in:pending,approved,rejected'],
        ]);

        $query = RecipeSuggestion::query()
            ->with(['category', 'ingredients', 'steps'])
            ->orderByDesc('id');

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $suggestions = $query->get()
            ->map(fn (RecipeSuggestion $suggestion): array => $this->suggestionPayload($suggestion))
            ->values();

        return response()->json($suggestions);
    }

    public function approve(
        Request $request,
        RecipeSuggestion $suggestion,
        RecipePayload $recipePayload
    ): JsonResponse {
        $recipe = DB::transaction(function () use ($request, $suggestion): Recipe {
            $suggestion = RecipeSuggestion::query()
                ->with(['suggestionIngredients', 'steps'])
                ->whereKey($suggestion->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($suggestion->status === 'pending', 409, 'تمت مراجعة هذا الاقتراح مسبقًا.');

            $recipe = new Recipe([
                'category_id' => $suggestion->category_id,
                'name' => $suggestion->recipe_name,
                'country' => $suggestion->country,
                'image_url' => null,
                'preparation_time_minutes' => 30,
                'servings' => 2,
            ]);
            $recipe->status = 'published';
            $recipe->created_by = $request->user()->id;
            $recipe->save();

            foreach ($suggestion->suggestionIngredients as $item) {
                $recipe->recipeIngredients()->create([
                    'ingredient_id' => $item->ingredient_id,
                    'quantity' => $item->quantity,
                    'position' => $item->position,
                ]);
            }

            foreach ($suggestion->steps as $step) {
                $recipe->steps()->create([
                    'step_number' => $step->step_number,
                    'description' => $step->description,
                ]);
            }

            $suggestion->status = 'approved';
            $suggestion->reviewed_by = $request->user()->id;
            $suggestion->reviewed_at = now();
            $suggestion->approved_recipe_id = $recipe->id;
            $suggestion->save();

            return $recipe->load(['category', 'ingredients', 'steps']);
        });

        return response()->json($recipePayload->make($recipe), 201);
    }

    public function reject(Request $request, RecipeSuggestion $suggestion): JsonResponse
    {
        DB::transaction(function () use ($request, $suggestion): void {
            $suggestion = RecipeSuggestion::query()
                ->whereKey($suggestion->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($suggestion->status === 'pending', 409, 'تمت مراجعة هذا الاقتراح مسبقًا.');

            $suggestion->status = 'rejected';
            $suggestion->reviewed_by = $request->user()->id;
            $suggestion->reviewed_at = now();
            $suggestion->save();
        });

        return response()->json(['message' => 'تم رفض الاقتراح.']);
    }

    private function suggestionPayload(RecipeSuggestion $suggestion): array
    {
        return [
            'id' => $suggestion->id,
            'authorName' => $suggestion->author_name,
            'recipeName' => $suggestion->recipe_name,
            'country' => $suggestion->country,
            'category' => $suggestion->category->slug,
            'status' => $suggestion->status,
            'createdAt' => $suggestion->created_at?->toISOString(),
            'ingredients' => $suggestion->ingredients
                ->map(fn ($ingredient): array => [
                    'name' => $ingredient->name,
                    'quantity' => $ingredient->pivot->quantity,
                ])
                ->values()
                ->all(),
            'instructions' => $suggestion->steps
                ->sortBy('step_number')
                ->pluck('description')
                ->values()
                ->all(),
        ];
    }
}
