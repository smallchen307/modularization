<?php

namespace Modules\Content\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Content\Models\Category;

class BlogCategoriesSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => '新聞', 'slug' => 'news',    'sort' => 1],
            ['name' => '教學', 'slug' => 'tutorial','sort' => 2],
            ['name' => '觀點', 'slug' => 'opinion', 'sort' => 3],
        ] as $row) {
            Category::firstOrCreate(['slug' => $row['slug']], $row + ['is_active' => true]);
        }
    }
}
