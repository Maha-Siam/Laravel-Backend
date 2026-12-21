<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Recipe;
use App\Models\User;
use App\Services\IngredientCatalog;
use App\Services\RecipePayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RecipeController extends Controller
{
    public function index(Request $request, RecipePayload $payload): JsonResponse
    {
        $query = Recipe::query()
            ->with(['category', 'ingredients', 'steps'])
            ->where('status', 'published');

        if ($request->filled('category')) {
            $query->whereHas(
                'category',
                fn ($categoryQuery) => $categoryQuery->where('slug', $request->query('category'))
            );
        }

        $recipes = $query->orderBy('id')
            ->get()
            ->map(fn (Recipe $recipe): array => $payload->make($recipe))
            ->values();

        return response()->json($recipes);
    }

    public function show(int $id, RecipePayload $payload): JsonResponse
    {
        $recipe = Recipe::query()
            ->with(['category', 'ingredients', 'steps'])
            ->where('status', 'published')
            ->findOrFail($id);

        return response()->json($payload->make($recipe));
    }

    public function adminIndex(RecipePayload $payload): JsonResponse
    {
        $recipes = Recipe::query()
            ->with(['category', 'ingredients', 'steps'])
            ->where('status', '!=', 'archived')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Recipe $recipe): array => $payload->make($recipe) + [
                'status' => $recipe->status,
            ])
            ->values();

        return response()->json($recipes);
    }

    public function store(
        Request $request,
        IngredientCatalog $ingredientCatalog,
        RecipePayload $payload
    ): JsonResponse {
        $validated = $request->validate($this->recipeRules());

        $recipe = DB::transaction(fn (): Recipe => $this->saveRecipe(
            null,
            $validated,
            $request->user(),
            $ingredientCatalog
        ));

        return response()->json($payload->make($recipe), Response::HTTP_CREATED);
    }

    public function update(
        Request $request,
        Recipe $recipe,
        IngredientCatalog $ingredientCatalog,
        RecipePayload $payload
    ): JsonResponse {
        $validated = $request->validate($this->recipeRules());

        $recipe = DB::transaction(fn (): Recipe => $this->saveRecipe(
            $recipe,
            $validated,
            $request->user(),
            $ingredientCatalog
        ));

        return response()->json($payload->make($recipe));
    }

    public function destroy(Recipe $recipe): Response
    {
        $recipe->status = 'archived';
        $recipe->save();

        return response()->noContent();
    }

    private function recipeRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:180'],
            'country' => ['nullable', 'string', 'max:120'],
            'category' => ['required', 'string', 'exists:categories,slug'],
            'image' => ['nullable', 'url', 'max:2048'],
            'preparationTime' => ['required', 'integer', 'min:1', 'max:65535'],
            'servings' => ['required', 'integer', 'min:1', 'max:65535'],
            'ingredients' => ['required', 'array', 'min:1', 'max:100'],
            'ingredients.*.name' => ['required', 'string', 'max:120'],
            'ingredients.*.quantity' => ['required', 'string', 'max:100'],
            'instructions' => ['required', 'array', 'min:1', 'max:100'],
            'instructions.*' => ['required', 'string', 'max:2000'],
        ];
    }

    private function saveRecipe(
        ?Recipe $recipe,
        array $data,
        User $creator,
        IngredientCatalog $ingredientCatalog
    ): Recipe {
        $category = Category::query()->where('slug', $data['category'])->firstOrFail();

        $recipe ??= new Recipe;
        $recipe->category()->associate($category);
        $recipe->name = $data['name'];
        $recipe->country = $data['country'] ?? null;
        $recipe->image_url = $data['image'] ?? null;
        $recipe->preparation_time_minutes = $data['preparationTime'];
        $recipe->servings = $data['servings'];

        if (! $recipe->exists) {
            $recipe->status = 'published';
            $recipe->created_by = $creator->id;
        }

        $recipe->save();
        $recipe->recipeIngredients()->delete();
        $recipe->steps()->delete();

        foreach ($data['ingredients'] as $position => $item) {
            $ingredient = $ingredientCatalog->resolveOrCreate($item['name']);
            $recipe->recipeIngredients()->create([
                'ingredient_id' => $ingredient->id,
                'quantity' => $item['quantity'],
                'position' => $position,
            ]);
        }

        foreach ($data['instructions'] as $position => $description) {
            $recipe->steps()->create([
                'step_number' => $position + 1,
                'description' => $description,
            ]);
        }

        return $recipe->load(['category', 'ingredients', 'steps']);
    }
}
