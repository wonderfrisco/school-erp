<?php
namespace Database\Factories;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubjectFactory extends Factory {
    protected $model = Subject::class;
    public function definition(): array {
        $subjects = [['Mathematics','MATH'],['English Language','ENG'],['Integrated Science','SCI'],['Social Studies','SOC'],['Physics','PHY'],['Chemistry','CHEM'],['Biology','BIO'],['Elective Mathematics','EMATH']];
        [$name, $code] = $this->faker->unique()->randomElement($subjects);
        return ['name'=>$name,'code'=>$code,'type'=>in_array($code,['MATH','ENG','SCI','SOC'])?'core':'elective','level'=>'shs','is_active'=>true];
    }
}
