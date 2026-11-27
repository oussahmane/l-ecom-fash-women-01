<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['slug' => 'robe', 'fr' => 'Robe', 'ar' => 'فستان', 'sort_order' => 1],
            ['slug' => 'pantalon', 'fr' => 'Pantalon', 'ar' => 'بنطلون', 'sort_order' => 2],
            ['slug' => 'jupe', 'fr' => 'Jupe', 'ar' => 'تنورة', 'sort_order' => 3],
            ['slug' => 'pull', 'fr' => 'Pull', 'ar' => 'كنزة', 'sort_order' => 4],
            ['slug' => 'ensemble', 'fr' => 'Ensemble', 'ar' => 'طقم', 'sort_order' => 5],
            ['slug' => 'chemise', 'fr' => 'Chemise', 'ar' => 'قميص', 'sort_order' => 6],
            ['slug' => 'vest', 'fr' => 'Vest', 'ar' => 'صدرية', 'sort_order' => 7],
        ];

        foreach ($categories as $category) {
            $record = Category::withTrashed()->firstOrNew(['slug' => $category['slug']]);

            if ($record->exists) {
                continue;
            }

            $record->fill([
                'name' => ['fr' => $category['fr'], 'ar' => $category['ar']],
                'is_active' => true,
                'sort_order' => $category['sort_order'],
            ])->save();
        }

        Category::forgetCache();
    }
}
