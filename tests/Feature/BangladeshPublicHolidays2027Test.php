<?php

namespace Tests\Feature;

use App\Http\Controllers\OrganizationController;
use Database\Seeders\BangladeshPublicHolidays2027Seeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BangladeshPublicHolidays2027Test extends TestCase
{
    private string $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalConnection = config('database.default');
        config([
            'database.default' => 'holidays_test',
            'database.connections.holidays_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('holidays_test');

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('branch_name');
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('address')->nullable();
            $table->boolean('status')->default(true);
        });
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('status')->default(true);
        });
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
            $table->date('holiday_date')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('status')->default(true);
            $table->string('category')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->json('branch_ids')->nullable();
            $table->boolean('is_recurring')->default(false);
            $table->boolean('is_paid')->default(false);
            $table->timestamps();
        });

        DB::table('branches')->insert([
            ['id' => 1, 'branch_name' => 'Dhaka Office', 'city' => 'Dhaka', 'status' => 1],
            ['id' => 2, 'branch_name' => 'Rangamati Office', 'city' => 'Rangamati', 'status' => 1],
            ['id' => 3, 'branch_name' => 'Khagrachhari Office', 'city' => 'Khagrachhari', 'status' => 1],
            ['id' => 4, 'branch_name' => 'Bandarban Office', 'city' => 'Bandarban', 'status' => 1],
            ['id' => 5, 'branch_name' => 'Inactive Branch', 'city' => 'Dhaka', 'status' => 0],
        ]);
    }

    protected function tearDown(): void
    {
        DB::purge('holidays_test');
        config(['database.default' => $this->originalConnection]);

        parent::tearDown();
    }

    public function test_it_seeds_all_2027_holiday_days_idempotently_and_lists_them_by_default(): void
    {
        DB::table('holidays')->insert([
            'name' => 'Existing holiday',
            'holiday_date' => '2026-01-01',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $seeder = new BangladeshPublicHolidays2027Seeder;
        $seeder->run();
        $seeder->run();

        $this->assertSame(29, DB::table('holidays')->whereYear('holiday_date', 2027)->count());
        $this->assertSame(2, DB::table('holidays')->whereDate('holiday_date', '2027-05-20')->count());
        $regionalHoliday = DB::table('holidays')->where('name', 'Chaitra Sankranti')->first();
        $this->assertSame(['2', '3', '4'], json_decode($regionalHoliday->branch_ids, true));

        $view = app(OrganizationController::class)->index(Request::create('/holidays', 'GET'), 'holidays');
        $this->assertCount(30, $view->getData()['items']->items());
    }
}
