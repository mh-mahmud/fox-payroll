<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->text('description')->nullable()->after('location');
            $table->string('supplier')->nullable()->after('description');
            $table->text('warranty_information')->nullable()->after('supplier');
            $table->date('warranty_expiry_date')->nullable()->after('warranty_information');
            $table->string('image_path')->nullable()->after('warranty_expiry_date');
            $table->string('document_path')->nullable()->after('image_path');
            $table->string('depreciation_method', 30)->default('Straight Line')->after('document_path');
            $table->unsignedSmallInteger('useful_life_years')->default(5)->after('depreciation_method');
            $table->decimal('salvage_value', 14, 2)->default(0)->after('useful_life_years');
        });

        DB::table('assets')->where('status', 'Maintenance')->update(['status' => 'Under Maintenance']);
        DB::table('assets')
            ->whereNull('depreciation_method')
            ->orWhere('depreciation_method', '')
            ->update(['depreciation_method' => 'Straight Line']);
        DB::table('assets')
            ->whereNull('useful_life_years')
            ->orWhere('useful_life_years', 0)
            ->update(['useful_life_years' => 5]);
        DB::table('assets')->whereNull('salvage_value')->update(['salvage_value' => 0]);
    }

    public function down(): void
    {
        DB::table('assets')->where('status', 'Under Maintenance')->update(['status' => 'Maintenance']);

        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn([
                'description',
                'supplier',
                'warranty_information',
                'warranty_expiry_date',
                'image_path',
                'document_path',
                'depreciation_method',
                'useful_life_years',
                'salvage_value',
            ]);
        });
    }
};
