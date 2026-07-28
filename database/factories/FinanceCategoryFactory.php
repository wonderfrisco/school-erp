<?php
namespace Database\Factories;
use App\Models\FinanceCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class FinanceCategoryFactory extends Factory {
    protected $model = FinanceCategory::class;
    public function definition(): array {
        return [
            'name'        => $this->faker->words(2, true),
            'type'        => $this->faker->randomElement(['income', 'expense']),
            'description' => $this->faker->sentence,
            'is_active'   => true,
        ];
    }
}
