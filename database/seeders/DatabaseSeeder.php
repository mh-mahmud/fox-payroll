<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            BranchSeeder::class,      // 10 branches
            BangladeshPublicHolidays2027Seeder::class,
            DepartmentSeeder::class,  // 14 departments
            DesignationSeeder::class, // 15 designations
            EmployeeSeeder::class,    // 200 employees
            AttendanceRecordSeeder::class,
        ]);
    }
}
