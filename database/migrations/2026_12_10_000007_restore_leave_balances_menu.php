<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $leaveManagementId = DB::table('menus')
            ->whereNull('parent_id')
            ->where('name', 'Leave Management')
            ->value('id');

        if ($leaveManagementId && ! DB::table('menus')->where('sub_name', 'leave-balances')->exists()) {
            DB::table('menus')->insert([
                'parent_id' => $leaveManagementId,
                'name' => 'Leave Balances',
                'sub_name' => 'leave-balances',
                'show_in_menu' => 1,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('menus')->where('sub_name', 'leave-balances')->delete();
    }
};
