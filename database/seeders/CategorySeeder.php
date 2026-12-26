<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'وجبات رئيسية',
                'slug' => 'main-dishes',
                'icon' => '🍛',
                'description' => 'أطباق رئيسية للغداء والعشاء.',
            ],
            [
                'name' => 'المقبلات',
                'slug' => 'appetizers',
                'icon' => '🥗',
                'description' => 'مقبلات خفيفة ومنوعة.',
            ],
            [
                'name' => 'الحساء',
                'slug' => 'soups',
                'icon' => '🥣',
                'description' => 'شوربات وحساء ساخن.',
            ],
            [
                'name' => 'السلطات',
                'slug' => 'salads',
                'icon' => '🥬',
                'description' => 'سلطات طازجة وخفيفة.',
            ],
            [
                'name' => 'الحلويات',
                'slug' => 'desserts',
                'icon' => '🍰',
                'description' => 'حلويات ومعجنات حلوة.',
            ],
            [
                'name' => 'المعجنات',
                'slug' => 'pastries',
                'icon' => '🥐',
                'description' => 'معجنات وفطائر بأنواعها.',
            ],
            [
                'name' => 'المشروبات',
                'slug' => 'drinks',
                'icon' => '🥤',
                'description' => 'مشروبات ساخنة وباردة.',
            ],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
