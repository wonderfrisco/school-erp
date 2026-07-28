<?php
namespace Database\Factories;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SchoolFactory extends Factory {
    protected $model = School::class;
    public function definition(): array {
        $name = $this->faker->company . ' School';
        return [
            'name'       => $name,
            'slug'       => Str::slug($name) . '-' . $this->faker->unique()->numberBetween(1,9999),
            'email'      => $this->faker->companyEmail,
            'phone'      => '024' . $this->faker->numerify('#######'),
            'address'    => $this->faker->address,
            'is_active'  => true,
            'sms_gateway'=> 'arkesel',
            'school_status' => $this->faker->randomElement(['mixed', 'day', 'boarding']),
        ];
    }
}
