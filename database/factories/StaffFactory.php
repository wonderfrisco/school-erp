<?php
namespace Database\Factories;
use App\Models\Staff;
use Illuminate\Database\Eloquent\Factories\Factory;

class StaffFactory extends Factory {
    protected $model = Staff::class;
    public function definition(): array {
        $gender = $this->faker->randomElement(['male','female']);
        return [
            'full_name'       => $this->faker->name($gender),
            'gender'          => \App\Enums\Gender::from($gender),
            'phone_number'    => '024' . $this->faker->numerify('#######'),
            'email'           => $this->faker->unique()->safeEmail,
            'employment_type' => $this->faker->randomElement(['teaching','non-teaching']),
            'status'          => 'active',
            'staff_number'    => 'STAFF-' . $this->faker->unique()->numerify('####'),
            'joining_date'    => $this->faker->dateTimeBetween('-10 years','-1 year')->format('Y-m-d'),
            'department'      => $this->faker->randomElement(['Science','Mathematics','Languages','Social Studies','ICT']),
        ];
    }
}
