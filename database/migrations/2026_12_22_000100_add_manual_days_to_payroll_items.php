<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_items', function (Blueprint $t) {
            if (!Schema::hasColumn('payroll_items', 'manual_days')) {
                $t->decimal('manual_days', 5, 1)->nullable()->after('days_actual')->comment('人工指定的计薪出勤天数，覆盖考勤打卡；NULL=按打卡自动算');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payroll_items', function (Blueprint $t) {
            if (Schema::hasColumn('payroll_items', 'manual_days')) {
                $t->dropColumn('manual_days');
            }
        });
    }
};
