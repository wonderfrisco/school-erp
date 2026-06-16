<?php
namespace Database\Factories;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

class SchoolClassFactory extends Factory {
    protected $model = SchoolClass::class;
    public function definition(): array {
        $level  = $this->faker->randomElement(['shs','jhs','primary']);
        $num    = $this->faker->numberBetween(1,3);
        return ['name'=>strtoupper($level).' '.$num,'level'=>$level,'level_number'=>$num,'capacity'=>45,'is_active'=>true];
    }
}
