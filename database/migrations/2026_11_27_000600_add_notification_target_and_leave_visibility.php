<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 通知支持定向到具体用户
        if (!Schema::hasColumn('notifications', 'user_id')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->index()->after('company_id');
            });
        }
        // 假种是否对普通员工可见（婚假/丧假/产假等可隐藏）
        if (!Schema::hasColumn('leave_types', 'employee_visible')) {
            Schema::table('leave_types', function (Blueprint $table) {
                $table->boolean('employee_visible')->default(true)->after('enabled');
            });
        }
        // 设备可信计数（连续成功登录自动转可信，减少误报）
        if (!Schema::hasColumn('user_devices', 'hit_count')) {
            Schema::table('user_devices', function (Blueprint $table) {
                $table->unsignedSmallInteger('hit_count')->default(0)->after('trusted');
            });
        }
    }

    public function down(): void
    {
        foreach ([['notifications', 'user_id'], ['leave_types', 'employee_visible'], ['user_devices', 'hit_count']] as [$t, $c]) {
            if (Schema::hasColumn($t, $c)) {
                Schema::table($t, fn (Blueprint $bl) => $bl->dropColumn($c));
            }
        }
    }
};