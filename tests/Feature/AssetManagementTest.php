<?php

namespace Tests\Feature;

use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetTypeController;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Department;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AssetManagementTest extends TestCase
{
    private string $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalConnection = config('database.default');
        config([
            'database.default' => 'asset_test',
            'database.connections.asset_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('asset_test');

        $schema = Schema::connection('asset_test');
        $schema->create('menus', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name');
            $table->string('sub_name')->nullable();
            $table->boolean('show_in_menu')->default(true);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });
        $schema->create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('employee_code')->nullable();
            $table->string('email')->nullable();
            $table->string('profile_image')->nullable();
            $table->string('employment_status')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->timestamps();
        });
        $schema->create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        $migration = require database_path('migrations/2026_12_15_000001_create_asset_management_tables.php');
        $migration->up();
        $assetDetailsMigration = require database_path('migrations/2026_12_15_000005_expand_assets_with_asset_details.php');
        $assetDetailsMigration->up();
        $this->assertDatabaseHas('menus', ['sub_name' => 'assets-list', 'name' => 'Assets'], 'asset_test');
        $this->assertDatabaseHas('menus', ['sub_name' => 'asset-types.index', 'name' => 'Asset Types'], 'asset_test');
    }

    protected function tearDown(): void
    {
        DB::purge('asset_test');
        config(['database.default' => $this->originalConnection]);

        parent::tearDown();
    }

    public function test_it_assigns_and_returns_an_asset_while_preserving_the_assignment_history(): void
    {
        $departmentId = $this->makeDepartment();
        $employee = Employee::create([
            'name' => 'Test Employee',
            'employee_code' => 'EMP-01',
            'email' => 'employee@example.test',
            'department_id' => $departmentId,
        ]);
        $asset = $this->makeAsset();

        $assignResponse = app(AssetController::class)->assign(
            Request::create('/assets/'.$asset->id.'/assign', 'POST', [
                'department_id' => $departmentId,
                'employee_id' => $employee->id,
                'checkout_date' => '2026-12-15',
                'expected_return_date' => '2026-12-20',
                'checkout_condition' => 'Good',
                'checkout_notes' => 'Project checkout',
            ]),
            $asset
        );

        $this->assertSame(302, $assignResponse->getStatusCode());
        $asset->refresh();
        $this->assertSame('Assigned', $asset->status);
        $this->assertSame($employee->id, $asset->currentAssignment->employee_id);
        $this->assertDatabaseHas('asset_assignments', [
            'asset_id' => $asset->id,
            'employee_id' => $employee->id,
            'checkin_date' => null,
        ], 'asset_test');

        $returnResponse = app(AssetController::class)->returnAsset(
            Request::create('/assets/'.$asset->id.'/return', 'POST', [
                'checkin_date' => '2026-12-18',
                'checkin_condition' => 'Fair',
                'checkin_notes' => 'Minor wear',
            ]),
            $asset
        );

        $this->assertSame(302, $returnResponse->getStatusCode());
        $asset->refresh();
        $this->assertSame('Available', $asset->status);
        $this->assertSame('Fair', $asset->condition);
        $this->assertDatabaseHas('asset_assignments', [
            'asset_id' => $asset->id,
            'checkin_date' => '2026-12-18 00:00:00',
            'checkin_condition' => 'Fair',
        ], 'asset_test');
    }

    public function test_it_schedules_and_completes_maintenance_before_releasing_an_asset(): void
    {
        $asset = $this->makeAsset();

        $scheduleResponse = app(AssetController::class)->scheduleMaintenance(
            Request::create('/assets/'.$asset->id.'/maintenance', 'POST', [
                'maintenance_type' => 'Repair',
                'start_date' => '2026-12-16',
                'end_date' => '2026-12-17',
                'cost' => 250,
                'details' => 'Replace damaged cable',
                'supplier' => 'Service Co',
            ]),
            $asset
        );

        $this->assertSame(302, $scheduleResponse->getStatusCode());
        $this->assertSame('Under Maintenance', $asset->fresh()->status);

        $completeResponse = app(AssetController::class)->completeMaintenance($asset);

        $this->assertSame(302, $completeResponse->getStatusCode());
        $this->assertSame('Available', $asset->fresh()->status);
        $this->assertDatabaseHas('asset_maintenances', [
            'asset_id' => $asset->id,
            'status' => 'Completed',
        ], 'asset_test');
    }

    public function test_maintenance_type_must_be_one_of_the_supported_options(): void
    {
        $asset = $this->makeAsset();

        try {
            app(AssetController::class)->scheduleMaintenance(
                Request::create('/assets/'.$asset->id.'/maintenance', 'POST', [
                    'maintenance_type' => 'Inspection',
                    'start_date' => '2026-12-16',
                    'end_date' => '2026-12-17',
                    'cost' => 100,
                    'details' => 'Inspect the asset',
                ]),
                $asset
            );
            $this->fail('Unsupported maintenance types must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('maintenance_type', $exception->errors());
        }

        $this->assertSame('Available', $asset->fresh()->status);
        $this->assertDatabaseCount('asset_maintenances', 0, 'asset_test');
    }

    public function test_a_damaged_asset_cannot_be_assigned(): void
    {
        $departmentId = $this->makeDepartment();
        $employee = Employee::create([
            'name' => 'Test Employee',
            'employee_code' => 'EMP-01',
            'email' => 'employee@example.test',
            'employment_status' => 'Active',
            'department_id' => $departmentId,
        ]);
        $asset = $this->makeAsset();
        $asset->update(['condition' => 'Damaged']);

        app(AssetController::class)->assign(
            Request::create('/assets/'.$asset->id.'/assign', 'POST', [
                'department_id' => $departmentId,
                'employee_id' => $employee->id,
                'checkout_date' => '2026-12-15',
                'expected_return_date' => '2026-12-20',
                'checkout_condition' => 'Damaged',
            ]),
            $asset
        );

        $this->assertSame('Available', $asset->fresh()->status);
        $this->assertDatabaseCount('asset_assignments', 0, 'asset_test');
    }

    public function test_it_rejects_assignment_when_employee_is_not_in_the_selected_department(): void
    {
        $selectedDepartmentId = $this->makeDepartment('Selected Department');
        $employeeDepartmentId = $this->makeDepartment('Employee Department');
        $employee = Employee::create([
            'name' => 'Test Employee',
            'employee_code' => 'EMP-01',
            'employment_status' => 'Active',
            'department_id' => $employeeDepartmentId,
        ]);
        $asset = $this->makeAsset();

        try {
            app(AssetController::class)->assign(
                Request::create('/assets/'.$asset->id.'/assign', 'POST', [
                    'department_id' => $selectedDepartmentId,
                    'employee_id' => $employee->id,
                    'checkout_date' => '2026-12-15',
                    'expected_return_date' => '2026-12-20',
                    'checkout_condition' => 'Good',
                ]),
                $asset
            );
            $this->fail('An employee from another department must not be assigned.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('employee_id', $exception->errors());
        }

        $this->assertDatabaseCount('asset_assignments', 0, 'asset_test');
    }

    public function test_asset_assignment_loads_employees_for_the_selected_department(): void
    {
        $departmentId = $this->makeDepartment();
        $department = Department::findOrFail($departmentId);
        $employee = Employee::create([
            'name' => 'Test Employee',
            'employee_code' => 'EMP-01',
            'employment_status' => 'Active',
            'department_id' => $departmentId,
        ]);

        $view = app(AssetController::class)->index(Request::create('/assets-list'));
        $data = $view->getData();
        $response = app(AssetController::class)->employeesByDepartment($department);

        $this->assertSame([$departmentId], $data['departments']->pluck('id')->all());
        $this->assertSame([$employee->id], array_column($response->getData(true), 'id'));
    }

    public function test_employee_endpoint_returns_eligible_employees_from_the_selected_department(): void
    {
        $departmentId = $this->makeDepartment('Selected Department');
        $otherDepartmentId = $this->makeDepartment('Other Department');
        $selectedEmployee = Employee::create([
            'name' => 'Selected Employee',
            'employee_code' => 'EMP-01',
            'department_id' => $departmentId,
        ]);
        $activeEmployee = Employee::create([
            'name' => 'Active Employee',
            'employment_status' => 'Active',
            'department_id' => $departmentId,
        ]);
        Employee::create([
            'name' => 'Inactive Employee',
            'employment_status' => 'Inactive',
            'department_id' => $departmentId,
        ]);
        Employee::create([
            'name' => 'Other Department Employee',
            'employment_status' => 'Active',
            'department_id' => $otherDepartmentId,
        ]);

        $response = app(AssetController::class)->employeesByDepartment(Department::findOrFail($departmentId));

        $this->assertSame(
            [$activeEmployee->id, $selectedEmployee->id],
            array_column($response->getData(true), 'id')
        );
    }

    public function test_it_creates_and_updates_asset_types_and_asset_records(): void
    {
        $typeResponse = app(AssetTypeController::class)->store(
            Request::create('/asset-types', 'POST', [
                'name' => 'Furniture',
                'description' => 'Office furniture',
            ])
        );
        $assetType = AssetType::where('name', 'Furniture')->firstOrFail();
        $this->assertSame(302, $typeResponse->getStatusCode());

        $assetResponse = app(AssetController::class)->store(
            Request::create('/assets', 'POST', [
                'asset_type_id' => $assetType->id,
                'name' => 'Meeting Table',
                'serial_number' => 'SN-TABLE-1',
                'asset_code' => 'AST-TABLE-1',
                'purchase_date' => '2026-01-01',
                'purchase_cost' => 750,
                'status' => 'Under Maintenance',
                'condition' => 'Good',
                'location' => 'Main Office',
                'description' => 'Conference room meeting table',
                'supplier' => 'Furniture Co.',
                'warranty_information' => 'Two-year warranty',
                'warranty_expiry_date' => '2028-01-01',
                'depreciation_method' => 'Straight Line',
                'useful_life_years' => 5,
                'salvage_value' => 50,
            ])
        );
        $asset = Asset::where('asset_code', 'AST-TABLE-1')->firstOrFail();

        $this->assertSame(302, $assetResponse->getStatusCode());
        $this->assertDatabaseHas('assets', [
            'asset_type_id' => $assetType->id,
            'name' => 'Meeting Table',
            'purchase_cost' => '750.00',
            'status' => 'Under Maintenance',
            'description' => 'Conference room meeting table',
            'supplier' => 'Furniture Co.',
            'depreciation_method' => 'Straight Line',
            'useful_life_years' => 5,
            'salvage_value' => '50.00',
        ], 'asset_test');

        $updateResponse = app(AssetController::class)->update(
            Request::create('/assets/'.$asset->id, 'PUT', [
                'asset_type_id' => $assetType->id,
                'name' => 'Meeting Table - Updated',
                'serial_number' => 'SN-TABLE-1',
                'asset_code' => 'AST-TABLE-1',
                'purchase_date' => '2026-01-01',
                'purchase_cost' => 800,
                'status' => 'Available',
                'condition' => 'Fair',
                'location' => 'Conference Room',
                'description' => 'Updated description',
                'supplier' => 'Furniture Co.',
                'warranty_information' => 'Three-year warranty',
                'warranty_expiry_date' => '2029-01-01',
                'depreciation_method' => 'Reducing Balance',
                'useful_life_years' => 4,
                'salvage_value' => 100,
            ]),
            $asset
        );

        $this->assertSame(302, $updateResponse->getStatusCode());
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'name' => 'Meeting Table - Updated',
            'purchase_cost' => '800.00',
            'condition' => 'Fair',
            'depreciation_method' => 'Reducing Balance',
            'useful_life_years' => 4,
            'salvage_value' => '100.00',
        ], 'asset_test');
    }

    public function test_it_saves_asset_image_and_document_uploads(): void
    {
        Storage::fake('public');
        $assetType = AssetType::create(['name' => 'Computers']);
        $request = Request::create('/assets', 'POST', [
            'asset_type_id' => $assetType->id,
            'name' => 'Uploaded Laptop',
            'serial_number' => 'SN-UPLOAD-1',
            'asset_code' => 'AST-UPLOAD-1',
            'purchase_date' => '2026-01-01',
            'purchase_cost' => 1000,
            'status' => 'Available',
            'condition' => 'Good',
            'location' => 'Head Office',
            'depreciation_method' => 'Straight Line',
            'useful_life_years' => 5,
            'salvage_value' => 0,
        ], [], [
            'image' => UploadedFile::fake()->image('asset.png'),
            'document' => UploadedFile::fake()->createWithContent('manual.pdf', "%PDF-1.4\nAsset manual"),
        ]);

        app(AssetController::class)->store($request);
        $asset = Asset::where('asset_code', 'AST-UPLOAD-1')->firstOrFail();

        $this->assertNotEmpty($asset->image_path);
        $this->assertNotEmpty($asset->document_path);
        Storage::disk('public')->assertExists($asset->image_path);
        Storage::disk('public')->assertExists($asset->document_path);
        $this->assertSame(200, app(AssetController::class)->image($asset)->getStatusCode());
        $this->assertSame(200, app(AssetController::class)->document($asset)->getStatusCode());
    }

    public function test_asset_depreciation_methods_use_each_assets_configuration(): void
    {
        $asset = $this->makeAsset();
        $asset->update([
            'purchase_date' => '2024-12-15',
            'purchase_cost' => 1000,
            'depreciation_method' => 'Straight Line',
            'useful_life_years' => 5,
            'salvage_value' => 200,
        ]);

        $straightLine = $asset->depreciationMetrics(Carbon::parse('2026-12-15'));
        $this->assertSame(320.0, $straightLine['accumulatedDepreciation']);
        $this->assertSame(680.0, $straightLine['currentValue']);

        $asset->update(['depreciation_method' => 'No Depreciation']);
        $noDepreciation = $asset->fresh()->depreciationMetrics(Carbon::parse('2026-12-15'));
        $this->assertSame(0.0, $noDepreciation['accumulatedDepreciation']);
        $this->assertSame(1000.0, $noDepreciation['currentValue']);

        $asset->update(['depreciation_method' => 'Reducing Balance']);
        $reducingBalance = $asset->fresh()->depreciationMetrics(Carbon::parse('2026-12-15'));
        $this->assertSame(640.0, $reducingBalance['accumulatedDepreciation']);
        $this->assertSame(360.0, $reducingBalance['currentValue']);
    }

    public function test_asset_detail_view_supplies_depreciation_metrics_for_the_selected_tab(): void
    {
        $asset = $this->makeAsset();
        $response = app(AssetController::class)->show(
            Request::create('/assets-list/'.$asset->id, 'GET', ['tab' => 'depreciation']),
            $asset
        );
        $data = $response->getData();

        $this->assertSame('depreciation', $data['activeTab']);
        $this->assertSame(60, $data['usefulLifeMonths']);
        $this->assertSame(0.0, $data['salvageValue']);
        $this->assertSame(25.0, $data['monthlyDepreciation']);
    }

    public function test_asset_dashboard_provides_status_type_history_and_value_summaries(): void
    {
        $availableAsset = $this->makeAsset();
        $assignedAsset = $this->makeAsset();
        $assignedAsset->update(['status' => 'Assigned']);
        $maintenanceAsset = $this->makeAsset();
        $maintenanceAsset->update(['status' => 'Under Maintenance']);
        $disposedAsset = $this->makeAsset();
        $disposedAsset->update(['status' => 'Disposed']);

        $view = app(AssetController::class)->dashboard();
        $data = $view->getData();

        $this->assertSame(4, $data['totalCount']);
        $this->assertSame(1, $data['counts']['Available']);
        $this->assertSame(1, $data['counts']['Assigned']);
        $this->assertSame(1, $data['counts']['Under Maintenance']);
        $this->assertSame(1, $data['counts']['Disposed']);
        $this->assertCount(12, $data['assetValueHistory']);
        $this->assertCount(4, $data['recentAssets']);
        $this->assertSame(4500.0, $data['purchaseValue']);
        $this->assertSame(25.0, $data['statusPercentages']['Available']);
    }

    public function test_asset_dashboard_menu_migration_adds_dashboard_under_asset_management(): void
    {
        $migration = require database_path('migrations/2026_12_15_000003_add_assets_dashboard_menu.php');
        $migration->up();

        $assetManagementId = DB::table('menus')
            ->where('sub_name', 'asset-management')
            ->value('id');
        $this->assertDatabaseHas('menus', [
            'parent_id' => $assetManagementId,
            'sub_name' => 'assets.dashboard',
            'name' => 'Dashboard',
        ], 'asset_test');
    }

    public function test_asset_type_cannot_be_deleted_while_assets_use_it(): void
    {
        $assetType = AssetType::create(['name' => 'Computers']);
        $this->makeAsset($assetType);

        $response = app(AssetTypeController::class)->destroy($assetType);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertDatabaseHas('asset_types', ['id' => $assetType->id], 'asset_test');
    }

    public function test_route_permission_migration_renames_existing_assets_menu_key(): void
    {
        DB::table('menus')->where('sub_name', 'assets-list')->update(['sub_name' => 'assets.index']);
        $migration = require database_path('migrations/2026_12_15_000002_rename_assets_index_route_permission.php');
        $migration->up();

        $this->assertDatabaseHas('menus', ['sub_name' => 'assets-list', 'name' => 'Assets'], 'asset_test');
        $this->assertDatabaseMissing('menus', ['sub_name' => 'assets.index'], 'asset_test');
    }

    public function test_it_imports_csv_assets_using_existing_asset_types(): void
    {
        AssetType::create(['name' => 'Computers']);
        $csv = implode("\n", [
            'Name,Asset Type,Serial Number,Asset Code,Purchase Date,Purchase Cost,Status,Condition,Location',
            'Test Laptop,Computers,SN-IMPORT-1,AST-IMPORT-1,2026-01-01,1500.00,Available,Good,Main Office',
        ]);
        $request = Request::create('/assets/import', 'POST', [], [], [
            'file' => UploadedFile::fake()->createWithContent('assets.csv', $csv),
        ]);

        $response = app(AssetController::class)->import($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertDatabaseHas('assets', [
            'name' => 'Test Laptop',
            'serial_number' => 'SN-IMPORT-1',
            'asset_code' => 'AST-IMPORT-1',
        ], 'asset_test');
    }

    public function test_depreciation_report_uses_five_year_straight_line_defaults_and_excludes_disposed_assets(): void
    {
        $asset = $this->makeAsset();
        $asset->update([
            'purchase_date' => '2024-12-15',
            'purchase_cost' => 1000,
        ]);
        $disposedAsset = $this->makeAsset();
        $disposedAsset->update(['status' => 'Disposed']);

        $report = app(AssetController::class)->depreciation(
            Request::create('/assets/depreciation', 'GET', ['as_of' => '2026-12-15'])
        );
        $data = $report->getData();

        $this->assertSame(5, (int) $asset->useful_life_years);
        $this->assertCount(1, $data['assets']);
        $this->assertSame(400.0, $data['assets']->first()->accumulated_depreciation);
        $this->assertSame(600.0, $data['assets']->first()->net_book_value);
        $this->assertSame(1000.0, (float) $data['totalCost']);
    }

    public function test_depreciation_report_filters_and_paginates_assets(): void
    {
        $selectedType = AssetType::create(['name' => 'Selected Type']);
        $otherType = AssetType::create(['name' => 'Other Type']);
        for ($index = 0; $index < 11; $index++) {
            $asset = $this->makeAsset($selectedType);
            $asset->update(['purchase_date' => '2026-05-01']);
        }
        $outsideDateRange = $this->makeAsset($selectedType);
        $outsideDateRange->update(['purchase_date' => '2025-01-01']);
        $this->makeAsset($otherType)->update(['purchase_date' => '2026-05-01']);

        $filters = [
            'asset_type_id' => $selectedType->id,
            'purchase_from' => '2026-01-01',
            'purchase_to' => '2026-12-31',
            'per_page' => 10,
        ];
        $firstPage = app(AssetController::class)->depreciation(
            Request::create('/assets-list/depreciation', 'GET', $filters)
        )->getData();
        $secondPage = app(AssetController::class)->depreciation(
            Request::create('/assets-list/depreciation', 'GET', $filters + ['page' => 2])
        )->getData();

        $this->assertSame(11, $firstPage['assets']->total());
        $this->assertCount(10, $firstPage['assets']);
        $this->assertSame(1, $secondPage['assets']->count());
        $this->assertSame(16500.0, $firstPage['totalCost']);
    }

    public function test_asset_depreciation_menu_migration_adds_menu_under_asset_management(): void
    {
        $migration = require database_path('migrations/2026_12_15_000004_add_assets_depreciation_menu.php');
        $migration->up();
        $migration->up();

        $assetManagementId = DB::table('menus')
            ->where('sub_name', 'asset-management')
            ->value('id');
        $this->assertDatabaseHas('menus', [
            'parent_id' => $assetManagementId,
            'sub_name' => 'assets.depreciation',
            'name' => 'Depreciation',
        ], 'asset_test');
        $this->assertSame(1, DB::table('menus')->where('sub_name', 'assets.depreciation')->count());
    }

    private function makeAsset(?AssetType $assetType = null): Asset
    {
        $assetType ??= AssetType::firstOrCreate(['name' => 'Computers']);

        return Asset::create([
            'asset_type_id' => $assetType->id,
            'name' => 'Test Laptop',
            'serial_number' => 'SERIAL-'.uniqid(),
            'asset_code' => 'ASSET-'.uniqid(),
            'purchase_date' => '2026-01-01',
            'purchase_cost' => 1500,
            'status' => 'Available',
            'condition' => 'Good',
            'location' => 'Main Office',
        ]);
    }

    private function makeDepartment(string $name = 'Test Department'): int
    {
        return DB::table('departments')->insertGetId([
            'name' => $name,
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
