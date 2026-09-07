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
            ['name' => 'Food Runner', 'slug' => 'food-runner', 'icon' => 'food',  'type' => 'service'],
            ['name' => 'Printing',    'slug' => 'printing',    'icon' => 'print', 'type' => 'service'],
            ['name' => 'Transport',   'slug' => 'transport',   'icon' => 'car',   'type' => 'service'],
            ['name' => 'Goods',       'slug' => 'goods',       'icon' => 'box',   'type' => 'product'],
        ];

        foreach ($categories as $category) {
            // Keyed on slug so re-running the seeder does not create duplicates.
            Category::updateOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
