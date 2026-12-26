<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Recipe;
use App\Services\IngredientCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RecipeSeeder extends Seeder
{
    public function run(IngredientCatalog $catalog): void
    {
        // تعمل مرة واحدة فقط: إذا وُجدت أي وصفة (حتى المؤرشفة) لا نضيف شيئًا
        if (Recipe::query()->exists()) {
            return;
        }

        $recipes = [
            [
                'name' => 'مجدرة',
                'country' => 'فلسطين',
                'category' => 'main-dishes',
                'image' => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=600',
                'time' => 40,
                'servings' => 4,
                'ingredients' => [
                    ['عدس', 'كوب'],
                    ['أرز', 'نصف كوب'],
                    ['بصل', 'حبتان'],
                    ['زيت زيتون', 'ملعقتان'],
                ],
                'steps' => [
                    'اغسل العدس جيدًا.',
                    'اسلق العدس في الماء حتى ينضج جزئيًا.',
                    'أضف الأرز واترك المكونات حتى تنضج.',
                    'حمّر البصل بزيت الزيتون.',
                    'قدّم المجدرة مع البصل المحمّر.',
                ],
            ],
            [
                'name' => 'شكشوكة',
                'country' => 'بلاد الشام',
                'category' => 'main-dishes',
                'image' => 'https://images.unsplash.com/photo-1590412200988-a436970781fa?w=600',
                'time' => 20,
                'servings' => 2,
                'ingredients' => [
                    ['بيض', 'حبتان'],
                    ['بندورة', 'حبتان'],
                    ['بصل', 'حبة'],
                    ['فلفل أخضر', 'حبة'],
                ],
                'steps' => [
                    'قطّع البصل والفلفل والبندورة.',
                    'قلّب البصل والفلفل في الزيت.',
                    'أضف البندورة واتركها حتى تنضج.',
                    'أضف البيض واتركه حتى يستوي.',
                ],
            ],
            [
                'name' => 'سلطة خضار',
                'country' => 'بلاد الشام',
                'category' => 'salads',
                'image' => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=600',
                'time' => 15,
                'servings' => 3,
                'ingredients' => [
                    ['خيار', 'حبتان'],
                    ['بندورة', 'حبتان'],
                    ['خس', 'بعض الأوراق'],
                    ['ليمون', 'حبة'],
                ],
                'steps' => [
                    'اغسل الخضروات جيدًا.',
                    'قطّع الخضروات إلى قطع صغيرة.',
                    'أضف عصير الليمون.',
                    'اخلط المكونات وقدّم السلطة.',
                ],
            ],
            [
                'name' => 'شوربة العدس',
                'country' => 'المطبخ العربي',
                'category' => 'soups',
                'image' => 'https://images.unsplash.com/photo-1547592180-85f173990554?w=600',
                'time' => 35,
                'servings' => 4,
                'ingredients' => [
                    ['عدس', 'كوب'],
                    ['جزر', 'حبة'],
                    ['بصل', 'حبة'],
                    ['كمون', 'ملعقة صغيرة'],
                ],
                'steps' => [
                    'اغسل العدس جيدًا.',
                    'قطّع الجزر والبصل.',
                    'ضع المكونات في قدر مع الماء.',
                    'اتركها حتى تنضج.',
                    'اخلط الشوربة وقدّمها ساخنة.',
                ],
            ],
            [
                'name' => 'كيكة الشوكولاتة',
                'country' => 'عالمي',
                'category' => 'desserts',
                'image' => 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=600',
                'time' => 50,
                'servings' => 8,
                'ingredients' => [
                    ['طحين', 'كوبان'],
                    ['بيض', 'حبتان'],
                    ['سكر', 'كوب'],
                    ['كاكاو', 'نصف كوب'],
                ],
                'steps' => [
                    'اخلط المكونات الجافة.',
                    'أضف البيض وباقي المكونات السائلة.',
                    'اخلط حتى يتجانس الخليط.',
                    'اخبز الكيكة حتى تنضج.',
                ],
            ],
            [
                'name' => 'فطائر الجبن',
                'country' => 'بلاد الشام',
                'category' => 'main-dishes',
                'image' => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=600',
                'time' => 45,
                'servings' => 6,
                'ingredients' => [
                    ['طحين', 'ثلاثة أكواب'],
                    ['جبنة', 'كوب'],
                    ['خميرة', 'ملعقة صغيرة'],
                    ['حليب', 'كوب'],
                ],
                'steps' => [
                    'اخلط الطحين والخميرة.',
                    'أضف الحليب واعجن المكونات.',
                    'اترك العجين حتى يتخمر.',
                    'احشُ العجين بالجبنة.',
                    'اخبز الفطائر حتى تتحمر.',
                ],
            ],
        ];

        DB::transaction(function () use ($recipes, $catalog): void {
            foreach ($recipes as $data) {
                $recipe = new Recipe([
                    'category_id' => Category::query()->where('slug', $data['category'])->firstOrFail()->id,
                    'name' => $data['name'],
                    'country' => $data['country'],
                    'image_url' => $data['image'],
                    'preparation_time_minutes' => $data['time'],
                    'servings' => $data['servings'],
                ]);
                $recipe->status = 'published';
                $recipe->save();

                foreach ($data['ingredients'] as $position => [$name, $quantity]) {
                    $recipe->recipeIngredients()->create([
                        'ingredient_id' => $catalog->resolveOrCreate($name)->id,
                        'quantity' => $quantity,
                        'position' => $position,
                    ]);
                }

                foreach ($data['steps'] as $position => $description) {
                    $recipe->steps()->create([
                        'step_number' => $position + 1,
                        'description' => $description,
                    ]);
                }
            }
        });
    }
}
