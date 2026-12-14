<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    
    public function run(): void
    {
        $departments = [
            'Human Resources',
            'Finance',
            'Information Technology',
            'Sales',
            'Marketing',
            'Operations',
            'Customer Support',
            'Legal',
            'Procurement',
            'Research & Development',
            'Quality Assurance',
            'Administration',
            'Business Development',
            'Communications',
        ];

        $branchIds = Branch::pluck('id')->toArray();

        foreach ($departments as $index => $name) {
            Department::factory()->create([
                'name' => $name,
                'code' => strtoupper(preg_replace('/\s+/', '', substr($name, 0, 3))).str_pad($index + 1, 2, '0', STR_PAD_LEFT),
                'branch_id' => empty($branchIds) ? null : $branchIds[array_rand($branchIds)],
                'description' => fake()->sentence(),
                'status' => 1,
            ]);
        }
    }
}
