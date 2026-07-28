<?php
namespace Database\Factories;
use App\Models\InventoryCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class InventoryCategoryFactory extends Factory {
    protected $model = InventoryCategory::class;
    public function definition(): array {
        return [
            'name'        => $this->faker->words(2, true),
            'type'        => $this->faker->randomElement(['perishable', 'non_perishable']),
            'description' => $this->faker->sentence,
            'is_active'   => true,
        ];
    }
}
