<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('employees', 'reports_to')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->foreignId('reports_to')
                    ->nullable()
                    ->constrained('employees')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employees', 'reports_to')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropForeign(['reports_to']);
                $table->dropColumn('reports_to');
            });
        }
    }
};
