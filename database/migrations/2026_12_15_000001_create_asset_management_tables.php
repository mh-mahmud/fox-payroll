<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_type_id')->constrained('asset_types')->restrictOnDelete();
            $table->string('name');
            $table->string('serial_number')->unique();
            $table->string('asset_code')->unique();
            $table->date('purchase_date');
            $table->decimal('purchase_cost', 14, 2);
            $table->string('status', 20)->default('Available');
            $table->string('condition', 20)->default('Good');
            $table->string('location')->nullable();
            $table->timestamps();
            $table->index(['status', 'purchase_date']);
        });

        Schema::create('asset_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->date('checkout_date');
            $table->date('expected_return_date');
            $table->date('checkin_date')->nullable();
            $table->string('checkout_condition', 20);
            $table->string('checkin_condition', 20)->nullable();
            $table->text('checkout_notes')->nullable();
            $table->text('checkin_notes')->nullable();
            $table->timestamps();
            $table->index(['asset_id', 'checkin_date']);
        });

        Schema::create('asset_maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->string('maintenance_type');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('cost', 14, 2);
            $table->text('details');
            $table->string('supplier')->nullable();
            $table->string('status', 20)->default('Scheduled');
            $table->timestamps();
            $table->index(['asset_id', 'status']);
        });

        $assetManagementId = DB::table('menus')
            ->whereNull('parent_id')
            ->where('name', 'Asset Management')
            ->value('id');

        if (! $assetManagementId) {
            $assetManagementId = DB::table('menus')->insertGetId([
                'parent_id' => null,
                'name' => 'Asset Management',
                'sub_name' => 'asset-management',
                'show_in_menu' => 1,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ([
            'assets-list' => 'Assets',
            'asset-types.index' => 'Asset Types',
        ] as $routeName => $label) {
            DB::table('menus')->updateOrInsert(
                ['sub_name' => $routeName],
                [
                    'parent_id' => $assetManagementId,
                    'name' => $label,
                    'show_in_menu' => 1,
                    'status' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        DB::table('menus')->whereIn('sub_name', ['assets-list', 'assets.index', 'asset-types.index'])->delete();

        DB::table('menus')
            ->whereNull('parent_id')
            ->where('sub_name', 'asset-management')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('menus as child_menus')
                    ->whereColumn('child_menus.parent_id', 'menus.id');
            })
            ->delete();

        Schema::dropIfExists('asset_maintenances');
        Schema::dropIfExists('asset_assignments');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('asset_types');
    }
};
