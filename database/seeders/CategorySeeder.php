<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * The four categories from the approved prototype. Icon keys match the
     * design system, and only Goods is a product category.
     */
    public function run(): void
    {
        $categories = [
            ['categoryName' => 'Food Runner', 'categorySlug' => 'food-runner', 'categoryIcon' => 'food',  'categoryType' => 'service'],
            ['categoryName' => 'Printing',    'categorySlug' => 'printing',    'categoryIcon' => 'print', 'categoryType' => 'service'],
            ['categoryName' => 'Transport',   'categorySlug' => 'transport',   'categoryIcon' => 'car',   'categoryType' => 'service'],
            ['categoryName' => 'Goods',       'categorySlug' => 'goods',       'categoryIcon' => 'box',   'categoryType' => 'product'],
        ];

        foreach ($categories as $category) {
            // Keyed on slug so re-running the seeder does not create duplicates.
            Category::updateOrCreate(['categorySlug' => $category['categorySlug']], $category);
        }
    }
}
