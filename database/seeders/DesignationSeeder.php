<?php

namespace Database\Seeders;

use App\Models\Designation;
use App\Models\Department;
use Illuminate\Database\Seeder;

class DesignationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        $designations = [
            'Manager',
            'Senior Manager',
            'Director',
            'Team Lead',
            'Senior Executive',
            'Executive',
            'Associate',
            'Senior Associate',
            'Assistant Manager',
            'Coordinator',
            'Specialist',
            'Analyst',
            'Senior Analyst',
            'Officer',
            'Intern',
        ];

        $departmentIds = Department::pluck('id')->toArray();

        foreach ($designations as $index => $name) {
            Designation::factory()->create([
                'name' => $name,
                'code' => strtoupper(preg_replace('/\s+/', '', substr($name, 0, 3))).str_pad($index + 1, 2, '0', STR_PAD_LEFT),
                'department_id' => empty($departmentIds) ? null : $departmentIds[array_rand($departmentIds)],
                'description' => fake()->sentence(),
                'status' => 1,
            ]);
        }
    }
}
