<?php

namespace Database\Seeders;

use App\Models\FundCategory;
use Illuminate\Database\Seeder;

class FundCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['code' => 'ZKT', 'name' => 'Zakat'],
            ['code' => 'INF', 'name' => 'Infak/Sedekah'],
            ['code' => 'WKF', 'name' => 'Wakaf'],
            ['code' => 'DSKL', 'name' => 'Dana Kemanusiaan / DSKL'],
        ];

        foreach ($categories as $category) {
            FundCategory::updateOrCreate(
                ['code' => $category['code']],
                ['name' => $category['name']]
            );
        }
    }
}
