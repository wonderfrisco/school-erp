<?php
namespace Database\Factories;
use App\Models\InventoryBatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class InventoryBatchFactory extends Factory {
    protected $model = InventoryBatch::class;
    public function definition(): array {
        $received = $this->faker->numberBetween(10, 100);
        return [
            'batch_number'      => 'BATCH-' . $this->faker->unique()->numerify('######'),
            'supplier_name'     => $this->faker->company,
            'quantity_received' => $received,
            'quantity_remaining'=> $received,
            'unit_cost'         => $this->faker->randomFloat(2, 1, 50),
            'total_cost'        => 0,
            'received_date'     => $this->faker->date(),
            'received_by'       => User::factory(),
        ];
    }
}
