<?php

namespace Tests\Feature;

use App\Http\Controllers\ShiftController;
use App\Models\Shift;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ShiftManagementTest extends TestCase
{
    private string $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalConnection = config('database.default');
        config([
            'database.default' => 'shifts_test',
            'database.connections.shifts_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('shifts_test');

        Schema::connection('shifts_test')->create('shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('break_duration')->default(60);
            $table->time('break_start_time')->nullable();
            $table->time('break_end_time')->nullable();
            $table->unsignedSmallInteger('grace_period')->default(15);
            $table->boolean('is_night_shift')->default(false);
            $table->string('status')->default('active');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        DB::purge('shifts_test');
        config(['database.default' => $this->originalConnection]);

        parent::tearDown();
    }

    public function test_it_creates_and_updates_shifts_with_details_and_status(): void
    {
        $controller = app(ShiftController::class);
        $data = [
            'name' => 'Night Shift',
            'description' => 'Overnight operations shift',
            'start_time' => '22:00',
            'end_time' => '07:00',
            'break_duration' => 60,
            'break_start_time' => '02:00',
            'break_end_time' => '03:00',
            'grace_period' => 15,
            'is_night_shift' => 1,
            'status' => 'active',
        ];

        $createResponse = $controller->store(Request::create('/shifts', 'POST', $data));
        $shift = Shift::where('name', 'Night Shift')->firstOrFail();

        $this->assertSame(200, $createResponse->getStatusCode());
        $this->assertSame('Night Shift', $shift->type);
        $this->assertSame(8.0, $shift->working_hours);
        $this->assertSame('02:00', substr($shift->break_start_time, 0, 5));
        $this->assertSame('03:00', substr($shift->break_end_time, 0, 5));
        $this->assertSame(15, $shift->grace_period);

        $data['id'] = $shift->id;
        $data['name'] = 'Night Shift Updated';
        $data['status'] = 'inactive';
        $data['is_night_shift'] = 0;
        $updateResponse = $controller->store(Request::create('/shifts', 'POST', $data));

        $this->assertSame(200, $updateResponse->getStatusCode());
        $this->assertDatabaseHas('shifts', [
            'id' => $shift->id,
            'name' => 'Night Shift Updated',
            'status' => 'inactive',
            'is_night_shift' => 0,
        ], 'shifts_test');
    }

    public function test_it_rejects_invalid_shift_status_and_incomplete_break_times(): void
    {
        $data = [
            'name' => 'Invalid Shift',
            'start_time' => '09:00',
            'end_time' => '18:00',
            'break_duration' => 60,
            'break_start_time' => '12:00',
            'grace_period' => 15,
            'status' => 'paused',
        ];

        try {
            app(ShiftController::class)->store(Request::create('/shifts', 'POST', $data));
            $this->fail('Invalid shift data must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
            $this->assertArrayHasKey('break_end_time', $exception->errors());
        }
    }

    public function test_shift_list_filters_by_name_type_and_status(): void
    {
        Shift::create([
            'name' => 'Morning Shift',
            'start_time' => '09:00',
            'end_time' => '18:00',
            'break_duration' => 60,
            'grace_period' => 15,
            'is_night_shift' => false,
            'status' => 'active',
        ]);
        Shift::create([
            'name' => 'Night Shift',
            'start_time' => '22:00',
            'end_time' => '07:00',
            'break_duration' => 60,
            'grace_period' => 15,
            'is_night_shift' => true,
            'status' => 'inactive',
        ]);

        $view = app(ShiftController::class)->index(Request::create('/shifts', 'GET', [
            'search' => 'Night',
            'type' => 'night',
            'status' => 'inactive',
        ]));
        $data = $view->getData();

        $this->assertSame(['Night Shift'], $data['shifts']->getCollection()->pluck('name')->all());
        $this->assertSame(2, $data['counts']['total']);
        $this->assertSame(1, $data['counts']['night']);
    }
}
