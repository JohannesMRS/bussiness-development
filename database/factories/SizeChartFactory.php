<?php

namespace Database\Factories;

use App\Models\SizeChart;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SizeChart>
 */
class SizeChartFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'headers' => ['EU', 'Panjang kaki (cm)'],
            'rows' => [['40', '25'], ['41', '25.7'], ['42', '26.5']],
        ];
    }
}
