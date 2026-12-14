<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PatelShoeSeeder::class,
            CatalogOptionsSeeder::class,
            BrandSeeder::class,
            ArticleSeeder::class,
        ]);
    }
}
