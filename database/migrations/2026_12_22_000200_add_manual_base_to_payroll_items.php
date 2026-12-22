<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_items', function (Blueprint $t) {
            if (!Schema::hasColumn('payroll_items', 'manual_base')) {
                $t->decimal('manual_base', 10, 2)->nullable()->after('manual_days')->comment('人工指定的当月基本工资，用于调薪月份差异；NULL=用薪资结构当前底薪');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payroll_items', function (Blueprint $t) {
            if (Schema::hasColumn('payroll_items', 'manual_base')) {
                $t->dropColumn('manual_base');
            }
        });
    }
};
