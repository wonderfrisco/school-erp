<?php
namespace Database\Factories;
use App\Models\House;
use Illuminate\Database\Eloquent\Factories\Factory;

class HouseFactory extends Factory {
    protected $model = House::class;
    public function definition(): array {
        return [
            'name'          => $this->faker->unique()->word . ' House',
            'gender'        => $g = $this->faker->randomElement(['male','female','mixed']),
            'gender_id'     => \App\Models\Gender::idFrom($g),
            'capacity'      => $this->faker->numberBetween(60,120),
            'current_count' => 0,
            'is_closed'     => false,
        ];
    }
}
