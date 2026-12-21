<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecipePublicApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_published_recipes_in_frontend_shape(): void
    {
        $category = Category::create([
            'name' => 'وجبات رئيسية',
            'slug' => 'main-dishes',
        ]);
        $ingredient = Ingredient::create([
            'name' => 'عدس',
            'normalized_name' => 'عدس',
        ]);
        $recipe = Recipe::create([
            'category_id' => $category->id,
            'name' => 'مجدرة',
            'country' => 'فلسطين',
            'image_url' => 'https://example.test/mujaddara.jpg',
            'preparation_time_minutes' => 40,
            'servings' => 4,
        ]);
        $recipe->ingredients()->attach($ingredient->id, [
            'quantity' => 'كوب',
            'position' => 0,
        ]);
        $recipe->steps()->createMany([
            ['step_number' => 2, 'description' => 'أضف الأرز.'],
            ['step_number' => 1, 'description' => 'اغسل العدس.'],
        ]);

        $draft = Recipe::create([
            'category_id' => $category->id,
            'name' => 'مسودة',
            'preparation_time_minutes' => 10,
            'servings' => 2,
        ]);
        $draft->status = 'draft';
        $draft->save();

        $this->getJson('/api/recipes')
            ->assertOk()
            ->assertExactJson([
                [
                    'id' => $recipe->id,
                    'name' => 'مجدرة',
                    'country' => 'فلسطين',
                    'category' => 'main-dishes',
                    'categoryName' => 'وجبات رئيسية',
                    'image' => 'https://example.test/mujaddara.jpg',
                    'preparationTime' => 40,
                    'servings' => 4,
                    'ingredients' => [
                        ['name' => 'عدس', 'quantity' => 'كوب'],
                    ],
                    'instructions' => ['اغسل العدس.', 'أضف الأرز.'],
                ],
            ]);
    }

    public function test_show_returns_not_found_for_unpublished_recipes(): void
    {
        $category = Category::create([
            'name' => 'وجبات رئيسية',
            'slug' => 'main-dishes',
        ]);
        $recipe = Recipe::create([
            'category_id' => $category->id,
            'name' => 'مسودة',
            'preparation_time_minutes' => 10,
            'servings' => 2,
        ]);
        $recipe->status = 'draft';
        $recipe->save();

        $this->getJson("/api/recipes/{$recipe->id}")
            ->assertNotFound();
    }
}
