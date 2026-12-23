<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\IngredientAlias;
use App\Models\Recipe;
use App\Models\RecipeSuggestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_are_available_to_public_clients(): void
    {
        Category::create([
            'name' => 'وجبات رئيسية',
            'slug' => 'main-dishes',
            'icon' => '🍛',
        ]);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonPath('0.slug', 'main-dishes')
            ->assertJsonPath('0.name', 'وجبات رئيسية');
    }

    public function test_public_suggestion_is_saved_pending_with_its_children(): void
    {
        Category::create([
            'name' => 'وجبات رئيسية',
            'slug' => 'main-dishes',
        ]);

        $this->postJson('/api/suggestions', [
            'authorName' => 'سارة',
            'recipeName' => 'مجدرة',
            'country' => 'فلسطين',
            'category' => 'main-dishes',
            'ingredients' => [
                ['name' => 'عدس', 'quantity' => 'كوب'],
            ],
            'instructions' => ['اغسلي العدس.'],
        ])
            ->assertCreated()
            ->assertJsonPath('status', 'pending');

        $suggestion = RecipeSuggestion::query()->firstOrFail();
        $this->assertSame(1, $suggestion->suggestionIngredients()->count());
        $this->assertSame(1, $suggestion->steps()->count());
        $this->assertDatabaseHas('ingredients', [
            'normalized_name' => 'عدس',
        ]);
    }

    public function test_recipe_matching_normalizes_aliases_and_ignores_pantry_staples(): void
    {
        $category = Category::create([
            'name' => 'وجبات رئيسية',
            'slug' => 'main-dishes',
        ]);
        $tomato = Ingredient::create([
            'name' => 'بندورة',
            'normalized_name' => 'بندوره',
        ]);
        IngredientAlias::create([
            'ingredient_id' => $tomato->id,
            'alias' => 'طماطم',
            'normalized_alias' => 'طماطم',
        ]);
        $onion = Ingredient::create([
            'name' => 'بصل',
            'normalized_name' => 'بصل',
        ]);
        $salt = Ingredient::create([
            'name' => 'ملح',
            'normalized_name' => 'ملح',
            'is_pantry_staple' => true,
        ]);
        $recipe = Recipe::create([
            'category_id' => $category->id,
            'name' => 'طبق',
            'preparation_time_minutes' => 20,
            'servings' => 2,
        ]);
        $recipe->ingredients()->attach([
            $tomato->id => ['quantity' => 'حبتان', 'position' => 0],
            $onion->id => ['quantity' => 'حبة', 'position' => 1],
            $salt->id => ['quantity' => 'رشة', 'position' => 2],
        ]);

        $this->postJson('/api/recipes/match', [
            'ingredients' => ['طماطم', 'بصل'],
        ])
            ->assertOk()
            ->assertJsonPath('0.matchPercentage', 100)
            ->assertJsonPath('0.missingCount', 0)
            ->assertJsonPath('0.isFullyMatched', true);
    }

    public function test_login_protects_admin_routes_and_returns_a_bearer_token(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'secret-password',
        ]);
        $user->role = 'admin';
        $user->save();

        $this->getJson('/api/admin/recipes')->assertUnauthorized();

        $login = $this->postJson('/api/login', [
            'email' => '  ADMIN@EXAMPLE.TEST  ',
            'password' => 'secret-password',
        ])->assertOk()
            ->assertJsonPath('user.role', 'admin');

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('email', 'admin@example.test');

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk();
    }

    public function test_recipe_admin_crud_requires_authentication_and_archives_on_delete(): void
    {
        $category = Category::create([
            'name' => 'وجبات رئيسية',
            'slug' => 'main-dishes',
        ]);
        $manager = User::create([
            'name' => 'Editor',
            'email' => 'editor@example.test',
            'password' => 'secret-password',
        ]);
        $token = $manager->createToken('test')->plainTextToken;
        $headers = ['Authorization' => 'Bearer '.$token];

        $created = $this->postJson('/api/admin/recipes', [
            'name' => 'مجدرة',
            'country' => 'فلسطين',
            'category' => $category->slug,
            'image' => 'https://example.test/recipe.jpg',
            'preparationTime' => 40,
            'servings' => 4,
            'ingredients' => [
                ['name' => 'عدس', 'quantity' => 'كوب'],
            ],
            'instructions' => ['اغسل العدس.'],
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('category', 'main-dishes');

        $recipeId = $created->json('id');
        $this->assertDatabaseHas('recipes', [
            'id' => $recipeId,
            'status' => 'published',
            'created_by' => $manager->id,
        ]);

        $this->deleteJson("/api/admin/recipes/{$recipeId}", [], $headers)
            ->assertNoContent();

        $this->assertDatabaseHas('recipes', [
            'id' => $recipeId,
            'status' => 'archived',
        ]);
    }

    public function test_approving_a_suggestion_creates_a_recipe_only_once(): void
    {
        $category = Category::create([
            'name' => 'وجبات رئيسية',
            'slug' => 'main-dishes',
        ]);
        $ingredient = Ingredient::create([
            'name' => 'عدس',
            'normalized_name' => 'عدس',
        ]);
        $manager = User::create([
            'name' => 'Editor',
            'email' => 'reviewer@example.test',
            'password' => 'secret-password',
        ]);
        $token = $manager->createToken('test')->plainTextToken;
        $headers = ['Authorization' => 'Bearer '.$token];
        $suggestion = RecipeSuggestion::create([
            'category_id' => $category->id,
            'author_name' => 'سارة',
            'recipe_name' => 'مجدرة',
            'country' => 'فلسطين',
        ]);
        $suggestion->suggestionIngredients()->create([
            'ingredient_id' => $ingredient->id,
            'quantity' => 'كوب',
            'position' => 0,
        ]);
        $suggestion->steps()->create([
            'step_number' => 1,
            'description' => 'اغسل العدس.',
        ]);

        $this->patchJson("/api/admin/suggestions/{$suggestion->id}/approve", [], $headers)
            ->assertCreated()
            ->assertJsonPath('name', 'مجدرة');

        $this->assertDatabaseHas('recipe_suggestions', [
            'id' => $suggestion->id,
            'status' => 'approved',
            'reviewed_by' => $manager->id,
        ]);
        $this->assertDatabaseHas('recipes', [
            'name' => 'مجدرة',
            'status' => 'published',
        ]);
        $this->assertDatabaseCount('recipes', 1);

        $this->patchJson("/api/admin/suggestions/{$suggestion->id}/approve", [], $headers)
            ->assertStatus(409);
        $this->assertDatabaseCount('recipes', 1);
    }
}
