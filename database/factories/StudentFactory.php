<?php
namespace Database\Factories;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudentFactory extends Factory {
    protected $model = Student::class;
    public function definition(): array {
        $gender = $this->faker->randomElement(['male','female']);
        return [
            'full_name'        => $this->faker->name($gender),
            'gender'           => \App\Enums\Gender::from($gender),
            'date_of_birth'    => $this->faker->dateTimeBetween('-20 years', '-15 years')->format('Y-m-d'),
            'contact'          => '024' . $this->faker->numerify('#######'),
            'index_number'     => 'STU-' . $this->faker->unique()->numerify('######'),
            'admission_status' => 'admitted',
            'is_active'        => true,
            'status'           => $this->faker->randomElement(['Day','Boarding']),
            'program'          => $this->faker->randomElement(['General Science','Business','Visual Arts','General Arts']),
            'nationality'      => 'Ghanaian',
        ];
    }
}
