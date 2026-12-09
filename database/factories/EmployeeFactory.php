<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_code' => fake()->unique()->numerify('EMP###'),
            'name' => fake()->name(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'gender' => fake()->randomElement(['Male', 'Female', 'Other']),
            'date_of_joining' => fake()->dateTimeBetween('-2 years', 'today')->format('Y-m-d'),
            'date_of_birth' => fake()->dateTimeBetween('-50 years', '-18 years')->format('Y-m-d'),
            'branch_id' => null,
            'department_id' => null,
            'designation_id' => null,
            'employment_type' => fake()->randomElement(['Full-time', 'Part-time', 'Contract']),
            'base_salary' => fake()->randomElement([30000, 35000, 40000, 45000, 50000, 55000, 60000]),
            'login_status' => 1,
            'password' => Hash::make('password'),
        ];
    }
}
