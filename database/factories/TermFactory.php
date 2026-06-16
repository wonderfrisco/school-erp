<?php
namespace Database\Factories;
use App\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

class TermFactory extends Factory {
    protected $model = Term::class;
    public function definition(): array {
        $start = $this->faker->dateTimeBetween('-6 months','now');
        return [
            'name'       => $this->faker->randomElement(['Term 1','Term 2','Term 3']),
            'start_date' => $start->format('Y-m-d'),
            'end_date'   => date('Y-m-d', strtotime('+3 months', $start->getTimestamp())),
            'is_active'  => false,
        ];
    }
}
