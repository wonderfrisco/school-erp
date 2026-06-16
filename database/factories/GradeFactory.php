<?php
namespace Database\Factories;
use App\Models\Grade;
use Illuminate\Database\Eloquent\Factories\Factory;

class GradeFactory extends Factory {
    protected $model = Grade::class;
    public function definition(): array {
        $cs = $this->faker->numberBetween(0,30);
        $es = $this->faker->numberBetween(0,70);
        $total = $cs + $es;
        $grade = Grade::computeGrade($total);
        return ['class_score'=>$cs,'exam_score'=>$es,'total_score'=>$total,'grade'=>$grade,'is_locked'=>false];
    }
}
