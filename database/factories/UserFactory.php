<?php
namespace Database\Factories;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory {
    protected $model = User::class;
    protected static ?string $password;
    public function definition(): array {
        return [
            'name'      => $this->faker->name,
            'email'     => $this->faker->unique()->safeEmail,
            'username'  => $this->faker->unique()->userName,
            'phone'     => '024' . $this->faker->numerify('#######'),
            'password'  => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }
    public function unverified(): static { return $this->state(fn(array $a) => ['email_verified_at' => null]); }
}
