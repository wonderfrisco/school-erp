<?php
namespace Database\Factories;
use App\Models\Grade;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class GradeFactory extends Factory {
    protected $model = Grade::class;
    public function definition(): array {
        $cs = $this->faker->numberBetween(0,30);
        $es = $this->faker->numberBetween(0,70);
        // total_score is a stored generated column (class_score + exam_score) — never set it directly.
        $grade = Grade::computeGrade($cs + $es);
        return ['class_score'=>$cs,'exam_score'=>$es,'grade'=>$grade,'is_locked'=>false,'entered_by'=>User::factory()];
    }
}
