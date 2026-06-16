<?php
namespace Database\Factories;
use App\Models\InventoryIssuance;
use Illuminate\Database\Eloquent\Factories\Factory;

class InventoryIssuanceFactory extends Factory {
    protected $model = InventoryIssuance::class;
    public function definition(): array {
        return [
            'name'        => $this->faker->words(2, true),
            'description' => $this->faker->sentence,
            'amount'      => $this->faker->randomFloat(2, 10, 1000),
            'quantity'    => $this->faker->numberBetween(1, 100),
            'quantity_received'  => $this->faker->numberBetween(10, 100),
            'quantity_remaining' => $this->faker->numberBetween(0, 50),
            'received_date'      => $this->faker->date,
            'type'        => 'income',
            'is_active'   => true,
            'unit_of_measurement' => 'pieces',
            'reorder_level'       => 5,
            'is_perishable'       => false,
            'payment_method'      => 'cash',
            'payer_name'          => $this->faker->name,
            'payment_date'        => $this->faker->date,
            'expense_date'        => $this->faker->date,
            'receipt_number'      => 'RCP-' . $this->faker->unique()->numerify('####'),
        ];
    }
}
