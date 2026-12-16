<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $parentId = DB::table('menus')
            ->whereNull('parent_id')
            ->where('sub_name', 'asset-management')
            ->value('id');

        if (! $parentId) {
            throw new RuntimeException('Asset Management menu must exist before adding its Dashboard item.');
        }

        DB::table('menus')->updateOrInsert(
            ['sub_name' => 'assets.dashboard'],
            [
                'parent_id' => $parentId,
                'name' => 'Dashboard',
                'show_in_menu' => 1,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('menus')->where('sub_name', 'assets.dashboard')->delete();
    }
};
