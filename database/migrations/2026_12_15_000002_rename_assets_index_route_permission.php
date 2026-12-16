<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('menus')
            ->where('sub_name', 'assets.index')
            ->update([
                'sub_name' => 'assets-list',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('menus')
            ->where('sub_name', 'assets-list')
            ->update([
                'sub_name' => 'assets.index',
                'updated_at' => now(),
            ]);
    }
};
