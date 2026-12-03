<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Shoe and hoodie categories, each with a default size chart.
     */
    public function run(): void
    {
        $shoeChart = [
            'headers' => ['EU', 'UK', 'Panjang kaki (cm)'],
            'rows' => [['39', '6', '24.5'], ['40', '6.5', '25'], ['41', '7.5', '26'], ['42', '8', '26.5'], ['43', '9', '27.5'], ['44', '9.5', '28']],
        ];
        $topChart = [
            'headers' => ['Ukuran', 'Lebar dada (cm)', 'Panjang badan (cm)'],
            'rows' => [['S', '52', '66'], ['M', '55', '69'], ['L', '58', '72'], ['XL', '61', '74'], ['XXL', '64', '76']],
        ];

        foreach ([
            ['name' => 'Sneakers', 'slug' => 'sneakers', 'chart' => $shoeChart],
            ['name' => 'Casual Shoes', 'slug' => 'casual-shoes', 'chart' => $shoeChart],
            ['name' => 'Hoodie', 'slug' => 'hoodie', 'chart' => $topChart],
            ['name' => 'Zip Hoodie', 'slug' => 'zip-hoodie', 'chart' => $topChart],
            ['name' => 'Crewneck', 'slug' => 'crewneck', 'chart' => $topChart],
        ] as $row) {
            $category = Category::firstOrCreate(['slug' => $row['slug']], ['name' => $row['name']]);
            $category->sizeChart()->firstOrCreate([], $row['chart']);
        }
    }
}
