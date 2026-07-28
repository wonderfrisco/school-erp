<?php
namespace Database\Factories;
use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Factories\Factory;

class InventoryItemFactory extends Factory {
    protected $model = InventoryItem::class;
    public function definition(): array {
        return [
            'name'                => $this->faker->words(2, true),
            'unit_of_measurement' => $this->faker->randomElement(['pieces', 'kg', 'litres', 'boxes']),
            'reorder_level'       => $this->faker->numberBetween(5, 20),
            'description'         => $this->faker->sentence,
            'is_perishable'       => false,
            'is_active'           => true,
        ];
    }
}
