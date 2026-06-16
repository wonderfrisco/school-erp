<?php
namespace Database\Factories;
use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

class AcademicYearFactory extends Factory {
    protected $model = AcademicYear::class;
    public function definition(): array {
        $start = $this->faker->dateTimeBetween('-2 years','now');
        return [
            'name'       => $start->format('Y') . '/' . ($start->format('Y') + 1),
            'start_date' => $start->format('Y-m-d'),
            'end_date'   => date('Y-m-d', strtotime('+1 year', $start->getTimestamp())),
            'is_active'  => false,
        ];
    }
}
