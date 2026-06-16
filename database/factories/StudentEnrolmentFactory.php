<?php

namespace Database\Factories;

use App\Models\StudentEnrolment;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudentEnrolmentFactory extends Factory
{
    protected $model = StudentEnrolment::class;

    public function definition(): array
    {
        return [
            'status'      => 'enrolled',
            'enrolled_at' => now(),
            'left_at'     => null,
        ];
    }
}
