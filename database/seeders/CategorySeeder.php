<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Seed the category defaults.
     */
    public function run(): void
    {
        $categories = [
            'Flower Plants',
            'Indoor Plants',
            'Outdoor Plants',
            'Vegetable Plants',
            'Fertilizer',
            'Pots',
            'Soil / Compost',
            'Seeds',
            'Gardening Tools',
            'Other Items',
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['code' => Str::upper(Str::slug($category, '-'))],
                [
                    'name' => $category,
                    'description' => null,
                    'status' => true,
                ],
            );
        }
    }
}
